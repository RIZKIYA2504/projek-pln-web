<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan data (aman dijalankan berulang, hanya mengubah yang memang masih salah/kosong):
 *
 *  1. Periode #1: tanggal tutup 2027-11-19 hampir pasti salah ketik tahun -> 2026-11-19
 *     (setara dengan perbaikan_20261122.sql butir 3 yang belum sempat dijalankan).
 *  2. Pendaftaran lama yang kolom jenjang-nya kosong (kolom baru, data lama tidak terisi) diisi dari
 *     nama institusi: diawali SMK/SMA/MA/STM -> 'smk', selain itu -> 'kuliah'.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('periodes')) {
            DB::table('periodes')
                ->where('id', 1)
                ->where('tanggal_tutup', '2027-11-19')
                ->update(['tanggal_tutup' => '2026-11-19']);
        }

        if (Schema::hasTable('pendaftarans') && Schema::hasColumn('pendaftarans', 'jenjang')) {
            DB::table('pendaftarans')
                ->whereNull('jenjang')
                ->select('id', 'institusi')
                ->orderBy('id')
                ->each(function ($p) {
                    $smk = preg_match('/^\s*(SMK|SMA|MA|STM|SMKN|SMAN)\b/i', (string) $p->institusi) === 1;

                    DB::table('pendaftarans')->where('id', $p->id)->update(['jenjang' => $smk ? 'smk' : 'kuliah']);
                });
        }
    }

    public function down(): void
    {
        // Perbaikan data; tidak dibalik.
    }
};
