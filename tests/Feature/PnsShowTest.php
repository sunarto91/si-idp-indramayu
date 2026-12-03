<?php

namespace Tests\Feature;

use App\Models\Pns;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PnsShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_pns_detail(): void
    {
        // 1. Buat akun Super Admin.
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        // 2. Buat PNS dummy.
        $pegawai = Pns::create([
            'nip' => '199001012020011006',
            'nama' => 'PNS Detail Pengujian',
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'Aktif',
            'tmt_cpns' => '2020-01-01',
            'tmt_pns' => '2021-01-01',
            'is_active' => true,
        ]);

        // 3. Akses halaman detail.
        $response = $this->actingAs($user)
            ->get(route('pns.show', $pegawai));

        // 4. Pastikan halaman berhasil ditampilkan.
        $response->assertOk();

        // 5. Pastikan identitas ditampilkan.
        $response->assertSee('Detail Profil PNS');
        $response->assertSee('199001012020011006');
        $response->assertSee('PNS Detail Pengujian');
        $response->assertSee('Laki-laki');
        $response->assertSee('01/01/2020');
        $response->assertSee('01/01/2021');

        // 6. Belum memiliki riwayat jabatan/pangkat.
        $response->assertSee('Belum ada riwayat jabatan.');
        $response->assertSee('Belum ada riwayat pangkat/golongan.');
    }

    /**
     * Detail PNS menampilkan jabatan aktif dan riwayat lama.
     */
    public function test_pns_detail_displays_current_and_previous_jobs(): void
    {
        // Akun Super Admin.
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        // Identitas PNS dummy.
        $pegawai = Pns::create([
            'nip' => '199001012020011007',
            'nama' => 'PNS Riwayat Jabatan Pengujian',
            'is_active' => true,
        ]);

        // Kelompok jabatan.
        $pelaksanaId = DB::table('kelompok_jabatan')->insertGetId([
            'kode' => 'PELAKSANA',
            'nama' => 'Jabatan Pelaksana',
        ]);

        $pengawasId = DB::table('kelompok_jabatan')->insertGetId([
            'kode' => 'PENGAWAS',
            'nama' => 'Jabatan Pengawas',
        ]);

        // Referensi jabatan.
        $jabatanLamaId = DB::table('jabatan')->insertGetId([
            'kode' => 'TEST-LAMA-007',
            'nama' => 'Pelaksana Administrasi Pengujian',
            'kelompok_jabatan_id' => $pelaksanaId,
        ]);

        $jabatanBaruId = DB::table('jabatan')->insertGetId([
            'kode' => 'TEST-BARU-007',
            'nama' => 'Kepala Subbagian Pengujian',
            'kelompok_jabatan_id' => $pengawasId,
        ]);

        // OPD lama dan baru.
        $opdLamaId = DB::table('opds')->insertGetId([
            'kode_opd' => 'TEST-OPD-007A',
            'nama_opd' => 'OPD Asal Pengujian',
        ]);

        $opdBaruId = DB::table('opds')->insertGetId([
            'kode_opd' => 'TEST-OPD-007B',
            'nama_opd' => 'OPD Tujuan Pengujian',
        ]);

        // Catatan riwayat jabatan lama.
        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanLamaId,
            'kelompok_jabatan_id' => $pelaksanaId,
            'opd_id' => $opdLamaId,
            'tmt_jabatan' => '2020-01-01',
            'tanggal_selesai' => '2024-12-31',
            'jenis_perubahan' => 'impor_awal',
            'status_verifikasi' => 'terverifikasi',
            'is_current' => false,
        ]);

        // Catatan jabatan yang sekarang aktif.
        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanBaruId,
            'kelompok_jabatan_id' => $pengawasId,
            'opd_id' => $opdBaruId,
            'tmt_jabatan' => '2025-01-01',
            'tanggal_selesai' => null,
            'jenis_perubahan' => 'promosi',
            'status_verifikasi' => 'belum_diverifikasi',
            'is_current' => true,
        ]);

        // Buka halaman detail PNS.
        $response = $this->actingAs($user)
            ->get(route('pns.show', $pegawai));

        $response->assertOk();

        // Jabatan dan OPD lama harus terlihat.
        $response->assertSee('Pelaksana Administrasi Pengujian');
        $response->assertSee('Jabatan Pelaksana');
        $response->assertSee('OPD Asal Pengujian');

        // Jabatan dan OPD aktif juga harus terlihat.
        $response->assertSee('Kepala Subbagian Pengujian');
        $response->assertSee('Jabatan Pengawas');
        $response->assertSee('OPD Tujuan Pengujian');

        // Informasi periode jabatan.
        $response->assertSee('01/01/2020');
        $response->assertSee('31/12/2024');
        $response->assertSee('01/01/2025');

        // Jenis perubahan.
        $response->assertSee('Impor Awal');
        $response->assertSee('Promosi');

        // Status verifikasi.
        $response->assertSee('Terverifikasi');
        $response->assertSee('Belum Diverifikasi');

        // Kedua catatan harus tetap tersimpan.
        $this->assertDatabaseCount('riwayat_jabatan_pns', 2);

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanLamaId,
            'is_current' => false,
        ]);

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanBaruId,
            'is_current' => true,
        ]);
    }

    /**
     * Detail PNS menampilkan pangkat aktif dan pangkat sebelumnya.
     */
    public function test_pns_detail_displays_current_and_previous_ranks(): void
    {
        // 1. Buat akun Super Admin.
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        // 2. Buat PNS dummy.
        $pegawai = Pns::create([
            'nip' => '199001012020011008',
            'nama' => 'PNS Riwayat Pangkat Pengujian',
            'is_active' => true,
        ]);

        // 3. Buat referensi pangkat lama.
        $pangkatLamaId = DB::table('pangkat_golongan')
            ->insertGetId([
                'kode_golongan' => 'III/a',
                'nama_pangkat' => 'Penata Muda',
                'urutan' => 9,
            ]);

        // 4. Buat referensi pangkat baru.
        $pangkatBaruId = DB::table('pangkat_golongan')
            ->insertGetId([
                'kode_golongan' => 'III/c',
                'nama_pangkat' => 'Penata',
                'urutan' => 11,
            ]);

        // 5. Simpan riwayat pangkat lama.
        DB::table('riwayat_pangkat_pns')->insert([
            'pns_id' => $pegawai->id,
            'pangkat_golongan_id' => $pangkatLamaId,
            'is_current' => false,
        ]);

        // 6. Simpan riwayat pangkat aktif.
        DB::table('riwayat_pangkat_pns')->insert([
            'pns_id' => $pegawai->id,
            'pangkat_golongan_id' => $pangkatBaruId,
            'is_current' => true,
        ]);

        // 7. Akses halaman detail PNS.
        $response = $this->actingAs($user)
            ->get(route('pns.show', $pegawai));

        $response->assertOk();

        // 8. Pangkat lama harus ditampilkan.
        $response->assertSee('III/a');
        $response->assertSee('Penata Muda');

        // 9. Pangkat aktif juga harus ditampilkan.
        $response->assertSee('III/c');
        $response->assertSee('Penata');

        // 10. Kedua riwayat tetap tersimpan.
        $this->assertDatabaseCount('riwayat_pangkat_pns', 2);

        $this->assertDatabaseHas('riwayat_pangkat_pns', [
            'pns_id' => $pegawai->id,
            'pangkat_golongan_id' => $pangkatLamaId,
            'is_current' => false,
        ]);

        $this->assertDatabaseHas('riwayat_pangkat_pns', [
            'pns_id' => $pegawai->id,
            'pangkat_golongan_id' => $pangkatBaruId,
            'is_current' => true,
        ]);
    }
}
