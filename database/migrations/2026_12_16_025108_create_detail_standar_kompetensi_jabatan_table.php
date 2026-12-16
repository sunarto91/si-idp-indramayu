<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_standar_kompetensi_jabatan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('standar_kompetensi_jabatan_id');

            $table->foreignId('kompetensi_id');

            $table->foreignId('level_kompetensi_id');

            $table->timestamps();

            // Relasi dengan tabel utama SKJ.
            $table->foreign(
                'standar_kompetensi_jabatan_id',
                'fk_detail_skj_header'
            )
                ->references('id')
                ->on('standar_kompetensi_jabatan')
                ->restrictOnDelete();

            // Relasi dengan master kompetensi.
            $table->foreign(
                'kompetensi_id',
                'fk_detail_skj_kompetensi'
            )
                ->references('id')
                ->on('kompetensi')
                ->restrictOnDelete();

            // Memastikan level kompetensi benar-benar
            // berasal dari kompetensi yang dipilih.
            $table->foreign(
                ['kompetensi_id', 'level_kompetensi_id'],
                'fk_detail_skj_level'
            )
                ->references(['kompetensi_id', 'id'])
                ->on('level_kompetensi')
                ->restrictOnDelete();

            // Satu SKJ hanya memiliki satu standar
            // untuk setiap kompetensi.
            $table->unique(
                [
                    'standar_kompetensi_jabatan_id',
                    'kompetensi_id',
                ],
                'uk_detail_skj_kompetensi'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_standar_kompetensi_jabatan');
    }
};
