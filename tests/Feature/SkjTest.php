<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\KelompokJabatan;
use App\Models\Kompetensi;
use App\Models\LevelKompetensi;
use App\Models\Role;
use App\Models\StandarKompetensiJabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SkjTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat pengguna pengujian dengan role tertentu.
     */
    private function makeUserWithRole(
        string $kode,
        bool $active = true
    ): User {
        $role = Role::firstOrCreate(
            ['kode' => $kode],
            ['nama' => ucfirst(str_replace('_', ' ', $kode))]
        );

        $user = User::factory()->create([
            'is_active' => $active,
        ]);

        $user->roles()->attach($role->id);

        return $user;
    }

    /**
     * Autentikasi sebagai Super Admin aktif.
     */
    private function loginAsAdmin(): User
    {
        $user = $this->makeUserWithRole('super_admin');

        $this->actingAs($user);

        return $user;
    }

    /**
     * Membuat kelompok jabatan untuk pengujian.
     */
    private function buatKelompokJabatan(
        array $perubahan = []
    ): KelompokJabatan {
        return KelompokJabatan::create(array_replace([
            'kode' => 'TEST-KELOMPOK',
            'nama' => 'Kelompok Jabatan Pengujian',
            'is_active' => true,
        ], $perubahan));
    }

    /**
     * Membuat fixture SKJ referensi untuk pengujian.
     */
    private function buatSkj(
        KelompokJabatan $kelompok,
        array $perubahan = []
    ): StandarKompetensiJabatan {
        $skj = new StandarKompetensiJabatan;

        $skj->forceFill(array_replace([
            'kode' => 'TEST-SKJ-001',
            'nama' => 'SKJ Referensi Pengujian',
            'jenis_standar' => 'referensi',
            'kelompok_jabatan_id' => $kelompok->id,
            'jabatan_id' => null,
            'jenjang' => 'Jenjang Pengujian',
            'versi' => 1,
            'sumber_regulasi' => 'Regulasi Dummy Pengujian',
            'referensi_lampiran' => 'Lampiran Pengujian',
            'tanggal_berlaku' => '2025-01-01',
            'status_verifikasi' => 'draft',
            'is_active' => false,
        ], $perubahan));

        $skj->save();

        return $skj;
    }

    /**
     * Role yang diizinkan mengakses Master SKJ.
     *
     * @return array<string, array{string}>
     */
    public static function roleDiizinkan(): array
    {
        return [
            'super_admin' => ['super_admin'],
            'operator' => ['operator'],
        ];
    }

    /**
     * Role yang tidak diizinkan mengakses Master SKJ.
     *
     * @return array<string, array{string}>
     */
    public static function roleDitolak(): array
    {
        return [
            'pns' => ['pns'],
            'atasan_langsung' => ['atasan_langsung'],
            'kepala_bidang' => ['kepala_bidang'],
            'kepala_bkpsdm' => ['kepala_bkpsdm'],
            'viewer' => ['viewer'],
        ];
    }

    /**
     * Guest tidak dapat mengakses daftar SKJ.
     */
    public function test_guest_cannot_access_skj_index(): void
    {
        $this->get(route('skj.index'))
            ->assertRedirect(route('login'));
    }

    /**
     * Guest tidak dapat mengakses detail SKJ.
     */
    public function test_guest_cannot_access_skj_detail(): void
    {
        $skj = $this->buatSkj(
            $this->buatKelompokJabatan()
        );

        $this->get(route('skj.show', $skj))
            ->assertRedirect(route('login'));
    }

    /**
     * Role berwenang dapat mengakses daftar SKJ.
     */
    #[DataProvider('roleDiizinkan')]
    public function test_authorized_role_can_access_skj_index(
        string $kodeRole
    ): void {
        $user = $this->makeUserWithRole($kodeRole);

        $this->actingAs($user)
            ->get(route('skj.index'))
            ->assertOk()
            ->assertViewIs('skj.index');
    }

    /**
     * Role berwenang dapat mengakses detail SKJ.
     */
    #[DataProvider('roleDiizinkan')]
    public function test_authorized_role_can_access_skj_detail(
        string $kodeRole
    ): void {
        $user = $this->makeUserWithRole($kodeRole);

        $skj = $this->buatSkj(
            $this->buatKelompokJabatan()
        );

        $response = $this->actingAs($user)
            ->get(route('skj.show', $skj));

        $response->assertOk()
            ->assertViewIs('skj.show');

        $this->assertSame(
            $skj->id,
            $response->viewData('skj')->id
        );
    }

    /**
     * Role tanpa kewenangan ditolak dari daftar SKJ.
     */
    #[DataProvider('roleDitolak')]
    public function test_unauthorized_role_cannot_access_skj_index(
        string $kodeRole
    ): void {
        $user = $this->makeUserWithRole($kodeRole);

        $this->actingAs($user)
            ->get(route('skj.index'))
            ->assertForbidden();
    }

    /**
     * Role tanpa kewenangan ditolak dari detail SKJ.
     */
    #[DataProvider('roleDitolak')]
    public function test_unauthorized_role_cannot_access_skj_detail(
        string $kodeRole
    ): void {
        $user = $this->makeUserWithRole($kodeRole);

        $skj = $this->buatSkj(
            $this->buatKelompokJabatan()
        );

        $this->actingAs($user)
            ->get(route('skj.show', $skj))
            ->assertForbidden();
    }

    /**
     * Pengguna nonaktif tidak dapat mengakses daftar SKJ.
     */
    public function test_inactive_user_cannot_access_skj_index(): void
    {
        $user = $this->makeUserWithRole(
            'super_admin',
            false
        );

        $this->actingAs($user)
            ->get(route('skj.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * Pengguna nonaktif tidak dapat mengakses detail SKJ.
     */
    public function test_inactive_user_cannot_access_skj_detail(): void
    {
        $user = $this->makeUserWithRole(
            'super_admin',
            false
        );

        $skj = $this->buatSkj(
            $this->buatKelompokJabatan()
        );

        $this->actingAs($user)
            ->get(route('skj.show', $skj))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * Pengguna tanpa role tidak dapat mengakses daftar SKJ.
     */
    public function test_user_without_role_cannot_access_skj_index(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('skj.index'))
            ->assertForbidden();
    }

    /**
     * Pengguna tanpa role tidak dapat mengakses detail SKJ.
     */
    public function test_user_without_role_cannot_access_skj_detail(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $skj = $this->buatSkj(
            $this->buatKelompokJabatan()
        );

        $this->actingAs($user)
            ->get(route('skj.show', $skj))
            ->assertForbidden();
    }

    /**
     * ID SKJ yang tidak ditemukan menghasilkan HTTP 404.
     */
    public function test_missing_skj_returns_not_found(): void
    {
        $this->loginAsAdmin();

        $id = 999999;

        $this->assertDatabaseMissing(
            'standar_kompetensi_jabatan',
            ['id' => $id]
        );

        $this->get(route('skj.show', [
            'skj' => $id,
        ]))->assertNotFound();
    }

    /**
     * Parameter SKJ nonnumerik ditolak oleh route.
     */
    public function test_non_numeric_skj_parameter_returns_not_found(): void
    {
        $this->loginAsAdmin();

        $this->get('/skj/bukan-angka')
            ->assertNotFound();
    }

    /**
     * Membuat dataset untuk pengujian daftar dan filter SKJ.
     *
     * @return array{
     *     pelaksana: KelompokJabatan,
     *     pengawas: KelompokJabatan
     * }
     */
    private function buatDatasetIndex(): array
    {
        $pelaksana = $this->buatKelompokJabatan([
            'kode' => 'TEST-PELAKSANA',
            'nama' => 'Jabatan Pelaksana',
        ]);

        $pengawas = $this->buatKelompokJabatan([
            'kode' => 'TEST-PENGAWAS',
            'nama' => 'Jabatan Pengawas',
        ]);

        $jabatanPelaksana = Jabatan::create([
            'kode' => 'TEST-JAB-PEL',
            'nama' => 'Pengadministrasi Pengujian',
            'kelompok_jabatan_id' => $pelaksana->id,
            'is_active' => true,
        ]);

        $jabatanPengawas = Jabatan::create([
            'kode' => 'TEST-JAB-PENG',
            'nama' => 'Jabatan Pengawas Pengujian',
            'kelompok_jabatan_id' => $pengawas->id,
            'is_active' => true,
        ]);

        $this->buatSkj($pelaksana, [
            'kode' => 'TEST-REF-PEL-V1',
            'nama' => 'SKJ Referensi Pelaksana',
            'jenjang' => 'Pelaksana',
            'versi' => 1,
        ]);

        $this->buatSkj($pelaksana, [
            'kode' => 'TEST-REF-PEL-V2',
            'nama' => 'SKJ Referensi Pelaksana',
            'jenjang' => 'pELAKSANA',
            'versi' => 2,
            'status_verifikasi' => 'terverifikasi',
            'is_active' => true,
        ]);

        $this->buatSkj($pengawas, [
            'kode' => 'TEST-REF-PENG-V1',
            'nama' => 'SKJ Referensi Pengawas',
            'jenjang' => 'Pengawas',
            'status_verifikasi' => 'ditolak',
        ]);

        $this->buatSkj($pelaksana, [
            'kode' => 'TEST-SPEC-PEL-V1',
            'nama' => 'SKJ Spesifik Pengadministrasi',
            'jenis_standar' => 'spesifik',
            'kelompok_jabatan_id' => null,
            'jabatan_id' => $jabatanPelaksana->id,
            'jenjang' => null,
        ]);

        $this->buatSkj($pengawas, [
            'kode' => 'TEST-SPEC-PENG-V1',
            'nama' => 'SKJ Spesifik Pengawas',
            'jenis_standar' => 'spesifik',
            'kelompok_jabatan_id' => $pelaksana->id,
            'jabatan_id' => $jabatanPengawas->id,
            'jenjang' => null,
            'status_verifikasi' => 'terverifikasi',
        ]);

        return [
            'pelaksana' => $pelaksana,
            'pengawas' => $pengawas,
        ];
    }

    /**
     * Daftar SKJ dan statistik global ditampilkan
     * berdasarkan seluruh jenis dan status standar.
     */
    public function test_index_displays_skj_list_and_statistics(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('skj.index'));

        $response->assertOk()
            ->assertViewIs('skj.index')
            ->assertSeeText('Master SKJ');

        $skj = $response->viewData('skj');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $skj
        );

        $this->assertSame(5, $skj->total());

        $this->assertSame([
            'total' => 5,
            'referensi' => 3,
            'spesifik' => 2,
            'draft' => 2,
            'terverifikasi' => 2,
            'ditolak' => 1,
            'aktif' => 1,
            'nonaktif' => 4,
        ], $response->viewData('statistik'));

        $this->assertSame([
            'TEST-REF-PEL-V1',
            'TEST-REF-PEL-V2',
            'TEST-REF-PENG-V1',
            'TEST-SPEC-PEL-V1',
            'TEST-SPEC-PENG-V1',
        ], $skj->getCollection()->pluck('kode')->all());
    }

    /**
     * Statistik global tidak berubah ketika
     * filter versi digunakan.
     */
    public function test_global_statistics_are_not_affected_by_filters(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('skj.index', [
            'versi' => 2,
        ]));

        $response->assertOk();

        $this->assertSame(
            1,
            $response->viewData('skj')->total()
        );

        $this->assertSame([
            'total' => 5,
            'referensi' => 3,
            'spesifik' => 2,
            'draft' => 2,
            'terverifikasi' => 2,
            'ditolak' => 1,
            'aktif' => 1,
            'nonaktif' => 4,
        ], $response->viewData('statistik'));
    }

    /**
     * Pilihan jenjang dan versi tersedia tanpa duplikasi.
     */
    public function test_index_displays_unique_filter_options(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('skj.index'));

        $response->assertOk();

        $this->assertSame(
            ['pelaksana', 'pengawas'],
            $response->viewData('opsiJenjang')
                ->pluck('nilai')
                ->sort()
                ->values()
                ->all()
        );

        $this->assertSame(
            [1, 2],
            $response->viewData('opsiVersi')->all()
        );

        $this->assertCount(
            2,
            $response->viewData('kelompokJabatan')
        );
    }

    /**
     * Skenario pencarian dan kombinasi filter Master SKJ.
     */
    public static function filterSkj(): array
    {
        return [
            'pencarian kode' => [
                ['search' => 'TEST-REF-PEL'],
                [
                    'TEST-REF-PEL-V1',
                    'TEST-REF-PEL-V2',
                ],
            ],

            'pencarian nama' => [
                ['search' => 'Pengadministrasi'],
                ['TEST-SPEC-PEL-V1'],
            ],

            'pencarian tanpa hasil' => [
                ['search' => 'TIDAK-DITEMUKAN'],
                [],
            ],

            'jenis referensi' => [
                ['jenis_standar' => 'referensi'],
                [
                    'TEST-REF-PEL-V1',
                    'TEST-REF-PEL-V2',
                    'TEST-REF-PENG-V1',
                ],
            ],

            'jenis spesifik' => [
                ['jenis_standar' => 'spesifik'],
                [
                    'TEST-SPEC-PEL-V1',
                    'TEST-SPEC-PENG-V1',
                ],
            ],

            'jenjang tanpa membedakan kapitalisasi' => [
                ['jenjang' => '  PELAKSANA  '],
                [
                    'TEST-REF-PEL-V1',
                    'TEST-REF-PEL-V2',
                ],
            ],

            'versi satu' => [
                ['versi' => 1],
                [
                    'TEST-REF-PEL-V1',
                    'TEST-REF-PENG-V1',
                    'TEST-SPEC-PEL-V1',
                    'TEST-SPEC-PENG-V1',
                ],
            ],

            'versi dua' => [
                ['versi' => 2],
                ['TEST-REF-PEL-V2'],
            ],

            'verifikasi draft' => [
                ['status_verifikasi' => 'draft'],
                [
                    'TEST-REF-PEL-V1',
                    'TEST-SPEC-PEL-V1',
                ],
            ],

            'verifikasi terverifikasi' => [
                ['status_verifikasi' => 'terverifikasi'],
                [
                    'TEST-REF-PEL-V2',
                    'TEST-SPEC-PENG-V1',
                ],
            ],

            'verifikasi ditolak' => [
                ['status_verifikasi' => 'ditolak'],
                ['TEST-REF-PENG-V1'],
            ],

            'status aktif' => [
                ['status' => 1],
                ['TEST-REF-PEL-V2'],
            ],

            'status nonaktif' => [
                ['status' => 0],
                [
                    'TEST-REF-PEL-V1',
                    'TEST-REF-PENG-V1',
                    'TEST-SPEC-PEL-V1',
                    'TEST-SPEC-PENG-V1',
                ],
            ],

            'kombinasi filter valid' => [
                [
                    'jenis_standar' => 'referensi',
                    'jenjang' => 'Pelaksana',
                    'versi' => 2,
                    'status_verifikasi' => 'terverifikasi',
                    'status' => 1,
                ],
                ['TEST-REF-PEL-V2'],
            ],

            'kombinasi filter tanpa hasil' => [
                [
                    'jenis_standar' => 'spesifik',
                    'versi' => 2,
                ],
                [],
            ],
        ];
    }

    /**
     * Pencarian dan filter hanya menampilkan
     * SKJ yang sesuai dengan parameter.
     */
    #[DataProvider('filterSkj')]
    public function test_index_filters_skj_correctly(
        array $parameter,
        array $kodeDiharapkan
    ): void {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(
            route('skj.index', $parameter)
        );

        $response->assertOk()
            ->assertViewIs('skj.index')
            ->assertSessionHasNoErrors();

        $skj = $response->viewData('skj');

        $this->assertSame(
            count($kodeDiharapkan),
            $skj->total()
        );

        $this->assertSame(
            $kodeDiharapkan,
            $skj->getCollection()
                ->pluck('kode')
                ->all()
        );

        $this->assertSame(
            5,
            $response->viewData('statistik')['total']
        );
    }

    /**
     * Skenario filter kelompok jabatan.
     */
    public static function filterKelompokSkj(): array
    {
        return [
            'kelompok pelaksana' => [
                'pelaksana',
                [
                    'TEST-REF-PEL-V1',
                    'TEST-REF-PEL-V2',
                    'TEST-SPEC-PEL-V1',
                ],
            ],

            'kelompok pengawas' => [
                'pengawas',
                [
                    'TEST-REF-PENG-V1',
                    'TEST-SPEC-PENG-V1',
                ],
            ],
        ];
    }

    /**
     * Filter kelompok jabatan menggunakan header
     * untuk referensi dan relasi jabatan untuk spesifik.
     */
    #[DataProvider('filterKelompokSkj')]
    public function test_index_filters_by_actual_job_group(
        string $kelompok,
        array $kodeDiharapkan
    ): void {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetIndex();

        $response = $this->get(route('skj.index', [
            'kelompok_jabatan_id' => $dataset[$kelompok]->id,
        ]));

        $response->assertOk()
            ->assertViewIs('skj.index');

        $skj = $response->viewData('skj');

        $this->assertSame(
            count($kodeDiharapkan),
            $skj->total()
        );

        $this->assertSame(
            $kodeDiharapkan,
            $skj->getCollection()
                ->pluck('kode')
                ->all()
        );
    }

    /**
     * Jumlah kompetensi pada daftar SKJ harus
     * sesuai dengan jumlah detail SKJ sebenarnya.
     */
    public function test_index_displays_correct_detail_count(): void
    {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok);

        $kompetensi = Kompetensi::create([
            'kode' => 'TEST-KOMP-001',
            'nama' => 'Kompetensi Pengujian',
            'jenis' => 'manajerial',
            'definisi' => 'Definisi kompetensi pengujian.',
            'sumber_regulasi' => 'Regulasi Pengujian',
            'is_active' => true,
        ]);

        $level = LevelKompetensi::create([
            'kompetensi_id' => $kompetensi->id,
            'level' => 1,
            'deskripsi' => 'Deskripsi Level Pengujian',
            'is_active' => true,
        ]);

        $skj->detailSkj()->create([
            'kompetensi_id' => $kompetensi->id,
            'level_kompetensi_id' => $level->id,
        ]);

        $response = $this->get(route('skj.index'));

        $response->assertOk();

        $item = $response->viewData('skj')
            ->getCollection()
            ->first();

        $this->assertSame(
            $skj->id,
            $item->id
        );

        $this->assertSame(
            1,
            (int) $item->detail_skj_count
        );

        $this->assertDatabaseCount(
            'detail_standar_kompetensi_jabatan',
            1
        );
    }

    /**
     * Membuat 25 fixture SKJ untuk pengujian pagination.
     */
    private function buatDatasetPagination(): KelompokJabatan
    {
        $kelompok = $this->buatKelompokJabatan([
            'kode' => 'TEST-PAGINATION',
            'nama' => 'Kelompok Jabatan Pagination',
        ]);

        foreach (range(25, 1) as $nomor) {
            $target = $nomor <= 15;

            $this->buatSkj($kelompok, [
                'kode' => sprintf('TEST-PAGE-%03d', $nomor),
                'nama' => $target
                    ? 'SKJ Pagination Target'
                    : 'SKJ Pagination Lain',
                'jenjang' => 'Jenjang Pengujian',
                'versi' => $nomor,
                'status_verifikasi' => $target
                    ? 'draft'
                    : 'ditolak',
                'is_active' => false,
            ]);
        }

        return $kelompok;
    }

    /**
     * Skenario halaman pertama hingga halaman
     * di luar jangkauan pagination.
     */
    public static function halamanPaginationSkj(): array
    {
        return [
            'halaman pertama' => [
                1,
                range(1, 10),
            ],

            'halaman kedua' => [
                2,
                range(11, 20),
            ],

            'halaman terakhir' => [
                3,
                range(21, 25),
            ],

            'halaman di luar jangkauan' => [
                4,
                [],
            ],
        ];
    }

    /**
     * Daftar SKJ menggunakan pagination 10 data
     * dengan urutan kode yang konsisten.
     */
    #[DataProvider('halamanPaginationSkj')]
    public function test_index_paginates_skj_in_code_order(
        int $halaman,
        array $nomorDiharapkan
    ): void {
        $this->loginAsAdmin();

        $this->buatDatasetPagination();

        $response = $this->get(route('skj.index', [
            'page' => $halaman,
        ]));

        $response->assertOk()
            ->assertViewIs('skj.index')
            ->assertSessionHasNoErrors();

        $skj = $response->viewData('skj');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $skj
        );

        $kodeDiharapkan = array_map(
            static fn (int $nomor): string => sprintf('TEST-PAGE-%03d', $nomor),
            $nomorDiharapkan
        );

        $this->assertSame(25, $skj->total());

        $this->assertSame(10, $skj->perPage());

        $this->assertSame(3, $skj->lastPage());

        $this->assertSame(
            $halaman,
            $skj->currentPage()
        );

        $this->assertSame(
            $kodeDiharapkan,
            $skj->getCollection()
                ->pluck('kode')
                ->all()
        );

        $this->assertSame(
            25,
            $response->viewData('statistik')['total']
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            25
        );
    }

    /**
     * Skenario retensi filter pada pagination.
     */
    public static function filterPaginationSkj(): array
    {
        return [
            'pencarian' => [false],

            'kombinasi filter' => [true],
        ];
    }

    /**
     * Parameter filter tetap tersedia ketika pengguna
     * berpindah ke halaman berikutnya.
     */
    #[DataProvider('filterPaginationSkj')]
    public function test_index_retains_filters_across_pagination(
        bool $kombinasi
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatDatasetPagination();

        $filter = $kombinasi
            ? [
                'search' => 'Pagination',
                'jenis_standar' => 'referensi',
                'kelompok_jabatan_id' => $kelompok->id,
                'jenjang' => 'Jenjang Pengujian',
                'status_verifikasi' => 'draft',
                'status' => 0,
            ]
            : [
                'search' => 'Pagination Target',
            ];

        $response = $this->get(
            route('skj.index', $filter)
        );

        $response->assertOk()
            ->assertViewIs('skj.index')
            ->assertSessionHasNoErrors();

        $skj = $response->viewData('skj');

        $this->assertSame(15, $skj->total());

        $this->assertSame(2, $skj->lastPage());

        $this->assertSame(1, $skj->currentPage());

        $this->assertSame(
            array_map(
                static fn (int $nomor): string => sprintf('TEST-PAGE-%03d', $nomor),
                range(1, 10)
            ),
            $skj->getCollection()
                ->pluck('kode')
                ->all()
        );

        $urlHalamanBerikutnya = $skj->nextPageUrl();

        $this->assertNotNull($urlHalamanBerikutnya);

        $response->assertSee($urlHalamanBerikutnya);

        parse_str(
            parse_url(
                $urlHalamanBerikutnya,
                PHP_URL_QUERY
            ) ?? '',
            $parameterUrl
        );

        foreach ($filter as $nama => $nilai) {
            $this->assertSame(
                (string) $nilai,
                $parameterUrl[$nama] ?? null
            );
        }

        $this->assertSame(
            '2',
            $parameterUrl['page'] ?? null
        );

        // Mengikuti URL pagination yang benar-benar dihasilkan.
        $responseBerikutnya = $this->get(
            $urlHalamanBerikutnya
        );

        $responseBerikutnya->assertOk()
            ->assertViewIs('skj.index')
            ->assertSessionHasNoErrors();

        $skjBerikutnya = $responseBerikutnya->viewData('skj');

        $this->assertSame(
            2,
            $skjBerikutnya->currentPage()
        );

        $this->assertSame(
            15,
            $skjBerikutnya->total()
        );

        $this->assertSame(
            array_map(
                static fn (int $nomor): string => sprintf('TEST-PAGE-%03d', $nomor),
                range(11, 15)
            ),
            $skjBerikutnya->getCollection()
                ->pluck('kode')
                ->all()
        );

        $this->assertNull(
            $skjBerikutnya->nextPageUrl()
        );

        $this->assertSame(
            25,
            $responseBerikutnya->viewData('statistik')['total']
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            25
        );
    }

    /**
     * Skenario parameter filter Master SKJ
     * yang tidak memenuhi aturan validasi.
     */
    public static function filterSkjTidakValid(): array
    {
        return [
            'pencarian melebihi batas' => [
                ['search' => str_repeat('A', 151)],
                'search',
                'max.string',
                ['max' => 150],
            ],

            'pencarian berupa array' => [
                ['search' => ['SKJ']],
                'search',
                'string',
            ],

            'jenis standar tidak valid' => [
                ['jenis_standar' => 'tidak_valid'],
                'jenis_standar',
                'in',
            ],

            'jenis standar berupa array' => [
                ['jenis_standar' => ['referensi']],
                'jenis_standar',
                'string',
            ],

            'kelompok jabatan bukan integer' => [
                ['kelompok_jabatan_id' => 'abc'],
                'kelompok_jabatan_id',
                'integer',
            ],

            'kelompok jabatan bernilai nol' => [
                ['kelompok_jabatan_id' => 0],
                'kelompok_jabatan_id',
                'min.numeric',
                ['min' => 1],
            ],

            'kelompok jabatan tidak ditemukan' => [
                ['kelompok_jabatan_id' => 999999],
                'kelompok_jabatan_id',
                'exists',
            ],

            'jenjang melebihi batas' => [
                ['jenjang' => str_repeat('A', 51)],
                'jenjang',
                'max.string',
                ['max' => 50],
            ],

            'jenjang berupa array' => [
                ['jenjang' => ['Pelaksana']],
                'jenjang',
                'string',
            ],

            'versi bernilai nol' => [
                ['versi' => 0],
                'versi',
                'min.numeric',
                ['min' => 1],
            ],

            'versi bernilai negatif' => [
                ['versi' => -1],
                'versi',
                'min.numeric',
                ['min' => 1],
            ],

            'versi berupa bilangan desimal' => [
                ['versi' => '1.5'],
                'versi',
                'integer',
            ],

            'versi melebihi batas' => [
                ['versi' => '4294967296'],
                'versi',
                'max.numeric',
                ['max' => 4294967295],
            ],

            'status verifikasi tidak valid' => [
                ['status_verifikasi' => 'tidak_valid'],
                'status_verifikasi',
                'in',
            ],

            'status verifikasi berupa array' => [
                ['status_verifikasi' => ['draft']],
                'status_verifikasi',
                'string',
            ],

            'status keaktifan tidak valid' => [
                ['status' => 2],
                'status',
                'in',
            ],

            'status keaktifan berupa array' => [
                ['status' => [0, 1]],
                'status',
                'in',
            ],

            'kombinasi filter tidak valid' => [
                [
                    'search' => 'Pelaksana',
                    'jenis_standar' => 'referensi',
                    'versi' => 0,
                    'status_verifikasi' => 'draft',
                    'status' => 0,
                ],
                'versi',
                'min.numeric',
                ['min' => 1],
            ],
        ];
    }

    /**
     * Parameter filter tidak valid ditolak
     * melalui mekanisme validasi Laravel.
     */
    #[DataProvider('filterSkjTidakValid')]
    public function test_index_rejects_invalid_filters(
        array $parameter,
        string $field,
        string $aturan,
        array $pengganti = []
    ): void {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $kunciAtribut = 'validation.attributes.'.$field;

        $atribut = __($kunciAtribut);

        if ($atribut === $kunciAtribut) {
            $atribut = str_replace('_', ' ', $field);
        }

        $pesanDiharapkan = __('validation.'.$aturan, [
            'attribute' => $atribut,
            ...$pengganti,
        ]);

        $response = $this
            ->from(route('skj.index'))
            ->get(route('skj.index', $parameter));

        $response
            ->assertRedirect(route('skj.index'))
            ->assertSessionHasErrors([
                $field => $pesanDiharapkan,
            ]);

        $this->assertSame(
            [$field],
            array_keys(
                session('errors')
                    ->getBag('default')
                    ->messages()
            )
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            5
        );
    }

    /**
     * Seluruh filter bersifat opsional.
     */
    public function test_index_accepts_empty_filters(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('skj.index', [
            'search' => '',
            'jenis_standar' => '',
            'kelompok_jabatan_id' => '',
            'jenjang' => '',
            'versi' => '',
            'status_verifikasi' => '',
            'status' => '',
        ]));

        $response->assertOk()
            ->assertViewIs('skj.index')
            ->assertSessionHasNoErrors();

        $skj = $response->viewData('skj');

        $this->assertSame(
            5,
            $skj->total()
        );

        $this->assertSame([
            'TEST-REF-PEL-V1',
            'TEST-REF-PEL-V2',
            'TEST-REF-PENG-V1',
            'TEST-SPEC-PEL-V1',
            'TEST-SPEC-PENG-V1',
        ], $skj->getCollection()
            ->pluck('kode')
            ->all());

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            5
        );
    }

    /**
     * Nilai tepat pada batas maksimum
     * aturan validasi tetap diterima.
     */
    public function test_index_accepts_maximum_filter_values(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('skj.index', [
            'search' => str_repeat('A', 150),
            'jenjang' => str_repeat('A', 50),
            'versi' => '4294967295',
        ]));

        $response->assertOk()
            ->assertViewIs('skj.index')
            ->assertSessionHasNoErrors();

        $this->assertSame(
            0,
            $response->viewData('skj')->total()
        );

        $this->assertSame(
            5,
            $response->viewData('statistik')['total']
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            5
        );
    }

    /**
     * Detail SKJ referensi menampilkan identitas,
     * sumber regulasi, periode dan verifikator.
     */
    public function test_show_displays_reference_skj_information(): void
    {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan([
            'kode' => 'TEST-DETAIL-REF',
            'nama' => 'Kelompok Referensi Pengujian',
        ]);

        $verifikator = User::factory()->create([
            'name' => 'Verifikator Pengujian SKJ',
        ]);

        $skj = $this->buatSkj($kelompok, [
            'kode' => 'TEST-DETAIL-REF-V2',
            'nama' => 'SKJ Referensi Detail Pengujian',
            'jenjang' => 'Pelaksana',
            'versi' => 2,
            'sumber_regulasi' => 'Regulasi Dummy Nomor 123 Tahun 2025',
            'referensi_lampiran' => 'Lampiran IV Halaman 20',
            'url_dokumen' => 'https://example.test/regulasi-skj.pdf',
            'tanggal_berlaku' => '2025-01-01',
            'tanggal_berakhir' => '2030-12-31',
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => $verifikator->id,
            'diverifikasi_pada' => '2025-01-20 09:30:00',
            'keterangan' => 'Keterangan detail SKJ pengujian.',
            'is_active' => true,
        ]);

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSeeText('Detail Master SKJ')
            ->assertSeeText($skj->kode)
            ->assertSeeText($skj->nama)
            ->assertSeeText($kelompok->nama)
            ->assertSeeText('Pelaksana')
            ->assertSeeText($skj->sumber_regulasi)
            ->assertSeeText($skj->referensi_lampiran)
            ->assertSeeText('Buka Dokumen Sumber')
            ->assertSee($skj->url_dokumen)
            ->assertSeeText('01-01-2025')
            ->assertSeeText('31-12-2030')
            ->assertSeeText($verifikator->name)
            ->assertSeeText('Terverifikasi')
            ->assertSeeText($skj->keterangan);

        $data = $response->viewData('skj');

        $this->assertTrue($data->is($skj));

        $this->assertSame(2, $data->versi);

        $this->assertTrue(
            $data->kelompokJabatan->is($kelompok)
        );

        $this->assertTrue(
            $data->verifikator->is($verifikator)
        );

        $this->assertNull($data->jabatan);

        $this->assertSame(
            'terverifikasi',
            $data->status_verifikasi
        );

        $this->assertTrue($data->is_active);

        $this->assertSame(
            '2025-01-20 09:30:00',
            $data->diverifikasi_pada->format('Y-m-d H:i:s')
        );
    }

    /**
     * Detail SKJ spesifik menggunakan kelompok
     * jabatan dari relasi jabatan sebenarnya.
     */
    public function test_show_displays_actual_specific_job(): void
    {
        $this->loginAsAdmin();

        $kelompokHeader = $this->buatKelompokJabatan([
            'kode' => 'TEST-HEADER',
            'nama' => 'Kelompok Header Pengujian',
        ]);

        $kelompokAktual = $this->buatKelompokJabatan([
            'kode' => 'TEST-AKTUAL',
            'nama' => 'Kelompok Jabatan Aktual',
        ]);

        $jabatan = Jabatan::create([
            'kode' => 'TEST-DETAIL-JAB',
            'nama' => 'Jabatan Spesifik Pengujian',
            'kelompok_jabatan_id' => $kelompokAktual->id,
            'is_active' => true,
        ]);

        $skj = $this->buatSkj($kelompokHeader, [
            'kode' => 'TEST-DETAIL-SPEC-V1',
            'nama' => 'SKJ Spesifik Detail Pengujian',
            'jenis_standar' => 'spesifik',
            'jabatan_id' => $jabatan->id,
            'jenjang' => null,
        ]);

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSeeText($skj->kode)
            ->assertSeeText($skj->nama)
            ->assertSeeText('Spesifik')
            ->assertSeeText($jabatan->nama)
            ->assertSeeText($kelompokAktual->nama)
            ->assertDontSeeText($kelompokHeader->nama);

        $data = $response->viewData('skj');

        $this->assertSame(
            'spesifik',
            $data->jenis_standar
        );

        $this->assertTrue(
            $data->jabatan->is($jabatan)
        );

        $this->assertTrue(
            $data->jabatan->kelompokJabatan
                ->is($kelompokAktual)
        );
    }

    /**
     * Kompetensi, level dan deskripsi ditampilkan
     * sesuai data dengan urutan kode kompetensi.
     */
    public function test_show_displays_ordered_competency_details(): void
    {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok);

        $dataset = [
            [
                'SK.01',
                'Perekat Bangsa',
                'sosial_kultural',
                1,
                'Deskripsi Perekat Bangsa Pengujian',
            ],
            [
                'M.02',
                'Kerja Sama',
                'manajerial',
                2,
                'Deskripsi Kerja Sama Pengujian',
            ],
            [
                'M.01',
                'Integritas',
                'manajerial',
                3,
                'Deskripsi Integritas Pengujian',
            ],
        ];

        foreach ($dataset as [
            $kode,
            $nama,
            $jenis,
            $nomorLevel,
            $deskripsi,
        ]) {
            $kompetensi = Kompetensi::create([
                'kode' => $kode,
                'nama' => $nama,
                'jenis' => $jenis,
                'definisi' => 'Definisi kompetensi pengujian.',
                'sumber_regulasi' => 'Regulasi Pengujian',
                'is_active' => true,
            ]);

            $level = LevelKompetensi::create([
                'kompetensi_id' => $kompetensi->id,
                'level' => $nomorLevel,
                'deskripsi' => $deskripsi,
                'is_active' => true,
            ]);

            $skj->detailSkj()->create([
                'kompetensi_id' => $kompetensi->id,
                'level_kompetensi_id' => $level->id,
            ]);
        }

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSeeText('Daftar Standar Kompetensi')
            ->assertSeeTextInOrder([
                'M.01',
                'Integritas',
                'M.02',
                'Kerja Sama',
                'SK.01',
                'Perekat Bangsa',
            ])
            ->assertSeeText('Deskripsi Integritas Pengujian')
            ->assertSeeText('Deskripsi Kerja Sama Pengujian')
            ->assertSeeText('Deskripsi Perekat Bangsa Pengujian')
            ->assertSeeText('Level 3')
            ->assertSeeText('Level 2')
            ->assertSeeText('Level 1');

        $detail = $response->viewData('skj')->detailSkj;

        $this->assertCount(3, $detail);

        $this->assertSame([
            'M.01',
            'M.02',
            'SK.01',
        ], $detail->pluck('kompetensi.kode')->all());

        $this->assertSame(
            [3, 2, 1],
            $detail->map(
                fn ($item): int => (int) $item->levelKompetensi->level
            )->all()
        );

        foreach ($detail as $item) {
            $this->assertSame(
                $item->kompetensi_id,
                $item->levelKompetensi->kompetensi_id
            );
        }

        $this->assertDatabaseCount(
            'detail_standar_kompetensi_jabatan',
            3
        );
    }

    /**
     * Halaman detail tetap dapat ditampilkan
     * untuk SKJ tanpa detail kompetensi.
     */
    public function test_show_accepts_skj_without_competency_details(): void
    {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok);

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSeeText($skj->kode)
            ->assertSeeText('Daftar Standar Kompetensi');

        $this->assertCount(
            0,
            $response->viewData('skj')->detailSkj
        );

        $this->assertDatabaseCount(
            'detail_standar_kompetensi_jabatan',
            0
        );
    }

    /**
     * Kombinasi status untuk peringatan
     * keaktifan standar kompetensi.
     */
    public static function statusPeringatanSkj(): array
    {
        return [
            'draft nonaktif' => [
                'draft',
                false,
                true,
            ],

            'draft aktif' => [
                'draft',
                true,
                true,
            ],

            'terverifikasi nonaktif' => [
                'terverifikasi',
                false,
                true,
            ],

            'terverifikasi aktif' => [
                'terverifikasi',
                true,
                false,
            ],

            'ditolak nonaktif' => [
                'ditolak',
                false,
                true,
            ],
        ];
    }

    /**
     * Peringatan muncul apabila SKJ belum memenuhi
     * kombinasi status terverifikasi dan aktif.
     */
    #[DataProvider('statusPeringatanSkj')]
    public function test_show_displays_appropriate_status_warning(
        string $status,
        bool $aktif,
        bool $tampilkanPeringatan
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok, [
            'status_verifikasi' => $status,
            'is_active' => $aktif,
        ]);

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show');

        $pesan = 'SKJ ini belum memenuhi kombinasi status terverifikasi dan aktif.';

        if ($tampilkanPeringatan) {
            $response->assertSeeText($pesan);
        } else {
            $response->assertDontSeeText($pesan);
        }

        $data = $response->viewData('skj');

        $this->assertSame(
            $status,
            $data->status_verifikasi
        );

        $this->assertSame(
            $aktif,
            $data->is_active
        );
    }

    /**
     * Posisi versi referensi yang sedang ditampilkan.
     */
    public static function versiReferensiDitampilkan(): array
    {
        return [
            'versi terlama' => [1],

            'versi tengah' => [2],

            'versi tertinggi' => [3],
        ];
    }

    /**
     * Riwayat referensi hanya menampilkan keluarga
     * SKJ dengan kelompok dan jenjang yang sama.
     */
    #[DataProvider('versiReferensiDitampilkan')]
    public function test_show_displays_correct_reference_version_history(
        int $versiDitampilkan
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan([
            'kode' => 'TEST-RIWAYAT-REF',
            'nama' => 'Kelompok Riwayat Referensi',
        ]);

        $kelompokLain = $this->buatKelompokJabatan([
            'kode' => 'TEST-RIWAYAT-LAIN',
            'nama' => 'Kelompok Riwayat Lain',
        ]);

        // Urutan penyimpanan sengaja tidak berdasarkan versi.
        $v2 = $this->buatSkj($kelompok, [
            'kode' => 'TEST-RIWAYAT-REF-V2',
            'jenjang' => '  pELAKSANA  ',
            'versi' => 2,
        ]);

        $v1 = $this->buatSkj($kelompok, [
            'kode' => 'TEST-RIWAYAT-REF-V1',
            'jenjang' => 'Pelaksana',
            'versi' => 1,
            'status_verifikasi' => 'terverifikasi',
            'is_active' => true,
        ]);

        $v3 = $this->buatSkj($kelompok, [
            'kode' => 'TEST-RIWAYAT-REF-V3',
            'jenjang' => 'PELAKSANA',
            'versi' => 3,
        ]);

        // Kelompok berbeda, jenjang sama.
        $skjKelompokLain = $this->buatSkj($kelompokLain, [
            'kode' => 'TEST-LUAR-KELOMPOK',
            'jenjang' => 'Pelaksana',
            'versi' => 4,
        ]);

        // Kelompok sama, jenjang berbeda.
        $skjJenjangLain = $this->buatSkj($kelompok, [
            'kode' => 'TEST-LUAR-JENJANG',
            'jenjang' => 'Pengawas',
            'versi' => 5,
        ]);

        $jabatan = Jabatan::create([
            'kode' => 'TEST-RIWAYAT-JAB',
            'nama' => 'Jabatan Riwayat Pengujian',
            'kelompok_jabatan_id' => $kelompok->id,
            'is_active' => true,
        ]);

        // Kelompok dan jenjang sama, jenis SKJ berbeda.
        $skjSpesifik = $this->buatSkj($kelompok, [
            'kode' => 'TEST-LUAR-JENIS',
            'jenis_standar' => 'spesifik',
            'jabatan_id' => $jabatan->id,
            'jenjang' => 'Pelaksana',
            'versi' => 6,
        ]);

        $versi = [
            1 => $v1,
            2 => $v2,
            3 => $v3,
        ];

        $skj = $versi[$versiDitampilkan];

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSessionHasNoErrors()
            ->assertSeeText('Riwayat Versi SKJ')
            ->assertDontSeeText($skjKelompokLain->kode)
            ->assertDontSeeText($skjJenjangLain->kode)
            ->assertDontSeeText($skjSpesifik->kode);

        $riwayat = $response->viewData('riwayatVersi');

        $this->assertSame(
            [$v3->id, $v2->id, $v1->id],
            $riwayat->pluck('id')->all()
        );

        $this->assertSame(
            [3, 2, 1],
            $riwayat->pluck('versi')->all()
        );

        $this->assertTrue(
            $response->viewData('skj')->is($skj)
        );

        // Versi tertinggi tidak otomatis menjadi aktif.
        $this->assertFalse($riwayat->first()->is_active);

        $this->assertSame(
            'draft',
            $riwayat->first()->status_verifikasi
        );

        $this->assertTrue($riwayat->last()->is_active);

        // Memeriksa penempatan label pada riwayat.
        $urutanTampilan = [
            'Riwayat Versi SKJ',
            'Versi tertinggi',
        ];

        foreach ([$v3, $v2, $v1] as $item) {
            $urutanTampilan[] = $item->kode;

            if ($item->is($skj)) {
                $urutanTampilan[] = 'Sedang Ditampilkan';
            }
        }

        $response->assertSeeTextInOrder(
            $urutanTampilan
        );

        $opsiDiharapkan = collect([$v3, $v2, $v1])
            ->reject(
                fn (StandarKompetensiJabatan $item): bool => $item->is($skj)
            )
            ->pluck('id')
            ->values()
            ->all();

        $this->assertSame(
            $opsiDiharapkan,
            $response->viewData('opsiPembanding')
                ->pluck('id')
                ->all()
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            6
        );
    }

    /**
     * Riwayat spesifik dikelompokkan berdasarkan
     * jabatan, bukan kelompok header maupun jenjang.
     */
    public function test_show_displays_correct_specific_version_history(): void
    {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan([
            'kode' => 'TEST-RIWAYAT-SPEC',
            'nama' => 'Kelompok Riwayat Spesifik',
        ]);

        $kelompokHeaderLain = $this->buatKelompokJabatan([
            'kode' => 'TEST-HEADER-LAIN',
            'nama' => 'Kelompok Header Lain',
        ]);

        $jabatan = Jabatan::create([
            'kode' => 'TEST-SPEC-RIWAYAT-001',
            'nama' => 'Jabatan Spesifik Pertama',
            'kelompok_jabatan_id' => $kelompok->id,
            'is_active' => true,
        ]);

        $jabatanLain = Jabatan::create([
            'kode' => 'TEST-SPEC-RIWAYAT-002',
            'nama' => 'Jabatan Spesifik Kedua',
            'kelompok_jabatan_id' => $kelompok->id,
            'is_active' => true,
        ]);

        $v1 = $this->buatSkj($kelompok, [
            'kode' => 'TEST-RIWAYAT-SPEC-V1',
            'jenis_standar' => 'spesifik',
            'kelompok_jabatan_id' => null,
            'jabatan_id' => $jabatan->id,
            'jenjang' => null,
            'versi' => 1,
        ]);

        $v2 = $this->buatSkj($kelompokHeaderLain, [
            'kode' => 'TEST-RIWAYAT-SPEC-V2',
            'jenis_standar' => 'spesifik',
            'jabatan_id' => $jabatan->id,
            'jenjang' => 'Jenjang Spesifik',
            'versi' => 2,
        ]);

        // Kelompok sama, tetapi jabatan berbeda.
        $skjJabatanLain = $this->buatSkj($kelompok, [
            'kode' => 'TEST-SPEC-JABATAN-LAIN',
            'jenis_standar' => 'spesifik',
            'jabatan_id' => $jabatanLain->id,
            'jenjang' => null,
            'versi' => 3,
        ]);

        $skjReferensi = $this->buatSkj($kelompok, [
            'kode' => 'TEST-REF-RIWAYAT-LAIN',
            'jenjang' => 'Pelaksana',
            'versi' => 4,
        ]);

        $response = $this->get(
            route('skj.show', $v2)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSessionHasNoErrors()
            ->assertSeeText($jabatan->nama)
            ->assertSeeTextInOrder([
                'Riwayat Versi SKJ',
                'Versi tertinggi',
                $v2->kode,
                'Sedang Ditampilkan',
                $v1->kode,
            ])
            ->assertDontSeeText($skjJabatanLain->kode)
            ->assertDontSeeText($skjReferensi->kode);

        $riwayat = $response->viewData('riwayatVersi');

        $this->assertSame(
            [$v2->id, $v1->id],
            $riwayat->pluck('id')->all()
        );

        $this->assertSame(
            [2, 1],
            $riwayat->pluck('versi')->all()
        );

        $this->assertSame(
            [$v1->id],
            $response->viewData('opsiPembanding')
                ->pluck('id')
                ->all()
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            4
        );
    }

    /**
     * SKJ satu versi tetap mempunyai riwayat,
     * tetapi belum mempunyai versi pembanding.
     */
    public function test_show_handles_single_version_history(): void
    {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok);

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSessionHasNoErrors()
            ->assertSeeTextInOrder([
                'Riwayat Versi SKJ',
                'Versi tertinggi',
                $skj->kode,
                'Sedang Ditampilkan',
            ]);

        $this->assertSame(
            [$skj->id],
            $response->viewData('riwayatVersi')
                ->pluck('id')
                ->all()
        );

        $this->assertCount(
            0,
            $response->viewData('opsiPembanding')
        );

        $this->assertNull(
            $response->viewData('pembanding')
        );

        $this->assertNull(
            $response->viewData('versiLama')
        );

        $this->assertNull(
            $response->viewData('versiBaru')
        );

        $this->assertNull(
            $response->viewData('perbandingan')
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            1
        );
    }

    /**
     * Fixture untuk pengujian seluruh jenis
     * perubahan isi antarversi SKJ.
     */
    private function buatDatasetPerbandinganSkj(): array
    {
        $kelompok = $this->buatKelompokJabatan([
            'kode' => 'TEST-PERBANDINGAN',
            'nama' => 'Kelompok Perbandingan SKJ',
        ]);

        $lama = $this->buatSkj($kelompok, [
            'kode' => 'TEST-BANDING-V1',
            'nama' => 'SKJ Pembanding Lama',
            'jenjang' => 'Pelaksana',
            'versi' => 1,
            'sumber_regulasi' => 'Regulasi Dummy Lama',
            'referensi_lampiran' => 'Lampiran Lama',
            'url_dokumen' => 'https://example.test/skj-lama.pdf',
            'tanggal_berlaku' => '2024-01-01',
            'tanggal_berakhir' => '2030-12-31',
            'status_verifikasi' => 'terverifikasi',
            'is_active' => true,
            'keterangan' => 'Catatan Lama',
        ]);

        $baru = $this->buatSkj($kelompok, [
            'kode' => 'TEST-BANDING-V2',
            'nama' => 'SKJ Pembanding Baru',
            'jenjang' => 'pELAKSANA',
            'versi' => 2,
            'sumber_regulasi' => 'Regulasi Dummy Baru',
            'referensi_lampiran' => 'Lampiran Baru',
            'url_dokumen' => 'https://example.test/skj-baru.pdf',
            'tanggal_berlaku' => '2025-01-01',
            'tanggal_berakhir' => null,
            'status_verifikasi' => 'draft',
            'is_active' => false,
            'keterangan' => 'Catatan Baru',
        ]);

        $dataset = [
            ['SK.01', 'Perekat Bangsa', 'sosial_kultural', null, 1],
            ['M.03', 'Komunikasi', 'manajerial', 2, null],
            ['M.02', 'Kerja Sama', 'manajerial', 1, 2],
            ['M.01', 'Integritas', 'manajerial', 1, 1],
        ];

        foreach ($dataset as [
            $kode,
            $nama,
            $jenis,
            $levelLama,
            $levelBaru,
        ]) {
            $kompetensi = Kompetensi::create([
                'kode' => $kode,
                'nama' => $nama,
                'jenis' => $jenis,
                'definisi' => 'Definisi kompetensi pengujian.',
                'sumber_regulasi' => 'Regulasi Pengujian',
                'is_active' => true,
            ]);

            $daftarLevel = [];

            foreach (array_unique([$levelLama, $levelBaru]) as $nomor) {
                if ($nomor === null) {
                    continue;
                }

                $daftarLevel[$nomor] = LevelKompetensi::create([
                    'kompetensi_id' => $kompetensi->id,
                    'level' => $nomor,
                    'deskripsi' => 'Deskripsi level '.$nomor,
                    'is_active' => true,
                ]);
            }

            if ($levelLama !== null) {
                $lama->detailSkj()->create([
                    'kompetensi_id' => $kompetensi->id,
                    'level_kompetensi_id' => $daftarLevel[$levelLama]->id,
                ]);
            }

            if ($levelBaru !== null) {
                $baru->detailSkj()->create([
                    'kompetensi_id' => $kompetensi->id,
                    'level_kompetensi_id' => $daftarLevel[$levelBaru]->id,
                ]);
            }
        }

        return [
            'lama' => $lama,
            'baru' => $baru,
        ];
    }

    /**
     * Perbandingan harus konsisten dari versi lama
     * menuju versi baru pada kedua arah permintaan.
     */
    public static function arahPerbandinganSkj(): array
    {
        return [
            'versi lama dibandingkan versi baru' => [
                'lama',
                'baru',
            ],

            'versi baru dibandingkan versi lama' => [
                'baru',
                'lama',
            ],
        ];
    }

    /**
     * Memastikan perubahan atribut dan kompetensi
     * dihitung dan ditampilkan dengan benar.
     */
    #[DataProvider('arahPerbandinganSkj')]
    public function test_show_compares_version_content_correctly(
        string $ditampilkan,
        string $dibandingkan
    ): void {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetPerbandinganSkj();

        $response = $this->get(route('skj.show', [
            'skj' => $dataset[$ditampilkan]->id,
            'bandingkan_dengan' => $dataset[$dibandingkan]->id,
        ]));

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSessionHasNoErrors()
            ->assertSeeText('Perbandingan Isi Antarversi SKJ')
            ->assertSeeTextInOrder([
                'Perubahan Atribut dan Regulasi',
                'Regulasi Dummy Lama',
                'Regulasi Dummy Baru',
                'Perbandingan Standar Kompetensi',
                'M.01',
                'M.02',
                'M.03',
                'SK.01',
            ]);

        $this->assertTrue(
            $response->viewData('skj')
                ->is($dataset[$ditampilkan])
        );

        $this->assertTrue(
            $response->viewData('pembanding')
                ->is($dataset[$dibandingkan])
        );

        $this->assertTrue(
            $response->viewData('versiLama')
                ->is($dataset['lama'])
        );

        $this->assertTrue(
            $response->viewData('versiBaru')
                ->is($dataset['baru'])
        );

        $hasil = $response->viewData('perbandingan');

        $this->assertSame([
            [
                'label' => 'Kode SKJ',
                'lama' => 'TEST-BANDING-V1',
                'baru' => 'TEST-BANDING-V2',
            ],
            [
                'label' => 'Nama SKJ',
                'lama' => 'SKJ Pembanding Lama',
                'baru' => 'SKJ Pembanding Baru',
            ],
            [
                'label' => 'Jenjang',
                'lama' => 'Pelaksana',
                'baru' => 'pELAKSANA',
            ],
            [
                'label' => 'Sumber Regulasi',
                'lama' => 'Regulasi Dummy Lama',
                'baru' => 'Regulasi Dummy Baru',
            ],
            [
                'label' => 'Referensi Lampiran',
                'lama' => 'Lampiran Lama',
                'baru' => 'Lampiran Baru',
            ],
            [
                'label' => 'Dokumen Sumber',
                'lama' => 'https://example.test/skj-lama.pdf',
                'baru' => 'https://example.test/skj-baru.pdf',
            ],
            [
                'label' => 'Tanggal Berlaku',
                'lama' => '01-01-2024',
                'baru' => '01-01-2025',
            ],
            [
                'label' => 'Tanggal Berakhir',
                'lama' => '31-12-2030',
                'baru' => '',
            ],
            [
                'label' => 'Status Verifikasi',
                'lama' => 'Terverifikasi',
                'baru' => 'Draft',
            ],
            [
                'label' => 'Status Keaktifan',
                'lama' => 'Aktif',
                'baru' => 'Nonaktif',
            ],
            [
                'label' => 'Keterangan',
                'lama' => 'Catatan Lama',
                'baru' => 'Catatan Baru',
            ],
        ], $hasil['atribut']);

        $this->assertSame([
            [
                'kode' => 'M.01',
                'nama' => 'Integritas',
                'level_lama' => 1,
                'level_baru' => 1,
                'status' => 'tetap',
            ],
            [
                'kode' => 'M.02',
                'nama' => 'Kerja Sama',
                'level_lama' => 1,
                'level_baru' => 2,
                'status' => 'level_berubah',
            ],
            [
                'kode' => 'M.03',
                'nama' => 'Komunikasi',
                'level_lama' => 2,
                'level_baru' => null,
                'status' => 'dihapus',
            ],
            [
                'kode' => 'SK.01',
                'nama' => 'Perekat Bangsa',
                'level_lama' => null,
                'level_baru' => 1,
                'status' => 'ditambahkan',
            ],
        ], $hasil['kompetensi']);

        $this->assertSame([
            'atribut_berubah' => 11,
            'ditambahkan' => 1,
            'dihapus' => 1,
            'level_berubah' => 1,
            'tetap' => 1,
            'jumlah_lama' => 3,
            'jumlah_baru' => 3,
        ], $hasil['ringkasan']);

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            2
        );

        $this->assertDatabaseCount(
            'detail_standar_kompetensi_jabatan',
            6
        );
    }

    /**
     * Skenario tanpa perubahan kompetensi.
     */
    public static function kondisiKompetensiTidakBerubah(): array
    {
        return [
            'kompetensi tetap' => [true],

            'kedua versi tanpa kompetensi' => [false],
        ];
    }

    /**
     * Tidak boleh ada perubahan kompetensi palsu
     * ketika kedua versi memiliki isi yang sama.
     */
    #[DataProvider('kondisiKompetensiTidakBerubah')]
    public function test_show_compares_versions_without_competency_changes(
        bool $denganKompetensi
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $lama = $this->buatSkj($kelompok, [
            'kode' => 'TEST-TETAP-V1',
            'versi' => 1,
            'keterangan' => '  Keterangan sama  ',
        ]);

        $baru = $this->buatSkj($kelompok, [
            'kode' => 'TEST-TETAP-V2',
            'versi' => 2,
            'keterangan' => 'Keterangan sama',
        ]);

        $expectedKompetensi = [];

        if ($denganKompetensi) {
            $kompetensi = Kompetensi::create([
                'kode' => 'M.01',
                'nama' => 'Integritas',
                'jenis' => 'manajerial',
                'definisi' => 'Definisi Integritas Pengujian',
                'sumber_regulasi' => 'Regulasi Pengujian',
                'is_active' => true,
            ]);

            $level = LevelKompetensi::create([
                'kompetensi_id' => $kompetensi->id,
                'level' => 1,
                'deskripsi' => 'Deskripsi Integritas Pengujian',
                'is_active' => true,
            ]);

            foreach ([$lama, $baru] as $skj) {
                $skj->detailSkj()->create([
                    'kompetensi_id' => $kompetensi->id,
                    'level_kompetensi_id' => $level->id,
                ]);
            }

            $expectedKompetensi = [
                [
                    'kode' => 'M.01',
                    'nama' => 'Integritas',
                    'level_lama' => 1,
                    'level_baru' => 1,
                    'status' => 'tetap',
                ],
            ];
        }

        $response = $this->get(route('skj.show', [
            'skj' => $baru->id,
            'bandingkan_dengan' => $lama->id,
        ]));

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSessionHasNoErrors()
            ->assertSeeText(
                'Tidak terdapat perubahan susunan kompetensi maupun level standar di antara kedua versi SKJ.'
            );

        $hasil = $response->viewData('perbandingan');

        $jumlah = $denganKompetensi ? 1 : 0;

        // Spasi di awal atau akhir keterangan diabaikan.
        $this->assertSame([
            [
                'label' => 'Kode SKJ',
                'lama' => 'TEST-TETAP-V1',
                'baru' => 'TEST-TETAP-V2',
            ],
        ], $hasil['atribut']);

        $this->assertSame(
            $expectedKompetensi,
            $hasil['kompetensi']
        );

        $this->assertSame([
            'atribut_berubah' => 1,
            'ditambahkan' => 0,
            'dihapus' => 0,
            'level_berubah' => 0,
            'tetap' => $jumlah,
            'jumlah_lama' => $jumlah,
            'jumlah_baru' => $jumlah,
        ], $hasil['ringkasan']);

        $this->assertDatabaseCount(
            'detail_standar_kompetensi_jabatan',
            $jumlah * 2
        );
    }

    /**
     * Fixture untuk pemilihan dan validasi
     * versi pembanding Master SKJ.
     */
    private function buatDatasetPilihanPembandingSkj(): array
    {
        $kelompok = $this->buatKelompokJabatan([
            'kode' => 'TEST-PILIHAN',
            'nama' => 'Kelompok Pilihan Pembanding',
        ]);

        $kelompokLain = $this->buatKelompokJabatan([
            'kode' => 'TEST-PILIHAN-LAIN',
            'nama' => 'Kelompok Pembanding Lain',
        ]);

        $jabatan = Jabatan::create([
            'kode' => 'TEST-PILIHAN-JAB-1',
            'nama' => 'Jabatan Pembanding Pertama',
            'kelompok_jabatan_id' => $kelompok->id,
            'is_active' => true,
        ]);

        $jabatanLain = Jabatan::create([
            'kode' => 'TEST-PILIHAN-JAB-2',
            'nama' => 'Jabatan Pembanding Kedua',
            'kelompok_jabatan_id' => $kelompok->id,
            'is_active' => true,
        ]);

        return [
            'v1' => $this->buatSkj($kelompok, [
                'kode' => 'TEST-PILIHAN-V1',
                'jenjang' => 'Pelaksana',
                'versi' => 1,
            ]),

            'v2' => $this->buatSkj($kelompok, [
                'kode' => 'TEST-PILIHAN-V2',
                'jenjang' => '  pELAKSANA  ',
                'versi' => 2,
            ]),

            'v4' => $this->buatSkj($kelompok, [
                'kode' => 'TEST-PILIHAN-V4',
                'jenjang' => 'PELAKSANA',
                'versi' => 4,
            ]),

            'kelompok_lain' => $this->buatSkj($kelompokLain, [
                'kode' => 'TEST-PILIHAN-KELOMPOK-LAIN',
                'jenjang' => 'Pelaksana',
                'versi' => 3,
            ]),

            'jenjang_lain' => $this->buatSkj($kelompok, [
                'kode' => 'TEST-PILIHAN-JENJANG-LAIN',
                'jenjang' => 'Pengawas',
                'versi' => 3,
            ]),

            'spesifik_v1' => $this->buatSkj($kelompok, [
                'kode' => 'TEST-PILIHAN-SPEC-V1',
                'jenis_standar' => 'spesifik',
                'jabatan_id' => $jabatan->id,
                'kelompok_jabatan_id' => null,
                'jenjang' => null,
                'versi' => 1,
            ]),

            'spesifik_v2' => $this->buatSkj($kelompok, [
                'kode' => 'TEST-PILIHAN-SPEC-V2',
                'jenis_standar' => 'spesifik',
                'jabatan_id' => $jabatan->id,
                'kelompok_jabatan_id' => null,
                'jenjang' => null,
                'versi' => 2,
            ]),

            'spesifik_lain' => $this->buatSkj($kelompok, [
                'kode' => 'TEST-PILIHAN-SPEC-LAIN',
                'jenis_standar' => 'spesifik',
                'jabatan_id' => $jabatanLain->id,
                'kelompok_jabatan_id' => null,
                'jenjang' => null,
                'versi' => 1,
            ]),
        ];
    }

    /**
     * Skenario pemilihan pembanding yang valid.
     */
    public static function pilihanPembandingSkj(): array
    {
        return [
            'otomatis dari versi terlama' => [
                'v1',
                null,
                'v2',
            ],

            'otomatis dari versi tengah' => [
                'v2',
                null,
                'v1',
            ],

            'otomatis ketika versi sebelumnya tidak berurutan' => [
                'v4',
                null,
                'v2',
            ],

            'memilih versi terlama secara eksplisit' => [
                'v4',
                'v1',
                'v1',
            ],

            'memilih versi tertinggi secara eksplisit' => [
                'v1',
                'v4',
                'v4',
            ],

            'parameter pembanding kosong' => [
                'v4',
                '',
                'v2',
            ],

            'pembanding spesifik dengan jabatan sama' => [
                'spesifik_v1',
                'spesifik_v2',
                'spesifik_v2',
            ],
        ];
    }

    /**
     * Controller memilih versi pembanding sesuai
     * permintaan atau mekanisme default.
     */
    #[DataProvider('pilihanPembandingSkj')]
    public function test_show_selects_correct_comparison_version(
        string $ditampilkan,
        ?string $pilihan,
        string $diharapkan
    ): void {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetPilihanPembandingSkj();

        $skj = $dataset[$ditampilkan];

        $expected = $dataset[$diharapkan];

        $parameter = [
            'skj' => $skj->id,
        ];

        if ($pilihan !== null) {
            $parameter['bandingkan_dengan'] = $pilihan === ''
                ? ''
                : $dataset[$pilihan]->id;
        }

        $response = $this->get(
            route('skj.show', $parameter)
        );

        $response->assertOk()
            ->assertViewIs('skj.show')
            ->assertSessionHasNoErrors()
            ->assertSeeText('Perbandingan Isi Antarversi SKJ');

        $this->assertTrue(
            $response->viewData('skj')->is($skj)
        );

        $this->assertTrue(
            $response->viewData('pembanding')->is($expected)
        );

        $lama = $skj->versi < $expected->versi
            ? $skj
            : $expected;

        $baru = $skj->versi < $expected->versi
            ? $expected
            : $skj;

        $this->assertTrue(
            $response->viewData('versiLama')->is($lama)
        );

        $this->assertTrue(
            $response->viewData('versiBaru')->is($baru)
        );

        $this->assertNotNull(
            $response->viewData('perbandingan')
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            8
        );
    }

    /**
     * Skenario pembanding yang tidak memenuhi
     * batasan keluarga SKJ atau aturan validasi.
     */
    public static function pembandingSkjTidakValid(): array
    {
        return [
            'membandingkan versi sendiri' => [
                'v2',
                'v2',
                'in',
            ],

            'pembanding tidak ditemukan' => [
                'v2',
                999999,
                'in',
            ],

            'pembanding kelompok berbeda' => [
                'v2',
                'kelompok_lain',
                'in',
            ],

            'pembanding jenjang berbeda' => [
                'v2',
                'jenjang_lain',
                'in',
            ],

            'pembanding jenis standar berbeda' => [
                'v2',
                'spesifik_v1',
                'in',
            ],

            'pembanding jabatan spesifik berbeda' => [
                'spesifik_v2',
                'spesifik_lain',
                'in',
            ],

            'pembanding bukan integer' => [
                'v2',
                'abc',
                'integer',
            ],

            'pembanding berupa array' => [
                'v2',
                [1, 2],
                'integer',
            ],
        ];
    }

    /**
     * Pengguna tidak dapat membandingkan SKJ
     * dengan versi di luar keluarga yang sah.
     */
    #[DataProvider('pembandingSkjTidakValid')]
    public function test_show_rejects_invalid_comparison_versions(
        string $ditampilkan,
        mixed $pilihan,
        string $aturan
    ): void {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetPilihanPembandingSkj();

        $skj = $dataset[$ditampilkan];

        $nilaiPembanding = is_string($pilihan)
            && isset($dataset[$pilihan])
                ? $dataset[$pilihan]->id
                : $pilihan;

        $field = 'bandingkan_dengan';

        $kunciAtribut = 'validation.attributes.'.$field;

        $atribut = __($kunciAtribut);

        if ($atribut === $kunciAtribut) {
            $atribut = str_replace('_', ' ', $field);
        }

        $pesanDiharapkan = __('validation.'.$aturan, [
            'attribute' => $atribut,
        ]);

        $urlDetail = route('skj.show', $skj);

        $response = $this
            ->from($urlDetail)
            ->get(route('skj.show', [
                'skj' => $skj->id,
                'bandingkan_dengan' => $nilaiPembanding,
            ]));

        $response
            ->assertRedirect($urlDetail)
            ->assertSessionHasErrors([
                $field => $pesanDiharapkan,
            ]);

        $this->assertSame(
            [$field],
            array_keys(
                session('errors')
                    ->getBag('default')
                    ->messages()
            )
        );

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            8
        );
    }

    /**
     * Membaca struktur HTML halaman pengujian.
     */
    private function xpathSkj(string $html): \DOMXPath
    {
        $document = new \DOMDocument;

        $pengaturanSebelumnya = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();

            libxml_use_internal_errors(
                $pengaturanSebelumnya
            );
        }

        return new \DOMXPath($document);
    }

    /**
     * Mencari menu Master SKJ secara khusus
     * pada navigasi sidebar.
     */
    private function cariMenuMasterSkj(
        string $html
    ): ?\DOMElement {
        $xpath = $this->xpathSkj($html);

        $menu = $xpath->query(
            '//aside//nav[@aria-label="Navigasi sidebar"]'
            .'//a[.//span[normalize-space(.)="Master SKJ"]]'
        )->item(0);

        return $menu instanceof \DOMElement
            ? $menu
            : null;
    }

    /**
     * Memeriksa class active pada menu sidebar.
     */
    private function menuSkjBerstatusAktif(
        \DOMElement $menu
    ): bool {
        $classes = preg_split(
            '/\s+/',
            trim($menu->getAttribute('class'))
        );

        return in_array('active', $classes, true);
    }

    /**
     * Role yang berwenang dapat melihat
     * menu Master SKJ pada dashboard.
     */
    #[DataProvider('roleDiizinkan')]
    public function test_authorized_role_can_see_skj_menu(
        string $role
    ): void {
        $this->actingAs(
            $this->makeUserWithRole($role)
        );

        $response = $this->get(
            route('dashboard')
        );

        $response->assertOk();

        $menu = $this->cariMenuMasterSkj(
            (string) $response->getContent()
        );

        $this->assertNotNull($menu);

        $this->assertSame(
            route('skj.index'),
            $menu->getAttribute('href')
        );

        $this->assertFalse(
            $this->menuSkjBerstatusAktif($menu)
        );

        $this->assertFalse(
            $menu->hasAttribute('aria-current')
        );
    }

    /**
     * Role yang tidak berwenang tidak melihat
     * menu Master SKJ pada sidebar.
     */
    #[DataProvider('roleDitolak')]
    public function test_unauthorized_role_cannot_see_skj_menu(
        string $role
    ): void {
        $this->actingAs(
            $this->makeUserWithRole($role)
        );

        $response = $this->get(
            route('dashboard')
        );

        $response->assertOk();

        $this->assertNull(
            $this->cariMenuMasterSkj(
                (string) $response->getContent()
            )
        );
    }

    /**
     * Skenario active state pada halaman Master SKJ.
     */
    public static function halamanMenuSkj(): array
    {
        return [
            'halaman daftar' => ['skj.index', true],

            'halaman detail' => ['skj.show', false],
        ];
    }

    /**
     * Menu Master SKJ aktif pada halaman daftar
     * maupun detail sesuai route yang digunakan.
     */
    #[DataProvider('halamanMenuSkj')]
    public function test_skj_menu_has_correct_active_state(
        string $namaRoute,
        bool $ariaCurrent
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok);

        $url = $namaRoute === 'skj.show'
            ? route($namaRoute, $skj)
            : route($namaRoute);

        $response = $this->get($url);

        $response->assertOk();

        $menu = $this->cariMenuMasterSkj(
            (string) $response->getContent()
        );

        $this->assertNotNull($menu);

        $this->assertTrue(
            $this->menuSkjBerstatusAktif($menu)
        );

        $this->assertSame(
            route('skj.index'),
            $menu->getAttribute('href')
        );

        if ($ariaCurrent) {
            $this->assertSame(
                'page',
                $menu->getAttribute('aria-current')
            );
        } else {
            $this->assertFalse(
                $menu->hasAttribute('aria-current')
            );
        }
    }

    /**
     * Memastikan tautan detail, breadcrumb
     * dan tombol kembali menuju route yang benar.
     */
    public function test_skj_navigation_links_are_correct(): void
    {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok);

        $responseIndex = $this->get(
            route('skj.index')
        );

        $responseIndex->assertOk();

        $xpathIndex = $this->xpathSkj(
            (string) $responseIndex->getContent()
        );

        $linkDetail = $xpathIndex->query(
            '//a[normalize-space(.)="Detail"]'
        )->item(0);

        $this->assertInstanceOf(
            \DOMElement::class,
            $linkDetail
        );

        $this->assertSame(
            route('skj.show', $skj),
            $linkDetail->getAttribute('href')
        );

        $responseDetail = $this->get(
            $linkDetail->getAttribute('href')
        );

        $responseDetail->assertOk()
            ->assertViewIs('skj.show');

        $xpathDetail = $this->xpathSkj(
            (string) $responseDetail->getContent()
        );

        $breadcrumb = $xpathDetail->query(
            '//nav[@aria-label="breadcrumb"]'
            .'//a[normalize-space(.)="Master SKJ"]'
        )->item(0);

        $tombolKembali = $xpathDetail->query(
            '//a[normalize-space(.)="Kembali"]'
        )->item(0);

        $this->assertInstanceOf(
            \DOMElement::class,
            $breadcrumb
        );

        $this->assertInstanceOf(
            \DOMElement::class,
            $tombolKembali
        );

        $this->assertSame(
            route('skj.index'),
            $breadcrumb->getAttribute('href')
        );

        $this->assertSame(
            route('skj.index'),
            $tombolKembali->getAttribute('href')
        );
    }

    /**
     * Skenario validasi URL dokumen sumber.
     */
    public static function urlDokumenSkj(): array
    {
        return [
            'URL HTTPS' => [
                'https://example.test/regulasi.pdf',
                true,
            ],

            'URL HTTP' => [
                'http://example.test/regulasi.pdf',
                true,
            ],

            'skema javascript' => [
                'javascript:void(0)',
                false,
            ],

            'skema data' => [
                'data:text/plain,contoh',
                false,
            ],

            'skema FTP' => [
                'ftp://example.test/regulasi.pdf',
                false,
            ],

            'URL relatif' => [
                '/regulasi.pdf',
                false,
            ],

            'dokumen belum tersedia' => [
                null,
                false,
            ],
        ];
    }

    /**
     * Dokumen sumber hanya dijadikan tautan aktif
     * apabila URL valid dan berskema HTTP atau HTTPS.
     */
    #[DataProvider('urlDokumenSkj')]
    public function test_show_only_links_valid_regulation_urls(
        ?string $url,
        bool $valid
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok, [
            'url_dokumen' => $url,
        ]);

        $response = $this->get(
            route('skj.show', $skj)
        );

        $response->assertOk()
            ->assertViewIs('skj.show');

        $xpath = $this->xpathSkj(
            (string) $response->getContent()
        );

        $elemenDokumen = $xpath->query(
            '//div[normalize-space(.)="Dokumen Sumber"]'
            .'/following-sibling::*[1]'
        )->item(0);

        $this->assertInstanceOf(
            \DOMElement::class,
            $elemenDokumen
        );

        if ($valid) {
            $this->assertSame(
                'a',
                $elemenDokumen->tagName
            );

            $this->assertSame(
                $url,
                $elemenDokumen->getAttribute('href')
            );

            $this->assertSame(
                '_blank',
                $elemenDokumen->getAttribute('target')
            );

            $rel = preg_split(
                '/\s+/',
                trim($elemenDokumen->getAttribute('rel'))
            );

            $this->assertContains('noopener', $rel);
            $this->assertContains('noreferrer', $rel);
        } else {
            $this->assertSame(
                'span',
                $elemenDokumen->tagName
            );

            $this->assertFalse(
                $elemenDokumen->hasAttribute('href')
            );

            $this->assertSame(
                $url === null
                    ? 'Belum tersedia'
                    : 'Tautan dokumen tidak valid.',
                trim($elemenDokumen->textContent)
            );
        }
    }

    /**
     * Metode HTTP perubahan data yang
     * tidak disediakan oleh Master SKJ.
     */
    public static function metodePerubahanSkj(): array
    {
        return [
            'POST tambah SKJ' => [
                'POST',
                'skj.index',
            ],

            'PUT ubah SKJ' => [
                'PUT',
                'skj.show',
            ],

            'PATCH ubah SKJ' => [
                'PATCH',
                'skj.show',
            ],

            'DELETE hapus SKJ' => [
                'DELETE',
                'skj.show',
            ],
        ];
    }

    /**
     * Master SKJ hanya menyediakan akses baca,
     * bukan operasi tambah, ubah atau hapus.
     */
    #[DataProvider('metodePerubahanSkj')]
    public function test_skj_rejects_write_requests(
        string $metode,
        string $namaRoute
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $skj = $this->buatSkj($kelompok);

        $url = $namaRoute === 'skj.show'
            ? route($namaRoute, $skj)
            : route($namaRoute);

        $response = $this->call(
            $metode,
            $url,
            [
                'nama' => 'Perubahan yang tidak diizinkan',
                'status_verifikasi' => 'terverifikasi',
                'is_active' => true,
            ]
        );

        $response->assertStatus(405);

        $this->assertDatabaseCount(
            'standar_kompetensi_jabatan',
            1
        );

        $this->assertDatabaseHas(
            'standar_kompetensi_jabatan',
            [
                'id' => $skj->id,
                'kode' => $skj->kode,
                'nama' => $skj->nama,
                'status_verifikasi' => 'draft',
                'is_active' => false,
            ]
        );
    }

    /**
     * Halaman SKJ yang diuji untuk HTML escaping.
     */
    public static function halamanEscapingSkj(): array
    {
        return [
            'halaman daftar' => ['skj.index'],

            'halaman detail' => ['skj.show'],
        ];
    }

    /**
     * Data SKJ harus tampil sebagai teks,
     * bukan sebagai markup HTML yang aktif.
     */
    #[DataProvider('halamanEscapingSkj')]
    public function test_skj_pages_escape_data_as_text(
        string $namaRoute
    ): void {
        $this->loginAsAdmin();

        $kelompok = $this->buatKelompokJabatan();

        $nama = '<strong id="skj-test-html">Isi Pengujian</strong>';

        $skj = $this->buatSkj($kelompok, [
            'nama' => $nama,
        ]);

        $url = $namaRoute === 'skj.show'
            ? route($namaRoute, $skj)
            : route($namaRoute);

        $response = $this->get($url);

        $response->assertOk()
            ->assertSee($nama)
            ->assertDontSee($nama, false);

        $xpath = $this->xpathSkj(
            (string) $response->getContent()
        );

        $this->assertSame(
            0,
            $xpath->query(
                '//*[@id="skj-test-html"]'
            )->length
        );
    }
}
