<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Role 'mentor' dipakai di seluruh aplikasi (rute, controller, seeder), tetapi
 * migrasi sebelumnya hanya mendefinisikan enum ('superadmin','admin','k3','magang').
 * Pada database baru (migrate:fresh) membuat akun mentor akan gagal
 * ("Data truncated for column 'role'"). Migrasi ini menambahkannya.
 *
 * Aman dijalankan berulang: dilewati bila 'mentor' sudah ada di enum.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $kolom = DB::selectOne("SHOW COLUMNS FROM users WHERE Field = 'role'");

        if ($kolom && str_contains((string) ($kolom->Type ?? ''), "'mentor'")) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','admin','k3','mentor','magang') NOT NULL DEFAULT 'magang'");
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Mentor diturunkan menjadi magang (hak akses paling rendah) sebelum enum dipersempit
        DB::table('users')->where('role', 'mentor')->update(['role' => 'magang']);

        DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','admin','k3','magang') NOT NULL DEFAULT 'magang'");
    }
};
