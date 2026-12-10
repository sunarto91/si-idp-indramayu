<?php

namespace Tests\Feature;

use App\Models\Pns;
use App\Services\RiwayatJabatanService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RiwayatJabatanTransactionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat PNS beserta referensi kelompok jabatan,
     * jabatan, dan OPD untuk pengujian transaksi.
     */
    private function buatDataDasar(): array
    {
        $pegawai = Pns::create([
            'nip' => '199001012020011009',
            'nama' => 'PNS Pengujian Transaksi',
            'is_active' => true,
        ]);

        $kelompokId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PELAKSANA',
                'nama' => 'Jabatan Pelaksana',
                'is_active' => true,
            ]);

        $jabatanId = DB::table('jabatan')
            ->insertGetId([
                'kode' => 'TEST-TRANSAKSI-001',
                'nama' => 'Pelaksana Administrasi',
                'kelompok_jabatan_id' => $kelompokId,
                'is_active' => true,
            ]);

        $opdId = DB::table('opds')
            ->insertGetId([
                'kode_opd' => 'TEST-OPD-TRANSAKSI',
                'nama_opd' => 'OPD Pengujian Transaksi',
                'is_active' => true,
            ]);

        return [
            'pegawai' => $pegawai,
            'kelompok_id' => $kelompokId,
            'jabatan_id' => $jabatanId,
            'opd_id' => $opdId,
        ];
    }

    /**
     * Membuat data jabatan baru untuk perubahan jabatan.
     */
    private function buatJabatanBaru(int $kelompokId): int
    {
        return DB::table('jabatan')->insertGetId([
            'kode' => 'TEST-TRANSAKSI-002',
            'nama' => 'Kepala Subbagian Pengujian',
            'kelompok_jabatan_id' => $kelompokId,
            'is_active' => true,
        ]);
    }

    /**
     * Menyiapkan data perubahan jabatan.
     */
    private function dataPerubahanJabatan(array $dasar): array
    {
        return [
            'jabatan_id' => $this->buatJabatanBaru(
                $dasar['kelompok_id']
            ),
            'kelompok_jabatan_id' => $dasar['kelompok_id'],
            'level_asesmen_id' => null,
            'opd_id' => $dasar['opd_id'],
            'tmt_jabatan' => '2026-01-01',
            'jenis_perubahan' => 'promosi',
            'nomor_sk' => 'SK-001/2026',
            'tanggal_sk' => '2025-12-20',
            'keterangan' => 'Pengujian transaksi perubahan jabatan',
        ];
    }

    /**
     * Menyiapkan riwayat aktif dan jabatan tujuan
     * dengan referensi level asesmen yang valid.
     */
    private function buatDataValidasiReferensi(): array
    {
        $dasar = $this->buatDataDasar();

        $riwayatLamaId = DB::table('riwayat_jabatan_pns')
            ->insertGetId([
                'pns_id' => $dasar['pegawai']->id,
                'jabatan_id' => $dasar['jabatan_id'],
                'kelompok_jabatan_id' => $dasar['kelompok_id'],
                'opd_id' => $dasar['opd_id'],
                'tmt_jabatan' => '2024-01-01',
                'tanggal_selesai' => null,
                'is_current' => true,
            ]);

        $data = $this->dataPerubahanJabatan($dasar);

        $levelId = DB::table('level_asesmen')
            ->insertGetId([
                'level' => 1,
                'nama' => 'Level 1',
                'is_active' => true,
            ]);

        DB::table('pemetaan_level_asesmen')->insert([
            'kelompok_jabatan_id' => $dasar['kelompok_id'],
            'level_asesmen_id' => $levelId,
            'is_active' => true,
        ]);

        DB::table('jabatan')
            ->where('id', $data['jabatan_id'])
            ->update([
                'level_asesmen_id' => $levelId,
            ]);

        $data['level_asesmen_id'] = $levelId;

        return [
            'pegawai' => $dasar['pegawai'],
            'riwayat_lama_id' => $riwayatLamaId,
            'data' => $data,
        ];
    }

    /**
     * Memastikan referensi tidak valid ditolak
     * tanpa mengubah riwayat jabatan PNS.
     */
    private function assertTransaksiDitolak(
        array $fixture,
        string $pesan
    ): void {
        $riwayatSebelum = DB::table('riwayat_jabatan_pns')
            ->where('id', $fixture['riwayat_lama_id'])
            ->first();

        $this->assertNotNull($riwayatSebelum);

        $service = new RiwayatJabatanService;

        try {
            $service->ubahJabatan(
                $fixture['pegawai'],
                $fixture['data']
            );

            $this->fail('Transaksi seharusnya ditolak.');
        } catch (DomainException $exception) {
            $this->assertSame(
                $pesan,
                $exception->getMessage()
            );
        }

        $riwayatSesudah = DB::table('riwayat_jabatan_pns')
            ->where('id', $fixture['riwayat_lama_id'])
            ->first();

        $this->assertEquals(
            $riwayatSebelum,
            $riwayatSesudah
        );

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'id' => $fixture['riwayat_lama_id'],
            'tanggal_selesai' => null,
            'is_current' => true,
        ]);

        $this->assertDatabaseCount(
            'riwayat_jabatan_pns',
            1
        );

        $this->assertDatabaseMissing('riwayat_jabatan_pns', [
            'pns_id' => $fixture['pegawai']->id,
            'jabatan_id' => $fixture['data']['jabatan_id'],
        ]);
    }

    /**
     * Jabatan lama harus ditutup sehari sebelum TMT baru,
     * sedangkan jabatan baru harus menjadi jabatan aktif.
     */
    public function test_perubahan_jabatan_menutup_jabatan_lama_dan_membuat_jabatan_baru(): void
    {
        $dasar = $this->buatDataDasar();

        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $dasar['pegawai']->id,
            'jabatan_id' => $dasar['jabatan_id'],
            'kelompok_jabatan_id' => $dasar['kelompok_id'],
            'opd_id' => $dasar['opd_id'],
            'tmt_jabatan' => '2024-01-01',
            'tanggal_selesai' => null,
            'is_current' => true,
        ]);

        $data = $this->dataPerubahanJabatan($dasar);

        $service = new RiwayatJabatanService;

        $riwayatBaru = $service->ubahJabatan(
            $dasar['pegawai'],
            $data
        );

        // Jabatan lama ditutup satu hari sebelum TMT baru.
        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $dasar['pegawai']->id,
            'jabatan_id' => $dasar['jabatan_id'],
            'is_current' => false,
        ]);

        $this->assertSame(
            '2025-12-31',
            DB::table('riwayat_jabatan_pns')
                ->where('pns_id', $dasar['pegawai']->id)
                ->where('jabatan_id', $dasar['jabatan_id'])
                ->value('tanggal_selesai')
                ? substr(
                    DB::table('riwayat_jabatan_pns')
                        ->where('pns_id', $dasar['pegawai']->id)
                        ->where('jabatan_id', $dasar['jabatan_id'])
                        ->value('tanggal_selesai'),
                    0,
                    10
                )
                : null
        );

        // Jabatan baru tersimpan sebagai jabatan aktif.
        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'id' => $riwayatBaru->id,
            'pns_id' => $dasar['pegawai']->id,
            'jabatan_id' => $data['jabatan_id'],
            'tanggal_selesai' => null,
            'is_current' => true,
        ]);

        $this->assertSame(
            '2026-01-01',
            substr((string) $riwayatBaru->tmt_jabatan, 0, 10)
        );
        $this->assertDatabaseCount('riwayat_jabatan_pns', 2);

        $this->assertSame(true, (bool) $riwayatBaru->is_current);
    }

    /**
     * PNS yang belum memiliki jabatan aktif
     * dapat memperoleh jabatan pertama.
     */
    public function test_pns_tanpa_jabatan_aktif_dapat_memiliki_jabatan_pertama(): void
    {
        $dasar = $this->buatDataDasar();

        $data = $this->dataPerubahanJabatan($dasar);

        $service = new RiwayatJabatanService;

        $riwayatBaru = $service->ubahJabatan(
            $dasar['pegawai'],
            $data
        );

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'id' => $riwayatBaru->id,
            'pns_id' => $dasar['pegawai']->id,
            'jabatan_id' => $data['jabatan_id'],
            'is_current' => true,
        ]);

        $this->assertSame(
            '2026-01-01',
            substr((string) $riwayatBaru->tmt_jabatan, 0, 10)
        );

        $this->assertDatabaseCount('riwayat_jabatan_pns', 1);

        $this->assertSame(true, (bool) $riwayatBaru->is_current);
    }

    /**
     * Jika pembuatan jabatan baru gagal,
     * penutupan jabatan lama harus dibatalkan.
     */
    public function test_gagal_membuat_jabatan_baru_membatalkan_penutupan_jabatan_lama(): void
    {
        $dasar = $this->buatDataDasar();

        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $dasar['pegawai']->id,
            'jabatan_id' => $dasar['jabatan_id'],
            'kelompok_jabatan_id' => $dasar['kelompok_id'],
            'opd_id' => $dasar['opd_id'],
            'tmt_jabatan' => '2024-01-01',
            'tanggal_selesai' => null,
            'is_current' => true,
        ]);

        $data = $this->dataPerubahanJabatan($dasar);

        // Gunakan ID OPD yang tidak tersedia agar
        // penyimpanan riwayat baru gagal pada foreign key
        // setelah proses penutupan jabatan lama.
        $data['opd_id'] = 999999999;

        $service = new RiwayatJabatanService;

        try {
            $service->ubahJabatan(
                $dasar['pegawai'],
                $data
            );

            $this->fail('Seharusnya penyimpanan jabatan baru gagal.');
        } catch (QueryException $exception) {
            // Pastikan kegagalan berasal dari foreign key.
            $this->assertStringContainsString(
                'FOREIGN KEY constraint failed',
                $exception->getMessage()
            );
        }

        // Perubahan penutupan jabatan lama harus di-rollback.
        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $dasar['pegawai']->id,
            'jabatan_id' => $dasar['jabatan_id'],
            'tanggal_selesai' => null,
            'is_current' => true,
        ]);

        // Tidak boleh ada riwayat jabatan baru yang tersimpan.
        $this->assertDatabaseCount('riwayat_jabatan_pns', 1);
    }

    /**
     * AT-TR-01: Jabatan tujuan sudah tidak aktif.
     */
    public function test_inactive_jabatan_is_rejected(): void
    {
        $fixture = $this->buatDataValidasiReferensi();

        DB::table('jabatan')
            ->where('id', $fixture['data']['jabatan_id'])
            ->update([
                'is_active' => false,
            ]);

        $this->assertTransaksiDitolak(
            $fixture,
            'Jabatan yang dipilih sudah tidak tersedia atau tidak aktif.'
        );
    }

    /**
     * AT-TR-02: Kelompok jabatan tidak sesuai.
     */
    public function test_changed_kelompok_jabatan_is_rejected(): void
    {
        $fixture = $this->buatDataValidasiReferensi();

        $kelompokBaruId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PENGAWAS',
                'nama' => 'Jabatan Pengawas',
                'is_active' => true,
            ]);

        $fixture['data']['kelompok_jabatan_id'] =
            $kelompokBaruId;

        $this->assertTransaksiDitolak(
            $fixture,
            'Kelompok jabatan telah berubah. '
            .'Silakan pilih kembali jabatan yang sesuai.'
        );
    }

    /**
     * AT-TR-03: Level asesmen tidak sesuai.
     */
    public function test_changed_level_asesmen_is_rejected(): void
    {
        $fixture = $this->buatDataValidasiReferensi();

        $levelBaruId = DB::table('level_asesmen')
            ->insertGetId([
                'level' => 2,
                'nama' => 'Level 2',
                'is_active' => true,
            ]);

        $fixture['data']['level_asesmen_id'] =
            $levelBaruId;

        $this->assertTransaksiDitolak(
            $fixture,
            'Level asesmen jabatan telah berubah. '
            .'Silakan pilih kembali jabatan yang sesuai.'
        );
    }

    /**
     * AT-TR-04: Pemetaan level sudah tidak aktif.
     */
    public function test_inactive_mapping_is_rejected(): void
    {
        $fixture = $this->buatDataValidasiReferensi();

        DB::table('pemetaan_level_asesmen')
            ->where(
                'kelompok_jabatan_id',
                $fixture['data']['kelompok_jabatan_id']
            )
            ->where(
                'level_asesmen_id',
                $fixture['data']['level_asesmen_id']
            )
            ->update([
                'is_active' => false,
            ]);

        $this->assertTransaksiDitolak(
            $fixture,
            'Level asesmen atau pemetaan jabatan '
            .'sudah tidak aktif.'
        );
    }
}
