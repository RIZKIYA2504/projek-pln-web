<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengumuman dibagi dua sasaran: 'pendaftar' (calon peserta, tampil di halaman pendaftaran)
 * dan 'magang' (peserta yang sudah diterima, tampil di dashboard peserta).
 * Pengumuman lama ditujukan ke pendaftar karena sebelumnya memang tampil di halaman pendaftaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengumumans', 'untuk')) {
            Schema::table('pengumumans', function (Blueprint $table) {
                $table->string('untuk', 20)->default('pendaftar')->after('jenis');
                $table->index('untuk');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengumumans', 'untuk')) {
            Schema::table('pengumumans', function (Blueprint $table) {
                $table->dropIndex(['untuk']);
                $table->dropColumn('untuk');
            });
        }
    }
};
