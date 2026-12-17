<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jenjang pendidikan pendaftar: 'smk' (SMK / SMA sederajat) atau 'kuliah' (mahasiswa).
 * Nullable supaya data lama tetap utuh; pendaftar lama tampil "-" dan baru wajib memilih
 * saat menyimpan ulang formulirnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pendaftarans', 'jenjang')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $table->string('jenjang', 20)->nullable()->after('nama_lengkap');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pendaftarans', 'jenjang')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $table->dropColumn('jenjang');
            });
        }
    }
};
