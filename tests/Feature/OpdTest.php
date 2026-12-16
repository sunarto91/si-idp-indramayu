<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OpdTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Autentikasi sebagai Super Admin aktif.
     */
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

    /**
     * Menyiapkan 15 data OPD simulasi.
     */
    private function buatDataOpd(): void
    {
        // 12 Kecamatan aktif.
        for ($i = 1; $i <= 12; $i++) {
            Opd::create([
                'kode_opd' => sprintf('TEST-KEC-%03d', $i),
                'nama_opd' => 'Kecamatan Test '.$i,
                'singkatan' => 'KEC-'.$i,
                'is_active' => true,
            ]);
        }

        // 1 Kecamatan nonaktif.
        Opd::create([
            'kode_opd' => 'TEST-KEC-013',
            'nama_opd' => 'Kecamatan Test Nonaktif',
            'singkatan' => 'KEC-13',
            'is_active' => false,
        ]);

        // 1 Dinas aktif.
        Opd::create([
            'kode_opd' => 'TEST-DIN-001',
            'nama_opd' => 'Dinas Test Aktif',
            'singkatan' => 'DTA',
            'is_active' => true,
        ]);

        // 1 Dinas nonaktif.
        Opd::create([
            'kode_opd' => 'TEST-DIN-002',
            'nama_opd' => 'Dinas Test Nonaktif',
            'singkatan' => 'DTN',
            'is_active' => false,
        ]);
    }

    /**
     * Memastikan statistik global tetap konsisten.
     */
    private function assertStatistikGlobal(
        TestResponse $response
    ): void {
        $response->assertOk()
            ->assertViewIs('opds.index')
            ->assertViewHas('totalOpd', 15)
            ->assertViewHas('opdAktif', 13)
            ->assertViewHas('opdNonaktif', 2);
    }

    /**
     * AT-01: Statistik global pada halaman awal.
     */
    public function test_global_statistics_on_opd_index(): void
    {
        $this->loginAsAdmin();
        $this->buatDataOpd();

        $response = $this->get(route('opds.index'));

        $this->assertStatistikGlobal($response);

        $response->assertViewHas(
            'opds',
            fn (LengthAwarePaginator $opds) => $opds->total() === 15
                && $opds->count() === 10
                && $opds->perPage() === 10
                && $opds->lastPage() === 2
        );
    }

    /**
     * AT-02: Filter status tidak mengubah statistik global.
     */
    public function test_status_filter_preserves_global_statistics(): void
    {
        $this->loginAsAdmin();
        $this->buatDataOpd();

        foreach (['1', '0'] as $status) {
            $response = $this->get(route('opds.index', [
                'status' => $status,
            ]));

            $this->assertStatistikGlobal($response);

            $response->assertViewHas('status', $status);

            $response->assertViewHas(
                'opds',
                fn (LengthAwarePaginator $opds) => $opds->total() === ($status === '1' ? 13 : 2)
                    && $opds->getCollection()->every(
                        fn (Opd $opd) => $opd->is_active === ($status === '1')
                    )
            );
        }
    }

    /**
     * AT-03: Kombinasi pencarian dan filter status.
     */
    public function test_search_and_filter_preserve_global_statistics(): void
    {
        $this->loginAsAdmin();
        $this->buatDataOpd();

        $response = $this->get(route('opds.index', [
            'search' => 'Kecamatan',
            'status' => '1',
        ]));

        $this->assertStatistikGlobal($response);

        $response->assertViewHas('search', 'Kecamatan')
            ->assertViewHas('status', '1')
            ->assertViewHas(
                'opds',
                fn (LengthAwarePaginator $opds) => $opds->total() === 12
                    && $opds->count() === 10
                    && $opds->getCollection()->every(
                        fn (Opd $opd) => $opd->is_active
                            && str_contains(
                                $opd->nama_opd,
                                'Kecamatan'
                            )
                    )
            );
    }

    /**
     * AT-04: Pagination mempertahankan pencarian dan filter.
     */
    public function test_pagination_preserves_search_and_status(): void
    {
        $this->loginAsAdmin();
        $this->buatDataOpd();

        $response = $this->get(route('opds.index', [
            'search' => 'Kecamatan',
            'status' => '1',
            'page' => 2,
        ]));

        $this->assertStatistikGlobal($response);

        $response->assertViewHas('search', 'Kecamatan')
            ->assertViewHas('status', '1');

        $opds = $response->viewData('opds');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $opds
        );

        $this->assertSame(12, $opds->total());
        $this->assertSame(2, $opds->currentPage());
        $this->assertSame(2, $opds->lastPage());
        $this->assertSame(2, $opds->count());
        $this->assertSame(11, $opds->firstItem());
        $this->assertSame(12, $opds->lastItem());

        $this->assertTrue(
            $opds->getCollection()->every(
                fn (Opd $opd) => $opd->is_active
                    && str_contains($opd->nama_opd, 'Kecamatan')
            )
        );

        $previousUrl = $opds->previousPageUrl();

        $this->assertNotNull($previousUrl);

        parse_str(
            parse_url($previousUrl, PHP_URL_QUERY) ?? '',
            $parameters
        );

        $this->assertSame(
            'Kecamatan',
            $parameters['search'] ?? null
        );

        $this->assertSame('1', $parameters['status'] ?? null);
        $this->assertSame('1', $parameters['page'] ?? null);
        $this->assertNull($opds->nextPageUrl());
    }

    /**
     * AT-05: Pencarian tanpa hasil.
     */
    public function test_empty_search_preserves_global_statistics(): void
    {
        $this->loginAsAdmin();
        $this->buatDataOpd();

        $response = $this->get(route('opds.index', [
            'search' => 'ZZZTEST999',
        ]));

        $this->assertStatistikGlobal($response);

        $response->assertViewHas(
            'opds',
            fn (LengthAwarePaginator $opds) => $opds->total() === 0
                && $opds->count() === 0
                && ! $opds->hasPages()
        );
    }
}
