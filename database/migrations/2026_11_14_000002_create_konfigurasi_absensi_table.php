<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('konfigurasi_absensi')) {
            return;
        }

        Schema::create('konfigurasi_absensi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lokasi')->default('PLN UID Riau dan Kepulauan Riau');
            $table->decimal('latitude', 12, 9)->default(0.502197803);
            $table->decimal('longitude', 12, 9)->default(101.410148689);
            $table->unsignedInteger('radius_meter')->default(100);
            $table->time('jam_masuk')->default('07:30:00');
            $table->time('jam_keluar')->default('16:30:00');
            $table->time('jam_keluar_jumat')->default('17:00:00');
            $table->string('zona_waktu')->default('Asia/Jakarta');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfigurasi_absensi');
    }
};
