<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto profil untuk role selain peserta magang (superadmin, admin, k3, mentor).
 * Peserta magang memakai pas foto dari berkas pendaftarannya, jadi kolom ini tidak dipakai mereka.
 * Aman dijalankan berulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'foto_profil')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('foto_profil')->nullable();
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
