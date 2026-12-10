<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\KelompokJabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JabatanController extends Controller
{
    /**
     * Menampilkan daftar Master Jabatan.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $kelompokId = $request->query('kelompok_jabatan_id');
        $status = $request->query('status');

        $query = Jabatan::query()
            ->with(['kelompokJabatan', 'levelAsesmen'])
            ->withCount('riwayatJabatan');

        // Pencarian kode atau nama jabatan.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        // Filter kelompok jabatan.
        if ($kelompokId !== null && $kelompokId !== '') {
            $query->where('kelompok_jabatan_id', $kelompokId);
        }

        // Filter status aktif/nonaktif.
        if ($status !== null && in_array($status, ['1', '0'], true)) {
            $query->where('is_active', (bool) $status);
        }

        $jabatans = $query
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $kelompokJabatan = KelompokJabatan::query()
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        $totalJabatan = Jabatan::count();
        $jabatanAktif = Jabatan::where('is_active', true)->count();
        $jabatanNonaktif = Jabatan::where('is_active', false)->count();

        return view('jabatans.index', compact(
            'jabatans',
            'search',
            'kelompokId',
            'status',
            'kelompokJabatan',
            'totalJabatan',
            'jabatanAktif',
            'jabatanNonaktif'
        ));
    }

    /**
     * Menampilkan formulir tambah jabatan.
     */
    public function create(): View
    {
        return view('jabatans.create', [
            'kelompokJabatan' => $this->getKelompokAktif(),
        ]);
    }

    /**
     * Menyimpan jabatan baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:100',
                'unique:jabatan,kode',
            ],
            'nama' => [
                'required',
                'string',
                'max:255',
            ],
            'kelompok_jabatan_id' => [
                'required',
                'integer',
                Rule::exists('kelompok_jabatan', 'id')
                    ->where('is_active', true),
            ],
            'level_asesmen_id' => [
                'required',
                'integer',
                Rule::exists('level_asesmen', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $this->validatePemetaan(
            $validated['kelompok_jabatan_id'],
            $validated['level_asesmen_id']
        );

        $validated['is_active'] = true;

        Jabatan::create($validated);

        return redirect()
            ->route('jabatans.index')
            ->with('success', 'Jabatan berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail jabatan.
     */
    public function show(Jabatan $jabatan): View
    {
        // Memuat identitas dan statistik penggunaan jabatan.
        $jabatan->load([
            'kelompokJabatan',
            'levelAsesmen',
        ])->loadCount([
            'riwayatJabatan',
            'riwayatJabatan as riwayat_aktif_count' => function ($query) {
                $query->where('is_current', true);
            },
            'riwayatJabatan as riwayat_sebelumnya_count' => function ($query) {
                $query->where('is_current', false);
            },
        ]);

        // Jabatan terkunci apabila pernah digunakan.
        $sudahDigunakan = $jabatan->riwayat_jabatan_count > 0;

        // Memuat daftar riwayat penggunaan jabatan.
        $riwayatPns = $jabatan->riwayatJabatan()
            ->with([
                'pns',
                'opd',
            ])
            ->orderByDesc('tmt_jabatan')
            ->orderByDesc('id')
            ->paginate(10);

        return view('jabatans.show', compact(
            'jabatan',
            'riwayatPns',
            'sudahDigunakan'
        ));
    }

    /**
     * Menampilkan formulir edit jabatan.
     */
    public function edit(Jabatan $jabatan): View
    {
        // 1. Muat referensi jabatan yang tersimpan.
        $jabatan->load([
            'kelompokJabatan',
            'levelAsesmen',
        ]);

        // 2. Periksa status penguncian identitas jabatan.
        $sudahDigunakan = $jabatan->riwayatJabatan()->exists();

        // 3. Ambil referensi kelompok dan pemetaan level aktif.
        $kelompokJabatan = $this->getKelompokAktif();

        // 4. Periksa kelompok jabatan yang tersimpan.
        $kelompokTerpilih = $kelompokJabatan->firstWhere(
            'id',
            $jabatan->kelompok_jabatan_id
        );

        $kelompokValid = $kelompokTerpilih !== null;

        // 5. Periksa level asesmen yang tersimpan.
        $levelValid = $jabatan->levelAsesmen !== null
            && (bool) $jabatan->levelAsesmen->is_active;

        // 6. Periksa kesesuaian pemetaan kelompok dan level.
        $pemetaanValid = $kelompokValid
            && $levelValid
            && $kelompokTerpilih->pemetaanLevel->contains(
                'level_asesmen_id',
                $jabatan->level_asesmen_id
            );

        // 7. Tentukan validitas keseluruhan referensi.
        $referensiValid = $kelompokValid
            && $levelValid
            && $pemetaanValid;

        // 8. Kirim data ke halaman Edit Jabatan.
        return view('jabatans.edit', [
            'jabatan' => $jabatan,
            'kelompokJabatan' => $kelompokJabatan,
            'sudahDigunakan' => $sudahDigunakan,
            'kelompokValid' => $kelompokValid,
            'levelValid' => $levelValid,
            'pemetaanValid' => $pemetaanValid,
            'referensiValid' => $referensiValid,
        ]);
    }

    /**
     * Memperbarui data utama jabatan.
     *
     * Jabatan yang sudah digunakan dalam riwayat PNS
     * tidak boleh diubah atribut utamanya.
     */
    public function update(
        Request $request,
        Jabatan $jabatan
    ): RedirectResponse {
        return DB::transaction(function () use ($request, $jabatan) {

            // 1. Kunci baris Master Jabatan.
            $jabatanTerkunci = Jabatan::query()
                ->whereKey($jabatan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Periksa kembali penggunaan jabatan.
            if ($jabatanTerkunci->riwayatJabatan()->exists()) {
                return redirect()
                    ->route('jabatans.edit', $jabatanTerkunci)
                    ->with(
                        'error',
                        'Jabatan sudah digunakan dalam riwayat PNS. '
                        .'Kode, nama, kelompok, dan level asesmen tidak dapat diubah.'
                    );
            }

            // 3. Validasi identitas jabatan.
            $validated = $request->validate([
                'kode' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('jabatan', 'kode')
                        ->ignore($jabatanTerkunci->id),
                ],
                'nama' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'kelompok_jabatan_id' => [
                    'required',
                    'integer',
                    Rule::exists('kelompok_jabatan', 'id')
                        ->where('is_active', true),
                ],
                'level_asesmen_id' => [
                    'required',
                    'integer',
                    Rule::exists('level_asesmen', 'id')
                        ->where('is_active', true),
                ],
            ]);

            // 4. Validasi pemetaan kelompok dan level asesmen.
            $this->validatePemetaan(
                $validated['kelompok_jabatan_id'],
                $validated['level_asesmen_id']
            );

            // 5. Perbarui identitas jabatan.
            $jabatanTerkunci->update($validated);

            return redirect()
                ->route('jabatans.show', $jabatanTerkunci)
                ->with('success', 'Data jabatan berhasil diperbarui.');

        }, 3);
    }

    /**
     * Mengaktifkan atau menonaktifkan jabatan.
     */
    public function toggleStatus(
        Jabatan $jabatan
    ): RedirectResponse {
        // Jabatan aktif yang sedang dipakai PNS
        // tidak boleh dinonaktifkan.
        if (
            $jabatan->is_active &&
            $jabatan->riwayatJabatan()
                ->where('is_current', true)
                ->exists()
        ) {
            return back()->with(
                'error',
                'Jabatan tidak dapat dinonaktifkan karena '
                .'masih digunakan oleh PNS sebagai jabatan aktif.'
            );
        }

        $jabatan->update([
            'is_active' => ! $jabatan->is_active,
        ]);

        $pesan = $jabatan->is_active
            ? 'Jabatan berhasil diaktifkan.'
            : 'Jabatan berhasil dinonaktifkan.';

        return back()->with('success', $pesan);
    }

    /**
     * Mengambil kelompok jabatan aktif beserta
     * pilihan level asesmen yang dipetakan secara aktif.
     */
    private function getKelompokAktif()
    {
        return KelompokJabatan::query()
            ->where('is_active', true)
            ->with([
                'pemetaanLevel' => function ($query) {
                    $query->where('is_active', true)
                        ->whereHas('levelAsesmen', function ($level) {
                            $level->where('is_active', true);
                        })
                        ->with('levelAsesmen');
                },
            ])
            ->orderBy('nama')
            ->get();
    }

    /**
     * Memastikan level asesmen sesuai pemetaan kelompok.
     */
    private function validatePemetaan(
        int $kelompokId,
        int $levelId
    ): void {
        $sesuai = DB::table('pemetaan_level_asesmen')
            ->where('kelompok_jabatan_id', $kelompokId)
            ->where('level_asesmen_id', $levelId)
            ->where('is_active', true)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('level_asesmen')
                    ->whereColumn(
                        'level_asesmen.id',
                        'pemetaan_level_asesmen.level_asesmen_id'
                    )
                    ->where('level_asesmen.is_active', true);
            })
            ->exists();

        if (! $sesuai) {
            throw ValidationException::withMessages([
                'level_asesmen_id' => 'Level asesmen tidak sesuai dengan pemetaan kelompok jabatan.',
            ]);
        }
    }
}
