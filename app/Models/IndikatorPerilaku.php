<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndikatorPerilaku extends Model
{
    protected $table = 'indikator_perilaku';

    protected $fillable = [
        'level_kompetensi_id',
        'kode',
        'deskripsi',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // Indikator merupakan bagian dari level kompetensi.
    public function levelKompetensi(): BelongsTo
    {
        return $this->belongsTo(
            LevelKompetensi::class,
            'level_kompetensi_id'
        );
    }
}
