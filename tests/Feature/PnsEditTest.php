<?php

namespace Tests\Feature;

use App\Models\Pns;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class PnsEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_edit_pns_identity(): void
    {
        // Membuat role Super Admin.
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        // Membuat pengguna aktif.
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        // Membuat PNS dummy.
        $pegawai = Pns::create([
            'nip' => '199001012020011001',
            'nama' => 'Nama PNS Sebelum Edit',
            'is_active' => true,
        ]);

        // Memperbarui nama PNS.
        $response = $this->actingAs($user)
            ->put(route('pns.update', $pegawai), [
                'nip' => '199001012020011001',
                'nama' => 'Nama PNS Setelah Edit',
            ]);

        // Memastikan diarahkan kembali ke daftar PNS.
        $response->assertRedirect(route('pns.index'));

        // Memastikan perubahan tersimpan.
        $this->assertDatabaseHas('pns', [
            'id' => $pegawai->id,
            'nip' => '199001012020011001',
            'nama' => 'Nama PNS Setelah Edit',
        ]);

        // Memastikan nama lama tidak ada lagi.
        $this->assertDatabaseMissing('pns', [
            'id' => $pegawai->id,
            'nama' => 'Nama PNS Sebelum Edit',
        ]);
    }


/**
 * NIP milik PNS lain tidak boleh digunakan
 * ketika memperbarui identitas PNS.
 */
public function test_duplicate_nip_is_rejected_when_editing_pns(): void
{
    // Siapkan akun Super Admin.
    $role = Role::firstOrCreate(
        ['kode' => 'super_admin'],
        ['nama' => 'Super Admin']
    );

    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $user->roles()->attach($role->id);

    // PNS pertama.
    $pnsPertama = Pns::create([
        'nip' => '199001012020011001',
        'nama' => 'PNS Pertama',
        'is_active' => true,
    ]);

    // PNS kedua.
    $pnsKedua = Pns::create([
        'nip' => '199001012020011002',
        'nama' => 'PNS Kedua',
        'is_active' => true,
    ]);

    // PNS kedua mencoba menggunakan NIP PNS pertama.
    $response = $this->actingAs($user)
        ->put(route('pns.update', $pnsKedua), [
            'nip' => $pnsPertama->nip,
            'nama' => 'Nama PNS Diubah',
        ]);

    // Sistem wajib menolak NIP duplikat.
    $response->assertSessionHasErrors('nip');

    // Pastikan data PNS kedua tidak berubah.
    $this->assertDatabaseHas('pns', [
        'id' => $pnsKedua->id,
        'nip' => '199001012020011002',
        'nama' => 'PNS Kedua',
    ]);

    // Pastikan data PNS pertama tetap utuh.
    $this->assertDatabaseHas('pns', [
        'id' => $pnsPertama->id,
        'nip' => '199001012020011001',
        'nama' => 'PNS Pertama',
    ]);
}


/**
 * Edit identitas tidak boleh mengubah riwayat kepegawaian.
 */
public function test_edit_identity_preserves_job_and_rank_history(): void
{
    // 1. Membuat akun Super Admin.
    $role = Role::firstOrCreate(
        ['kode' => 'super_admin'],
        ['nama' => 'Super Admin']
    );

    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $user->roles()->attach($role->id);

    // 2. Membuat PNS dummy.
    $pegawai = Pns::create([
        'nip' => '199001012020011003',
        'nama' => 'Nama Sebelum Edit',
        'is_active' => true,
    ]);

    // 3. Membuat referensi kelompok jabatan.
    $kelompokId = DB::table('kelompok_jabatan')
        ->insertGetId([
            'kode' => 'PENGAWAS',
            'nama' => 'Jabatan Pengawas',
        ]);

    // 4. Membuat referensi jabatan.
    $jabatanId = DB::table('jabatan')
        ->insertGetId([
            'kode' => 'TEST-JBT-003',
            'nama' => 'Kepala Subbagian Pengujian',
            'kelompok_jabatan_id' => $kelompokId,
        ]);

    // 5. Membuat OPD dummy.
    $opdId = DB::table('opds')
        ->insertGetId([
            'kode_opd' => 'TEST-OPD-003',
            'nama_opd' => 'OPD Pengujian Riwayat',
        ]);

    // 6. Membuat pangkat/golongan.
    $pangkatId = DB::table('pangkat_golongan')
        ->insertGetId([
            'kode_golongan' => 'III/c',
            'nama_pangkat' => 'Penata',
            'urutan' => 11,
        ]);

    // 7. Menyimpan riwayat jabatan aktif.
    $riwayatJabatanId = DB::table('riwayat_jabatan_pns')
        ->insertGetId([
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatanId,
            'kelompok_jabatan_id' => $kelompokId,
            'opd_id' => $opdId,
            'is_current' => true,
        ]);

    // 8. Menyimpan riwayat pangkat aktif.
    $riwayatPangkatId = DB::table('riwayat_pangkat_pns')
        ->insertGetId([
            'pns_id' => $pegawai->id,
            'pangkat_golongan_id' => $pangkatId,
            'is_current' => true,
        ]);

    // 9. Mengubah identitas sambil mencoba mengirim
    // kolom riwayat yang tidak diizinkan.
    $response = $this->actingAs($user)
        ->put(route('pns.update', $pegawai), [
            'nip' => $pegawai->nip,
            'nama' => 'Nama Setelah Edit',
            'jabatan_id' => 9999,
            'pangkat_golongan_id' => 9999,
            'is_active' => false,
        ]);

    // 10. Pastikan edit identitas berhasil.
    $response->assertRedirect(route('pns.index'));

    $this->assertDatabaseHas('pns', [
        'id' => $pegawai->id,
        'nama' => 'Nama Setelah Edit',
        'is_active' => true,
    ]);

    // 11. Pastikan riwayat jabatan tetap utuh.
    $this->assertDatabaseHas('riwayat_jabatan_pns', [
        'id' => $riwayatJabatanId,
        'pns_id' => $pegawai->id,
        'jabatan_id' => $jabatanId,
        'kelompok_jabatan_id' => $kelompokId,
        'opd_id' => $opdId,
        'is_current' => true,
    ]);

    // 12. Pastikan riwayat pangkat tetap utuh.
    $this->assertDatabaseHas('riwayat_pangkat_pns', [
        'id' => $riwayatPangkatId,
        'pns_id' => $pegawai->id,
        'pangkat_golongan_id' => $pangkatId,
        'is_current' => true,
    ]);

    // 13. Pastikan tidak ada riwayat tambahan.
    $this->assertDatabaseCount('riwayat_jabatan_pns', 1);
    $this->assertDatabaseCount('riwayat_pangkat_pns', 1);
}

/**
 * Operator diperbolehkan memperbarui identitas PNS.
 */
public function test_operator_can_edit_pns_identity(): void
{
    // Membuat role Operator.
    $role = Role::firstOrCreate(
        ['kode' => 'operator'],
        ['nama' => 'Operator']
    );

    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $user->roles()->attach($role->id);

    // Membuat PNS dummy.
    $pegawai = Pns::create([
        'nip' => '199001012020011004',
        'nama' => 'PNS Sebelum Diedit Operator',
        'is_active' => true,
    ]);

    // Operator memperbarui nama PNS.
    $response = $this->actingAs($user)
        ->put(route('pns.update', $pegawai), [
            'nip' => $pegawai->nip,
            'nama' => 'PNS Setelah Diedit Operator',
        ]);

    // Pastikan proses berhasil.
    $response->assertRedirect(route('pns.index'));

    $this->assertDatabaseHas('pns', [
        'id' => $pegawai->id,
        'nama' => 'PNS Setelah Diedit Operator',
    ]);
}

/**
 * PNS biasa tidak boleh mengedit Master PNS.
 */
public function test_pns_role_cannot_edit_master_pns(): void
{
    // Membuat role PNS.
    $role = Role::firstOrCreate(
        ['kode' => 'pns'],
        ['nama' => 'PNS']
    );

    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $user->roles()->attach($role->id);

    // Membuat data PNS dummy.
    $pegawai = Pns::create([
        'nip' => '199001012020011005',
        'nama' => 'PNS Tidak Boleh Diedit',
        'is_active' => true,
    ]);

    // PNS mencoba membuka halaman Edit.
    $this->actingAs($user)
        ->get(route('pns.edit', $pegawai))
        ->assertForbidden();

    // PNS mencoba mengirim perubahan melalui PUT.
    $this->put(route('pns.update', $pegawai), [
        'nip' => $pegawai->nip,
        'nama' => 'Perubahan Tidak Sah',
    ])->assertForbidden();

    // Pastikan data asli tidak berubah.
    $this->assertDatabaseHas('pns', [
        'id' => $pegawai->id,
        'nama' => 'PNS Tidak Boleh Diedit',
    ]);

    $this->assertDatabaseMissing('pns', [
        'id' => $pegawai->id,
        'nama' => 'Perubahan Tidak Sah',
    ]);
}


}
