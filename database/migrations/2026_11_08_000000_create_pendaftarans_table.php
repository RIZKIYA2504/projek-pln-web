<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            // Formulir
            $table->string('nama_lengkap');
            $table->string('nim');                 // NIM / NIS
            $table->string('institusi');
            $table->string('jurusan');
            $table->string('no_hp', 20);
            $table->text('alamat');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');

            // Berkas (path di storage private)
            $table->string('berkas_surat_pengantar')->nullable();
            $table->string('berkas_cv')->nullable();
            $table->string('berkas_transkrip')->nullable();
            $table->string('berkas_foto')->nullable();

            // Status & verifikasi
            $table->enum('status', ['draft', 'diajukan', 'diterima', 'ditolak'])->default('draft');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('diverifikasi_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftarans');
    }
};
