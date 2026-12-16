<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_kompetensi_jabatan', function (Blueprint $table) {
            $table->id();

            $table->string('kode', 100)->unique();
            $table->string('nama', 255);

            // Referensi atau spesifik.
            $table->string('jenis_standar', 30);

            $table->foreignId('kelompok_jabatan_id')
                ->nullable()
                ->constrained('kelompok_jabatan')
                ->restrictOnDelete();

            $table->foreignId('jabatan_id')
                ->nullable()
                ->constrained('jabatan')
                ->restrictOnDelete();

            $table->string('jenjang', 50)->nullable();

            // Versioning standar.
            $table->unsignedInteger('versi')->default(1);

            // Sumber dan dasar hukum.
            $table->string('sumber_regulasi', 255);
            $table->string('referensi_lampiran', 255);
            $table->text('url_dokumen')->nullable();

            // Periode berlaku standar.
            $table->date('tanggal_berlaku')->nullable();
            $table->date('tanggal_berakhir')->nullable();

            // Verifikasi standar.
            $table->string('status_verifikasi', 30)
                ->default('draft');

            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('diverifikasi_pada')->nullable();

            $table->text('keterangan')->nullable();

            // Standar tidak langsung aktif ketika dibuat.
            $table->boolean('is_active')->default(false);

            $table->timestamps();

            // Mendukung pencarian standar referensi.
            $table->index(
                [
                    'kelompok_jabatan_id',
                    'jenjang',
                    'is_active',
                ],
                'idx_skj_referensi'
            );

            // Mendukung pencarian standar spesifik.
            $table->index(
                ['jabatan_id', 'is_active'],
                'idx_skj_spesifik'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_kompetensi_jabatan');
    }
};
