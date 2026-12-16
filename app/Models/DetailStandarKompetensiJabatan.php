<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailStandarKompetensiJabatan extends Model
{
    protected $table = 'detail_standar_kompetensi_jabatan';

    protected $fillable = [
        'standar_kompetensi_jabatan_id',
        'kompetensi_id',
        'level_kompetensi_id',
    ];

    // Detail merupakan bagian dari satu SKJ.
    public function standarKompetensiJabatan(): BelongsTo
    {
        return $this->belongsTo(
            StandarKompetensiJabatan::class,
            'standar_kompetensi_jabatan_id'
        );
    }

    // Kompetensi yang dipersyaratkan.
    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(
            Kompetensi::class,
            'kompetensi_id'
        );
    }

    // Level kompetensi yang dipersyaratkan.
    public function levelKompetensi(): BelongsTo
    {
        return $this->belongsTo(
            LevelKompetensi::class,
            'level_kompetensi_id'
        );
    }
}
