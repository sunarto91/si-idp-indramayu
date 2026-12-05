<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRiwayatJabatanRequest;
use App\Models\Jabatan;
use App\Models\KelompokJabatan;
use App\Models\Opd;
use App\Models\Pns;
use App\Services\RiwayatJabatanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PnsController extends Controller
{
    /**
     * Menampilkan daftar Master PNS.
     */
    public function index(Request $request): View
    {
        // Ambil kata kunci pencarian.
        $search = trim((string) $request->query('search', ''));

        // Query daftar PNS.
        $query = Pns::query()
            ->with([
                'jabatanAktif.jabatan',
                'jabatanAktif.kelompokJabatan',
                'jabatanAktif.opd',
                'pangkatAktif.pangkatGolongan',
            ]);

        // Pencarian berdasarkan NIP atau nama.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nip', 'like', '%'.$search.'%')
                    ->orWhere('nama', 'like', '%'.$search.'%');
            });
        }

        // Urutkan berdasarkan nama dan tampilkan 10 per halaman.
        $pns = $query
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        // Statistik jumlah seluruh PNS.
        $totalPns = Pns::count();

        // Statistik PNS aktif.
        $pnsAktif = Pns::where('is_active', true)->count();

        return view('pns.index', compact(
            'pns',
            'search',
            'totalPns',
            'pnsAktif'
        ));
    }

    /**
     * Menampilkan formulir tambah identitas PNS.
     */
    public function create(): View
    {
        return view('pns.create');
    }

    /**
     * Menyimpan identitas PNS baru.
     */
    public function store(Request $request)
    {
        // Validasi data identitas.
        $validated = $request->validate([
            'nip' => [
                'required',
                'digits:18',
                'unique:pns,nip',
            ],
            'nama' => [
                'required',
                'string',
                'max:255',
            ],
            'jenis_kelamin' => [
                'nullable',
                'in:L,P',
            ],
            'tmt_cpns' => [
                'nullable',
                'date',
            ],
            'tmt_pns' => [
                'nullable',
                'date',
            ],

            'status_kepegawaian' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        // Status awal PNS.
        $validated['is_active'] = true;

        // Simpan data identitas.
        Pns::create($validated);

        return redirect()
            ->route('pns.index')
            ->with('success', 'Data PNS berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir edit identitas PNS.
     */
    public function edit(Pns $pn): View
    {
        return view('pns.edit', [
            'pegawai' => $pn,
        ]);
    }

    /**
     * Memperbarui identitas PNS tanpa mengubah riwayat.
     */
    public function update(Request $request, Pns $pn)
    {
        $validated = $request->validate([
            'nip' => [
                'required',
                'digits:18',
                Rule::unique('pns', 'nip')->ignore($pn->id),
            ],
            'nama' => [
                'required',
                'string',
                'max:255',
            ],
            'jenis_kelamin' => [
                'nullable',
                'in:L,P',
            ],
            'tmt_cpns' => [
                'nullable',
                'date',
            ],
            'tmt_pns' => [
                'nullable',
                'date',
            ],
            'status_kepegawaian' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        // Hanya mengubah kolom identitas yang divalidasi.
        $pn->update($validated);

        return redirect()
            ->route('pns.index')
            ->with('success', 'Identitas PNS berhasil diperbarui.');
    }

    /**
     * Menampilkan detail identitas dan riwayat PNS.
     */
    public function show(Pns $pn): View
    {
        // Muat seluruh riwayat jabatan dan pangkat.
        $pn->load([
            'riwayatJabatan.jabatan',
            'riwayatJabatan.kelompokJabatan',
            'riwayatJabatan.levelAsesmen',
            'riwayatJabatan.opd',
            'riwayatPangkat.pangkatGolongan',
        ]);

        return view('pns.show', [
            'pegawai' => $pn,
        ]);
    }

    /**
     * Menampilkan formulir perubahan jabatan PNS.
     */
    public function createRiwayatJabatan(Pns $pn): View
    {
        $kelompokJabatan = KelompokJabatan::query()
            ->where('is_active', true)
            ->orderBy('nama')
            ->get();

        $jabatan = Jabatan::query()
            ->with('levelAsesmen:id,nama')
            ->where('is_active', true)
            ->whereHas('kelompokJabatan', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('nama')
            ->get();

        $opds = Opd::query()
            ->where('is_active', true)
            ->orderBy('nama_opd')
            ->get();

        return view('pns.riwayat-jabatan.create', compact(
            'pn',
            'kelompokJabatan',
            'jabatan',
            'opds'
        ));
    }

    /**
     * Menyimpan perubahan jabatan PNS sebagai riwayat baru.
     */
    public function storeRiwayatJabatan(
        StoreRiwayatJabatanRequest $request,
        Pns $pn,
        RiwayatJabatanService $service
    ): RedirectResponse {
        try {
            $service->ubahJabatan($pn, $request->validated());
        } catch (DomainException $exception) {
            return back()
                ->withErrors(['riwayat_jabatan' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('pns.show', $pn)
            ->with('success', 'Perubahan jabatan berhasil ditambahkan.');
    }
}
