<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifikat sekarang hanya mencetak NAMA peserta di atas desain (Canva) yang sudah lengkap.
 * Tambahan: posisi horizontal nama (% dari kiri, 50 = tengah) dan jenis huruf nama.
 * Kolom bidang/periode/nomor lama dibiarkan (tidak dipakai lagi) supaya data lama aman.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat_templates', function (Blueprint $table) {
            if (! Schema::hasColumn('sertifikat_templates', 'pos_nama_x')) {
                $table->decimal('pos_nama_x', 5, 2)->default(50)->after('pos_nama');
            }
            if (! Schema::hasColumn('sertifikat_templates', 'huruf_nama')) {
                $table->string('huruf_nama', 20)->default('serif')->after('ukuran_nama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sertifikat_templates', function (Blueprint $table) {
            foreach (['pos_nama_x', 'huruf_nama'] as $kolom) {
                if (Schema::hasColumn('sertifikat_templates', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
