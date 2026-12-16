<?php

namespace Database\Seeders;

use App\Models\IndikatorPerilaku;
use App\Models\Kompetensi;
use App\Models\LevelKompetensi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class KamusKompetensiSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $path = database_path('data/skj/kamus_kompetensi.json');

        if (! File::exists($path)) {
            throw new RuntimeException(
                'File kamus kompetensi tidak ditemukan.'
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
            'kompetensi' => 0,
            'level_kompetensi' => 0,
            'indikator_perilaku' => 0,
        ];

        DB::transaction(function () use ($data, &$statistik) {
            foreach ($data['kompetensi'] as $item) {
                $kompetensi = $this->simpanReferensi(
                    Kompetensi::class,
                    [
                        'kode' => $item['kode'],
                    ],
                    [
                        'nama' => $item['nama'],
                        'jenis' => $item['jenis'],
                        'definisi' => $item['definisi'],
                        'sumber_regulasi' => $item['sumber_regulasi'],
                    ]
                );

                $statistik['kompetensi']++;

                foreach ($item['level_kompetensi'] as $itemLevel) {
                    $level = $this->simpanReferensi(
                        LevelKompetensi::class,
                        [
                            'kompetensi_id' => $kompetensi->id,
                            'level' => $itemLevel['level'],
                        ],
                        [
                            'deskripsi' => $itemLevel['deskripsi'],
                        ]
                    );

                    $statistik['level_kompetensi']++;

                    foreach ($itemLevel['indikator_perilaku'] as $itemIndikator) {
                        $this->simpanReferensi(
                            IndikatorPerilaku::class,
                            [
                                'level_kompetensi_id' => $level->id,
                                'kode' => $itemIndikator['kode'],
                            ],
                            [
                                'deskripsi' => $itemIndikator['deskripsi'],
                                'urutan' => $itemIndikator['urutan'],
                            ]
                        );

                        $statistik['indikator_perilaku']++;
                    }
                }
            }
        });

        $this->command?->info(
            'Seeder kamus kompetensi berhasil dijalankan.'
        );

        $this->command?->table(
            ['Data diproses', 'Jumlah'],
            [
                ['Kompetensi', $statistik['kompetensi']],
                ['Level kompetensi', $statistik['level_kompetensi']],
                ['Indikator perilaku', $statistik['indikator_perilaku']],
            ]
        );
    }

    private function validasiData(array $data): void
    {
        Validator::make($data, [
            'metadata' => ['required', 'array'],
            'metadata.sumber' => [
                'required',
                'in:PermenPANRB Nomor 38 Tahun 2017',
            ],
            'kompetensi' => ['required', 'array', 'size:9'],
            'kompetensi.*.kode' => [
                'required',
                'string',
                'max:30',
                'distinct',
            ],
            'kompetensi.*.nama' => [
                'required',
                'string',
                'max:150',
            ],
            'kompetensi.*.jenis' => [
                'required',
                'string',
                'max:30',
            ],
            'kompetensi.*.definisi' => ['required', 'string'],
            'kompetensi.*.sumber_regulasi' => [
                'required',
                'string',
                'max:255',
            ],
            'kompetensi.*.level_kompetensi' => [
                'required',
                'array',
                'size:5',
            ],
            'kompetensi.*.level_kompetensi.*.level' => [
                'required',
                'integer',
                'between:1,5',
            ],
            'kompetensi.*.level_kompetensi.*.deskripsi' => [
                'required',
                'string',
            ],
            'kompetensi.*.level_kompetensi.*.indikator_perilaku' => [
                'required',
                'array',
                'size:3',
            ],
            'kompetensi.*.level_kompetensi.*.indikator_perilaku.*.kode' => [
                'required',
                'string',
                'max:30',
            ],
            'kompetensi.*.level_kompetensi.*.indikator_perilaku.*.deskripsi' => [
                'required',
                'string',
            ],
            'kompetensi.*.level_kompetensi.*.indikator_perilaku.*.urutan' => [
                'required',
                'integer',
                'between:1,3',
            ],
        ])->validate();

        $kodeWajib = [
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

        $kodeAktual = array_column(
            $data['kompetensi'],
            'kode'
        );

        sort($kodeWajib);
        sort($kodeAktual);

        if ($kodeAktual !== $kodeWajib) {
            throw new RuntimeException(
                'Daftar kode kompetensi tidak sesuai.'
            );
        }

        foreach ($data['kompetensi'] as $item) {
            $levelAktual = array_map(
                'intval',
                array_column($item['level_kompetensi'], 'level')
            );

            sort($levelAktual);

            if ($levelAktual !== [1, 2, 3, 4, 5]) {
                throw new RuntimeException(
                    "Level kompetensi {$item['kode']} tidak lengkap."
                );
            }

            foreach ($item['level_kompetensi'] as $itemLevel) {
                $urutan = [];

                foreach ($itemLevel['indikator_perilaku'] as $indikator) {
                    $nomor = (int) $indikator['urutan'];

                    $kodeExpected = $itemLevel['level'].'.'.$nomor;

                    if ($indikator['kode'] !== $kodeExpected) {
                        throw new RuntimeException(
                            "Kode indikator {$item['kode']} tidak sesuai."
                        );
                    }

                    $urutan[] = $nomor;
                }

                sort($urutan);

                if ($urutan !== [1, 2, 3]) {
                    throw new RuntimeException(
                        "Urutan indikator {$item['kode']} tidak lengkap."
                    );
                }
            }
        }
    }

    private function simpanReferensi(
        string $modelClass,
        array $identitas,
        array $nilai
    ): Model {
        $record = $modelClass::query()
            ->where($identitas)
            ->lockForUpdate()
            ->first();

        if ($record === null) {
            return $modelClass::create(
                array_merge(
                    $identitas,
                    $nilai,
                    ['is_active' => true]
                )
            );
        }

        foreach ($nilai as $field => $expected) {
            if ($record->getAttribute($field) !== $expected) {
                throw new RuntimeException(
                    'Konflik data referensi pada '
                    .$record->getTable()
                    .' ID '.$record->getKey()
                    .' field '.$field
                    .'. Data lama tidak diubah.'
                );
            }
        }

        return $record;
    }
}
