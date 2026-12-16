<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kompetensi extends Model
{
    protected $table = 'kompetensi';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'definisi',
        'sumber_regulasi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Satu kompetensi memiliki beberapa level.
    public function levelKompetensi(): HasMany
    {
        return $this->hasMany(
            LevelKompetensi::class,
            'kompetensi_id'
        );
    }

    // Kompetensi dapat digunakan dalam banyak SKJ.
    public function detailSkj(): HasMany
    {
        return $this->hasMany(
            DetailStandarKompetensiJabatan::class,
            'kompetensi_id'
        );
    }
}
