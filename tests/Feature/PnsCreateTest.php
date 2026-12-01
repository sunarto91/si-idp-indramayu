<?php

namespace Tests\Feature;

use App\Models\Pns;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PnsCreateTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): void
    {
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        $this->actingAs($user);
    }

    public function test_super_admin_can_create_pns(): void
    {
        $this->loginAsAdmin();

        $response = $this->post(route('pns.store'), [
            'nip' => '199001012020011001',
            'nama' => 'PNS Dummy Pengujian',
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'Aktif',
            'tmt_cpns' => '2020-01-01',
            'tmt_pns' => '2021-01-01',
        ]);

        $response->assertRedirect(route('pns.index'));

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pns', [
            'nip' => '199001012020011001',
            'nama' => 'PNS Dummy Pengujian',
            'is_active' => true,
        ]);

        // Penambahan identitas tidak otomatis
        // membuat riwayat jabatan atau pangkat.
        $this->assertDatabaseCount('riwayat_jabatan_pns', 0);
        $this->assertDatabaseCount('riwayat_pangkat_pns', 0);
    }

    public function test_invalid_nip_is_rejected(): void
    {
        $this->loginAsAdmin();

        $response = $this->post(route('pns.store'), [
            'nip' => '12345',
            'nama' => 'PNS NIP Tidak Valid',
        ]);

        $response->assertSessionHasErrors('nip');

        $this->assertDatabaseCount('pns', 0);
    }

    public function test_duplicate_nip_is_rejected(): void
    {
        $this->loginAsAdmin();

        Pns::create([
            'nip' => '199001012020011001',
            'nama' => 'PNS Pertama',
            'is_active' => true,
        ]);

        $response = $this->post(route('pns.store'), [
            'nip' => '199001012020011001',
            'nama' => 'PNS Kedua',
        ]);

        $response->assertSessionHasErrors('nip');

        $this->assertDatabaseCount('pns', 1);

        $this->assertDatabaseMissing('pns', [
            'nama' => 'PNS Kedua',
        ]);
    }
}
