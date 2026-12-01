<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PnsAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $kode): User
    {
        $role = Role::firstOrCreate(
            ['kode' => $kode],
            ['nama' => $kode]
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_guest_cannot_access_master_pns(): void
    {
        $this->get(route('pns.index'))
            ->assertRedirect(route('login'));
    }

    public function test_super_admin_can_access_master_pns(): void
    {
        $user = $this->userWithRole('super_admin');

        $this->actingAs($user)
            ->get(route('pns.index'))
            ->assertOk()
            ->assertSee('Master PNS');
    }

    public function test_operator_can_access_master_pns(): void
    {
        $user = $this->userWithRole('operator');

        $this->actingAs($user)
            ->get(route('pns.index'))
            ->assertOk()
            ->assertSee('Master PNS');
    }

    public function test_pns_cannot_access_master_pns(): void
    {
        $user = $this->userWithRole('pns');

        $this->actingAs($user)
            ->get(route('pns.index'))
            ->assertForbidden();
    }

    public function test_user_without_role_cannot_access_master_pns(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('pns.index'))
            ->assertForbidden();
    }
}
