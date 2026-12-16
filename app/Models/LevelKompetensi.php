<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LevelKompetensi extends Model
{
    protected $table = 'level_kompetensi';

    protected $fillable = [
        'kompetensi_id',
        'level',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // Level merupakan bagian dari satu kompetensi.
    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(
            Kompetensi::class,
            'kompetensi_id'
        );
    }

    // Setiap level memiliki indikator perilaku.
    public function indikatorPerilaku(): HasMany
    {
        return $this->hasMany(
            IndikatorPerilaku::class,
            'level_kompetensi_id'
        );
    }

    // Level dapat digunakan dalam banyak SKJ.
    public function detailSkj(): HasMany
    {
        return $this->hasMany(
            DetailStandarKompetensiJabatan::class,
            'level_kompetensi_id'
        );
    }
}
