<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom keterangan pada tabel bidang. Migrasi pembuatan tabel bidang dilewati
 * bila tabelnya sudah ada, sehingga database lama tidak punya kolom ini
 * (padahal form Bidang, model, dan controller memakainya).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bidang', 'keterangan')) {
            Schema::table('bidang', function (Blueprint $table) {
                $table->text('keterangan')->nullable()->after('nama_bidang');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bidang', 'keterangan')) {
            Schema::table('bidang', function (Blueprint $table) {
                $table->dropColumn('keterangan');
            });
        }
    }
};
