<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Periode pendaftaran + kuota
        Schema::create('periodes', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->unsignedInteger('kuota');
            $table->date('tanggal_buka');
            $table->date('tanggal_tutup');
            $table->boolean('aktif')->default(true);
            $table->text('catatan')->nullable();   // pesan tambahan untuk peserta (opsional)
            $table->timestamps();
        });

        // Pengumuman yang diatur admin / superadmin
        Schema::create('pengumumans', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->text('isi');
            $table->enum('jenis', ['info', 'kuota_habis', 'periode_baru'])->default('info');
            $table->boolean('tampil')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Pendaftaran terikat ke periode saat diajukan
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->foreignId('periode_id')->nullable()->after('user_id')
                ->constrained('periodes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('periode_id');
        });
        Schema::dropIfExists('pengumumans');
        Schema::dropIfExists('periodes');
    }
};
