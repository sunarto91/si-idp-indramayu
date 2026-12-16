<?php

namespace Tests\Feature;

use App\Models\IndikatorPerilaku;
use App\Models\Kompetensi;
use App\Models\LevelKompetensi;
use App\Models\Role;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class KompetensiTest extends TestCase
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
     * Membuat data kompetensi untuk pengujian.
     */
    private function buatKompetensi(
        array $perubahan = []
    ): Kompetensi {
        return Kompetensi::create(array_replace([
            'kode' => 'TEST-KOMP-001',
            'nama' => 'Kompetensi Pengujian',
            'jenis' => 'manajerial',
            'definisi' => 'Definisi kompetensi untuk pengujian.',
            'sumber_regulasi' => 'Regulasi Dummy Pengujian',
            'is_active' => true,
        ], $perubahan));
    }

    /**
     * Membuat level pada kompetensi tertentu.
     */
    private function buatLevelKompetensi(
        Kompetensi $kompetensi,
        array $perubahan = []
    ): LevelKompetensi {
        return $kompetensi->levelKompetensi()->create(
            array_replace([
                'level' => 1,
                'deskripsi' => 'Deskripsi level kompetensi pengujian.',
                'is_active' => true,
            ], $perubahan)
        );
    }

    /**
     * Membuat indikator perilaku pada level tertentu.
     */
    private function buatIndikatorPerilaku(
        LevelKompetensi $level,
        array $perubahan = []
    ): IndikatorPerilaku {
        return $level->indikatorPerilaku()->create(
            array_replace([
                'kode' => '1.1',
                'deskripsi' => 'Deskripsi indikator perilaku pengujian.',
                'urutan' => 1,
                'is_active' => true,
            ], $perubahan)
        );
    }

    /**
     * TC-01: Guest tidak dapat mengakses
     * halaman index Kamus Kompetensi.
     */
    public function test_guest_cannot_access_kompetensi_index(): void
    {
        $this->get(route('kompetensi.index'))
            ->assertRedirect(route('login'));
    }

    /**
     * TC-02: Guest tidak dapat mengakses
     * halaman detail Kamus Kompetensi.
     */
    public function test_guest_cannot_access_kompetensi_detail(): void
    {
        $kompetensi = $this->buatKompetensi();

        $this->get(route('kompetensi.show', $kompetensi))
            ->assertRedirect(route('login'));
    }

    /**
     * TC-03: Super Admin dapat mengakses
     * halaman index Kamus Kompetensi.
     */
    public function test_super_admin_can_access_kompetensi_index(): void
    {
        $this->loginAsAdmin();

        $this->get(route('kompetensi.index'))
            ->assertOk()
            ->assertViewIs('kompetensi.index');
    }

    /**
     * TC-04: Super Admin dapat mengakses
     * halaman detail Kamus Kompetensi.
     */
    public function test_super_admin_can_access_kompetensi_detail(): void
    {
        $this->loginAsAdmin();

        $kompetensi = $this->buatKompetensi();

        $this->get(route('kompetensi.show', $kompetensi))
            ->assertOk()
            ->assertViewIs('kompetensi.show');
    }

    /**
     * TC-05: Operator dapat mengakses
     * halaman index Kamus Kompetensi.
     */
    public function test_operator_can_access_kompetensi_index(): void
    {
        $user = $this->makeUserWithRole('operator');

        $this->actingAs($user)
            ->get(route('kompetensi.index'))
            ->assertOk()
            ->assertViewIs('kompetensi.index');
    }

    /**
     * TC-06: Operator dapat mengakses
     * halaman detail Kamus Kompetensi.
     */
    public function test_operator_can_access_kompetensi_detail(): void
    {
        $user = $this->makeUserWithRole('operator');

        $kompetensi = $this->buatKompetensi();

        $this->actingAs($user)
            ->get(route('kompetensi.show', $kompetensi))
            ->assertOk()
            ->assertViewIs('kompetensi.show');
    }

    /**
     * TC-07: Viewer tidak dapat mengakses
     * halaman index Kamus Kompetensi.
     */
    public function test_viewer_cannot_access_kompetensi_index(): void
    {
        $user = $this->makeUserWithRole('viewer');

        $this->actingAs($user)
            ->get(route('kompetensi.index'))
            ->assertForbidden();
    }

    /**
     * TC-08: Viewer tidak dapat mengakses
     * halaman detail Kamus Kompetensi.
     */
    public function test_viewer_cannot_access_kompetensi_detail(): void
    {
        $user = $this->makeUserWithRole('viewer');

        $kompetensi = $this->buatKompetensi();

        $this->actingAs($user)
            ->get(route('kompetensi.show', $kompetensi))
            ->assertForbidden();
    }

    /**
     * TC-09: Akun nonaktif tidak dapat mengakses
     * halaman index Kamus Kompetensi.
     */
    public function test_inactive_user_cannot_access_kompetensi_index(): void
    {
        $user = $this->makeUserWithRole('super_admin', false);

        $this->actingAs($user)
            ->get(route('kompetensi.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * TC-10: Akun nonaktif tidak dapat mengakses
     * halaman detail Kamus Kompetensi.
     */
    public function test_inactive_user_cannot_access_kompetensi_detail(): void
    {
        $user = $this->makeUserWithRole('super_admin', false);

        $kompetensi = $this->buatKompetensi();

        $this->actingAs($user)
            ->get(route('kompetensi.show', $kompetensi))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * Membuat dataset untuk pengujian index,
     * pencarian, dan filter Kamus Kompetensi.
     */
    private function buatDatasetIndex(): array
    {
        $integritas = $this->buatKompetensi([
            'kode' => 'M.01',
            'nama' => 'Integritas',
            'jenis' => 'manajerial',
            'is_active' => true,
        ]);

        $kerjasama = $this->buatKompetensi([
            'kode' => 'M.02',
            'nama' => 'Kerjasama',
            'jenis' => 'manajerial',
            'is_active' => true,
        ]);

        $komunikasi = $this->buatKompetensi([
            'kode' => 'M.03',
            'nama' => 'Komunikasi',
            'jenis' => 'manajerial',
            'is_active' => false,
        ]);

        $perekatBangsa = $this->buatKompetensi([
            'kode' => 'SK.01',
            'nama' => 'Perekat Bangsa',
            'jenis' => 'sosial_kultural',
            'is_active' => true,
        ]);

        return [
            'integritas' => $integritas,
            'kerjasama' => $kerjasama,
            'komunikasi' => $komunikasi,
            'perekat_bangsa' => $perekatBangsa,
        ];
    }

    /**
     * TC-11: Halaman index menampilkan
     * seluruh data kompetensi.
     */
    public function test_index_displays_kompetensi_list(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index'));

        $response->assertOk()
            ->assertViewIs('kompetensi.index')
            ->assertViewHas('kompetensi')
            ->assertSee('Integritas')
            ->assertSee('Kerjasama')
            ->assertSee('Komunikasi')
            ->assertSee('Perekat Bangsa');

        $kompetensi = $response->viewData('kompetensi');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $kompetensi
        );

        $this->assertSame(4, $kompetensi->total());
        $this->assertCount(4, $kompetensi->items());
    }

    /**
     * TC-12: Kompetensi dapat dicari berdasarkan kode.
     */
    public function test_can_search_kompetensi_by_code(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'search' => 'M.02',
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(1, $kompetensi->total());

        $this->assertSame(
            ['M.02'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );

        $response->assertSee('Kerjasama');
    }

    /**
     * TC-13: Kompetensi dapat dicari berdasarkan
     * sebagian nama kompetensi.
     */
    public function test_can_search_kompetensi_by_name(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'search' => 'Perekat',
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(1, $kompetensi->total());

        $this->assertSame(
            ['SK.01'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );

        $response->assertSee('Perekat Bangsa');
    }

    /**
     * TC-14: Filter manajerial hanya menampilkan
     * kompetensi berjenis manajerial.
     */
    public function test_can_filter_manajerial_kompetensi(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'jenis' => 'manajerial',
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(3, $kompetensi->total());

        $this->assertSame(
            ['M.01', 'M.02', 'M.03'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );

        $this->assertTrue(
            $kompetensi->getCollection()->every(
                fn (Kompetensi $item) => $item->jenis === 'manajerial'
            )
        );
    }

    /**
     * TC-15: Filter sosial kultural hanya menampilkan
     * kompetensi berjenis sosial kultural.
     */
    public function test_can_filter_sosial_kultural_kompetensi(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'jenis' => 'sosial_kultural',
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(1, $kompetensi->total());

        $this->assertSame(
            ['SK.01'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );

        $this->assertTrue(
            $kompetensi->getCollection()->every(
                fn (Kompetensi $item) => $item->jenis === 'sosial_kultural'
            )
        );
    }

    /**
     * TC-16: Filter aktif hanya menampilkan
     * kompetensi berstatus aktif.
     */
    public function test_can_filter_active_kompetensi(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'status' => '1',
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(3, $kompetensi->total());

        $this->assertSame(
            ['M.01', 'M.02', 'SK.01'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );

        $this->assertTrue(
            $kompetensi->getCollection()->every(
                fn (Kompetensi $item) => $item->is_active
            )
        );
    }

    /**
     * TC-17: Filter nonaktif hanya menampilkan
     * kompetensi berstatus nonaktif.
     */
    public function test_can_filter_inactive_kompetensi(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'status' => '0',
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(1, $kompetensi->total());

        $this->assertSame(
            ['M.03'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );

        $this->assertTrue(
            $kompetensi->getCollection()->every(
                fn (Kompetensi $item) => ! $item->is_active
            )
        );
    }

    /**
     * TC-18: Pencarian, jenis, dan status
     * dapat digunakan secara bersamaan.
     */
    public function test_can_combine_search_and_filters(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'search' => 'M.0',
            'jenis' => 'manajerial',
            'status' => '1',
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(2, $kompetensi->total());

        $this->assertSame(
            ['M.01', 'M.02'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );

        // Nama cocok, tetapi jenis tidak cocok.
        $this->get(route('kompetensi.index', [
            'search' => 'Perekat',
            'jenis' => 'manajerial',
            'status' => '1',
        ]))->assertOk()
            ->assertViewHas(
                'kompetensi',
                fn ($data) => $data->total() === 0
            );

        // Nama cocok, tetapi status tidak cocok.
        $this->get(route('kompetensi.index', [
            'search' => 'Komunikasi',
            'jenis' => 'manajerial',
            'status' => '1',
        ]))->assertOk()
            ->assertViewHas(
                'kompetensi',
                fn ($data) => $data->total() === 0
            );
    }

    /**
     * TC-19: Pencarian yang tidak menemukan data
     * menghasilkan daftar kosong dan pesan empty state.
     */
    public function test_search_without_results_returns_empty_list(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->get(route('kompetensi.index', [
            'search' => 'KOMPETENSI-TIDAK-DITEMUKAN',
        ]));

        $response->assertOk()
            ->assertViewIs('kompetensi.index')
            ->assertSeeText('Tidak ada data kompetensi')
            ->assertSeeText('yang sesuai dengan filter.');

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(0, $kompetensi->total());

        $this->assertTrue(
            $kompetensi->getCollection()->isEmpty()
        );
    }

    /**
     * Membuat beberapa kompetensi dengan kode unik
     * untuk pengujian pagination.
     */
    private function buatDatasetPagination(
        int $jumlah = 15
    ): void {
        for ($i = 1; $i <= $jumlah; $i++) {
            $nomor = str_pad(
                (string) $i,
                3,
                '0',
                STR_PAD_LEFT
            );

            $this->buatKompetensi([
                'kode' => 'TEST-PAG-'.$nomor,
                'nama' => 'Kompetensi Pagination '.$nomor,
                'jenis' => 'manajerial',
                'is_active' => true,
            ]);
        }
    }

    /**
     * TC-20: Daftar kompetensi menggunakan
     * pagination maksimal 10 data per halaman.
     */
    public function test_kompetensi_index_paginates_multiple_pages(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetPagination(15);

        $response = $this->get(route('kompetensi.index'));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $kompetensi
        );

        $this->assertSame(15, $kompetensi->total());
        $this->assertSame(10, $kompetensi->perPage());
        $this->assertSame(2, $kompetensi->lastPage());
        $this->assertSame(1, $kompetensi->currentPage());
        $this->assertCount(10, $kompetensi->items());

        $this->assertSame(
            'TEST-PAG-001',
            $kompetensi->getCollection()->first()->kode
        );

        $this->assertSame(
            'TEST-PAG-010',
            $kompetensi->getCollection()->last()->kode
        );

        $response = $this->get(route('kompetensi.index', [
            'page' => 2,
        ]));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(2, $kompetensi->currentPage());
        $this->assertCount(5, $kompetensi->items());

        $this->assertSame(
            'TEST-PAG-011',
            $kompetensi->getCollection()->first()->kode
        );

        $this->assertSame(
            'TEST-PAG-015',
            $kompetensi->getCollection()->last()->kode
        );
    }

    /**
     * TC-21: Pagination mempertahankan parameter
     * pencarian, jenis, dan status.
     */
    public function test_kompetensi_pagination_preserves_filters(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetPagination(15);

        $this->buatKompetensi([
            'kode' => 'TEST-OTHER-001',
            'nama' => 'Kompetensi Lain',
            'jenis' => 'sosial_kultural',
            'is_active' => false,
        ]);

        $filters = [
            'search' => 'Pagination',
            'jenis' => 'manajerial',
            'status' => '1',
        ];

        $response = $this->get(
            route('kompetensi.index', $filters)
        );

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(15, $kompetensi->total());
        $this->assertSame(2, $kompetensi->lastPage());

        $nextPageUrl = $kompetensi->nextPageUrl();

        $this->assertNotNull($nextPageUrl);

        parse_str(
            parse_url($nextPageUrl, PHP_URL_QUERY),
            $query
        );

        $this->assertSame('Pagination', $query['search']);
        $this->assertSame('manajerial', $query['jenis']);
        $this->assertSame('1', $query['status']);
        $this->assertSame('2', $query['page']);

        $response = $this->get($nextPageUrl);

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(15, $kompetensi->total());
        $this->assertSame(2, $kompetensi->currentPage());
        $this->assertCount(5, $kompetensi->items());
    }

    /**
     * TC-22: Daftar kompetensi diurutkan berdasarkan
     * kode secara ascending, bukan urutan input.
     */
    public function test_kompetensi_index_is_ordered_by_code(): void
    {
        $this->loginAsAdmin();

        foreach (['M.03', 'SK.01', 'M.01', 'M.02'] as $kode) {
            $this->buatKompetensi([
                'kode' => $kode,
                'nama' => 'Kompetensi '.$kode,
                'jenis' => $kode === 'SK.01'
                    ? 'sosial_kultural'
                    : 'manajerial',
            ]);
        }

        $response = $this->get(route('kompetensi.index'));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(
            ['M.01', 'M.02', 'M.03', 'SK.01'],
            $kompetensi->getCollection()->pluck('kode')->all()
        );
    }

    /**
     * Membuat dataset kompetensi beserta level
     * dan indikator perilaku untuk pengujian statistik.
     */
    private function buatDatasetStatistik(): array
    {
        $dataset = $this->buatDatasetIndex();

        $konfigurasi = [
            'integritas' => [2, 1, 1],
            'kerjasama' => [2, 1],
            'komunikasi' => [1],
            'perekat_bangsa' => [2, 2],
        ];

        foreach ($konfigurasi as $key => $daftarIndikator) {
            $kompetensi = $dataset[$key];

            foreach ($daftarIndikator as $index => $jumlah) {
                $nomorLevel = $index + 1;

                $level = $this->buatLevelKompetensi(
                    $kompetensi,
                    [
                        'level' => $nomorLevel,
                        'deskripsi' => 'Deskripsi level '.$nomorLevel,
                        'is_active' => $key !== 'komunikasi',
                    ]
                );

                for ($i = 1; $i <= $jumlah; $i++) {
                    $this->buatIndikatorPerilaku($level, [
                        'kode' => $nomorLevel.'.'.$i,
                        'deskripsi' => 'Indikator perilaku '
                            .$nomorLevel.'.'.$i,
                        'urutan' => $i,
                        'is_active' => $key !== 'komunikasi',
                    ]);
                }
            }
        }

        return $dataset;
    }

    /**
     * TC-23: Seluruh statistik global Kamus Kompetensi
     * sesuai dengan data pada database.
     */
    public function test_kompetensi_index_displays_global_statistics(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetStatistik();

        $response = $this->get(route('kompetensi.index'));

        $response->assertOk()
            ->assertViewIs('kompetensi.index')
            ->assertViewHas('statistik');

        $statistik = $response->viewData('statistik');

        $this->assertSame([
            'total' => 4,
            'manajerial' => 3,
            'sosial_kultural' => 1,
            'aktif' => 3,
            'nonaktif' => 1,
            'level' => 8,
            'indikator' => 12,
        ], $statistik);

        $this->assertDatabaseCount('kompetensi', 4);
        $this->assertDatabaseCount('level_kompetensi', 8);
        $this->assertDatabaseCount('indikator_perilaku', 12);
    }

    /**
     * TC-24: Statistik global tidak berubah
     * ketika pencarian dan filter diterapkan.
     */
    public function test_kompetensi_filters_preserve_global_statistics(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetStatistik();

        $expectedStatistik = [
            'total' => 4,
            'manajerial' => 3,
            'sosial_kultural' => 1,
            'aktif' => 3,
            'nonaktif' => 1,
            'level' => 8,
            'indikator' => 12,
        ];

        $skenario = [
            [
                'filters' => ['jenis' => 'manajerial'],
                'expected_total' => 3,
            ],
            [
                'filters' => ['jenis' => 'sosial_kultural'],
                'expected_total' => 1,
            ],
            [
                'filters' => ['status' => '1'],
                'expected_total' => 3,
            ],
            [
                'filters' => ['status' => '0'],
                'expected_total' => 1,
            ],
            [
                'filters' => ['search' => 'Integritas'],
                'expected_total' => 1,
            ],
            [
                'filters' => [
                    'search' => 'M.0',
                    'jenis' => 'manajerial',
                    'status' => '1',
                ],
                'expected_total' => 2,
            ],
            [
                'filters' => [
                    'search' => 'TIDAK-DITEMUKAN',
                ],
                'expected_total' => 0,
            ],
        ];

        foreach ($skenario as $item) {
            $response = $this->get(
                route('kompetensi.index', $item['filters'])
            );

            $response->assertOk();

            $kompetensi = $response->viewData('kompetensi');

            $this->assertSame(
                $item['expected_total'],
                $kompetensi->total()
            );

            $this->assertSame(
                $expectedStatistik,
                $response->viewData('statistik')
            );
        }
    }

    /**
     * TC-25: Jumlah level pada setiap kompetensi
     * sesuai dengan jumlah record relasinya.
     */
    public function test_kompetensi_index_displays_correct_level_counts(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetStatistik();

        $this->buatKompetensi([
            'kode' => 'TEST-ZERO',
            'nama' => 'Kompetensi Tanpa Level',
        ]);

        $response = $this->get(route('kompetensi.index'));

        $response->assertOk();

        $kompetensi = $response->viewData('kompetensi');

        $this->assertSame(5, $kompetensi->total());

        $jumlahLevel = $kompetensi->getCollection()
            ->pluck('level_kompetensi_count', 'kode')
            ->all();

        $this->assertSame([
            'M.01' => 3,
            'M.02' => 2,
            'M.03' => 1,
            'SK.01' => 2,
            'TEST-ZERO' => 0,
        ], $jumlahLevel);

        $this->assertSame(8, array_sum($jumlahLevel));

        $this->assertSame(
            8,
            $response->viewData('statistik')['level']
        );
    }

    /**
     * Membuat dataset untuk pengujian detail
     * dan relasi Kamus Kompetensi.
     */
    private function buatDatasetDetail(): array
    {
        $kompetensi = $this->buatKompetensi([
            'kode' => 'M.01',
            'nama' => 'Integritas',
            'jenis' => 'manajerial',
            'definisi' => 'Definisi integritas untuk pengujian.',
            'sumber_regulasi' => 'Regulasi Pengujian Integritas',
            'is_active' => true,
        ]);

        // Level sengaja dibuat tidak berurutan.
        $level3 = $this->buatLevelKompetensi($kompetensi, [
            'level' => 3,
            'deskripsi' => 'Deskripsi integritas level tiga.',
            'is_active' => false,
        ]);

        $level1 = $this->buatLevelKompetensi($kompetensi, [
            'level' => 1,
            'deskripsi' => 'Deskripsi integritas level satu.',
        ]);

        $level2 = $this->buatLevelKompetensi($kompetensi, [
            'level' => 2,
            'deskripsi' => 'Deskripsi integritas level dua.',
        ]);

        // Indikator sengaja dibuat tidak berurutan.
        $this->buatIndikatorPerilaku($level1, [
            'kode' => '1.3',
            'deskripsi' => 'Indikator integritas satu tiga.',
            'urutan' => 2,
        ]);

        $this->buatIndikatorPerilaku($level1, [
            'kode' => '1.2',
            'deskripsi' => 'Indikator integritas satu dua.',
            'urutan' => 1,
        ]);

        $this->buatIndikatorPerilaku($level1, [
            'kode' => '1.1',
            'deskripsi' => 'Indikator integritas satu satu.',
            'urutan' => 1,
        ]);

        $this->buatIndikatorPerilaku($level2, [
            'kode' => '2.2',
            'deskripsi' => 'Indikator integritas dua dua.',
            'urutan' => 2,
            'is_active' => false,
        ]);

        $this->buatIndikatorPerilaku($level2, [
            'kode' => '2.1',
            'deskripsi' => 'Indikator integritas dua satu.',
            'urutan' => 1,
        ]);

        $this->buatIndikatorPerilaku($level3, [
            'kode' => '3.1',
            'deskripsi' => 'Indikator integritas tiga satu.',
            'urutan' => 1,
            'is_active' => false,
        ]);

        // Kompetensi pembanding.
        $pembanding = $this->buatKompetensi([
            'kode' => 'SK.01',
            'nama' => 'Perekat Bangsa',
            'jenis' => 'sosial_kultural',
        ]);

        $levelPembanding = $this->buatLevelKompetensi(
            $pembanding
        );

        $this->buatIndikatorPerilaku($levelPembanding, [
            'kode' => '1.1',
            'deskripsi' => 'Indikator khusus kompetensi pembanding.',
        ]);

        return [
            'kompetensi' => $kompetensi,
            'level_1' => $level1,
            'level_2' => $level2,
            'level_3' => $level3,
            'pembanding' => $pembanding,
        ];
    }

    /**
     * TC-26: Halaman detail menampilkan
     * identitas kompetensi yang sesuai.
     */
    public function test_detail_displays_kompetensi_identity(): void
    {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetDetail();

        $kompetensi = $dataset['kompetensi'];

        $response = $this->get(
            route('kompetensi.show', $kompetensi)
        );

        $response->assertOk()
            ->assertViewIs('kompetensi.show')
            ->assertViewHas('kompetensi')
            ->assertSeeText('M.01')
            ->assertSeeText('Integritas')
            ->assertSeeText('Manajerial')
            ->assertSeeText('Aktif')
            ->assertSeeText('Definisi integritas untuk pengujian.')
            ->assertSeeText('Regulasi Pengujian Integritas');

        $detail = $response->viewData('kompetensi');

        $this->assertInstanceOf(
            Kompetensi::class,
            $detail
        );

        $this->assertTrue($detail->is($kompetensi));

        $this->assertSame('M.01', $detail->kode);
        $this->assertSame('Integritas', $detail->nama);
        $this->assertSame('manajerial', $detail->jenis);
        $this->assertTrue($detail->is_active);
    }

    /**
     * TC-27: Halaman detail menampilkan
     * seluruh level milik kompetensi.
     */
    public function test_detail_displays_all_kompetensi_levels(): void
    {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetDetail();

        $response = $this->get(
            route('kompetensi.show', $dataset['kompetensi'])
        );

        $response->assertOk()
            ->assertSeeText('Deskripsi integritas level satu.')
            ->assertSeeText('Deskripsi integritas level dua.')
            ->assertSeeText('Deskripsi integritas level tiga.');

        $detail = $response->viewData('kompetensi');

        $this->assertTrue(
            $detail->relationLoaded('levelKompetensi')
        );

        $this->assertCount(
            3,
            $detail->levelKompetensi
        );

        foreach ($detail->levelKompetensi as $level) {
            $this->assertSame(
                $detail->id,
                $level->kompetensi_id
            );
        }
    }

    /**
     * TC-28: Indikator perilaku hanya berasal
     * dari level milik kompetensi yang ditampilkan.
     */
    public function test_detail_displays_only_related_indicators(): void
    {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetDetail();

        $response = $this->get(
            route('kompetensi.show', $dataset['kompetensi'])
        );

        $response->assertOk()
            ->assertSeeText('Indikator integritas satu satu.')
            ->assertSeeText('Indikator integritas satu dua.')
            ->assertSeeText('Indikator integritas satu tiga.')
            ->assertSeeText('Indikator integritas dua satu.')
            ->assertSeeText('Indikator integritas dua dua.')
            ->assertSeeText('Indikator integritas tiga satu.')
            ->assertDontSeeText(
                'Indikator khusus kompetensi pembanding.'
            );

        $detail = $response->viewData('kompetensi');

        $expectedCounts = [
            1 => 3,
            2 => 2,
            3 => 1,
        ];

        foreach ($detail->levelKompetensi as $level) {
            $this->assertTrue(
                $level->relationLoaded('indikatorPerilaku')
            );

            $this->assertCount(
                $expectedCounts[$level->level],
                $level->indikatorPerilaku
            );

            foreach ($level->indikatorPerilaku as $indikator) {
                $this->assertSame(
                    $level->id,
                    $indikator->level_kompetensi_id
                );
            }
        }

        $this->assertSame(
            6,
            $detail->levelKompetensi->sum(
                fn (LevelKompetensi $level) => $level->indikatorPerilaku->count()
            )
        );

        $this->assertDatabaseCount('indikator_perilaku', 7);
    }

    /**
     * TC-29: Level kompetensi ditampilkan
     * berdasarkan nomor level secara ascending.
     */
    public function test_detail_orders_levels_correctly(): void
    {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetDetail();

        $response = $this->get(
            route('kompetensi.show', $dataset['kompetensi'])
        );

        $response->assertOk();

        $detail = $response->viewData('kompetensi');

        $this->assertSame(
            [1, 2, 3],
            $detail->levelKompetensi
                ->pluck('level')
                ->all()
        );

        $response->assertSeeInOrder([
            'Deskripsi integritas level satu.',
            'Deskripsi integritas level dua.',
            'Deskripsi integritas level tiga.',
        ]);
    }

    /**
     * TC-30: Indikator perilaku diurutkan
     * berdasarkan urutan, kemudian kode.
     */
    public function test_detail_orders_indicators_correctly(): void
    {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetDetail();

        $response = $this->get(
            route('kompetensi.show', $dataset['kompetensi'])
        );

        $response->assertOk();

        $detail = $response->viewData('kompetensi');

        $level1 = $detail->levelKompetensi
            ->firstWhere('level', 1);

        $level2 = $detail->levelKompetensi
            ->firstWhere('level', 2);

        $this->assertNotNull($level1);
        $this->assertNotNull($level2);

        $this->assertSame(
            [1, 1, 2],
            $level1->indikatorPerilaku
                ->pluck('urutan')
                ->all()
        );

        $this->assertSame(
            ['1.1', '1.2', '1.3'],
            $level1->indikatorPerilaku
                ->pluck('kode')
                ->all()
        );

        $this->assertSame(
            ['2.1', '2.2'],
            $level2->indikatorPerilaku
                ->pluck('kode')
                ->all()
        );

        $response->assertSeeInOrder([
            'Indikator integritas satu satu.',
            'Indikator integritas satu dua.',
            'Indikator integritas satu tiga.',
            'Indikator integritas dua satu.',
            'Indikator integritas dua dua.',
        ]);
    }

    /**
     * TC-31: Level dan indikator nonaktif
     * tetap tersedia pada halaman detail.
     */
    public function test_detail_displays_inactive_levels_and_indicators(): void
    {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetDetail();

        $response = $this->get(
            route('kompetensi.show', $dataset['kompetensi'])
        );

        $response->assertOk()
            ->assertSeeText('Deskripsi integritas level tiga.')
            ->assertSeeText('Indikator integritas dua dua.')
            ->assertSeeText('Indikator integritas tiga satu.')
            ->assertSeeText('Tidak Aktif');

        $detail = $response->viewData('kompetensi');

        $level2 = $detail->levelKompetensi
            ->firstWhere('level', 2);

        $level3 = $detail->levelKompetensi
            ->firstWhere('level', 3);

        $this->assertNotNull($level2);
        $this->assertNotNull($level3);

        $this->assertTrue($level2->is_active);
        $this->assertFalse($level3->is_active);

        $indikator22 = $level2->indikatorPerilaku
            ->firstWhere('kode', '2.2');

        $indikator31 = $level3->indikatorPerilaku
            ->firstWhere('kode', '3.1');

        $this->assertNotNull($indikator22);
        $this->assertNotNull($indikator31);

        $this->assertFalse($indikator22->is_active);
        $this->assertFalse($indikator31->is_active);

        $this->assertCount(
            3,
            $detail->levelKompetensi
        );

        // Memastikan ketiga badge nonaktif ditampilkan.
        $this->assertSame(
            3,
            substr_count(
                strip_tags($response->getContent()),
                'Tidak Aktif'
            )
        );
    }

    /**
     * TC-32: Kompetensi tanpa level tetap
     * dapat ditampilkan dengan pesan empty state.
     */
    public function test_detail_handles_kompetensi_without_levels(): void
    {
        $this->loginAsAdmin();

        $kompetensi = $this->buatKompetensi([
            'kode' => 'TEST-NO-LEVEL',
            'nama' => 'Kompetensi Tanpa Level',
        ]);

        $response = $this->get(
            route('kompetensi.show', $kompetensi)
        );

        $response->assertOk()
            ->assertViewIs('kompetensi.show')
            ->assertSeeText('Kompetensi Tanpa Level')
            ->assertSeeText('Belum ada level kompetensi.');

        $detail = $response->viewData('kompetensi');

        $this->assertTrue(
            $detail->relationLoaded('levelKompetensi')
        );

        $this->assertTrue(
            $detail->levelKompetensi->isEmpty()
        );

        $this->assertDatabaseCount('level_kompetensi', 0);
    }

    /**
     * TC-33: Level tanpa indikator perilaku
     * tetap ditampilkan dengan pesan empty state.
     */
    public function test_detail_handles_level_without_indicators(): void
    {
        $this->loginAsAdmin();

        $kompetensi = $this->buatKompetensi();

        $this->buatLevelKompetensi($kompetensi, [
            'level' => 1,
            'deskripsi' => 'Level tanpa indikator pengujian.',
        ]);

        $response = $this->get(
            route('kompetensi.show', $kompetensi)
        );

        $response->assertOk()
            ->assertViewIs('kompetensi.show')
            ->assertSeeText('Level tanpa indikator pengujian.')
            ->assertSeeText('Belum ada indikator perilaku')
            ->assertSeeText('pada level ini.');

        $detail = $response->viewData('kompetensi');

        $this->assertCount(
            1,
            $detail->levelKompetensi
        );

        $level = $detail->levelKompetensi->first();

        $this->assertTrue(
            $level->relationLoaded('indikatorPerilaku')
        );

        $this->assertTrue(
            $level->indikatorPerilaku->isEmpty()
        );

        $this->assertDatabaseCount('indikator_perilaku', 0);
    }

    /**
     * TC-34: Kompetensi yang tidak ditemukan
     * menghasilkan HTTP 404.
     */
    public function test_detail_returns_not_found_for_missing_kompetensi(): void
    {
        $this->loginAsAdmin();

        $id = 999999;

        $this->assertDatabaseMissing('kompetensi', [
            'id' => $id,
        ]);

        $this->get(route('kompetensi.show', [
            'kompetensi' => $id,
        ]))->assertNotFound();
    }

    /**
     * TC-35: Parameter jenis kompetensi
     * yang tidak valid harus ditolak.
     */
    public function test_index_rejects_invalid_kompetensi_type(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->from(route('kompetensi.index'))
            ->get(route('kompetensi.index', [
                'jenis' => 'teknis',
            ]));

        $response->assertRedirect(
            route('kompetensi.index')
        )->assertSessionHasErrors('jenis');

        $this->assertAuthenticated();

        $this->assertDatabaseCount('kompetensi', 4);
    }

    /**
     * TC-36: Parameter status kompetensi
     * yang tidak valid harus ditolak.
     */
    public function test_index_rejects_invalid_kompetensi_status(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->from(route('kompetensi.index'))
            ->get(route('kompetensi.index', [
                'status' => '2',
            ]));

        $response->assertRedirect(
            route('kompetensi.index')
        )->assertSessionHasErrors('status');

        $this->assertAuthenticated();

        $this->assertDatabaseCount('kompetensi', 4);
    }

    /**
     * TC-37: Parameter pencarian dibatasi
     * maksimal 150 karakter.
     */
    public function test_index_validates_search_length_boundary(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        // Di bawah dan tepat pada batas maksimum.
        foreach ([149, 150] as $panjang) {
            $search = str_repeat('A', $panjang);

            $response = $this->get(
                route('kompetensi.index', [
                    'search' => $search,
                ])
            );

            $response->assertOk()
                ->assertSessionHasNoErrors();

            $this->assertSame(
                0,
                $response->viewData('kompetensi')->total()
            );
        }

        // Melebihi batas maksimum.
        $search = str_repeat('A', 151);

        $response = $this->from(route('kompetensi.index'))
            ->get(route('kompetensi.index', [
                'search' => $search,
            ]));

        $response->assertRedirect(
            route('kompetensi.index')
        )->assertSessionHasErrors('search');

        $this->assertAuthenticated();

        $this->assertDatabaseCount('kompetensi', 4);
    }

    /**
     * TC-38: Parameter pencarian berbentuk
     * array harus ditolak.
     */
    public function test_index_rejects_array_search_parameter(): void
    {
        $this->loginAsAdmin();

        $this->buatDatasetIndex();

        $response = $this->from(route('kompetensi.index'))
            ->get(route('kompetensi.index', [
                'search' => [
                    'Integritas',
                    'Kerjasama',
                ],
            ]));

        $response->assertRedirect(
            route('kompetensi.index')
        )->assertSessionHasErrors('search');

        $this->assertAuthenticated();

        $this->assertDatabaseCount('kompetensi', 4);
    }

    /**
     * Mencari elemen menu Kamus Kompetensi
     * secara spesifik pada sidebar.
     */
    private function cariMenuKamusKompetensi(
        string $html
    ): ?DOMElement {
        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();

            libxml_use_internal_errors($previous);
        }

        $xpath = new DOMXPath($document);

        $nodes = $xpath->query(
            '//aside//a['
            .'contains(concat(" ", normalize-space(@class), " "),'
            .' " nav-link ")'
            .' and contains(normalize-space(.), "Kamus Kompetensi")'
            .']'
        );

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);

        return $node instanceof DOMElement
            ? $node
            : null;
    }

    /**
     * Memeriksa apakah menu sidebar
     * memiliki class active.
     */
    private function menuBerstatusAktif(
        DOMElement $menu
    ): bool {
        $classes = preg_split(
            '/\s+/',
            trim($menu->getAttribute('class')),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        return in_array(
            'active',
            $classes ?: [],
            true
        );
    }

    /**
     * TC-39: Super Admin dapat melihat
     * menu Kamus Kompetensi pada sidebar.
     */
    public function test_super_admin_can_see_kompetensi_menu(): void
    {
        $this->loginAsAdmin();

        $response = $this->get(route('dashboard'));

        $response->assertOk();

        $menu = $this->cariMenuKamusKompetensi(
            $response->getContent()
        );

        $this->assertNotNull($menu);

        $this->assertSame(
            route('kompetensi.index'),
            $menu->getAttribute('href')
        );
    }

    /**
     * TC-40: Operator dapat melihat
     * menu Kamus Kompetensi pada sidebar.
     */
    public function test_operator_can_see_kompetensi_menu(): void
    {
        $user = $this->makeUserWithRole('operator');

        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertOk();

        $menu = $this->cariMenuKamusKompetensi(
            $response->getContent()
        );

        $this->assertNotNull($menu);

        $this->assertSame(
            route('kompetensi.index'),
            $menu->getAttribute('href')
        );
    }

    /**
     * TC-41: Viewer tidak dapat melihat
     * menu Kamus Kompetensi pada sidebar.
     */
    public function test_viewer_cannot_see_kompetensi_menu(): void
    {
        $user = $this->makeUserWithRole('viewer');

        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertOk();

        $menu = $this->cariMenuKamusKompetensi(
            $response->getContent()
        );

        $this->assertNull($menu);
    }

    /**
     * TC-42: Menu Kamus Kompetensi berstatus
     * active ketika halaman index dibuka.
     */
    public function test_kompetensi_menu_is_active_on_index(): void
    {
        $this->loginAsAdmin();

        $response = $this->get(
            route('kompetensi.index')
        );

        $response->assertOk();

        $menu = $this->cariMenuKamusKompetensi(
            $response->getContent()
        );

        $this->assertNotNull($menu);

        $this->assertTrue(
            $this->menuBerstatusAktif($menu)
        );
    }

    /**
     * TC-43: Menu Kamus Kompetensi tetap active
     * ketika halaman detail dibuka.
     */
    public function test_kompetensi_menu_is_active_on_detail(): void
    {
        $this->loginAsAdmin();

        $kompetensi = $this->buatKompetensi();

        $response = $this->get(
            route('kompetensi.show', $kompetensi)
        );

        $response->assertOk();

        $menu = $this->cariMenuKamusKompetensi(
            $response->getContent()
        );

        $this->assertNotNull($menu);

        $this->assertTrue(
            $this->menuBerstatusAktif($menu)
        );
    }

    /**
     * TC-44: Menu Kamus Kompetensi tidak active
     * ketika pengguna membuka modul lain.
     */
    public function test_kompetensi_menu_is_not_active_on_other_pages(): void
    {
        $this->loginAsAdmin();

        $routes = [
            'dashboard',
            'opds.index',
            'pns.index',
            'jabatans.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->get(
                route($routeName)
            );

            $response->assertOk();

            $menu = $this->cariMenuKamusKompetensi(
                $response->getContent()
            );

            $this->assertNotNull(
                $menu,
                'Menu tidak ditemukan pada '.$routeName
            );

            $this->assertFalse(
                $this->menuBerstatusAktif($menu),
                'Menu tidak seharusnya active pada '.$routeName
            );
        }
    }

    /**
     * TC-45: Kamus Kompetensi bersifat read-only
     * dan tidak menyediakan mutation route.
     */
    public function test_kompetensi_module_is_read_only(): void
    {
        $this->loginAsAdmin();

        $dataset = $this->buatDatasetDetail();

        $kompetensi = $dataset['kompetensi'];

        $registeredRoutes = collect(
            Route::getRoutes()->getRoutes()
        )->filter(function ($route) {
            return str_starts_with(
                $route->getName() ?? '',
                'kompetensi.'
            )
                || $route->uri() === 'kompetensi'
                || str_starts_with(
                    $route->uri(),
                    'kompetensi/'
                );
        });

        // Hanya terdapat route index dan show.
        $this->assertCount(2, $registeredRoutes);

        $this->assertSame(
            ['kompetensi.index', 'kompetensi.show'],
            $registeredRoutes
                ->map(fn ($route) => $route->getName())
                ->sort()
                ->values()
                ->all()
        );

        // Seluruh route hanya menerima GET dan HEAD.
        foreach ($registeredRoutes as $route) {
            $this->assertSame(
                ['GET', 'HEAD'],
                $route->methods()
            );
        }

        // Percobaan membuat kompetensi.
        $this->post(route('kompetensi.index'), [
            'kode' => 'TEST-NEW',
            'nama' => 'Kompetensi Baru',
        ])->assertStatus(405);

        // Percobaan mengubah kompetensi.
        $this->put(
            route('kompetensi.show', $kompetensi),
            [
                'nama' => 'Nama Diubah',
            ]
        )->assertStatus(405);

        // Percobaan mengubah sebagian data.
        $this->patch(
            route('kompetensi.show', $kompetensi),
            [
                'is_active' => false,
            ]
        )->assertStatus(405);

        // Percobaan menghapus kompetensi.
        $this->delete(
            route('kompetensi.show', $kompetensi)
        )->assertStatus(405);

        // Memastikan data tidak berubah.
        $this->assertDatabaseHas('kompetensi', [
            'id' => $kompetensi->id,
            'kode' => 'M.01',
            'nama' => 'Integritas',
            'is_active' => true,
        ]);

        $this->assertDatabaseMissing('kompetensi', [
            'kode' => 'TEST-NEW',
        ]);

        // Memastikan seluruh relasi tetap utuh.
        $this->assertDatabaseCount('kompetensi', 2);
        $this->assertDatabaseCount('level_kompetensi', 4);
        $this->assertDatabaseCount('indikator_perilaku', 7);
    }
}
