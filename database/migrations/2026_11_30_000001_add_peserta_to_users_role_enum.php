<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah role 'peserta': akun yang baru mendaftar dan belum diterima.
 * Setelah pendaftarannya diverifikasi (diterima), role berubah otomatis menjadi 'magang'.
 *
 * Akun lama berrole 'magang' yang belum punya profil magang dan belum diterima dijadikan 'peserta'.
 * Aman dijalankan berulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $kolom = DB::selectOne("SHOW COLUMNS FROM users WHERE Field = 'role'");

            if ($kolom && ! str_contains((string) $kolom->Type, 'peserta')) {
                DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','admin','k3','mentor','magang','peserta') NOT NULL DEFAULT 'peserta'");
            }
        }

        if (! Schema::hasTable('profil_magang') || ! Schema::hasTable('pendaftarans')) {
            return;
        }

        DB::table('users')
            ->where('role', 'magang')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('profil_magang')
                ->whereColumn('profil_magang.user_id', 'users.id'))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('pendaftarans')
                ->whereColumn('pendaftarans.user_id', 'users.id')
                ->where('pendaftarans.status', 'diterima'))
            ->update(['role' => 'peserta']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'peserta')->update(['role' => 'magang']);

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','admin','k3','mentor','magang') NOT NULL DEFAULT 'magang'");
        }
    }
};
