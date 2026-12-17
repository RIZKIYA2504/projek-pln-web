<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Logbook mencatat nama PIC (penanggung jawab kegiatan). Data lama dibiarkan kosong. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('logbooks') && ! Schema::hasColumn('logbooks', 'nama_pic')) {
            Schema::table('logbooks', function (Blueprint $table) {
                $table->string('nama_pic', 100)->nullable()->after('nama_aktivitas');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('logbooks') && Schema::hasColumn('logbooks', 'nama_pic')) {
            Schema::table('logbooks', function (Blueprint $table) {
                $table->dropColumn('nama_pic');
            });
        }
    }
};
