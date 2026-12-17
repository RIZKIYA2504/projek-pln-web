<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat magang.
 *  - sertifikat_templates : desain (gambar latar) yang diunggah admin + pengaturan posisi/ukuran teks.
 *  - sertifikats          : sertifikat yang sudah diterbitkan untuk peserta (nomor + data nama/bidang/periode yang dikunci).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sertifikat_templates')) {
            Schema::create('sertifikat_templates', function (Blueprint $table) {
                $table->id();
                $table->string('nama_desain', 100);
                $table->string('file_path');
                $table->string('nama_asli');
                $table->unsignedInteger('lebar_px');
                $table->unsignedInteger('tinggi_px');
                // Posisi vertikal teks dalam % dari tepi atas halaman (kosong = teks tidak dicetak)
                $table->decimal('pos_nama', 5, 2)->default(42);
                $table->decimal('pos_bidang', 5, 2)->default(56);
                $table->decimal('pos_periode', 5, 2)->nullable()->default(66);
                $table->decimal('pos_nomor', 5, 2)->nullable()->default(90);
                $table->unsignedTinyInteger('ukuran_nama')->default(36);
                $table->unsignedTinyInteger('ukuran_bidang')->default(20);
                $table->unsignedTinyInteger('ukuran_teks')->default(12);
                $table->string('warna', 7)->default('#1f2937');
                $table->string('awalan_nomor', 30)->default('SERT-PLN');
                $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sertifikats')) {
            Schema::create('sertifikats', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('nomor', 60)->unique();
                $table->string('nama');
                $table->string('bidang', 150);
                $table->date('tgl_mulai')->nullable();
                $table->date('tgl_selesai')->nullable();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedInteger('urut');
                $table->timestamp('diterbitkan_at')->nullable();
                $table->timestamps();

                $table->unique(['tahun', 'urut']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikats');
        Schema::dropIfExists('sertifikat_templates');
    }
};
