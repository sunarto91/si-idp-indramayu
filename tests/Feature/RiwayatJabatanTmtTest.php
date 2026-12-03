<?php

namespace Tests\Feature;

use App\Models\Pns;
use App\Services\RiwayatJabatanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RiwayatJabatanTmtTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menyiapkan PNS dengan jabatan aktif
     * yang dimulai pada 1 Januari 2024.
     */
    private function buatPnsDenganJabatanAktif(): Pns
    {
        // 1. Buat PNS dummy.
        $pegawai = Pns::create([
            'nip' => '199001012020011009',
            'nama' => 'PNS Pengujian TMT',
            'is_active' => true,
        ]);

        // 2. Buat kelompok jabatan.
        $kelompokId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PELAKSANA',
                'nama' => 'Jabatan Pelaksana',
                'is_active' => true,
            ]);

        // 3. Buat referensi jabatan.
        $jabatanId = DB::table('jabatan')
            ->insertGetId([
                'kode' => 'TEST-TMT-001',
                'nama' => 'Pelaksana Administrasi',
                'kelompok_jabatan_id' => $kelompokId,
                'is_active' => true,
            ]);

        // 4. Buat OPD dummy.
        $opdId = DB::table('opds')
            ->insertGetId([
                'kode_opd' => 'TEST-OPD-TMT',
                'nama_opd' => 'OPD Pengujian TMT',
                'is_active' => true,
            ]);

        // 5. Buat riwayat jabatan aktif.
        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanId,
            'kelompok_jabatan_id' => $kelompokId,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2024-01-01',
            'is_current' => true,
        ]);

        return $pegawai;
    }

    /**
     * S1: TMT lebih awal harus ditolak.
     */
    public function test_tmt_lebih_awal_ditolak(): void
    {
        $pegawai = $this->buatPnsDenganJabatanAktif();

        $service = new RiwayatJabatanService();

        $this->expectException(\DomainException::class);

        $service->validasiTmtJabatan(
            $pegawai,
            '2023-01-01'
        );
    }

    /**
     * S2: TMT yang sama harus ditolak.
     */
    public function test_tmt_sama_ditolak(): void
    {
        $pegawai = $this->buatPnsDenganJabatanAktif();

        $service = new RiwayatJabatanService();

        $this->expectException(\DomainException::class);

        $service->validasiTmtJabatan(
            $pegawai,
            '2024-01-01'
        );
    }

    /**
     * S3: TMT yang lebih baru harus diterima.
     */
    public function test_tmt_lebih_baru_diterima(): void
    {
        $pegawai = $this->buatPnsDenganJabatanAktif();

        $service = new RiwayatJabatanService();

        // Tidak boleh menghasilkan exception.
        $service->validasiTmtJabatan(
            $pegawai,
            '2026-01-01'
        );

        // Jabatan lama tetap tercatat dan aktif,
        // karena method ini hanya melakukan validasi.
        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pegawai->id,
            'tmt_jabatan' => '2024-01-01',
            'is_current' => true,
        ]);

        $this->assertDatabaseCount(
            'riwayat_jabatan_pns',
            1
        );
    }


/**
 * Sistem harus menolak PNS yang memiliki
 * lebih dari satu jabatan aktif.
 */
public function test_dua_jabatan_aktif_ditolak(): void
{
    // 1. Buat PNS dengan satu jabatan aktif.
    $pegawai = $this->buatPnsDenganJabatanAktif();

    // 2. Ambil referensi dari riwayat pertama.
    $riwayatAwal = DB::table('riwayat_jabatan_pns')
        ->where('pns_id', $pegawai->id)
        ->first();

    // 3. Tambahkan jabatan aktif kedua.
    DB::table('riwayat_jabatan_pns')->insert([
        'pns_id' => $pegawai->id,
        'jabatan_id' => $riwayatAwal->jabatan_id,
        'kelompok_jabatan_id' =>
            $riwayatAwal->kelompok_jabatan_id,
        'opd_id' => $riwayatAwal->opd_id,
        'tmt_jabatan' => '2025-01-01',
        'is_current' => true,
    ]);

    // 4. Pastikan data awal memiliki dua jabatan aktif.
    $this->assertEquals(
        2,
        DB::table('riwayat_jabatan_pns')
            ->where('pns_id', $pegawai->id)
            ->where('is_current', true)
            ->count()
    );

    // 5. Validasi TMT harus menolak data tersebut.
    $service = new RiwayatJabatanService();

    $this->expectException(\DomainException::class);

    $this->expectExceptionMessage(
        'PNS memiliki lebih dari satu jabatan aktif.'
    );

    $service->validasiTmtJabatan(
        $pegawai,
        '2026-01-01'
    );
}

/**
 * Riwayat nonaktif dengan tanggal selesai kosong
 * harus ditandai sebagai data historis belum lengkap.
 *
 * Tidak boleh otomatis dianggap masih aktif.
 */
public function test_riwayat_lama_tanpa_tanggal_selesai_dideteksi(): void
{
    // PNS memiliki jabatan aktif mulai 2024.
    $pegawai = $this->buatPnsDenganJabatanAktif();

    $riwayatAktif = DB::table('riwayat_jabatan_pns')
        ->where('pns_id', $pegawai->id)
        ->where('is_current', true)
        ->first();

    // Tambahkan riwayat lama yang belum lengkap.
    DB::table('riwayat_jabatan_pns')->insert([
        'pns_id' => $pegawai->id,
        'jabatan_id' => $riwayatAktif->jabatan_id,
        'kelompok_jabatan_id' =>
            $riwayatAktif->kelompok_jabatan_id,
        'opd_id' => $riwayatAktif->opd_id,
        'tmt_jabatan' => '2020-01-01',
        'tanggal_selesai' => null,
        'is_current' => false,
    ]);

    // Pastikan hanya satu jabatan yang aktif.
    $this->assertEquals(
        1,
        DB::table('riwayat_jabatan_pns')
            ->where('pns_id', $pegawai->id)
            ->where('is_current', true)
            ->count()
    );

    // Periksa data historis yang belum lengkap.
    $riwayatBelumLengkap = DB::table('riwayat_jabatan_pns')
        ->where('pns_id', $pegawai->id)
        ->where('is_current', false)
        ->whereNull('tanggal_selesai')
        ->exists();

    $this->assertTrue($riwayatBelumLengkap);

    // Data historis harus tetap tersimpan.
    $this->assertDatabaseCount(
        'riwayat_jabatan_pns',
        2
    );
}


/**
 * Service harus menolak perubahan jabatan apabila
 * riwayat historis belum memiliki tanggal selesai.
 */
public function test_perubahan_jabatan_ditolak_jika_riwayat_belum_lengkap(): void
{
    // Buat PNS dengan jabatan aktif tahun 2024.
    $pegawai = $this->buatPnsDenganJabatanAktif();

    $riwayatAktif = DB::table('riwayat_jabatan_pns')
        ->where('pns_id', $pegawai->id)
        ->where('is_current', true)
        ->first();

    // Tambahkan riwayat lama yang tanggal
    // selesainya belum diketahui.
    DB::table('riwayat_jabatan_pns')->insert([
        'pns_id' => $pegawai->id,
        'jabatan_id' => $riwayatAktif->jabatan_id,
        'kelompok_jabatan_id' =>
            $riwayatAktif->kelompok_jabatan_id,
        'opd_id' => $riwayatAktif->opd_id,
        'tmt_jabatan' => '2020-01-01',
        'tanggal_selesai' => null,
        'is_current' => false,
    ]);

    $service = new RiwayatJabatanService();

    // Service harus memberikan alasan yang jelas.
    $this->expectException(\DomainException::class);

    $this->expectExceptionMessage(
        'Terdapat riwayat jabatan yang belum lengkap.'
    );

    $service->validasiTmtJabatan(
        $pegawai,
        '2026-01-01'
    );
}

}
