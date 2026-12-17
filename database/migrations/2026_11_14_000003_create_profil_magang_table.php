<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profil peserta yang sudah diterima (NIM, kampus, jurusan, masa magang).
 * Dibuat otomatis saat admin menekan "Terima" di Verifikasi Pendaftar.
 * Foreign key ke bidang / pembimbing_magangs hanya dipasang bila tabelnya ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('profil_magang')) {
            return;
        }

        Schema::create('profil_magang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nim', 30)->nullable()->unique();
            $table->string('kampus')->nullable();
            $table->string('jurusan')->nullable();
            $table->unsignedBigInteger('mentor_pembimbing_id')->nullable();
            $table->unsignedBigInteger('bidang_id')->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->timestamps();

            if (Schema::hasTable('pembimbing_magangs')) {
                $table->foreign('mentor_pembimbing_id')->references('id')->on('pembimbing_magangs')->nullOnDelete();
            }
            if (Schema::hasTable('bidang')) {
                $table->foreign('bidang_id')->references('id')->on('bidang')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_magang');
    }
};
