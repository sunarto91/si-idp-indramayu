<?php

namespace App\Http\Controllers;

use App\Models\IndikatorPerilaku;
use App\Models\Kompetensi;
use App\Models\LevelKompetensi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KompetensiController extends Controller
{
    /**
     * Menampilkan daftar kamus kompetensi.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'jenis' => [
                'nullable',
                'in:manajerial,sosial_kultural',
            ],
            'status' => ['nullable', 'in:0,1'],
        ]);

        $search = trim($filters['search'] ?? '');
        $jenis = $filters['jenis'] ?? null;
        $status = $filters['status'] ?? null;

        $query = Kompetensi::query()
            ->withCount('levelKompetensi');

        // Pencarian berdasarkan kode atau nama kompetensi.
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', '%'.$search.'%')
                    ->orWhere('nama', 'like', '%'.$search.'%');
            });
        }

        // Filter jenis kompetensi.
        if ($jenis !== null) {
            $query->where('jenis', $jenis);
        }

        // Filter status kompetensi.
        if ($status !== null) {
            $query->where('is_active', (bool) $status);
        }

        $kompetensi = $query
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        // Statistik global, tidak dipengaruhi filter.
        $statistik = [
            'total' => Kompetensi::count(),

            'manajerial' => Kompetensi::query()
                ->where('jenis', 'manajerial')
                ->count(),

            'sosial_kultural' => Kompetensi::query()
                ->where('jenis', 'sosial_kultural')
                ->count(),

            'aktif' => Kompetensi::query()
                ->where('is_active', true)
                ->count(),

            'nonaktif' => Kompetensi::query()
                ->where('is_active', false)
                ->count(),

            'level' => LevelKompetensi::count(),

            'indikator' => IndikatorPerilaku::count(),
        ];

        return view('kompetensi.index', compact(
            'kompetensi',
            'statistik',
            'search',
            'jenis',
            'status'
        ));
    }

    /**
     * Menampilkan detail kompetensi, level,
     * dan indikator perilaku.
     */
    public function show(Kompetensi $kompetensi): View
    {
        $kompetensi->load([
            'levelKompetensi' => function ($query) {
                $query->orderBy('level');
            },

            'levelKompetensi.indikatorPerilaku' => function ($query) {
                $query->orderBy('urutan')
                    ->orderBy('kode');
            },
        ]);

        return view('kompetensi.show', compact(
            'kompetensi'
        ));
    }
}
