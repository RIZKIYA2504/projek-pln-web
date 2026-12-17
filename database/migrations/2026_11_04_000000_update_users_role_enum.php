<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ALTER ... MODIFY ENUM khusus MySQL/MariaDB; di driver lain role dibuat string lewat migrasi 2026_12_10
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Lebarkan dulu supaya data lama ('kasir') masih valid saat dikonversi
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','kasir','superadmin','k3','magang') NOT NULL DEFAULT 'magang'");

        // Role lama 'kasir' dijadikan 'magang' (hak akses paling rendah)
        DB::table('users')->where('role', 'kasir')->update(['role' => 'magang']);

        DB::statement("ALTER TABLE users MODIFY role ENUM('superadmin','admin','k3','magang') NOT NULL DEFAULT 'magang'");
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','kasir','superadmin','k3','magang') NOT NULL DEFAULT 'admin'");
        DB::table('users')->whereIn('role', ['superadmin', 'k3', 'magang'])->update(['role' => 'kasir']);
        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admin']);
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','kasir') NOT NULL DEFAULT 'admin'");
    }
};
