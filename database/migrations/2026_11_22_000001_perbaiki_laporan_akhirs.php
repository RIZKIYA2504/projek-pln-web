<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memperbaiki tabel laporan_akhirs yang di beberapa database tidak punya AUTO_INCREMENT pada kolom id
 * (upload laporan akhir gagal: "1364 Field 'id' doesn't have a default value") dan tidak punya
 * foreign key ke users. Aman dijalankan berulang: hanya mengubah bila memang belum benar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('laporan_akhirs') || DB::getDriverName() !== 'mysql') {
            return;
        }

        $db = DB::getDatabaseName();

        // 1. id harus AUTO_INCREMENT
        $extra = DB::table('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', $db)
            ->where('TABLE_NAME', 'laporan_akhirs')
            ->where('COLUMN_NAME', 'id')
            ->value('EXTRA');

        if (! str_contains(strtolower((string) $extra), 'auto_increment')) {
            DB::statement('ALTER TABLE `laporan_akhirs` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
        }

        // 2. user_id harus punya foreign key ke users (hapus dulu baris yatim bila ada)
        $punyaFk = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', $db)
            ->where('TABLE_NAME', 'laporan_akhirs')
            ->where('COLUMN_NAME', 'user_id')
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->exists();

        if (! $punyaFk) {
            DB::table('laporan_akhirs')
                ->whereNotIn('user_id', DB::table('users')->select('id'))
                ->delete();

            Schema::table('laporan_akhirs', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Perbaikan integritas data; tidak dibalik.
    }
};
