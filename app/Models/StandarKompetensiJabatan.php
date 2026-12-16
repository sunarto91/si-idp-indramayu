<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StandarKompetensiJabatan extends Model
{
    protected $table = 'standar_kompetensi_jabatan';

    public const JENIS_REFERENSI = 'referensi';

    public const JENIS_SPESIFIK = 'spesifik';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'kode',
        'nama',
        'jenis_standar',
        'kelompok_jabatan_id',
        'jabatan_id',
        'jenjang',
        'versi',
        'sumber_regulasi',
        'referensi_lampiran',
        'url_dokumen',
        'tanggal_berlaku',
        'tanggal_berakhir',
        'keterangan',
    ];

    protected $attributes = [
        'versi' => 1,
        'status_verifikasi' => self::STATUS_DRAFT,
        'is_active' => false,
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'tanggal_berlaku' => 'date',
            'tanggal_berakhir' => 'date',
            'diverifikasi_pada' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    // SKJ referensi berdasarkan kelompok jabatan.
    public function kelompokJabatan(): BelongsTo
    {
        return $this->belongsTo(
            KelompokJabatan::class,
            'kelompok_jabatan_id'
        );
    }

    // SKJ spesifik berdasarkan jabatan.
    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(
            Jabatan::class,
            'jabatan_id'
        );
    }

    // Pengguna yang melakukan verifikasi SKJ.
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'diverifikasi_oleh'
        );
    }

    // Satu SKJ memiliki beberapa detail kompetensi.
    public function detailSkj(): HasMany
    {
        return $this->hasMany(
            DetailStandarKompetensiJabatan::class,
            'standar_kompetensi_jabatan_id'
        );
    }
}
