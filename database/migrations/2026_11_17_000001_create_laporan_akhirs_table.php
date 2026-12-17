<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan akhir magang: satu peserta satu laporan (bisa diganti selama masa magang).
 * Berkasnya disimpan private di storage/app/private/laporan-akhir/{user_id}/.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('laporan_akhirs')) {
            return;
        }

        Schema::create('laporan_akhirs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('judul', 150);
            $table->text('catatan')->nullable();
            $table->string('file_path');
            $table->string('nama_asli');
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_akhirs');
    }
};
