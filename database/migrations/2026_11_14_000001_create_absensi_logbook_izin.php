<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tabel peserta magang (dari KP). Dilewati bila tabel sudah ada. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('absensis')) {
            Schema::create('absensis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('tanggal');
                $table->time('jam_masuk')->nullable();
                $table->time('jam_pulang')->nullable();
                $table->string('status')->default('hadir'); // hadir, terlambat, izin, sakit, alpa
                $table->text('keterangan')->nullable();
                $table->timestamps();
                $table->string('foto_masuk')->nullable();
                $table->string('foto_keluar')->nullable();

                $table->unique(['user_id', 'tanggal']);
            });
        }

        if (! Schema::hasTable('logbooks')) {
            Schema::create('logbooks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('tanggal');
                $table->text('nama_aktivitas');
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->string('foto')->nullable();
                $table->timestamps();
                $table->text('keterangan')->nullable();
            });
        }

        if (! Schema::hasTable('pengajuan_izins')) {
            Schema::create('pengajuan_izins', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('jenis', ['izin', 'sakit']);
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->text('keterangan');
                $table->string('bukti')->nullable();
                $table->string('status')->default('menunggu');
                $table->text('catatan_mentor')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_izins');
        Schema::dropIfExists('logbooks');
        Schema::dropIfExists('absensis');
    }
};
