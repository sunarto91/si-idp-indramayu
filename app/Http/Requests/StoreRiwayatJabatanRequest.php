<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRiwayatJabatanRequest extends FormRequest
{
    /**
     * Otorisasi tetap diperiksa oleh middleware RBAC.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_active
            && $this->user()->roles()
                ->whereIn('kode', ['super_admin', 'operator'])
                ->exists();
    }

    /**
     * Validasi data riwayat jabatan baru.
     */
    public function rules(): array
    {
        return [
            'jabatan_id' => [
                'required',
                'integer',
                Rule::exists('jabatan', 'id')
                    ->where('is_active', true),
            ],

            'kelompok_jabatan_id' => [
                'required',
                'integer',
                Rule::exists('kelompok_jabatan', 'id')
                    ->where('is_active', true),
            ],

            'level_asesmen_id' => [
                'nullable',
                'integer',
                Rule::exists('level_asesmen', 'id')
                    ->where('is_active', true),
            ],

            'opd_id' => [
                'required',
                'integer',
                Rule::exists('opds', 'id')
                    ->where('is_active', true),
            ],

            'tmt_jabatan' => [
                'required',
                'date_format:Y-m-d',
            ],

            'nomor_sk' => [
                'nullable',
                'string',
                'max:100',
            ],

            'tanggal_sk' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:tmt_jabatan',
            ],

            'jenis_perubahan' => [
                'required',
                Rule::in([
                    'pengangkatan',
                    'promosi',
                    'mutasi',
                    'rotasi',
                    'demosi',
                    'penyesuaian',
                ]),
            ],

            'keterangan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * Validasi hubungan jabatan, kelompok, dan level asesmen.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Hindari query tambahan jika field utama belum lulus validasi dasar.
                if (
                    $validator->errors()->has('jabatan_id')
                    || $validator->errors()->has('kelompok_jabatan_id')
                    || $validator->errors()->has('level_asesmen_id')
                ) {
                    return;
                }

                $jabatanId = $this->input('jabatan_id');
                $kelompokId = $this->input('kelompok_jabatan_id');
                $levelId = $this->input('level_asesmen_id');

                // Ambil kelompok dan level yang ditetapkan pada master Jabatan.
                $jabatan = DB::table('jabatan')
                    ->select('kelompok_jabatan_id', 'level_asesmen_id')
                    ->where('id', $jabatanId)
                    ->where('is_active', true)
                    ->first();

                // Pastikan jabatan berasal dari kelompok yang dipilih.
                if (
                    ! $jabatan
                    || (int) $jabatan->kelompok_jabatan_id !== (int) $kelompokId
                ) {
                    $validator->errors()->add(
                        'kelompok_jabatan_id',
                        'Kelompok jabatan tidak sesuai dengan jabatan yang dipilih.'
                    );

                    return;
                }

                // Level pada riwayat harus mengikuti master Jabatan.
                $levelId = $levelId !== null && $levelId !== ''
                    ? (int) $levelId
                    : null;

                $levelJabatanId = $jabatan->level_asesmen_id !== null
                    ? (int) $jabatan->level_asesmen_id
                    : null;

                if ($levelId !== $levelJabatanId) {
                    $validator->errors()->add(
                        'level_asesmen_id',
                        'Level asesmen harus mengikuti level pada master jabatan.'
                    );

                    return;
                }

                // Jika Jabatan memiliki level, pastikan pemetaan aktifnya tersedia.
                if ($levelId !== null) {
                    $sesuaiLevel = DB::table('pemetaan_level_asesmen')
                        ->where('kelompok_jabatan_id', $kelompokId)
                        ->where('level_asesmen_id', $levelId)
                        ->where('is_active', true)
                        ->exists();

                    if (! $sesuaiLevel) {
                        $validator->errors()->add(
                            'level_asesmen_id',
                            'Level asesmen jabatan belum tersedia pada pemetaan aktif kelompok.'
                        );
                    }
                }
            },
        ];
    }
}
