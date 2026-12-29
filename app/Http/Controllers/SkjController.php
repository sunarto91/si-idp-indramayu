<?php

namespace App\Http\Controllers;

use App\Models\DetailStandarKompetensiJabatan;
use App\Models\KelompokJabatan;
use App\Models\StandarKompetensiJabatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SkjController extends Controller
{
    /**
     * Menampilkan daftar standar kompetensi jabatan.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'jenis_standar' => [
                'nullable',
                'string',
                Rule::in([
                    StandarKompetensiJabatan::JENIS_REFERENSI,
                    StandarKompetensiJabatan::JENIS_SPESIFIK,
                ]),
            ],

            'kelompok_jabatan_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:kelompok_jabatan,id',
            ],

            'jenjang' => [
                'nullable',
                'string',
                'max:50',
            ],

            'versi' => [
                'nullable',
                'integer',
                'min:1',
                'max:4294967295',
            ],

            'status_verifikasi' => [
                'nullable',
                'string',
                Rule::in([
                    StandarKompetensiJabatan::STATUS_DRAFT,
                    StandarKompetensiJabatan::STATUS_TERVERIFIKASI,
                    StandarKompetensiJabatan::STATUS_DITOLAK,
                ]),
            ],

            'status' => [
                'nullable',
                'in:0,1',
            ],
        ]);

        $search = trim($filters['search'] ?? '');

        $jenisStandar = $filters['jenis_standar'] ?? null;

        $kelompokJabatanId = isset($filters['kelompok_jabatan_id'])
            ? (int) $filters['kelompok_jabatan_id']
            : null;

        $jenjang = trim($filters['jenjang'] ?? '');

        $versi = isset($filters['versi'])
            ? (int) $filters['versi']
            : null;

        $statusVerifikasi = $filters['status_verifikasi'] ?? null;

        $status = isset($filters['status'])
            ? (int) $filters['status']
            : null;

        $query = StandarKompetensiJabatan::query()
            ->with([
                'kelompokJabatan',
                'jabatan.kelompokJabatan',
            ])
            ->withCount('detailSkj');

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('kode', 'like', '%'.$search.'%')
                    ->orWhere('nama', 'like', '%'.$search.'%');
            });
        }

        if ($jenisStandar !== null) {
            $query->where('jenis_standar', $jenisStandar);
        }

        if ($kelompokJabatanId !== null) {
            $query->where(
                function (Builder $query) use ($kelompokJabatanId): void {
                    $query->where(
                        function (Builder $referensi) use ($kelompokJabatanId): void {
                            $referensi
                                ->where(
                                    'jenis_standar',
                                    StandarKompetensiJabatan::JENIS_REFERENSI
                                )
                                ->where(
                                    'kelompok_jabatan_id',
                                    $kelompokJabatanId
                                );
                        }
                    )->orWhere(
                        function (Builder $spesifik) use ($kelompokJabatanId): void {
                            $spesifik
                                ->where(
                                    'jenis_standar',
                                    StandarKompetensiJabatan::JENIS_SPESIFIK
                                )
                                ->whereHas(
                                    'jabatan',
                                    function (Builder $jabatan) use ($kelompokJabatanId): void {
                                        $jabatan->where(
                                            'kelompok_jabatan_id',
                                            $kelompokJabatanId
                                        );
                                    }
                                );
                        }
                    );
                }
            );
        }

        if ($jenjang !== '') {
            $query->whereRaw(
                'LOWER(TRIM(jenjang)) = LOWER(TRIM(?))',
                [$jenjang]
            );
        }

        if ($versi !== null) {
            $query->where('versi', $versi);
        }

        if ($statusVerifikasi !== null) {
            $query->where(
                'status_verifikasi',
                $statusVerifikasi
            );
        }

        if ($status !== null) {
            $query->where('is_active', $status);
        }

        $skj = $query
            ->orderBy('kode')
            ->orderBy('id')
            ->paginate(10)
            ->appends($filters);

        $statistik = $this->hitungStatistik();

        $kelompokJabatan = KelompokJabatan::query()
            ->orderBy('nama')
            ->orderBy('id')
            ->get([
                'id',
                'kode',
                'nama',
                'is_active',
            ]);

        $opsiJenjang = StandarKompetensiJabatan::query()
            ->toBase()
            ->whereNotNull('jenjang')
            ->whereRaw("TRIM(jenjang) <> ''")
            ->selectRaw(
                'LOWER(TRIM(jenjang)) AS nilai,
                MIN(TRIM(jenjang)) AS label'
            )
            ->groupByRaw('LOWER(TRIM(jenjang))')
            ->orderBy('label')
            ->get();

        $opsiVersi = StandarKompetensiJabatan::query()
            ->select('versi')
            ->distinct()
            ->orderBy('versi')
            ->pluck('versi');

        return view('skj.index', compact(
            'skj',
            'statistik',
            'search',
            'jenisStandar',
            'kelompokJabatanId',
            'jenjang',
            'versi',
            'statusVerifikasi',
            'status',
            'kelompokJabatan',
            'opsiJenjang',
            'opsiVersi'
        ));
    }

    /**
     * Menampilkan detail SKJ, riwayat versi,
     * dan perbandingan antarversi.
     */
    public function show(
        Request $request,
        StandarKompetensiJabatan $skj
    ): View {
        $skj->load([
            'kelompokJabatan',
            'jabatan.kelompokJabatan',
            'verifikator:id,name',
            'detailSkj.kompetensi',
            'detailSkj.levelKompetensi',
        ]);

        $skj->setRelation(
            'detailSkj',
            $skj->detailSkj
                ->sortBy(
                    fn (DetailStandarKompetensiJabatan $detail): string => $detail->kompetensi?->kode ?? ''
                )
                ->values()
        );

        $queryRiwayat = StandarKompetensiJabatan::query()
            ->where('jenis_standar', $skj->jenis_standar);

        if (
            $skj->jenis_standar
            === StandarKompetensiJabatan::JENIS_REFERENSI
        ) {
            $queryRiwayat
                ->where(
                    'kelompok_jabatan_id',
                    $skj->kelompok_jabatan_id
                )
                ->whereRaw(
                    'LOWER(TRIM(jenjang)) = LOWER(TRIM(?))',
                    [$skj->jenjang]
                );
        } else {
            $queryRiwayat->where(
                'jabatan_id',
                $skj->jabatan_id
            );
        }

        $riwayatVersi = $queryRiwayat
            ->orderByDesc('versi')
            ->orderByDesc('id')
            ->get();

        $opsiPembanding = $riwayatVersi
            ->reject(
                fn (StandarKompetensiJabatan $item): bool => $item->is($skj)
            )
            ->values();

        // Pembanding hanya boleh berasal dari kelompok
        // riwayat SKJ yang sama.
        $filters = $request->validate([
            'bandingkan_dengan' => [
                'bail',
                'nullable',
                'integer',
                Rule::in(
                    $opsiPembanding->pluck('id')->all()
                ),
            ],
        ]);

        $pembanding = null;

        if (isset($filters['bandingkan_dengan'])) {
            $pembanding = $opsiPembanding->firstWhere(
                'id',
                (int) $filters['bandingkan_dengan']
            );
        } else {
            $pembanding = $opsiPembanding->first(
                fn (StandarKompetensiJabatan $item): bool => $item->versi < $skj->versi
            ) ?? $opsiPembanding->last();
        }

        $versiLama = null;
        $versiBaru = null;
        $perbandingan = null;

        if ($pembanding !== null) {
            $pembanding->load([
                'detailSkj.kompetensi',
                'detailSkj.levelKompetensi',
            ]);

            if ($skj->versi < $pembanding->versi) {
                $versiLama = $skj;
                $versiBaru = $pembanding;
            } else {
                $versiLama = $pembanding;
                $versiBaru = $skj;
            }

            $perbandingan = $this->bandingkanVersi(
                $versiLama,
                $versiBaru
            );
        }

        return view('skj.show', compact(
            'skj',
            'riwayatVersi',
            'opsiPembanding',
            'pembanding',
            'versiLama',
            'versiBaru',
            'perbandingan'
        ));
    }

    /**
     * Membandingkan atribut dan standar kompetensi
     * dari dua versi SKJ dalam kelompok yang sama.
     *
     * @return array{
     *     atribut: list<array{
     *         label: string,
     *         lama: string,
     *         baru: string
     *     }>,
     *     kompetensi: list<array{
     *         kode: string,
     *         nama: string,
     *         level_lama: int|null,
     *         level_baru: int|null,
     *         status: string
     *     }>,
     *     ringkasan: array<string, int>
     * }
     */
    private function bandingkanVersi(
        StandarKompetensiJabatan $versiLama,
        StandarKompetensiJabatan $versiBaru
    ): array {
        $kolom = [
            'kode' => 'Kode SKJ',
            'nama' => 'Nama SKJ',
            'jenjang' => 'Jenjang',
            'sumber_regulasi' => 'Sumber Regulasi',
            'referensi_lampiran' => 'Referensi Lampiran',
            'url_dokumen' => 'Dokumen Sumber',
            'tanggal_berlaku' => 'Tanggal Berlaku',
            'tanggal_berakhir' => 'Tanggal Berakhir',
            'status_verifikasi' => 'Status Verifikasi',
            'is_active' => 'Status Keaktifan',
            'keterangan' => 'Keterangan',
        ];

        $ambilNilai = function (
            StandarKompetensiJabatan $standar,
            string $kolom
        ): string {
            return match ($kolom) {
                'tanggal_berlaku',
                'tanggal_berakhir' => $standar->getAttribute($kolom)?->format('d-m-Y') ?? '',

                'is_active' => $standar->is_active ? 'Aktif' : 'Nonaktif',

                'status_verifikasi' => ucfirst($standar->status_verifikasi),

                default => trim((string) $standar->getAttribute($kolom)),
            };
        };

        $atribut = [];

        foreach ($kolom as $namaKolom => $label) {
            $nilaiLama = $ambilNilai(
                $versiLama,
                $namaKolom
            );

            $nilaiBaru = $ambilNilai(
                $versiBaru,
                $namaKolom
            );

            if ($nilaiLama !== $nilaiBaru) {
                $atribut[] = [
                    'label' => $label,
                    'lama' => $nilaiLama,
                    'baru' => $nilaiBaru,
                ];
            }
        }

        $detailLama = $versiLama->detailSkj
            ->keyBy('kompetensi_id');

        $detailBaru = $versiBaru->detailSkj
            ->keyBy('kompetensi_id');

        $idKompetensi = $detailLama->keys()
            ->merge($detailBaru->keys())
            ->unique()
            ->values();

        $ringkasan = [
            'atribut_berubah' => count($atribut),
            'ditambahkan' => 0,
            'dihapus' => 0,
            'level_berubah' => 0,
            'tetap' => 0,
            'jumlah_lama' => $detailLama->count(),
            'jumlah_baru' => $detailBaru->count(),
        ];

        $kompetensi = [];

        foreach ($idKompetensi as $id) {
            $lama = $detailLama->get($id);

            $baru = $detailBaru->get($id);

            $master = $baru?->kompetensi
                ?? $lama?->kompetensi;

            $levelLama = $lama?->levelKompetensi?->level;

            $levelBaru = $baru?->levelKompetensi?->level;

            if ($lama === null) {
                $status = 'ditambahkan';
            } elseif ($baru === null) {
                $status = 'dihapus';
            } elseif ($levelLama !== $levelBaru) {
                $status = 'level_berubah';
            } else {
                $status = 'tetap';
            }

            $ringkasan[$status]++;

            $kompetensi[] = [
                'kode' => $master?->kode ?? '—',
                'nama' => $master?->nama ?? '—',
                'level_lama' => $levelLama,
                'level_baru' => $levelBaru,
                'status' => $status,
            ];
        }

        $kompetensi = collect($kompetensi)
            ->sortBy('kode')
            ->values()
            ->all();

        return [
            'atribut' => $atribut,
            'kompetensi' => $kompetensi,
            'ringkasan' => $ringkasan,
        ];
    }

    /**
     * Menghitung statistik global tanpa dipengaruhi filter.
     *
     * @return array{
     *     total: int,
     *     referensi: int,
     *     spesifik: int,
     *     draft: int,
     *     terverifikasi: int,
     *     ditolak: int,
     *     aktif: int,
     *     nonaktif: int
     * }
     */
    private function hitungStatistik(): array
    {
        $hasil = StandarKompetensiJabatan::query()
            ->toBase()
            ->selectRaw(
                'COUNT(*) AS total,
                COUNT(CASE WHEN jenis_standar = ? THEN 1 END) AS referensi,
                COUNT(CASE WHEN jenis_standar = ? THEN 1 END) AS spesifik,
                COUNT(CASE WHEN status_verifikasi = ? THEN 1 END) AS draft,
                COUNT(CASE WHEN status_verifikasi = ? THEN 1 END) AS terverifikasi,
                COUNT(CASE WHEN status_verifikasi = ? THEN 1 END) AS ditolak,
                COUNT(CASE WHEN is_active = 1 THEN 1 END) AS aktif,
                COUNT(CASE WHEN is_active = 0 THEN 1 END) AS nonaktif',
                [
                    StandarKompetensiJabatan::JENIS_REFERENSI,
                    StandarKompetensiJabatan::JENIS_SPESIFIK,
                    StandarKompetensiJabatan::STATUS_DRAFT,
                    StandarKompetensiJabatan::STATUS_TERVERIFIKASI,
                    StandarKompetensiJabatan::STATUS_DITOLAK,
                ]
            )
            ->first();

        return [
            'total' => (int) $hasil->total,
            'referensi' => (int) $hasil->referensi,
            'spesifik' => (int) $hasil->spesifik,
            'draft' => (int) $hasil->draft,
            'terverifikasi' => (int) $hasil->terverifikasi,
            'ditolak' => (int) $hasil->ditolak,
            'aktif' => (int) $hasil->aktif,
            'nonaktif' => (int) $hasil->nonaktif,
        ];
    }
}
