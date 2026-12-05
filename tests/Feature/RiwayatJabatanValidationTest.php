<?php

namespace Tests\Feature;

use App\Http\Requests\StoreRiwayatJabatanRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RiwayatJabatanValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Jabatan tidak boleh menggunakan kelompok yang salah.
     */
    public function test_jabatan_with_wrong_kelompok_is_rejected(): void
    {
        // 1. Buat kelompok jabatan Pelaksana.
        $pelaksanaId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PELAKSANA',
                'nama' => 'Jabatan Pelaksana',
                'is_active' => true,
            ]);

        // 2. Buat kelompok jabatan Pengawas.
        $pengawasId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PENGAWAS',
                'nama' => 'Jabatan Pengawas',
                'is_active' => true,
            ]);

        // 3. Jabatan ini sebenarnya termasuk Pengawas.
        $jabatanId = DB::table('jabatan')
            ->insertGetId([
                'kode' => 'TEST-PENGAWAS',
                'nama' => 'Kepala Subbagian Pengujian',
                'kelompok_jabatan_id' => $pengawasId,
                'is_active' => true,
            ]);

        // 4. Buat OPD pengujian.
        $opdId = DB::table('opds')
            ->insertGetId([
                'kode_opd' => 'TEST-OPD-VALIDASI',
                'nama_opd' => 'OPD Pengujian Validasi',
                'is_active' => true,
            ]);

        // 5. Kirim kombinasi yang salah.
        $data = [
            'jabatan_id' => $jabatanId,
            'kelompok_jabatan_id' => $pelaksanaId,
            'level_asesmen_id' => null,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2026-01-01',
            'jenis_perubahan' => 'promosi',
        ];

        // 6. Buat Form Request dengan data pengujian.
        $request = StoreRiwayatJabatanRequest::create(
            '/pengujian-riwayat-jabatan',
            'POST',
            $data
        );

        // 7. Jalankan rules() dan after().
        $validator = Validator::make(
            $data,
            $request->rules()
        );

        $validator->after($request->after());

        // 8. Validasi harus gagal.
        $this->assertTrue($validator->fails());

        // 9. Kesalahan harus ada pada kelompok jabatan.
        $this->assertArrayHasKey(
            'kelompok_jabatan_id',
            $validator->errors()->toArray()
        );
    }

    /**
     * Kombinasi jabatan, kelompok, dan level yang sesuai
     * harus diterima oleh sistem.
     */
    public function test_valid_jabatan_kelompok_and_level_is_accepted(): void
    {
        // 1. Membuat kelompok jabatan Pengawas.
        $kelompokId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PENGAWAS',
                'nama' => 'Jabatan Pengawas',
                'is_active' => true,
            ]);

        // 2. Membuat Level Asesmen 2.
        $levelId = DB::table('level_asesmen')
            ->insertGetId([
                'level' => 2,
                'nama' => 'Level 2',
                'is_active' => true,
            ]);

        // 3. Membuat pemetaan Pengawas ke Level 2.
        DB::table('pemetaan_level_asesmen')->insert([
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => true,
        ]);

        // 4. Membuat jabatan dengan kelompok yang benar.
        $jabatanId = DB::table('jabatan')
            ->insertGetId([
                'kode' => 'TEST-PENGAWAS-VALID',
                'nama' => 'Kepala Subbagian Pengujian',
                'kelompok_jabatan_id' => $kelompokId,
                'level_asesmen_id' => $levelId,
                'is_active' => true,
            ]);

        // 5. Membuat OPD pengujian.
        $opdId = DB::table('opds')
            ->insertGetId([
                'kode_opd' => 'TEST-OPD-VALID-002',
                'nama_opd' => 'OPD Pengujian Kombinasi',
                'is_active' => true,
            ]);

        // 6. Menyiapkan data yang valid.
        $data = [
            'jabatan_id' => $jabatanId,
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2026-01-01',
            'jenis_perubahan' => 'promosi',
        ];

        // 7. Membuat instance Form Request.
        $request = StoreRiwayatJabatanRequest::create(
            '/pengujian-riwayat-jabatan',
            'POST',
            $data
        );

        // 8. Menjalankan seluruh validasi.
        $validator = Validator::make(
            $data,
            $request->rules()
        );

        $validator->after($request->after());

        // 9. Kombinasi yang benar tidak boleh ditolak.
        $this->assertTrue(
            $validator->passes(),
            $validator->errors()->toJson()
        );
    }

    /**
     * Level asesmen yang tidak sesuai dengan kelompok
     * jabatan harus ditolak oleh sistem.
     */
    public function test_wrong_assessment_level_is_rejected(): void
    {
        // 1. Buat kelompok Pengawas.
        $kelompokId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PENGAWAS',
                'nama' => 'Jabatan Pengawas',
                'is_active' => true,
            ]);

        // 2. Level 2 diperbolehkan.
        $levelDuaId = DB::table('level_asesmen')
            ->insertGetId([
                'level' => 2,
                'nama' => 'Level 2',
                'is_active' => true,
            ]);

        // 3. Level 5 tersedia, tetapi tidak sesuai.
        $levelLimaId = DB::table('level_asesmen')
            ->insertGetId([
                'level' => 5,
                'nama' => 'Level 5',
                'is_active' => true,
            ]);

        // 4. Hanya Level 2 yang dipetakan ke Pengawas.
        DB::table('pemetaan_level_asesmen')->insert([
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelDuaId,
            'is_active' => true,
        ]);

        // 5. Buat jabatan Pengawas.
        $jabatanId = DB::table('jabatan')
            ->insertGetId([
                'kode' => 'TEST-PENGAWAS-LEVEL',
                'nama' => 'Kepala Subbagian Pengujian Level',
                'kelompok_jabatan_id' => $kelompokId,
                'level_asesmen_id' => $levelDuaId,
                'is_active' => true,
            ]);

        // 6. Buat OPD pengujian.
        $opdId = DB::table('opds')
            ->insertGetId([
                'kode_opd' => 'TEST-OPD-LEVEL',
                'nama_opd' => 'OPD Pengujian Level Asesmen',
                'is_active' => true,
            ]);

        // 7. Kirim data dengan level yang salah.
        $data = [
            'jabatan_id' => $jabatanId,
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelLimaId,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2026-01-01',
            'jenis_perubahan' => 'promosi',
        ];

        // 8. Buat instance Form Request.
        $request = StoreRiwayatJabatanRequest::create(
            '/pengujian-riwayat-jabatan',
            'POST',
            $data
        );

        // 9. Jalankan validasi dasar dan tambahan.
        $validator = Validator::make(
            $data,
            $request->rules()
        );

        $validator->after($request->after());

        // 10. Validasi harus gagal.
        $this->assertTrue($validator->fails());

        // 11. Pesan kesalahan harus terkait level asesmen.
        $this->assertArrayHasKey(
            'level_asesmen_id',
            $validator->errors()->toArray()
        );
    }

    /**
     * Pemetaan level asesmen yang tidak aktif
     * tidak boleh digunakan untuk riwayat jabatan baru.
     */
    public function test_inactive_assessment_level_mapping_is_rejected(): void
    {
        // 1. Membuat kelompok jabatan Pengawas.
        $kelompokId = DB::table('kelompok_jabatan')
            ->insertGetId([
                'kode' => 'PENGAWAS',
                'nama' => 'Jabatan Pengawas',
                'is_active' => true,
            ]);

        // 2. Membuat Level Asesmen 2 yang masih aktif.
        $levelId = DB::table('level_asesmen')
            ->insertGetId([
                'level' => 2,
                'nama' => 'Level 2',
                'is_active' => true,
            ]);

        // 3. Membuat pemetaan Pengawas ke Level 2,
        // tetapi pemetaan ini dinonaktifkan.
        DB::table('pemetaan_level_asesmen')->insert([
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => false,
        ]);

        // 4. Membuat jabatan Pengawas yang aktif.
        $jabatanId = DB::table('jabatan')
            ->insertGetId([
                'kode' => 'TEST-PENGAWAS-INACTIVE',
                'nama' => 'Kepala Subbagian Uji Pemetaan',
                'kelompok_jabatan_id' => $kelompokId,
                'level_asesmen_id' => $levelId,
                'is_active' => true,
            ]);

        // 5. Membuat OPD pengujian.
        $opdId = DB::table('opds')
            ->insertGetId([
                'kode_opd' => 'TEST-OPD-INACTIVE',
                'nama_opd' => 'OPD Uji Pemetaan Nonaktif',
                'is_active' => true,
            ]);

        // 6. Menyiapkan data riwayat jabatan.
        $data = [
            'jabatan_id' => $jabatanId,
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'opd_id' => $opdId,
            'tmt_jabatan' => '2026-01-01',
            'jenis_perubahan' => 'promosi',
        ];

        // 7. Membuat instance Form Request.
        $request = StoreRiwayatJabatanRequest::create(
            '/pengujian-riwayat-jabatan',
            'POST',
            $data
        );

        // 8. Menjalankan validasi dasar dan tambahan.
        $validator = Validator::make(
            $data,
            $request->rules()
        );

        $validator->after($request->after());

        // 9. Validasi harus menolak pemetaan nonaktif.
        $this->assertTrue(
            $validator->fails(),
            'Pemetaan level nonaktif seharusnya ditolak.'
        );

        // 10. Kesalahan harus berada pada field level.
        $this->assertArrayHasKey(
            'level_asesmen_id',
            $validator->errors()->toArray()
        );

        // 11. Pastikan referensi level sebenarnya aktif.
        $this->assertDatabaseHas('level_asesmen', [
            'id' => $levelId,
            'is_active' => true,
        ]);

        // 12. Pastikan pemetaannya memang nonaktif.
        $this->assertDatabaseHas('pemetaan_level_asesmen', [
            'kelompok_jabatan_id' => $kelompokId,
            'level_asesmen_id' => $levelId,
            'is_active' => false,
        ]);
    }
}
