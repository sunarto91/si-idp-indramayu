<?php

namespace Tests\Feature;

use App\Models\Pns;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PnsListTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_pns_displays_active_job_and_rank(): void
    {
        // 1. Buat akun Super Admin untuk pengujian.
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        // 2. Buat kelompok jabatan.
        $kelompokId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PENGAWAS',
                'nama' => 'Jabatan Pengawas',
            ]);

        // 3. Buat jabatan.
        $jabatanId = DB::table('jabatan')
            ->insertGetId([
                'kode' => 'TEST-JBT-001',
                'nama' => 'Kepala Subbagian Pengujian',
                'kelompok_jabatan_id' => $kelompokId,
            ]);

        // 4. Buat OPD dummy.
        $opdId = DB::table('opds')
            ->insertGetId([
                'kode_opd' => 'TEST-OPD-001',
                'nama_opd' => 'OPD Pengujian SI-IDP',
            ]);

        // 5. Buat referensi pangkat/golongan.
        $pangkatId = DB::table('pangkat_golongan')
            ->insertGetId([
                'kode_golongan' => 'III/c',
                'nama_pangkat' => 'Penata',
                'urutan' => 11,
            ]);

        // 6. Buat identitas PNS dummy.
        $pnsId = DB::table('pns')
            ->insertGetId([
                'nip' => '199001012020011001',
                'nama' => 'PNS Dummy Pengujian',
                'is_active' => true,
            ]);

        // 7. Catat jabatan aktif.
        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pnsId,
            'jabatan_id' => $jabatanId,
            'kelompok_jabatan_id' => $kelompokId,
            'opd_id' => $opdId,
            'is_current' => true,
        ]);

        // 8. Catat pangkat aktif.
        DB::table('riwayat_pangkat_pns')->insert([
            'pns_id' => $pnsId,
            'pangkat_golongan_id' => $pangkatId,
            'is_current' => true,
        ]);

        // 9. Akses halaman Master PNS.
        $response = $this->actingAs($user)
            ->get(route('pns.index'));

        // 10. Pastikan seluruh data tampil.
        $response->assertOk();

        $response->assertSee('PNS Dummy Pengujian');
        $response->assertSee('199001012020011001');
        $response->assertSee('Kepala Subbagian Pengujian');
        $response->assertSee('Jabatan Pengawas');
        $response->assertSee('OPD Pengujian SI-IDP');
        $response->assertSee('III/c');
    }

    public function test_master_pns_only_displays_current_job_and_rank(): void
    {
        $role = Role::firstOrCreate(
            ['kode' => 'super_admin'],
            ['nama' => 'Super Admin']
        );

        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $user->roles()->attach($role->id);

        $pnsId = DB::table('pns')->insertGetId([
            'nip' => '199001012020011002',
            'nama' => 'PNS Riwayat Pengujian',
            'is_active' => true,
        ]);

        // Dua kelompok jabatan.
        $pelaksanaId = DB::table('kelompok_jabatan')->insertGetId([
            'kode' => 'PELAKSANA',
            'nama' => 'Jabatan Pelaksana',
        ]);

        $pengawasId = DB::table('kelompok_jabatan')->insertGetId([
            'kode' => 'PENGAWAS',
            'nama' => 'Jabatan Pengawas',
        ]);

        // Jabatan lama dan baru.
        $jabatanLamaId = DB::table('jabatan')->insertGetId([
            'kode' => 'TEST-JBT-LAMA',
            'nama' => 'Pelaksana Lama Pengujian',
            'kelompok_jabatan_id' => $pelaksanaId,
        ]);

        $jabatanBaruId = DB::table('jabatan')->insertGetId([
            'kode' => 'TEST-JBT-BARU',
            'nama' => 'Pengawas Baru Pengujian',
            'kelompok_jabatan_id' => $pengawasId,
        ]);

        // OPD lama dan baru.
        $opdLamaId = DB::table('opds')->insertGetId([
            'kode_opd' => 'TEST-OPD-LAMA',
            'nama_opd' => 'OPD Lama Pengujian',
        ]);

        $opdBaruId = DB::table('opds')->insertGetId([
            'kode_opd' => 'TEST-OPD-BARU',
            'nama_opd' => 'OPD Baru Pengujian',
        ]);

        // Simpan riwayat jabatan lama.
        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pnsId,
            'jabatan_id' => $jabatanLamaId,
            'kelompok_jabatan_id' => $pelaksanaId,
            'opd_id' => $opdLamaId,
            'is_current' => false,
        ]);

        // Simpan riwayat jabatan aktif.
        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pnsId,
            'jabatan_id' => $jabatanBaruId,
            'kelompok_jabatan_id' => $pengawasId,
            'opd_id' => $opdBaruId,
            'is_current' => true,
        ]);

        // Pangkat lama dan baru.
        $pangkatLamaId = DB::table('pangkat_golongan')->insertGetId([
            'kode_golongan' => 'III/a',
            'nama_pangkat' => 'Penata Muda',
            'urutan' => 9,
        ]);

        $pangkatBaruId = DB::table('pangkat_golongan')->insertGetId([
            'kode_golongan' => 'III/c',
            'nama_pangkat' => 'Penata',
            'urutan' => 11,
        ]);

        DB::table('riwayat_pangkat_pns')->insert([
            'pns_id' => $pnsId,
            'pangkat_golongan_id' => $pangkatLamaId,
            'is_current' => false,
        ]);

        DB::table('riwayat_pangkat_pns')->insert([
            'pns_id' => $pnsId,
            'pangkat_golongan_id' => $pangkatBaruId,
            'is_current' => true,
        ]);

        // Buka daftar PNS sebagai Super Admin.
        $response = $this->actingAs($user)
            ->get(route('pns.index'));

        $response->assertOk();

        // Data aktif harus terlihat.
        $response->assertSee('PNS Riwayat Pengujian');
        $response->assertSee('Pengawas Baru Pengujian');
        $response->assertSee('Jabatan Pengawas');
        $response->assertSee('OPD Baru Pengujian');
        $response->assertSee('III/c');

        // Data lama tidak boleh muncul pada daftar.
        $response->assertDontSee('Pelaksana Lama Pengujian');
        $response->assertDontSee('OPD Lama Pengujian');
        $response->assertDontSee('III/a');

        // Riwayat lama tetap tersimpan di database.
        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pnsId,
            'jabatan_id' => $jabatanLamaId,
            'is_current' => false,
        ]);

        $this->assertDatabaseHas('riwayat_pangkat_pns', [
            'pns_id' => $pnsId,
            'pangkat_golongan_id' => $pangkatLamaId,
            'is_current' => false,
        ]);
    }

    /**
     * Menyiapkan autentikasi untuk pengujian pagination.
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
     * Menyiapkan 15 data PNS simulasi.
     */
    private function buatDataPnsPagination(): void
    {
        // 12 PNS Alpha: 11 aktif dan 1 nonaktif.
        for ($i = 1; $i <= 12; $i++) {
            Pns::create([
                'nip' => '199001012020011'.sprintf('%03d', $i),
                'nama' => sprintf('PNS Simulasi Alpha %02d', $i),
                'is_active' => $i !== 12,
            ]);
        }

        // 3 PNS Beta: 2 aktif dan 1 nonaktif.
        for ($i = 1; $i <= 3; $i++) {
            Pns::create([
                'nip' => '199001012020012'.sprintf('%03d', $i),
                'nama' => sprintf('PNS Simulasi Beta %02d', $i),
                'is_active' => $i !== 3,
            ]);
        }
    }

    /**
     * AT-PNS-01: Pagination lebih dari 10 data.
     */
    public function test_master_pns_paginates_multiple_pages(): void
    {
        $this->loginAsAdmin();
        $this->buatDataPnsPagination();

        // Periksa halaman pertama.
        $response = $this->get(route('pns.index'));

        $response->assertOk()
            ->assertViewIs('pns.index')
            ->assertViewHas('totalPns', 15)
            ->assertViewHas('pnsAktif', 13);

        $pns = $response->viewData('pns');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $pns
        );

        $this->assertSame(15, $pns->total());
        $this->assertSame(10, $pns->perPage());
        $this->assertSame(10, $pns->count());
        $this->assertSame(1, $pns->currentPage());
        $this->assertSame(2, $pns->lastPage());
        $this->assertSame(1, $pns->firstItem());
        $this->assertSame(10, $pns->lastItem());
        $this->assertNull($pns->previousPageUrl());
        $this->assertNotNull($pns->nextPageUrl());

        // Periksa halaman kedua.
        $response = $this->get(route('pns.index', [
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertViewHas('totalPns', 15)
            ->assertViewHas('pnsAktif', 13);

        $pns = $response->viewData('pns');

        $this->assertSame(15, $pns->total());
        $this->assertSame(2, $pns->currentPage());
        $this->assertSame(5, $pns->count());
        $this->assertSame(11, $pns->firstItem());
        $this->assertSame(15, $pns->lastItem());
        $this->assertNotNull($pns->previousPageUrl());
        $this->assertNull($pns->nextPageUrl());

        $this->assertSame([
            'PNS Simulasi Alpha 11',
            'PNS Simulasi Alpha 12',
            'PNS Simulasi Beta 01',
            'PNS Simulasi Beta 02',
            'PNS Simulasi Beta 03',
        ], $pns->getCollection()->pluck('nama')->all());

        $response->assertSee('PNS Simulasi Alpha 11')
            ->assertSee('PNS Simulasi Beta 03')
            ->assertDontSee('PNS Simulasi Alpha 01');
    }

    /**
     * AT-PNS-02: Pagination mempertahankan pencarian.
     */
    public function test_master_pns_pagination_preserves_search(): void
    {
        $this->loginAsAdmin();
        $this->buatDataPnsPagination();

        $response = $this->get(route('pns.index', [
            'search' => 'Alpha',
            'page' => 2,
        ]));

        $response->assertOk()
            ->assertViewIs('pns.index')
            ->assertViewHas('search', 'Alpha')
            ->assertViewHas('totalPns', 15)
            ->assertViewHas('pnsAktif', 13);

        $pns = $response->viewData('pns');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $pns
        );

        $this->assertSame(12, $pns->total());
        $this->assertSame(2, $pns->currentPage());
        $this->assertSame(2, $pns->lastPage());
        $this->assertSame(2, $pns->count());
        $this->assertSame(11, $pns->firstItem());
        $this->assertSame(12, $pns->lastItem());

        $this->assertSame([
            'PNS Simulasi Alpha 11',
            'PNS Simulasi Alpha 12',
        ], $pns->getCollection()->pluck('nama')->all());

        $previousUrl = $pns->previousPageUrl();

        $this->assertNotNull($previousUrl);

        parse_str(
            parse_url($previousUrl, PHP_URL_QUERY) ?? '',
            $parameters
        );

        $this->assertSame(
            'Alpha',
            $parameters['search'] ?? null
        );

        $this->assertSame(
            '1',
            $parameters['page'] ?? null
        );

        $this->assertNull($pns->nextPageUrl());

        $response->assertSee('PNS Simulasi Alpha 11')
            ->assertSee('PNS Simulasi Alpha 12')
            ->assertDontSee('PNS Simulasi Beta 01');
    }
}
