<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kartu akses peserta magang.
 *  - kartu_akses_pengajuans : pengajuan dari peserta (kartu baru / penggantian), diverifikasi petugas K3.
 *  - kartu_akses            : kartu yang sudah diterbitkan K3 (nomor kartu, masa berlaku, status pemakaian).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kartu_akses_pengajuans')) {
            Schema::create('kartu_akses_pengajuans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('jenis', ['baru', 'pengganti'])->default('baru');
                $table->text('alasan')->nullable();
                $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
                $table->text('catatan_k3')->nullable();
                $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('diverifikasi_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('kartu_akses')) {
            Schema::create('kartu_akses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('pengajuan_id')->nullable()->constrained('kartu_akses_pengajuans')->nullOnDelete();
                $table->string('nomor_kartu', 50)->unique();
                $table->date('berlaku_mulai');
                $table->date('berlaku_sampai');
                $table->enum('status', ['aktif', 'dikembalikan', 'hilang', 'diganti'])->default('aktif');
                $table->text('catatan')->nullable();
                $table->foreignId('diterbitkan_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kartu_akses');
        Schema::dropIfExists('kartu_akses_pengajuans');
    }
};
