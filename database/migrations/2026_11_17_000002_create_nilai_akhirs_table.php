<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nilai akhir peserta magang: satu peserta satu penilaian dari mentornya.
 * Enam aspek dinilai 0-100; nilai_akhir = rata-rata keenam aspek, predikat A-D.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nilai_akhirs')) {
            return;
        }

        Schema::create('nilai_akhirs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('disiplin');
            $table->unsignedTinyInteger('kualitas_kerja');
            $table->unsignedTinyInteger('inisiatif');
            $table->unsignedTinyInteger('kerja_sama');
            $table->unsignedTinyInteger('komunikasi');
            $table->unsignedTinyInteger('tanggung_jawab');
            $table->decimal('nilai_akhir', 5, 2);
            $table->string('predikat', 2);
            $table->text('catatan')->nullable();
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_akhirs');
    }
};
