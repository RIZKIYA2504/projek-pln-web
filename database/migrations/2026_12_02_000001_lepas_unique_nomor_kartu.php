<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor kartu akses boleh dipakai lagi oleh peserta lain setelah kartunya berstatus "dikembalikan".
 * Karena itu indeks unik pada nomor_kartu diganti indeks biasa; aturannya dijaga di aplikasi:
 * nomor yang masih dipakai (bukan "dikembalikan") tidak boleh dipakai ganda.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kartu_akses')) {
            return;
        }

        $unik = collect(Schema::getIndexes('kartu_akses'))
            ->first(fn ($i) => ($i['unique'] ?? false) && ($i['columns'] ?? []) === ['nomor_kartu']);

        if ($unik) {
            Schema::table('kartu_akses', fn (Blueprint $t) => $t->dropUnique($unik['name']));
        }

        $sudahAdaIndeks = collect(Schema::getIndexes('kartu_akses'))
            ->contains(fn ($i) => ($i['columns'] ?? []) === ['nomor_kartu']);

        if (! $sudahAdaIndeks) {
            Schema::table('kartu_akses', fn (Blueprint $t) => $t->index('nomor_kartu'));
        }
    }

    public function down(): void
    {
        // Dibiarkan: mengembalikan indeks unik bisa gagal bila sudah ada nomor kartu yang dipakai ulang.
    }
};
