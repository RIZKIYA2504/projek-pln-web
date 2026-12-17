<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun awal untuk setiap role. Memakai updateOrCreate (berdasarkan email) agar
     * db:seed bisa dijalankan berulang tanpa error "Duplicate entry ... users_email_unique".
     *
     * Password di bawah hanya untuk pengembangan, WAJIB diganti sebelum dipakai di server sebenarnya.
     */
    public function run(): void
    {
        $akun = [
            ['name' => 'superadmin', 'email' => 'superadmin@gmail.com', 'role' => 'superadmin', 'password' => 'superadmin'],
            ['name' => 'admin',      'email' => 'admin@gmail.com',      'role' => 'admin',      'password' => 'admin'],
            ['name' => 'k3',         'email' => 'k3@gmail.com',         'role' => 'k3',         'password' => 'k3'],
            ['name' => 'mentor',     'email' => 'mentor@gmail.com',     'role' => 'mentor',     'password' => 'mentor'],
            ['name' => 'peserta',    'email' => 'peserta@gmail.com',    'role' => 'peserta',    'password' => 'peserta'],
        ];

        foreach ($akun as $data) {
            // Password di-hash otomatis oleh cast 'hashed' pada model User
            User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'role' => $data['role'], 'status' => 'active', 'password' => $data['password']]
            );
        }
    }
}
