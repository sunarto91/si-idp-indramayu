<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SkjVersioningConstraintTest extends TestCase
{
    use RefreshDatabase;

    private const TABLE = 'standar_kompetensi_jabatan';

    private const ERROR_UNIQUE_REFERENSI =
        "UNIQUE constraint failed: index 'uk_skj_referensi_versi'";

    private const ERROR_UNIQUE_SPESIFIK =
        'UNIQUE constraint failed: '
        .'standar_kompetensi_jabatan.jabatan_id, '
        .'standar_kompetensi_jabatan.versi';

    private const ERROR_VALIDASI =
        'Struktur atau versi SKJ tidak valid';

    private int $kelompokPertamaId;

    private int $kelompokKeduaId;

    private int $jabatanPertamaId;

    private int $jabatanKeduaId;

    private int $urutanKode = 0;

    /**
     * Menyiapkan fixture sebelum setiap pengujian.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->buatDataReferensi();
    }

    /**
     * Membuat kelompok jabatan dan jabatan
     * pada database pengujian.
     */
    private function buatDataReferensi(): void
    {
        $this->kelompokPertamaId =
            DB::table('kelompok_jabatan')->insertGetId([
                'kode' => 'TEST-KELOMPOK-001',
                'nama' => 'Kelompok Pengujian Pertama',
                'is_active' => true,
            ]);

        $this->kelompokKeduaId =
            DB::table('kelompok_jabatan')->insertGetId([
                'kode' => 'TEST-KELOMPOK-002',
                'nama' => 'Kelompok Pengujian Kedua',
                'is_active' => true,
            ]);

        $levelId = DB::table('level_asesmen')
            ->insertGetId([
                'level' => 1,
                'nama' => 'Level 1',
                'is_active' => true,
            ]);

        foreach ([
            $this->kelompokPertamaId,
            $this->kelompokKeduaId,
        ] as $kelompokId) {
            DB::table('pemetaan_level_asesmen')->insert([
                'kelompok_jabatan_id' => $kelompokId,
                'level_asesmen_id' => $levelId,
                'is_active' => true,
            ]);
        }

        // Dua jabatan berbeda pada kelompok yang sama.
        $this->jabatanPertamaId =
            DB::table('jabatan')->insertGetId([
                'kode' => 'TEST-JABATAN-001',
                'nama' => 'Jabatan Pengujian Pertama',
                'kelompok_jabatan_id' => $this->kelompokPertamaId,
                'level_asesmen_id' => $levelId,
                'is_active' => true,
            ]);

        $this->jabatanKeduaId =
            DB::table('jabatan')->insertGetId([
                'kode' => 'TEST-JABATAN-002',
                'nama' => 'Jabatan Pengujian Kedua',
                'kelompok_jabatan_id' => $this->kelompokPertamaId,
                'level_asesmen_id' => $levelId,
                'is_active' => true,
            ]);
    }

    /**
     * Membuat payload SKJ referensi yang valid.
     */
    private function dataReferensi(
        array $perubahan = []
    ): array {
        return array_replace([
            'kode' => 'TEST-SKJ-'.(++$this->urutanKode),
            'nama' => 'SKJ Referensi Pengujian',
            'jenis_standar' => 'referensi',
            'kelompok_jabatan_id' => $this->kelompokPertamaId,
            'jabatan_id' => null,
            'jenjang' => 'Jenjang Uji',
            'versi' => 1,
            'sumber_regulasi' => 'Regulasi Pengujian',
            'referensi_lampiran' => 'Lampiran Pengujian',
            'status_verifikasi' => 'draft',
            'is_active' => false,
        ], $perubahan);
    }

    /**
     * Membuat payload SKJ spesifik yang valid.
     */
    private function dataSpesifik(
        array $perubahan = []
    ): array {
        return $this->dataReferensi(array_replace([
            'nama' => 'SKJ Spesifik Pengujian',
            'jenis_standar' => 'spesifik',
            'jabatan_id' => $this->jabatanPertamaId,
        ], $perubahan));
    }

    /**
     * Menyimpan data SKJ secara langsung ke database.
     */
    private function simpanSkj(array $data): int
    {
        return DB::table(self::TABLE)->insertGetId($data);
    }

    /**
     * Memastikan operasi ditolak oleh constraint
     * database yang sesuai dengan skenario pengujian.
     */
    private function assertOperasiDitolak(
        callable $operasi,
        string $pesan
    ): void {
        try {
            $operasi();
        } catch (QueryException $exception) {
            $this->assertSame(
                '23000',
                $exception->errorInfo[0] ?? null
            );

            $this->assertStringContainsString(
                $pesan,
                $exception->errorInfo[2] ?? ''
            );

            return;
        }

        $this->fail(
            'Operasi seharusnya ditolak oleh constraint SKJ.'
        );
    }

    /**
     * R1: SKJ referensi versi pertama diterima.
     */
    public function test_referensi_versi_satu_diterima(): void
    {
        $data = $this->dataReferensi();

        $id = $this->simpanSkj($data);

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $id,
            'jenis_standar' => 'referensi',
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * R2: Versi berbeda pada kelompok dan jenjang
     * yang sama diterima.
     */
    public function test_referensi_versi_berbeda_diterima(): void
    {
        $versiSatu = $this->dataReferensi();

        $versiDua = $this->dataReferensi([
            'versi' => 2,
        ]);

        $this->simpanSkj($versiSatu);
        $this->simpanSkj($versiDua);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $versiSatu['kode'],
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $versiDua['kode'],
            'versi' => 2,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * R3: Duplikasi versi referensi ditolak
     * meskipun kode SKJ berbeda.
     */
    public function test_duplikasi_versi_referensi_ditolak(): void
    {
        $dataAwal = $this->dataReferensi();

        $duplikat = $this->dataReferensi();

        $this->simpanSkj($dataAwal);

        $this->assertNotSame(
            $dataAwal['kode'],
            $duplikat['kode']
        );

        $this->assertOperasiDitolak(
            fn () => $this->simpanSkj($duplikat),
            self::ERROR_UNIQUE_REFERENSI
        );

        $this->assertDatabaseMissing(self::TABLE, [
            'kode' => $duplikat['kode'],
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * R4: Versi sama pada kelompok berbeda diterima.
     */
    public function test_referensi_kelompok_berbeda_diterima(): void
    {
        $pertama = $this->dataReferensi();

        $kedua = $this->dataReferensi([
            'kelompok_jabatan_id' => $this->kelompokKeduaId,
        ]);

        $this->simpanSkj($pertama);
        $this->simpanSkj($kedua);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $pertama['kode'],
            'kelompok_jabatan_id' => $this->kelompokPertamaId,
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $kedua['kode'],
            'kelompok_jabatan_id' => $this->kelompokKeduaId,
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * R5: Versi sama pada jenjang berbeda diterima.
     */
    public function test_referensi_jenjang_berbeda_diterima(): void
    {
        $pertama = $this->dataReferensi([
            'jenjang' => 'Jenjang Uji Pertama',
        ]);

        $kedua = $this->dataReferensi([
            'jenjang' => 'Jenjang Uji Kedua',
        ]);

        $this->simpanSkj($pertama);
        $this->simpanSkj($kedua);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $pertama['kode'],
            'jenjang' => 'Jenjang Uji Pertama',
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $kedua['kode'],
            'jenjang' => 'Jenjang Uji Kedua',
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * R6: Perbedaan kapitalisasi jenjang tidak
     * dapat digunakan untuk melewati constraint.
     */
    public function test_duplikasi_jenjang_beda_kapitalisasi_ditolak(): void
    {
        $this->simpanSkj($this->dataReferensi([
            'jenjang' => 'Jenjang Uji',
        ]));

        $duplikat = $this->dataReferensi([
            'jenjang' => 'JENJANG UJI',
        ]);

        $this->assertOperasiDitolak(
            fn () => $this->simpanSkj($duplikat),
            self::ERROR_UNIQUE_REFERENSI
        );

        $this->assertDatabaseMissing(self::TABLE, [
            'kode' => $duplikat['kode'],
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * R7: Tambahan spasi awal dan akhir jenjang
     * tidak dapat digunakan untuk melewati constraint.
     */
    public function test_duplikasi_jenjang_dengan_spasi_ditolak(): void
    {
        $this->simpanSkj($this->dataReferensi([
            'jenjang' => 'Jenjang Uji',
        ]));

        $duplikat = $this->dataReferensi([
            'jenjang' => '  Jenjang Uji  ',
        ]);

        $this->assertOperasiDitolak(
            fn () => $this->simpanSkj($duplikat),
            self::ERROR_UNIQUE_REFERENSI
        );

        $this->assertDatabaseMissing(self::TABLE, [
            'kode' => $duplikat['kode'],
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * S1: SKJ spesifik versi pertama diterima.
     */
    public function test_spesifik_versi_satu_diterima(): void
    {
        $data = $this->dataSpesifik();

        $id = $this->simpanSkj($data);

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $id,
            'jenis_standar' => 'spesifik',
            'jabatan_id' => $this->jabatanPertamaId,
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * S2: Versi berbeda pada jabatan yang sama
     * dapat disimpan bersama.
     */
    public function test_spesifik_versi_berbeda_diterima(): void
    {
        $versiSatu = $this->dataSpesifik();

        $versiDua = $this->dataSpesifik([
            'versi' => 2,
        ]);

        $this->simpanSkj($versiSatu);
        $this->simpanSkj($versiDua);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $versiSatu['kode'],
            'jabatan_id' => $this->jabatanPertamaId,
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $versiDua['kode'],
            'jabatan_id' => $this->jabatanPertamaId,
            'versi' => 2,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * S3: Duplikasi versi SKJ spesifik
     * pada jabatan yang sama ditolak.
     */
    public function test_duplikasi_versi_spesifik_ditolak(): void
    {
        $dataAwal = $this->dataSpesifik();

        $duplikat = $this->dataSpesifik();

        $this->simpanSkj($dataAwal);

        $this->assertNotSame(
            $dataAwal['kode'],
            $duplikat['kode']
        );

        $this->assertOperasiDitolak(
            fn () => $this->simpanSkj($duplikat),
            self::ERROR_UNIQUE_SPESIFIK
        );

        $this->assertDatabaseMissing(self::TABLE, [
            'kode' => $duplikat['kode'],
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * S4: Versi yang sama pada dua jabatan berbeda
     * dalam kelompok yang sama tetap diterima.
     */
    public function test_spesifik_jabatan_berbeda_diterima(): void
    {
        $pertama = $this->dataSpesifik([
            'jabatan_id' => $this->jabatanPertamaId,
        ]);

        $kedua = $this->dataSpesifik([
            'jabatan_id' => $this->jabatanKeduaId,
        ]);

        $this->simpanSkj($pertama);
        $this->simpanSkj($kedua);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $pertama['kode'],
            'kelompok_jabatan_id' => $this->kelompokPertamaId,
            'jabatan_id' => $this->jabatanPertamaId,
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $kedua['kode'],
            'kelompok_jabatan_id' => $this->kelompokPertamaId,
            'jabatan_id' => $this->jabatanKeduaId,
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * S5: SKJ referensi dan spesifik dapat disimpan
     * bersama pada kelompok, jenjang, dan versi sama.
     */
    public function test_referensi_dan_spesifik_tidak_saling_bentrok(): void
    {
        $referensi = $this->dataReferensi();

        $spesifik = $this->dataSpesifik();

        $this->simpanSkj($referensi);
        $this->simpanSkj($spesifik);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $referensi['kode'],
            'jenis_standar' => 'referensi',
            'kelompok_jabatan_id' => $this->kelompokPertamaId,
            'jabatan_id' => null,
            'jenjang' => 'Jenjang Uji',
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'kode' => $spesifik['kode'],
            'jenis_standar' => 'spesifik',
            'kelompok_jabatan_id' => $this->kelompokPertamaId,
            'jabatan_id' => $this->jabatanPertamaId,
            'jenjang' => 'Jenjang Uji',
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * Memastikan INSERT ditolak oleh trigger validasi
     * dan tidak meninggalkan record pada tabel SKJ.
     */
    private function assertInsertSkjDitolak(
        array $data
    ): void {
        $this->assertOperasiDitolak(
            fn () => $this->simpanSkj($data),
            self::ERROR_VALIDASI
        );

        $this->assertDatabaseMissing(self::TABLE, [
            'kode' => $data['kode'],
        ]);

        $this->assertDatabaseCount(self::TABLE, 0);
    }

    /**
     * I1: Jenis standar di luar referensi dan
     * spesifik harus ditolak.
     */
    public function test_insert_jenis_standar_tidak_valid_ditolak(): void
    {
        $data = $this->dataReferensi([
            'jenis_standar' => 'tidak_valid',
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I2: SKJ referensi wajib memiliki
     * kelompok jabatan.
     */
    public function test_insert_referensi_tanpa_kelompok_ditolak(): void
    {
        $data = $this->dataReferensi([
            'kelompok_jabatan_id' => null,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I3: SKJ referensi wajib memiliki jenjang.
     */
    public function test_insert_referensi_tanpa_jenjang_ditolak(): void
    {
        $data = $this->dataReferensi([
            'jenjang' => null,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I4: Jenjang berisi spasi saja tidak valid.
     */
    public function test_insert_referensi_jenjang_kosong_ditolak(): void
    {
        $data = $this->dataReferensi([
            'jenjang' => '   ',
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I5: SKJ referensi tidak boleh memiliki
     * jabatan spesifik.
     */
    public function test_insert_referensi_memiliki_jabatan_ditolak(): void
    {
        $data = $this->dataReferensi([
            'jabatan_id' => $this->jabatanPertamaId,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I6: SKJ spesifik wajib memiliki jabatan.
     */
    public function test_insert_spesifik_tanpa_jabatan_ditolak(): void
    {
        $data = $this->dataSpesifik([
            'jabatan_id' => null,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I7: Versi SKJ tidak boleh bernilai nol.
     */
    public function test_insert_versi_nol_ditolak(): void
    {
        $data = $this->dataReferensi([
            'versi' => 0,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I8: Versi SKJ tidak boleh bernilai negatif.
     */
    public function test_insert_versi_negatif_ditolak(): void
    {
        $data = $this->dataReferensi([
            'versi' => -1,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I9: Versi SKJ tidak boleh melebihi
     * batas unsigned integer MySQL.
     */
    public function test_insert_versi_melebihi_batas_ditolak(): void
    {
        $data = $this->dataReferensi([
            'versi' => 4294967296,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * I10: Versi SKJ wajib berupa integer.
     */
    public function test_insert_versi_bukan_integer_ditolak(): void
    {
        $data = $this->dataReferensi([
            'versi' => 1.5,
        ]);

        $this->assertInsertSkjDitolak($data);
    }

    /**
     * U1: Update data SKJ yang valid diterima.
     */
    public function test_update_data_skj_valid_diterima(): void
    {
        $id = $this->simpanSkj(
            $this->dataReferensi()
        );

        $jumlah = DB::table(self::TABLE)
            ->where('id', $id)
            ->update([
                'keterangan' => 'Keterangan hasil pembaruan.',
            ]);

        $this->assertSame(1, $jumlah);

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $id,
            'jenis_standar' => 'referensi',
            'versi' => 1,
            'keterangan' => 'Keterangan hasil pembaruan.',
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * U2: Update SKJ referensi menjadi duplikasi
     * versi yang sudah tersedia ditolak.
     */
    public function test_update_duplikasi_versi_referensi_ditolak(): void
    {
        $versiSatuId = $this->simpanSkj(
            $this->dataReferensi([
                'versi' => 1,
            ])
        );

        $versiDuaId = $this->simpanSkj(
            $this->dataReferensi([
                'versi' => 2,
            ])
        );

        $this->assertOperasiDitolak(
            fn () => DB::table(self::TABLE)
                ->where('id', $versiDuaId)
                ->update([
                    'versi' => 1,
                ]),
            self::ERROR_UNIQUE_REFERENSI
        );

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $versiSatuId,
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $versiDuaId,
            'versi' => 2,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * U3: Update SKJ spesifik menjadi duplikasi
     * versi pada jabatan yang sama ditolak.
     */
    public function test_update_duplikasi_versi_spesifik_ditolak(): void
    {
        $versiSatuId = $this->simpanSkj(
            $this->dataSpesifik([
                'versi' => 1,
            ])
        );

        $versiDuaId = $this->simpanSkj(
            $this->dataSpesifik([
                'versi' => 2,
            ])
        );

        $this->assertOperasiDitolak(
            fn () => DB::table(self::TABLE)
                ->where('id', $versiDuaId)
                ->update([
                    'versi' => 1,
                ]),
            self::ERROR_UNIQUE_SPESIFIK
        );

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $versiSatuId,
            'jabatan_id' => $this->jabatanPertamaId,
            'versi' => 1,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $versiDuaId,
            'jabatan_id' => $this->jabatanPertamaId,
            'versi' => 2,
        ]);

        $this->assertDatabaseCount(self::TABLE, 2);
    }

    /**
     * U4: Update struktur SKJ referensi menjadi
     * memiliki jabatan spesifik ditolak.
     */
    public function test_update_struktur_skj_tidak_valid_ditolak(): void
    {
        $id = $this->simpanSkj(
            $this->dataReferensi()
        );

        $this->assertOperasiDitolak(
            fn () => DB::table(self::TABLE)
                ->where('id', $id)
                ->update([
                    'jabatan_id' => $this->jabatanPertamaId,
                ]),
            self::ERROR_VALIDASI
        );

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $id,
            'jenis_standar' => 'referensi',
            'kelompok_jabatan_id' => $this->kelompokPertamaId,
            'jabatan_id' => null,
            'jenjang' => 'Jenjang Uji',
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * U5: Update versi SKJ menjadi nol ditolak.
     */
    public function test_update_versi_nol_ditolak(): void
    {
        $id = $this->simpanSkj(
            $this->dataReferensi()
        );

        $this->assertOperasiDitolak(
            fn () => DB::table(self::TABLE)
                ->where('id', $id)
                ->update([
                    'versi' => 0,
                ]),
            self::ERROR_VALIDASI
        );

        $this->assertDatabaseHas(self::TABLE, [
            'id' => $id,
            'versi' => 1,
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    /**
     * U6: Seluruh data awal tetap utuh ketika
     * pembaruan beberapa field ditolak.
     */
    public function test_data_awal_tetap_utuh_setelah_update_ditolak(): void
    {
        $dataAwal = $this->dataReferensi([
            'nama' => 'SKJ Referensi Awal',
            'keterangan' => 'Keterangan awal',
        ]);

        $id = $this->simpanSkj($dataAwal);

        $this->assertOperasiDitolak(
            fn () => DB::table(self::TABLE)
                ->where('id', $id)
                ->update([
                    'nama' => 'Nama SKJ Diubah',
                    'jenis_standar' => 'spesifik',
                    'jabatan_id' => null,
                    'versi' => 2,
                    'keterangan' => 'Keterangan diubah',
                ]),
            self::ERROR_VALIDASI
        );

        // Seluruh nilai awal harus tetap tersedia.
        $this->assertDatabaseHas(self::TABLE, [
            'id' => $id,
            ...$dataAwal,
        ]);

        // Nilai baru tidak boleh tersimpan.
        $this->assertDatabaseMissing(self::TABLE, [
            'id' => $id,
            'nama' => 'Nama SKJ Diubah',
        ]);

        $this->assertDatabaseCount(self::TABLE, 1);
    }
}
