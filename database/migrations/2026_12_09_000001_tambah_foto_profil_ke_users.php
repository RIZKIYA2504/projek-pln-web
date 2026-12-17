<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto profil untuk SEMUA role (superadmin, admin, k3, mentor, peserta/magang).
 * Berisi path relatif di storage tunggal (lihat App\Support\Berkas), mis. uploads/12/profil/xxxx.jpg.
 * Kolom ini pernah dihapus (2026_12_07_000001); migrasi ini mengembalikannya. Aman dijalankan berulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'foto_profil')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('foto_profil')->nullable()->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'foto_profil')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('foto_profil');
            });
        }
    }
};
