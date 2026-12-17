<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambah status akun 'nonaktif': akun peserta magang yang masa magangnya sudah lama selesai.
 * Akun nonaktif tidak bisa login, tetapi seluruh datanya (absensi, logbook, nilai, sertifikat) tetap tersimpan.
 *
 * Aman dijalankan berulang: dilewati bila 'nonaktif' sudah ada di enum.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $kolom = DB::selectOne("SHOW COLUMNS FROM users WHERE Field = 'status'");

        if ($kolom && str_contains((string) $kolom->Type, 'nonaktif')) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY status ENUM('verify','active','banned','nonaktif') NOT NULL");
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Akun nonaktif diturunkan menjadi 'verify' (belum bisa login) sebelum enum dipersempit
        DB::table('users')->where('status', 'nonaktif')->update(['status' => 'verify']);

        DB::statement("ALTER TABLE users MODIFY status ENUM('verify','active','banned') NOT NULL");
    }
};
