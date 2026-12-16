<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_kompetensi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('kompetensi_id')
                ->constrained('kompetensi')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('level');
            $table->text('deskripsi');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Setiap kompetensi hanya memiliki satu record
            // untuk masing-masing level.
            $table->unique(
                ['kompetensi_id', 'level'],
                'uk_level_kompetensi'
            );

            // Referensi untuk foreign key komposit
            // pada detail standar kompetensi jabatan.
            $table->unique(
                ['kompetensi_id', 'id'],
                'uk_kompetensi_level_id'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_kompetensi');
    }
};
