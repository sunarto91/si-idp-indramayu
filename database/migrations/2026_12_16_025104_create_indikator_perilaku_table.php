<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikator_perilaku', function (Blueprint $table) {
            $table->id();

            $table->foreignId('level_kompetensi_id')
                ->constrained('level_kompetensi')
                ->restrictOnDelete();

            $table->string('kode', 30);
            $table->text('deskripsi');
            $table->unsignedTinyInteger('urutan');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['level_kompetensi_id', 'kode'],
                'uk_indikator_perilaku'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikator_perilaku');
    }
};
