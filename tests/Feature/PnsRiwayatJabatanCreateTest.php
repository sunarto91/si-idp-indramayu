<?php

namespace Tests\Feature;

use App\Models\Pns;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PnsRiwayatJabatanCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_job_change_form_with_active_options(): void
    {
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        $pegawai = Pns::create([
            'nip' => '199001012020011099',
            'nama' => 'PNS Form Pengujian',
            'is_active' => true,
        ]);

        $kelompokId = DB::table('kelompok_jabatan')->insertGetId([
            'kode' => 'TEST-FORM-KELOMPOK',
            'nama' => 'Kelompok Form Pengujian',
            'is_active' => true,
        ]);

        $levelId = DB::table('level_asesmen')->insertGetId([
            'level' => 2,
            'nama' => 'Level Form Pengujian',
            'is_active' => true,
        ]);

        DB::table('pemetaan_level_asesmen')->insert([
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => true,
        ]);

        DB::table('jabatan')->insert([
            'kode' => 'TEST-FORM-JABATAN',
            'nama' => 'Jabatan Form Pengujian',
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => true,
        ]);

        DB::table('opds')->insert([
            'kode_opd' => 'TEST-FORM-OPD',
            'nama_opd' => 'OPD Form Pengujian',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('pns.riwayat-jabatan.create', $pegawai));

        $response->assertOk();
        $response->assertSee('Tambah Perubahan Jabatan');
        $response->assertSee('PNS Form Pengujian');
        $response->assertSee('Kelompok Form Pengujian');
        $response->assertSee('Jabatan Form Pengujian');
        $response->assertSee('Level Form Pengujian');
        $response->assertSee('OPD Form Pengujian');
    }

    public function test_super_admin_can_store_job_change_and_close_previous_job(): void
    {
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        $pegawai = Pns::create([
            'nip' => '199001012020011098',
            'nama' => 'PNS Simpan Perubahan Pengujian',
            'is_active' => true,
        ]);

        $kelompokId = DB::table('kelompok_jabatan')->insertGetId([
            'kode' => 'TEST-STORE-KELOMPOK',
            'nama' => 'Kelompok Simpan Pengujian',
            'is_active' => true,
        ]);

        $levelId = DB::table('level_asesmen')->insertGetId([
            'level' => 2,
            'nama' => 'Level Simpan Pengujian',
            'is_active' => true,
        ]);

        DB::table('pemetaan_level_asesmen')->insert([
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => true,
        ]);

        $jabatanLamaId = DB::table('jabatan')->insertGetId([
            'kode' => 'TEST-STORE-LAMA',
            'nama' => 'Jabatan Lama Pengujian',
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => true,
        ]);

        $jabatanBaruId = DB::table('jabatan')->insertGetId([
            'kode' => 'TEST-STORE-BARU',
            'nama' => 'Jabatan Baru Pengujian',
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => true,
        ]);

        $opdId = DB::table('opds')->insertGetId([
            'kode_opd' => 'TEST-STORE-OPD',
            'nama_opd' => 'OPD Simpan Pengujian',
            'is_active' => true,
        ]);

        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanLamaId,
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2024-01-01',
            'tanggal_selesai' => null,
            'jenis_perubahan' => 'pengangkatan',
            'sumber_data' => 'input_manual',
            'status_verifikasi' => 'terverifikasi',
            'is_current' => true,
        ]);

        $response = $this->actingAs($user)
            ->post(route('pns.riwayat-jabatan.store', $pegawai), [
                'jabatan_id' => $jabatanBaruId,
                'kelompok_jabatan_id' => $kelompokId,
                'level_asesmen_id' => $levelId,
                'opd_id' => $opdId,
                'tmt_jabatan' => '2026-01-01',
                'nomor_sk' => 'SK-TEST-001',
                'tanggal_sk' => '2025-12-20',
                'jenis_perubahan' => 'promosi',
                'keterangan' => 'Pengujian penyimpanan perubahan jabatan',
            ]);

        $response->assertRedirect(route('pns.show', $pegawai));
        $response->assertSessionHas(
            'success',
            'Perubahan jabatan berhasil ditambahkan.'
        );

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanLamaId,
            'is_current' => false,
        ]);

        $tanggalSelesaiJabatanLama = DB::table('riwayat_jabatan_pns')
            ->where('pns_id', $pegawai->id)
            ->where('jabatan_id', $jabatanLamaId)
            ->value('tanggal_selesai');

        $this->assertSame(
            '2025-12-31',
            substr((string) $tanggalSelesaiJabatanLama, 0, 10)
        );

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanBaruId,
            'tanggal_selesai' => null,
            'is_current' => true,
        ]);

        $tmtJabatanBaru = DB::table('riwayat_jabatan_pns')
            ->where('pns_id', $pegawai->id)
            ->where('jabatan_id', $jabatanBaruId)
            ->value('tmt_jabatan');

        $this->assertSame(
            '2026-01-01',
            substr((string) $tmtJabatanBaru, 0, 10)
        );

        $this->assertDatabaseCount('riwayat_jabatan_pns', 2);
    }

    public function test_user_without_allowed_role_cannot_store_job_change(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $pegawai = Pns::create([
            'nip' => '199001012020011097',
            'nama' => 'PNS Uji Otorisasi',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->post(route('pns.riwayat-jabatan.store', $pegawai), []);

        $response->assertForbidden();

        $this->assertDatabaseCount('riwayat_jabatan_pns', 0);
    }
}
