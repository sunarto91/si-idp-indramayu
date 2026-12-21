<?php

namespace Database\Seeders;

use App\Models\DetailStandarKompetensiJabatan;
use App\Models\KelompokJabatan;
use App\Models\Kompetensi;
use App\Models\LevelKompetensi;
use App\Models\StandarKompetensiJabatan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class StandarKompetensiJabatanSeeder extends Seeder
{
    use WithoutModelEvents;

    private const KODE_KELOMPOK = [
        'JPT',
        'ADMINISTRATOR',
        'PENGAWAS',
        'PELAKSANA',
        'JF_UTAMA',
        'JF_MADYA',
        'JF_MUDA',
        'JF_PERTAMA',
        'JF_PENYELIA',
        'JF_MAHIR',
        'JF_TERAMPIL',
    ];

    private const KODE_KOMPETENSI = [
        'M.01',
        'M.02',
        'M.03',
        'M.04',
        'M.05',
        'M.06',
        'M.07',
        'M.08',
        'SK.01',
    ];

    public function run(): void
    {
        $path = database_path(
            'data/skj/standar_kompetensi_jabatan.json'
        );

        if (! File::exists($path)) {
            throw new RuntimeException(
                'File standar kompetensi jabatan tidak ditemukan.'
            );
        }

        $data = json_decode(
            File::get($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->validasiData($data);

        $statistik = [
            'standar' => 0,
            'detail' => 0,
        ];

        DB::transaction(function () use ($data, &$statistik) {
            foreach ($data['standar_kompetensi_jabatan'] as $item) {
                $kelompok = KelompokJabatan::query()
                    ->where('kode', $item['kode_kelompok_jabatan'])
                    ->where('is_active', true)
                    ->first();

                if ($kelompok === null) {
                    throw new RuntimeException(
                        'Kelompok jabatan tidak tersedia atau tidak aktif: '
                        .$item['kode_kelompok_jabatan']
                    );
                }

                $skj = $this->simpanStandar(
                    $item,
                    $kelompok->id
                );

                $statistik['standar']++;

                foreach ($item['detail'] as $detail) {
                    $this->simpanDetail($skj, $detail);

                    $statistik['detail']++;
                }

                if ($skj->detailSkj()->count() !== 9) {
                    throw new RuntimeException(
                        'Jumlah detail SKJ tidak sesuai: '.$skj->kode
                    );
                }
            }
        });

        $this->command?->info(
            'Seeder standar kompetensi jabatan berhasil dijalankan.'
        );

        $this->command?->table(
            ['Data diproses', 'Jumlah'],
            [
                ['Standar kompetensi jabatan', $statistik['standar']],
                ['Detail standar kompetensi', $statistik['detail']],
            ]
        );
    }

    private function validasiData(array $data): void
    {
        $prefix = 'standar_kompetensi_jabatan.*.';

        Validator::make($data, [
            'metadata' => ['required', 'array'],
            'standar_kompetensi_jabatan' => [
                'required',
                'array',
                'min:'.count(self::KODE_KELOMPOK),
            ],
            $prefix.'kode' => [
                'required',
                'string',
                'max:100',
                'distinct',
            ],
            $prefix.'nama' => [
                'required',
                'string',
                'max:255',
            ],
            $prefix.'jenis_standar' => [
                'required',
                'in:referensi',
            ],
            $prefix.'kode_kelompok_jabatan' => [
                'required',
                'string',
                'in:'.implode(',', self::KODE_KELOMPOK),
            ],
            $prefix.'jenjang' => [
                'required',
                'string',
                'max:50',
            ],
            $prefix.'versi' => [
                'required',
                'integer',
                'min:1',
                'max:4294967295',
            ],
            $prefix.'sumber_regulasi' => [
                'required',
                'string',
                'max:255',
            ],
            $prefix.'referensi_lampiran' => [
                'required',
                'string',
                'max:255',
            ],
            $prefix.'tanggal_berlaku' => [
                'required',
                'date_format:Y-m-d',
            ],
            $prefix.'tanggal_berakhir' => [
                'present',
                'nullable',
                'date_format:Y-m-d',
            ],
            $prefix.'status_verifikasi' => [
                'required',
                'in:draft',
            ],
            $prefix.'is_active' => [
                'required',
                'boolean',
            ],
            $prefix.'keterangan' => [
                'required',
                'string',
            ],
            $prefix.'detail' => [
                'required',
                'array',
                'size:9',
            ],
            $prefix.'detail.*.kode_kompetensi' => [
                'required',
                'string',
            ],
            $prefix.'detail.*.level' => [
                'required',
                'integer',
                'between:1,5',
            ],
        ])->validate();

        $kodeAktual = array_unique(
            array_column(
                $data['standar_kompetensi_jabatan'],
                'kode_kelompok_jabatan'
            )
        );

        $kodeWajib = self::KODE_KELOMPOK;

        sort($kodeAktual);
        sort($kodeWajib);

        if ($kodeAktual !== $kodeWajib) {
            throw new RuntimeException(
                'Daftar kelompok jabatan pada JSON tidak sesuai.'
            );
        }
        // Memastikan kombinasi kelompok, jenjang, dan versi SKJ unik.
        $daftarVersi = [];

        foreach ($data['standar_kompetensi_jabatan'] as $item) {
            $kodeKelompok = $item['kode_kelompok_jabatan'];
            $jenjang = mb_strtolower(trim($item['jenjang']));
            $versi = (int) $item['versi'];

            if (isset($daftarVersi[$kodeKelompok][$jenjang][$versi])) {
                throw new RuntimeException(
                    'Duplikasi versi SKJ untuk kelompok '
                    .$kodeKelompok
                    .' jenjang '.$item['jenjang']
                    .' versi '.$versi.'.'
                );
            }

            $daftarVersi[$kodeKelompok][$jenjang][$versi] = true;
        }

        // Setiap kelompok dan jenjang wajib memiliki versi awal.
        foreach ($daftarVersi as $kodeKelompok => $daftarJenjang) {
            foreach ($daftarJenjang as $jenjang => $versions) {
                if (! isset($versions[1])) {
                    throw new RuntimeException(
                        'SKJ versi awal tidak tersedia untuk kelompok '
                        .$kodeKelompok
                        .' jenjang '.$jenjang.'.'
                    );
                }
            }
        }
        foreach ($data['standar_kompetensi_jabatan'] as $item) {
            if ($item['is_active'] !== false) {
                throw new RuntimeException(
                    'SKJ awal wajib berstatus nonaktif: '.$item['kode']
                );
            }

            if (
                $item['tanggal_berakhir'] !== null
                && $item['tanggal_berakhir'] < $item['tanggal_berlaku']
            ) {
                throw new RuntimeException(
                    'Periode berlaku SKJ tidak valid: '.$item['kode']
                );
            }

            if (
                $item['kode_kelompok_jabatan'] === 'JPT'
                && $item['jenjang'] !== 'JPT Pratama'
            ) {
                throw new RuntimeException(
                    'SKJ JPT referensi awal hanya untuk JPT Pratama.'
                );
            }

            $kodeAktual = array_column(
                $item['detail'],
                'kode_kompetensi'
            );

            $kodeWajib = self::KODE_KOMPETENSI;

            sort($kodeAktual);
            sort($kodeWajib);

            if ($kodeAktual !== $kodeWajib) {
                throw new RuntimeException(
                    'Detail kompetensi tidak lengkap: '.$item['kode']
                );
            }
        }
    }

    private function simpanStandar(
        array $item,
        int $kelompokId
    ): StandarKompetensiJabatan {
        $nilai = [
            'nama' => $item['nama'],
            'jenis_standar' => 'referensi',
            'kelompok_jabatan_id' => $kelompokId,
            'jabatan_id' => null,
            'jenjang' => $item['jenjang'],
            'versi' => (int) $item['versi'],
            'sumber_regulasi' => $item['sumber_regulasi'],
            'referensi_lampiran' => $item['referensi_lampiran'],
            'tanggal_berlaku' => $item['tanggal_berlaku'],
            'tanggal_berakhir' => $item['tanggal_berakhir'],
            'keterangan' => $item['keterangan'],
        ];

        $skj = StandarKompetensiJabatan::query()
            ->where('kode', $item['kode'])
            ->lockForUpdate()
            ->first();

        if ($skj === null) {
            $skj = new StandarKompetensiJabatan;

            $skj->fill(array_merge(
                ['kode' => $item['kode']],
                $nilai
            ));

            $skj->status_verifikasi = 'draft';
            $skj->diverifikasi_oleh = null;
            $skj->diverifikasi_pada = null;
            $skj->is_active = false;

            $skj->save();

            return $skj;
        }

        foreach ($nilai as $field => $expected) {
            $aktual = $skj->getAttribute($field);

            if (
                in_array($field, [
                    'tanggal_berlaku',
                    'tanggal_berakhir',
                ], true)
            ) {
                $aktual = $aktual?->format('Y-m-d');
            }

            if ($aktual !== $expected) {
                throw new RuntimeException(
                    'Konflik data SKJ '.$skj->kode
                    .' pada field '.$field
                    .'. Data lama tidak diubah.'
                );
            }
        }

        return $skj;
    }

    private function simpanDetail(
        StandarKompetensiJabatan $skj,
        array $item
    ): void {
        $kompetensi = Kompetensi::query()
            ->where('kode', $item['kode_kompetensi'])
            ->where('is_active', true)
            ->first();

        if ($kompetensi === null) {
            throw new RuntimeException(
                'Kompetensi tidak tersedia atau tidak aktif: '
                .$item['kode_kompetensi']
            );
        }

        $level = LevelKompetensi::query()
            ->where('kompetensi_id', $kompetensi->id)
            ->where('level', (int) $item['level'])
            ->where('is_active', true)
            ->first();

        if ($level === null) {
            throw new RuntimeException(
                'Level kompetensi tidak tersedia: '
                .$item['kode_kompetensi']
                .' level '.$item['level']
            );
        }

        $identitas = [
            'standar_kompetensi_jabatan_id' => $skj->id,
            'kompetensi_id' => $kompetensi->id,
        ];

        $detail = DetailStandarKompetensiJabatan::query()
            ->where($identitas)
            ->lockForUpdate()
            ->first();

        if ($detail === null) {
            if (
                $skj->is_active
                || $skj->status_verifikasi !== 'draft'
                || $skj->diverifikasi_oleh !== null
                || $skj->diverifikasi_pada !== null
            ) {
                throw new RuntimeException(
                    'Detail SKJ yang telah diverifikasi atau aktif '
                    .'tidak boleh ditambahkan melalui seeder: '
                    .$skj->kode
                );
            }

            DetailStandarKompetensiJabatan::create(
                array_merge($identitas, [
                    'level_kompetensi_id' => $level->id,
                ])
            );

            return;
        }

        if ((int) $detail->level_kompetensi_id !== (int) $level->id) {
            throw new RuntimeException(
                'Konflik level SKJ '.$skj->kode
                .' untuk kompetensi '.$kompetensi->kode
                .'. Data lama tidak diubah.'
            );
        }
    }
}
