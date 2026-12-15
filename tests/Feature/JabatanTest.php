<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pns;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class JabatanTest extends TestCase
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
     * Membuat data referensi Master Jabatan
     * pada database pengujian.
     */
    private function buatDataReferensi(): array
    {
        // 1. Membuat kelompok jabatan.
        $pelaksanaId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PELAKSANA',
                'nama' => 'Jabatan Pelaksana',
                'is_active' => true,
            ]);

        $jptId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'JPT',
                'nama' => 'Jabatan Pimpinan Tinggi',
                'is_active' => true,
            ]);

        $mahirId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'JF_MAHIR',
                'nama' => 'JF Mahir',
                'is_active' => true,
            ]);

        // 2. Membuat level asesmen.
        $levelIds = [];

        foreach ([1, 2, 4, 5] as $level) {
            $levelIds[$level] = DB::table('level_asesmen')
                ->insertGetId([
                    'level' => $level,
                    'nama' => 'Level '.$level,
                    'is_active' => true,
                ]);
        }

        // 3. Menyiapkan kombinasi pemetaan.
        $pemetaan = [
            [$pelaksanaId, $levelIds[1]],
            [$jptId, $levelIds[4]],
            [$jptId, $levelIds[5]],
            [$mahirId, $levelIds[1]],
            [$mahirId, $levelIds[2]],
        ];

        // 4. Menyimpan pemetaan level asesmen.
        foreach ($pemetaan as [$kelompokId, $levelId]) {
            DB::table('pemetaan_level_asesmen')->insert([
                'kelompok_jabatan_id' => $kelompokId,
                'level_asesmen_id' => $levelId,
                'is_active' => true,
            ]);
        }

        // 5. Mengembalikan ID referensi pengujian.
        return [
            'pelaksana' => $pelaksanaId,
            'jpt' => $jptId,
            'mahir' => $mahirId,
            'level_1' => $levelIds[1],
            'level_2' => $levelIds[2],
            'level_4' => $levelIds[4],
            'level_5' => $levelIds[5],
        ];
    }

    /**
     * Menyiapkan payload jabatan yang valid.
     */
    private function dataJabatanValid(
        array $referensi,
        array $perubahan = []
    ): array {
        return array_replace([
            'kode' => 'TEST-JAB-001',
            'nama' => 'Pengadministrasi Perkantoran',
            'kelompok_jabatan_id' => $referensi['pelaksana'],
            'level_asesmen_id' => $referensi['level_1'],
        ], $perubahan);
    }

    /**
     * S1: Penyimpanan jabatan Pelaksana
     * dengan Level Asesmen 1.
     */
    public function test_can_create_pelaksana_with_level_one(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi);

        $response = $this->post(
            route('jabatans.store'),
            $data
        );

        $response->assertRedirect(route('jabatans.index'));

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Jabatan berhasil ditambahkan.'
        );

        $this->assertDatabaseHas('jabatan', [
            ...$data,
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('jabatan', 1);
    }

    /**
     * S2: Penyimpanan Jabatan Pimpinan Tinggi
     * dengan Level Asesmen 5.
     */
    public function test_can_create_jpt_with_level_five(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kode' => 'TEST-JAB-002',
            'nama' => 'Kepala Badan',
            'kelompok_jabatan_id' => $referensi['jpt'],
            'level_asesmen_id' => $referensi['level_5'],
        ]);

        $response = $this->post(
            route('jabatans.store'),
            $data
        );

        $response->assertRedirect(route('jabatans.index'));

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Jabatan berhasil ditambahkan.'
        );

        $this->assertDatabaseHas('jabatan', [
            ...$data,
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('jabatan', 1);
    }

    /**
     * S3: Penyimpanan Jabatan Fungsional Mahir
     * dengan Level Asesmen 2.
     */
    public function test_can_create_jf_mahir_with_level_two(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kode' => 'TEST-JAB-003',
            'nama' => 'Pranata Komputer Mahir',
            'kelompok_jabatan_id' => $referensi['mahir'],
            'level_asesmen_id' => $referensi['level_2'],
        ]);

        $response = $this->post(
            route('jabatans.store'),
            $data
        );

        $response->assertRedirect(route('jabatans.index'));

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Jabatan berhasil ditambahkan.'
        );

        $this->assertDatabaseHas('jabatan', [
            ...$data,
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('jabatan', 1);
    }

    /**
     * V1: Kode jabatan duplikat harus ditolak.
     */
    public function test_duplicate_jabatan_code_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi);

        // Membuat jabatan pertama.
        Jabatan::create([
            ...$data,
            'is_active' => true,
        ]);

        // Mengirim jabatan kedua dengan kode yang sama.
        $dataDuplikat = $this->dataJabatanValid(
            $referensi,
            [
                'nama' => 'Pengujian Kode Duplikat',
            ]
        );

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $dataDuplikat);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('jabatan', 1);

        $this->assertDatabaseHas('jabatan', [
            ...$data,
            'is_active' => true,
        ]);

        $this->assertDatabaseMissing('jabatan', [
            'nama' => 'Pengujian Kode Duplikat',
        ]);
    }

    /**
     * V2: Kode jabatan wajib diisi.
     */
    public function test_jabatan_code_is_required(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kode' => '',
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V3: Nama jabatan wajib diisi.
     */
    public function test_jabatan_name_is_required(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'nama' => '',
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V4: Kelompok jabatan wajib dipilih.
     */
    public function test_kelompok_jabatan_is_required(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kelompok_jabatan_id' => null,
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'kelompok_jabatan_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V5: Level asesmen wajib dipilih.
     */
    public function test_level_asesmen_is_required(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'level_asesmen_id' => null,
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'level_asesmen_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V6: Pemetaan kelompok dan level yang salah
     * harus ditolak.
     */
    public function test_wrong_assessment_mapping_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'level_asesmen_id' => $referensi['level_5'],
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors([
            'level_asesmen_id' => 'Level asesmen tidak sesuai dengan pemetaan kelompok jabatan.',
        ]);

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V7.A: ID kelompok jabatan yang tidak tersedia
     * harus ditolak.
     */
    public function test_nonexistent_kelompok_jabatan_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $idTidakValid = DB::table('kelompok_jabatan')
            ->max('id') + 1;

        $data = $this->dataJabatanValid($referensi, [
            'kelompok_jabatan_id' => $idTidakValid,
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'kelompok_jabatan_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V7.B: ID level asesmen yang tidak tersedia
     * harus ditolak.
     */
    public function test_nonexistent_level_asesmen_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $idTidakValid = DB::table('level_asesmen')
            ->max('id') + 1;

        $data = $this->dataJabatanValid($referensi, [
            'level_asesmen_id' => $idTidakValid,
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'level_asesmen_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V7.C: Kelompok jabatan nonaktif
     * tidak boleh digunakan.
     */
    public function test_inactive_kelompok_jabatan_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        DB::table('kelompok_jabatan')
            ->where('id', $referensi['pelaksana'])
            ->update([
                'is_active' => false,
            ]);

        $data = $this->dataJabatanValid($referensi);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'kelompok_jabatan_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V7.D: Level asesmen nonaktif
     * tidak boleh digunakan.
     */
    public function test_inactive_level_asesmen_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        DB::table('level_asesmen')
            ->where('id', $referensi['level_1'])
            ->update([
                'is_active' => false,
            ]);

        $data = $this->dataJabatanValid($referensi);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'level_asesmen_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V7.E: Pemetaan level asesmen nonaktif
     * tidak boleh digunakan.
     */
    public function test_inactive_assessment_mapping_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        DB::table('pemetaan_level_asesmen')
            ->where(
                'kelompok_jabatan_id',
                $referensi['pelaksana']
            )
            ->where(
                'level_asesmen_id',
                $referensi['level_1']
            )
            ->update([
                'is_active' => false,
            ]);

        $data = $this->dataJabatanValid($referensi);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors([
            'level_asesmen_id' => 'Level asesmen tidak sesuai dengan pemetaan kelompok jabatan.',
        ]);

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V9: Kode jabatan tidak boleh melebihi
     * 100 karakter.
     */
    public function test_jabatan_code_exceeding_max_length_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kode' => str_repeat('A', 101),
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V10: Nama jabatan tidak boleh melebihi
     * 255 karakter.
     */
    public function test_jabatan_name_exceeding_max_length_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'nama' => str_repeat('A', 256),
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V11: Kode jabatan harus bertipe string.
     */
    public function test_jabatan_code_must_be_string(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kode' => ['TEST-JAB-001'],
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V12: Nama jabatan harus bertipe string.
     */
    public function test_jabatan_name_must_be_string(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'nama' => ['Nama Jabatan Pengujian'],
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V13: ID kelompok jabatan harus berupa integer.
     */
    public function test_kelompok_jabatan_id_must_be_integer(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kelompok_jabatan_id' => 'bukan-integer',
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'kelompok_jabatan_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V14: ID level asesmen harus berupa integer.
     */
    public function test_level_asesmen_id_must_be_integer(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'level_asesmen_id' => 'bukan-integer',
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(
            route('jabatans.create')
        );

        $response->assertSessionHasErrors(
            'level_asesmen_id'
        );

        $this->assertDatabaseCount('jabatan', 0);
    }

    /**
     * V15: Manipulasi status jabatan melalui request
     * tidak boleh mengubah status awal jabatan.
     */
    public function test_new_jabatan_is_always_active(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'is_active' => false,
        ]);

        $response = $this->post(
            route('jabatans.store'),
            $data
        );

        $response->assertRedirect(
            route('jabatans.index')
        );

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Jabatan berhasil ditambahkan.'
        );

        $this->assertDatabaseHas('jabatan', [
            ...$data,
            'is_active' => true,
        ]);

        $this->assertDatabaseMissing('jabatan', [
            'kode' => $data['kode'],
            'is_active' => false,
        ]);

        $this->assertDatabaseCount('jabatan', 1);
    }

    /**
     * Menyiapkan 17 data jabatan untuk pengujian pagination.
     */
    private function buatDataJabatanPagination(
        array $referensi
    ): void {
        // 12 Alpha Pelaksana aktif dan 1 nonaktif.
        for ($i = 1; $i <= 13; $i++) {
            Jabatan::create(
                $this->dataJabatanValid($referensi, [
                    'kode' => sprintf('TEST-ALPHA-%03d', $i),
                    'nama' => sprintf('Jabatan Alpha %02d', $i),
                    'is_active' => $i !== 13,
                ])
            );
        }

        // 1 Alpha JPT aktif.
        Jabatan::create(
            $this->dataJabatanValid($referensi, [
                'kode' => 'TEST-ALPHA-014',
                'nama' => 'Jabatan Alpha 14',
                'kelompok_jabatan_id' => $referensi['jpt'],
                'level_asesmen_id' => $referensi['level_5'],
                'is_active' => true,
            ])
        );

        // 1 Beta Pelaksana aktif.
        Jabatan::create(
            $this->dataJabatanValid($referensi, [
                'kode' => 'TEST-BETA-001',
                'nama' => 'Jabatan Beta 01',
                'is_active' => true,
            ])
        );

        // 1 Beta JPT aktif dan 1 nonaktif.
        for ($i = 2; $i <= 3; $i++) {
            Jabatan::create(
                $this->dataJabatanValid($referensi, [
                    'kode' => sprintf('TEST-BETA-%03d', $i),
                    'nama' => sprintf('Jabatan Beta %02d', $i),
                    'kelompok_jabatan_id' => $referensi['jpt'],
                    'level_asesmen_id' => $referensi['level_5'],
                    'is_active' => $i !== 3,
                ])
            );
        }
    }

    /**
     * Memastikan statistik global jabatan tetap konsisten.
     */
    private function assertStatistikGlobalJabatan(
        TestResponse $response
    ): void {
        $response->assertOk()
            ->assertViewIs('jabatans.index')
            ->assertViewHas('totalJabatan', 17)
            ->assertViewHas('jabatanAktif', 15)
            ->assertViewHas('jabatanNonaktif', 2);
    }

    /**
     * AT-JAB-01: Pagination lebih dari 10 data.
     */
    public function test_master_jabatan_paginates_multiple_pages(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $this->buatDataJabatanPagination($referensi);

        // Periksa halaman pertama.
        $response = $this->get(route('jabatans.index'));

        $this->assertStatistikGlobalJabatan($response);

        $jabatans = $response->viewData('jabatans');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $jabatans
        );

        $this->assertSame(17, $jabatans->total());
        $this->assertSame(10, $jabatans->perPage());
        $this->assertSame(10, $jabatans->count());
        $this->assertSame(1, $jabatans->currentPage());
        $this->assertSame(2, $jabatans->lastPage());
        $this->assertSame(1, $jabatans->firstItem());
        $this->assertSame(10, $jabatans->lastItem());
        $this->assertNull($jabatans->previousPageUrl());
        $this->assertNotNull($jabatans->nextPageUrl());

        // Periksa halaman kedua.
        $response = $this->get(route('jabatans.index', [
            'page' => 2,
        ]));

        $this->assertStatistikGlobalJabatan($response);

        $jabatans = $response->viewData('jabatans');

        $this->assertSame(17, $jabatans->total());
        $this->assertSame(2, $jabatans->currentPage());
        $this->assertSame(7, $jabatans->count());
        $this->assertSame(11, $jabatans->firstItem());
        $this->assertSame(17, $jabatans->lastItem());
        $this->assertNotNull($jabatans->previousPageUrl());
        $this->assertNull($jabatans->nextPageUrl());

        $this->assertSame([
            'Jabatan Alpha 11',
            'Jabatan Alpha 12',
            'Jabatan Alpha 13',
            'Jabatan Alpha 14',
            'Jabatan Beta 01',
            'Jabatan Beta 02',
            'Jabatan Beta 03',
        ], $jabatans->getCollection()->pluck('nama')->all());

        $response->assertSee('Jabatan Alpha 11')
            ->assertSee('Jabatan Beta 03')
            ->assertDontSee('Jabatan Alpha 01');
    }

    /**
     * AT-JAB-02: Pagination mempertahankan
     * pencarian, kelompok jabatan, dan status.
     */
    public function test_master_jabatan_pagination_preserves_filters(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $this->buatDataJabatanPagination($referensi);

        $response = $this->get(route('jabatans.index', [
            'search' => 'Alpha',
            'kelompok_jabatan_id' => $referensi['pelaksana'],
            'status' => '1',
            'page' => 2,
        ]));

        $this->assertStatistikGlobalJabatan($response);

        $response->assertViewHas('search', 'Alpha')
            ->assertViewHas(
                'kelompokId',
                (string) $referensi['pelaksana']
            )
            ->assertViewHas('status', '1');

        $jabatans = $response->viewData('jabatans');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $jabatans
        );

        $this->assertSame(12, $jabatans->total());
        $this->assertSame(2, $jabatans->currentPage());
        $this->assertSame(2, $jabatans->lastPage());
        $this->assertSame(2, $jabatans->count());
        $this->assertSame(11, $jabatans->firstItem());
        $this->assertSame(12, $jabatans->lastItem());

        $this->assertSame([
            'Jabatan Alpha 11',
            'Jabatan Alpha 12',
        ], $jabatans->getCollection()->pluck('nama')->all());

        $this->assertTrue(
            $jabatans->getCollection()->every(
                fn (Jabatan $jabatan) => $jabatan->is_active
                    && (int) $jabatan->kelompok_jabatan_id
                        === (int) $referensi['pelaksana']
                    && str_contains($jabatan->nama, 'Alpha')
            )
        );

        // Periksa retensi seluruh parameter URL.
        $previousUrl = $jabatans->previousPageUrl();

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
            (string) $referensi['pelaksana'],
            $parameters['kelompok_jabatan_id'] ?? null
        );

        $this->assertSame(
            '1',
            $parameters['status'] ?? null
        );

        $this->assertSame(
            '1',
            $parameters['page'] ?? null
        );

        $this->assertNull($jabatans->nextPageUrl());

        $response->assertSee('Jabatan Alpha 11')
            ->assertSee('Jabatan Alpha 12')
            ->assertDontSee('Jabatan Alpha 13')
            ->assertDontSee('Jabatan Alpha 14')
            ->assertDontSee('Jabatan Beta 01');
    }

    /**
     * Membuat OPD untuk pengujian Detail Jabatan.
     */
    private function buatOpdDetailJabatan(): int
    {
        return DB::table('opds')->insertGetId([
            'kode_opd' => 'TEST-OPD-DETAIL',
            'nama_opd' => 'OPD Pengujian Detail Jabatan',
            'is_active' => true,
        ]);
    }

    /**
     * Membuat PNS dan riwayat penggunaan jabatan.
     */
    private function buatRiwayatDetailJabatan(
        Jabatan $jabatan,
        int $opdId,
        int $nomor,
        bool $aktif = true
    ): Pns {
        $pegawai = Pns::create([
            'nip' => '199001012020011'.str_pad(
                (string) $nomor,
                3,
                '0',
                STR_PAD_LEFT
            ),
            'nama' => 'PNS Detail '.str_pad(
                (string) $nomor,
                2,
                '0',
                STR_PAD_LEFT
            ),
            'is_active' => true,
        ]);

        DB::table('riwayat_jabatan_pns')->insert([
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatan->id,
            'kelompok_jabatan_id' => $jabatan->kelompok_jabatan_id,
            'level_asesmen_id' => $jabatan->level_asesmen_id,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2024-01-01',
            'tanggal_selesai' => $aktif ? null : '2024-12-31',
            'is_current' => $aktif,
        ]);

        return $pegawai;
    }

    /**
     * AT-DJ-01: Jabatan tanpa riwayat belum terkunci.
     */
    public function test_jabatan_detail_without_history_is_unlocked(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $response = $this->get(
            route('jabatans.show', $jabatan)
        );

        $response->assertOk()
            ->assertViewIs('jabatans.show')
            ->assertViewHas('sudahDigunakan', false)
            ->assertSee($jabatan->kode)
            ->assertSee($jabatan->nama)
            ->assertSee('Belum Terkunci')
            ->assertSee('Edit Jabatan')
            ->assertSee(route('jabatans.edit', $jabatan))
            ->assertSee('Jabatan ini belum digunakan');

        $detail = $response->viewData('jabatan');
        $riwayat = $response->viewData('riwayatPns');

        $this->assertSame(0, $detail->riwayat_jabatan_count);
        $this->assertSame(0, $detail->riwayat_aktif_count);
        $this->assertSame(0, $detail->riwayat_sebelumnya_count);

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $riwayat
        );

        $this->assertSame(0, $riwayat->total());
        $this->assertFalse($riwayat->hasPages());
    }

    /**
     * AT-DJ-02: Statistik dan relasi riwayat jabatan.
     */
    public function test_jabatan_detail_displays_current_and_previous_history(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $opdId = $this->buatOpdDetailJabatan();

        $pegawaiAktif = $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            1,
            true
        );

        $pegawaiSebelumnya = $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            2,
            false
        );

        $response = $this->get(
            route('jabatans.show', $jabatan)
        );

        $response->assertOk()
            ->assertViewIs('jabatans.show')
            ->assertViewHas('sudahDigunakan', true)
            ->assertSee($pegawaiAktif->nip)
            ->assertSee($pegawaiAktif->nama)
            ->assertSee($pegawaiSebelumnya->nip)
            ->assertSee($pegawaiSebelumnya->nama)
            ->assertSee('OPD Pengujian Detail Jabatan')
            ->assertSee('01/01/2024')
            ->assertSee('31/12/2024')
            ->assertSee('Terkunci')
            ->assertDontSee('Belum Terkunci')
            ->assertDontSee('Edit Jabatan')
            ->assertDontSee(route('jabatans.edit', $jabatan));

        $detail = $response->viewData('jabatan');
        $riwayat = $response->viewData('riwayatPns');

        $this->assertSame(2, $detail->riwayat_jabatan_count);
        $this->assertSame(1, $detail->riwayat_aktif_count);
        $this->assertSame(1, $detail->riwayat_sebelumnya_count);
        $this->assertSame(2, $riwayat->total());

        foreach ($riwayat as $item) {
            $this->assertTrue($item->relationLoaded('pns'));
            $this->assertTrue($item->relationLoaded('opd'));
            $this->assertNotNull($item->pns);
            $this->assertNotNull($item->opd);
        }
    }

    /**
     * AT-DJ-03: Riwayat sebelumnya tetap mengunci jabatan.
     */
    public function test_jabatan_with_only_previous_history_is_locked(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $opdId = $this->buatOpdDetailJabatan();

        $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            1,
            false
        );

        $response = $this->get(
            route('jabatans.show', $jabatan)
        );

        $response->assertOk()
            ->assertViewHas('sudahDigunakan', true)
            ->assertSee('Terkunci')
            ->assertDontSee('Belum Terkunci')
            ->assertDontSee('Edit Jabatan')
            ->assertDontSee(route('jabatans.edit', $jabatan));

        $detail = $response->viewData('jabatan');

        $this->assertSame(1, $detail->riwayat_jabatan_count);
        $this->assertSame(0, $detail->riwayat_aktif_count);
        $this->assertSame(1, $detail->riwayat_sebelumnya_count);
    }

    /**
     * AT-DJ-04: Pagination dan statistik global riwayat.
     */
    public function test_jabatan_detail_paginates_history(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $opdId = $this->buatOpdDetailJabatan();

        for ($nomor = 1; $nomor <= 12; $nomor++) {
            $this->buatRiwayatDetailJabatan(
                $jabatan,
                $opdId,
                $nomor,
                $nomor <= 8
            );
        }

        // Halaman pertama.
        $response1 = $this->get(
            route('jabatans.show', $jabatan)
        );

        $response1->assertOk()
            ->assertViewHas('sudahDigunakan', true)
            ->assertSee('PNS Detail 12')
            ->assertDontSee('PNS Detail 01');

        $detail1 = $response1->viewData('jabatan');
        $halaman1 = $response1->viewData('riwayatPns');

        $this->assertSame(12, $detail1->riwayat_jabatan_count);
        $this->assertSame(8, $detail1->riwayat_aktif_count);
        $this->assertSame(4, $detail1->riwayat_sebelumnya_count);

        $this->assertSame(12, $halaman1->total());
        $this->assertSame(10, $halaman1->perPage());
        $this->assertSame(10, $halaman1->count());
        $this->assertSame(1, $halaman1->currentPage());
        $this->assertSame(2, $halaman1->lastPage());
        $this->assertSame(1, $halaman1->firstItem());
        $this->assertSame(10, $halaman1->lastItem());
        $this->assertNotNull($halaman1->nextPageUrl());

        // Halaman kedua.
        $response2 = $this->get(
            route('jabatans.show', $jabatan).'?page=2'
        );

        $response2->assertOk()
            ->assertViewHas('sudahDigunakan', true)
            ->assertSee('PNS Detail 02')
            ->assertSee('PNS Detail 01')
            ->assertDontSee('PNS Detail 12');

        $detail2 = $response2->viewData('jabatan');
        $halaman2 = $response2->viewData('riwayatPns');

        $this->assertSame(12, $detail2->riwayat_jabatan_count);
        $this->assertSame(8, $detail2->riwayat_aktif_count);
        $this->assertSame(4, $detail2->riwayat_sebelumnya_count);

        $this->assertSame(12, $halaman2->total());
        $this->assertSame(2, $halaman2->count());
        $this->assertSame(2, $halaman2->currentPage());
        $this->assertSame(11, $halaman2->firstItem());
        $this->assertSame(12, $halaman2->lastItem());
        $this->assertNotNull($halaman2->previousPageUrl());
        $this->assertNull($halaman2->nextPageUrl());
    }

    /**
     * AT-DJ-05: Identitas jabatan terkunci tidak dapat diubah.
     */
    public function test_locked_jabatan_cannot_be_updated_directly(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $opdId = $this->buatOpdDetailJabatan();

        $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            1,
            false
        );

        $dataAwal = [
            'id' => $jabatan->id,
            'kode' => $jabatan->kode,
            'nama' => $jabatan->nama,
            'kelompok_jabatan_id' => $jabatan->kelompok_jabatan_id,
            'level_asesmen_id' => $jabatan->level_asesmen_id,
        ];

        $payload = [
            'kode' => 'TEST-JAB-DIUBAH',
            'nama' => 'Nama Jabatan Diubah',
            'kelompok_jabatan_id' => $referensi['jpt'],
            'level_asesmen_id' => $referensi['level_5'],
        ];

        $response = $this->put(
            route('jabatans.update', $jabatan),
            $payload
        );

        $response->assertRedirect(
            route('jabatans.edit', $jabatan)
        );

        $response->assertSessionHas(
            'error',
            'Jabatan sudah digunakan dalam riwayat PNS. '
            .'Kode, nama, kelompok, dan level asesmen tidak dapat diubah.'
        );

        $this->assertDatabaseHas('jabatan', $dataAwal);

        $this->assertDatabaseMissing('jabatan', [
            'id' => $jabatan->id,
            'kode' => 'TEST-JAB-DIUBAH',
        ]);

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'jabatan_id' => $jabatan->id,
            'kelompok_jabatan_id' => $dataAwal['kelompok_jabatan_id'],
            'level_asesmen_id' => $dataAwal['level_asesmen_id'],
            'is_current' => false,
        ]);
    }

    /**
     * AT-ED-01: Jabatan belum digunakan dapat diedit.
     */
    public function test_unused_jabatan_can_open_edit_form(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $response = $this->get(
            route('jabatans.edit', $jabatan)
        );

        $response->assertOk();

        $response->assertViewIs('jabatans.edit');

        $response->assertViewHas('sudahDigunakan', false);
        $response->assertViewHas('referensiValid', true);
        $response->assertViewHas('kelompokValid', true);
        $response->assertViewHas('levelValid', true);
        $response->assertViewHas('pemetaanValid', true);

        $response->assertSee($jabatan->kode);
        $response->assertSee($jabatan->nama);
        $response->assertSee('Belum Terkunci');
        $response->assertSee('Simpan Perubahan');

        $response->assertSee(
            'id="formEditJabatan"',
            false
        );

        $response->assertSee(
            'name="_method" value="PUT"',
            false
        );

        $response->assertDontSee(
            'Identitas Jabatan Terkunci'
        );
    }

    /**
     * AT-ED-02: Perubahan identitas valid berhasil disimpan.
     */
    public function test_unused_jabatan_can_be_updated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $payload = $this->dataJabatanValid($referensi, [
            'kode' => 'TEST-JAB-EDIT',
            'nama' => 'Kepala Badan Pengujian',
            'kelompok_jabatan_id' => $referensi['jpt'],
            'level_asesmen_id' => $referensi['level_5'],
        ]);

        // Status tidak boleh berubah melalui Edit Jabatan.
        $payload['is_active'] = false;

        $response = $this->put(
            route('jabatans.update', $jabatan),
            $payload
        );

        $response->assertRedirect(
            route('jabatans.show', $jabatan)
        );

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Data jabatan berhasil diperbarui.'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            'kode' => 'TEST-JAB-EDIT',
            'nama' => 'Kepala Badan Pengujian',
            'kelompok_jabatan_id' => $referensi['jpt'],
            'level_asesmen_id' => $referensi['level_5'],
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('jabatan', 1);
    }

    /**
     * AT-ED-03: Kode jabatan duplikat ditolak.
     */
    public function test_update_with_duplicate_jabatan_code_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $dataAwal = $this->dataJabatanValid($referensi);

        $jabatan = Jabatan::create($dataAwal);

        $jabatanLain = Jabatan::create(
            $this->dataJabatanValid($referensi, [
                'kode' => 'TEST-JAB-002',
                'nama' => 'Jabatan Pengujian Lain',
            ])
        );

        $payload = array_replace($dataAwal, [
            'kode' => $jabatanLain->kode,
        ]);

        $response = $this
            ->from(route('jabatans.edit', $jabatan))
            ->put(
                route('jabatans.update', $jabatan),
                $payload
            );

        $response->assertRedirect(
            route('jabatans.edit', $jabatan)
        );

        $response->assertSessionHasErrors('kode');

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$dataAwal,
        ]);

        $this->assertDatabaseCount('jabatan', 2);
    }

    /**
     * AT-ED-04: Pemetaan level yang tidak sesuai ditolak.
     */
    public function test_update_with_wrong_assessment_mapping_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $dataAwal = $this->dataJabatanValid($referensi);

        $jabatan = Jabatan::create($dataAwal);

        $payload = array_replace($dataAwal, [
            'level_asesmen_id' => $referensi['level_5'],
        ]);

        $response = $this
            ->from(route('jabatans.edit', $jabatan))
            ->put(
                route('jabatans.update', $jabatan),
                $payload
            );

        $response->assertRedirect(
            route('jabatans.edit', $jabatan)
        );

        $response->assertSessionHasErrors(
            'level_asesmen_id'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$dataAwal,
        ]);

        $this->assertDatabaseCount('jabatan', 1);
    }

    /**
     * AT-ED-05: Jabatan dengan riwayat aktif terkunci.
     */
    public function test_edit_jabatan_with_current_history_is_read_only(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $opdId = $this->buatOpdDetailJabatan();

        $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            1,
            true
        );

        $response = $this->get(
            route('jabatans.edit', $jabatan)
        );

        $response->assertOk();

        $response->assertViewIs('jabatans.edit');

        $response->assertViewHas(
            'sudahDigunakan',
            true
        );

        $response->assertSee($jabatan->kode);
        $response->assertSee($jabatan->nama);

        $response->assertSee(
            'Identitas Jabatan Terkunci'
        );

        $response->assertSee('readonly', false);

        $response->assertDontSee(
            'Simpan Perubahan'
        );

        $response->assertDontSee(
            'id="formEditJabatan"',
            false
        );

        // Penguncian juga harus berlaku pada HTTP PUT.
        $payload = $this->dataJabatanValid($referensi, [
            'nama' => 'Nama Tidak Boleh Diubah',
        ]);

        $this->put(
            route('jabatans.update', $jabatan),
            $payload
        )->assertRedirect(
            route('jabatans.edit', $jabatan)
        )->assertSessionHas('error');

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            'nama' => $jabatan->nama,
        ]);
    }

    /**
     * AT-ED-06: Riwayat sebelumnya juga mengunci jabatan.
     */
    public function test_edit_jabatan_with_previous_history_is_read_only(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create(
            $this->dataJabatanValid($referensi)
        );

        $opdId = $this->buatOpdDetailJabatan();

        $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            1,
            false
        );

        $response = $this->get(
            route('jabatans.edit', $jabatan)
        );

        $response->assertOk();

        $response->assertViewIs('jabatans.edit');

        $response->assertViewHas(
            'sudahDigunakan',
            true
        );

        $response->assertSee(
            'Identitas Jabatan Terkunci'
        );

        $response->assertSee($jabatan->kode);
        $response->assertSee($jabatan->nama);

        $response->assertSee('readonly', false);

        $response->assertDontSee(
            'Simpan Perubahan'
        );

        $response->assertDontSee(
            'id="formEditJabatan"',
            false
        );
    }

    /**
     * AT-ED-07: Referensi tidak valid memerlukan perbaikan.
     */
    public function test_edit_jabatan_with_invalid_reference_displays_warning(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $dataAwal = $this->dataJabatanValid($referensi);

        $jabatan = Jabatan::create($dataAwal);

        // Nonaktifkan pemetaan yang digunakan jabatan.
        DB::table('pemetaan_level_asesmen')
            ->where(
                'kelompok_jabatan_id',
                $referensi['pelaksana']
            )
            ->where(
                'level_asesmen_id',
                $referensi['level_1']
            )
            ->update([
                'is_active' => false,
            ]);

        $response = $this->get(
            route('jabatans.edit', $jabatan)
        );

        $response->assertOk();

        $response->assertViewIs('jabatans.edit');

        $response->assertViewHas('sudahDigunakan', false);
        $response->assertViewHas('kelompokValid', true);
        $response->assertViewHas('levelValid', true);
        $response->assertViewHas('pemetaanValid', false);
        $response->assertViewHas('referensiValid', false);

        $response->assertSee(
            'Referensi Jabatan Tidak Valid'
        );

        $response->assertSee('Referensi tersimpan:');
        $response->assertSee('Level 1');
        $response->assertSee('Simpan Perubahan');

        // Membuka halaman Edit tidak boleh mengubah data.
        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$dataAwal,
        ]);

        // Referensi lama yang tidak valid harus ditolak.
        $this->from(route('jabatans.edit', $jabatan))
            ->put(
                route('jabatans.update', $jabatan),
                $dataAwal
            )
            ->assertSessionHasErrors('level_asesmen_id');

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$dataAwal,
        ]);

        // Pengguna dapat memilih referensi aktif yang valid.
        $payload = array_replace($dataAwal, [
            'kelompok_jabatan_id' => $referensi['mahir'],
            'level_asesmen_id' => $referensi['level_2'],
        ]);

        $this->put(
            route('jabatans.update', $jabatan),
            $payload
        )->assertRedirect(
            route('jabatans.show', $jabatan)
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$payload,
        ]);
    }

    public function test_unused_jabatan_can_be_deactivated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $response = $this
            ->from(route('jabatans.index'))
            ->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '0']
            );

        $response->assertRedirect(route('jabatans.index'));

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Jabatan berhasil dinonaktifkan.'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseCount('jabatan', 1);

        $this->assertDatabaseCount('riwayat_jabatan_pns', 0);
    }

    public function test_jabatan_with_previous_history_can_be_deactivated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $opdId = $this->buatOpdDetailJabatan();

        $pegawai = $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            1,
            false
        );

        $response = $this
            ->from(route('jabatans.show', $jabatan))
            ->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '0']
            );

        $response->assertRedirect(
            route('jabatans.show', $jabatan)
        );

        $response->assertSessionHas(
            'success',
            'Jabatan berhasil dinonaktifkan.'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatan->id,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2024-01-01',
            'tanggal_selesai' => '2024-12-31',
            'is_current' => false,
        ]);

        $this->assertDatabaseCount('riwayat_jabatan_pns', 1);
    }

    public function test_jabatan_used_by_six_pns_cannot_be_deactivated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $opdId = $this->buatOpdDetailJabatan();

        for ($nomor = 1; $nomor <= 6; $nomor++) {
            $this->buatRiwayatDetailJabatan(
                $jabatan,
                $opdId,
                $nomor,
                true
            );
        }

        $this->assertSame(
            6,
            $jabatan->riwayatJabatan()
                ->where('is_current', true)
                ->count()
        );

        $response = $this
            ->from(route('jabatans.index'))
            ->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '0']
            );

        $response->assertRedirect(route('jabatans.index'));

        $response->assertSessionHas(
            'error',
            'Jabatan tidak dapat dinonaktifkan karena '
            .'masih digunakan oleh PNS sebagai jabatan aktif.'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('riwayat_jabatan_pns', 6);

        $this->assertSame(
            6,
            $jabatan->riwayatJabatan()
                ->where('opd_id', $opdId)
                ->where('is_current', true)
                ->count()
        );

        $this->assertDatabaseCount('pns', 6);
    }

    public function test_jabatan_with_valid_references_can_be_reactivated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi);

        $jabatan = Jabatan::create([
            ...$data,
            'is_active' => false,
        ]);

        $opdId = $this->buatOpdDetailJabatan();

        $pegawai = $this->buatRiwayatDetailJabatan(
            $jabatan,
            $opdId,
            1,
            false
        );

        $response = $this
            ->from(route('jabatans.show', $jabatan))
            ->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '1']
            );

        $response->assertRedirect(
            route('jabatans.show', $jabatan)
        );

        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Jabatan berhasil diaktifkan.'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$data,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('riwayat_jabatan_pns', [
            'pns_id' => $pegawai->id,
            'jabatan_id' => $jabatan->id,
            'tanggal_selesai' => '2024-12-31',
            'is_current' => false,
        ]);

        $this->assertDatabaseCount('riwayat_jabatan_pns', 1);
    }

    public function test_jabatan_with_incomplete_references_cannot_be_activated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $skenario = [
            [
                'kelompok_jabatan_id' => null,
            ],
            [
                'level_asesmen_id' => null,
            ],
            [
                'kelompok_jabatan_id' => null,
                'level_asesmen_id' => null,
            ],
        ];

        foreach ($skenario as $index => $perubahan) {
            $jabatan = Jabatan::create([
                ...$this->dataJabatanValid(
                    $referensi,
                    [
                        ...$perubahan,
                        'kode' => 'TEST-JAB-INCOMPLETE-'.$index,
                    ]
                ),
                'is_active' => false,
            ]);

            $response = $this
                ->from(route('jabatans.index'))
                ->patch(
                    route('jabatans.toggle-status', $jabatan),
                    ['is_active' => '1']
                );

            $response->assertRedirect(route('jabatans.index'));

            $response->assertSessionHas(
                'error',
                'Jabatan tidak dapat diaktifkan karena '
                .'referensi kelompok atau level asesmen belum lengkap.'
            );

            $this->assertDatabaseHas('jabatan', [
                'id' => $jabatan->id,
                'is_active' => false,
                ...$perubahan,
            ]);
        }

        $this->assertDatabaseCount('jabatan', 3);
    }

    public function test_jabatan_with_inactive_kelompok_cannot_be_activated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi);

        $jabatan = Jabatan::create([
            ...$data,
            'is_active' => false,
        ]);

        DB::table('kelompok_jabatan')
            ->where('id', $referensi['pelaksana'])
            ->update([
                'is_active' => false,
            ]);

        $response = $this
            ->from(route('jabatans.index'))
            ->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '1']
            );

        $response->assertRedirect(route('jabatans.index'));

        $response->assertSessionHas(
            'error',
            'Jabatan tidak dapat diaktifkan karena '
            .'kelompok jabatan tidak aktif.'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$data,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('kelompok_jabatan', [
            'id' => $referensi['pelaksana'],
            'is_active' => false,
        ]);
    }

    public function test_jabatan_with_inactive_level_cannot_be_activated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi);

        $jabatan = Jabatan::create([
            ...$data,
            'is_active' => false,
        ]);

        DB::table('level_asesmen')
            ->where('id', $referensi['level_1'])
            ->update([
                'is_active' => false,
            ]);

        $response = $this
            ->from(route('jabatans.index'))
            ->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '1']
            );

        $response->assertRedirect(route('jabatans.index'));

        $response->assertSessionHas(
            'error',
            'Jabatan tidak dapat diaktifkan karena '
            .'level asesmen tidak aktif.'
        );

        $this->assertDatabaseHas('jabatan', [
            'id' => $jabatan->id,
            ...$data,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('level_asesmen', [
            'id' => $referensi['level_1'],
            'is_active' => false,
        ]);
    }

    public function test_jabatan_with_invalid_mapping_cannot_be_activated(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        // Skenario 1: Kombinasi pemetaan tidak tersedia.
        $jabatanTanpaPemetaan = Jabatan::create([
            ...$this->dataJabatanValid($referensi, [
                'kode' => 'TEST-JAB-NO-MAPPING',
                'level_asesmen_id' => $referensi['level_5'],
            ]),
            'is_active' => false,
        ]);

        // Skenario 2: Pemetaan tersedia tetapi nonaktif.
        $jabatanPemetaanNonaktif = Jabatan::create([
            ...$this->dataJabatanValid($referensi, [
                'kode' => 'TEST-JAB-INACTIVE-MAPPING',
            ]),
            'is_active' => false,
        ]);

        DB::table('pemetaan_level_asesmen')
            ->where(
                'kelompok_jabatan_id',
                $referensi['pelaksana']
            )
            ->where(
                'level_asesmen_id',
                $referensi['level_1']
            )
            ->update([
                'is_active' => false,
            ]);

        foreach ([
            $jabatanTanpaPemetaan,
            $jabatanPemetaanNonaktif,
        ] as $jabatan) {
            $response = $this
                ->from(route('jabatans.index'))
                ->patch(
                    route('jabatans.toggle-status', $jabatan),
                    ['is_active' => '1']
                );

            $response->assertRedirect(route('jabatans.index'));

            $response->assertSessionHas(
                'error',
                'Jabatan tidak dapat diaktifkan karena '
                .'pemetaan kelompok dan level asesmen tidak valid.'
            );

            $this->assertDatabaseHas('jabatan', [
                'id' => $jabatan->id,
                'kelompok_jabatan_id' => $jabatan->kelompok_jabatan_id,
                'level_asesmen_id' => $jabatan->level_asesmen_id,
                'is_active' => false,
            ]);
        }

        $this->assertDatabaseCount('jabatan', 2);
    }

    public function test_repeated_deactivation_request_is_idempotent(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $waktuAwal = $jabatan->fresh()->getRawOriginal('updated_at');

        try {
            $this->travel(1)->minutes();

            // Request pertama: perubahan status.
            $response = $this
                ->from(route('jabatans.index'))
                ->patch(
                    route('jabatans.toggle-status', $jabatan),
                    ['is_active' => '0']
                );

            $response->assertRedirect(route('jabatans.index'));

            $response->assertSessionHas(
                'success',
                'Jabatan berhasil dinonaktifkan.'
            );

            $jabatan->refresh();

            $this->assertFalse($jabatan->is_active);

            $waktuDeaktivasi = $jabatan->getRawOriginal('updated_at');

            $this->assertNotSame(
                $waktuAwal,
                $waktuDeaktivasi
            );

            $this->travel(1)->minutes();

            // Request kedua: status tujuan yang sama.
            $response = $this
                ->from(route('jabatans.index'))
                ->patch(
                    route('jabatans.toggle-status', $jabatan),
                    ['is_active' => '0']
                );

            $response->assertRedirect(route('jabatans.index'));

            $response->assertSessionHas(
                'success',
                'Jabatan sudah dalam status nonaktif.'
            );

            $jabatan->refresh();

            $this->assertFalse($jabatan->is_active);

            $this->assertSame(
                $waktuDeaktivasi,
                $jabatan->getRawOriginal('updated_at')
            );

            $this->assertDatabaseCount('jabatan', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_repeated_activation_request_is_idempotent(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => false,
        ]);

        $waktuAwal = $jabatan->fresh()->getRawOriginal('updated_at');

        try {
            $this->travel(1)->minutes();

            // Request pertama: aktivasi jabatan.
            $response = $this
                ->from(route('jabatans.show', $jabatan))
                ->patch(
                    route('jabatans.toggle-status', $jabatan),
                    ['is_active' => '1']
                );

            $response->assertRedirect(
                route('jabatans.show', $jabatan)
            );

            $response->assertSessionHas(
                'success',
                'Jabatan berhasil diaktifkan.'
            );

            $jabatan->refresh();

            $this->assertTrue($jabatan->is_active);

            $waktuAktivasi = $jabatan->getRawOriginal('updated_at');

            $this->assertNotSame(
                $waktuAwal,
                $waktuAktivasi
            );

            $this->travel(1)->minutes();

            // Request kedua: status tujuan yang sama.
            $response = $this
                ->from(route('jabatans.show', $jabatan))
                ->patch(
                    route('jabatans.toggle-status', $jabatan),
                    ['is_active' => '1']
                );

            $response->assertRedirect(
                route('jabatans.show', $jabatan)
            );

            $response->assertSessionHas(
                'success',
                'Jabatan sudah dalam status aktif.'
            );

            $jabatan->refresh();

            $this->assertTrue($jabatan->is_active);

            $this->assertSame(
                $waktuAktivasi,
                $jabatan->getRawOriginal('updated_at')
            );

            $this->assertDatabaseCount('jabatan', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_invalid_target_status_is_rejected(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $waktuAwal = $jabatan->fresh()->getRawOriginal('updated_at');

        $skenario = [
            [],
            ['is_active' => null],
            ['is_active' => ''],
            ['is_active' => '2'],
            ['is_active' => 'aktif'],
            ['is_active' => ['0']],
        ];

        try {
            $this->travel(1)->minutes();

            foreach ($skenario as $payload) {
                $response = $this
                    ->from(route('jabatans.index'))
                    ->patch(
                        route('jabatans.toggle-status', $jabatan),
                        $payload
                    );

                $response->assertRedirect(route('jabatans.index'));

                $response->assertSessionHasErrors('is_active');

                $jabatan->refresh();

                $this->assertTrue($jabatan->is_active);

                $this->assertSame(
                    $waktuAwal,
                    $jabatan->getRawOriginal('updated_at')
                );
            }

            $this->assertDatabaseCount('jabatan', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_unauthorized_users_cannot_change_jabatan_status(): void
    {
        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $waktuAwal = $jabatan->fresh()->getRawOriginal('updated_at');

        try {
            $this->travel(1)->minutes();

            // Skenario 1: Pengguna belum login.
            $response = $this->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '0']
            );

            $response->assertRedirect(route('login'));

            $jabatan->refresh();

            $this->assertTrue($jabatan->is_active);

            $this->assertSame(
                $waktuAwal,
                $jabatan->getRawOriginal('updated_at')
            );

            // Skenario 2: Pengguna dengan role PNS.
            $role = Role::firstOrCreate(
                ['kode' => 'pns'],
                ['nama' => 'PNS']
            );

            $user = User::factory()->create([
                'is_active' => true,
            ]);

            $user->roles()->attach($role->id);

            $this->actingAs($user);

            $response = $this->patch(
                route('jabatans.toggle-status', $jabatan),
                ['is_active' => '0']
            );

            $response->assertForbidden();

            $jabatan->refresh();

            $this->assertTrue($jabatan->is_active);

            $this->assertSame(
                $waktuAwal,
                $jabatan->getRawOriginal('updated_at')
            );

            $this->assertDatabaseCount('jabatan', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_create_form_handles_invalid_array_input(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $data = $this->dataJabatanValid($referensi, [
            'kode' => ['TEST-INVALID'],
            'nama' => ['Jabatan Invalid'],
            'kelompok_jabatan_id' => [1],
            'level_asesmen_id' => [1],
        ]);

        $response = $this
            ->from(route('jabatans.create'))
            ->post(route('jabatans.store'), $data);

        $response->assertRedirect(route('jabatans.create'));

        $response->assertSessionHasErrors([
            'kode',
            'nama',
            'kelompok_jabatan_id',
            'level_asesmen_id',
        ]);

        // Pastikan Blade dapat menampilkan kembali formulir.
        $this->get(route('jabatans.create'))
            ->assertOk()
            ->assertViewIs('jabatans.create');

        // Pastikan data tidak tersimpan.
        $this->assertDatabaseCount('jabatan', 0);
    }

    public function test_edit_form_handles_invalid_array_input(): void
    {
        $this->loginAsAdmin();

        $referensi = $this->buatDataReferensi();

        $jabatan = Jabatan::create([
            ...$this->dataJabatanValid($referensi),
            'is_active' => true,
        ]);

        $dataAwal = $jabatan->fresh()->getAttributes();

        $data = [
            'kode' => ['TEST-INVALID'],
            'nama' => ['Jabatan Invalid'],
            'kelompok_jabatan_id' => [1],
            'level_asesmen_id' => [1],
        ];

        $response = $this
            ->from(route('jabatans.edit', $jabatan))
            ->put(route('jabatans.update', $jabatan), $data);

        $response->assertRedirect(
            route('jabatans.edit', $jabatan)
        );

        $response->assertSessionHasErrors([
            'kode',
            'nama',
            'kelompok_jabatan_id',
            'level_asesmen_id',
        ]);

        // Pastikan Blade dapat menampilkan kembali formulir.
        $this->get(route('jabatans.edit', $jabatan))
            ->assertOk()
            ->assertViewIs('jabatans.edit');

        // Pastikan seluruh atribut jabatan tetap utuh.
        $this->assertSame(
            $dataAwal,
            $jabatan->fresh()->getAttributes()
        );

        $this->assertDatabaseCount('jabatan', 1);
    }
}
