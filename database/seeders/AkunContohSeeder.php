<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\PembimbingMagang;
use App\Models\Pendaftaran;
use App\Models\Periode;
use App\Models\ProfilMagang;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Dua akun peserta magang contoh untuk uji coba:
 *  - magang.aktif@gmail.com     : magang sedang berjalan, akun aktif
 *  - magang.nonaktif@gmail.com  : magang sudah selesai lama, akun sudah dinonaktifkan (muncul di Riwayat Anak Magang)
 * Password keduanya: magang123 (hanya untuk pengembangan, ganti sebelum dipakai di server sebenarnya).
 *
 * Aman dijalankan berulang (updateOrCreate).  Jalankan: php artisan db:seed --class=AkunContohSeeder
 */
class AkunContohSeeder extends Seeder
{
    public function run(): void
    {
        $bidang = Bidang::firstOrCreate(['nama_bidang' => 'Umum'], ['keterangan' => 'Bidang contoh']);

        $periode = Periode::first() ?? Periode::create([
            'nama'          => 'Periode Contoh',
            'kuota'         => 20,
            'tanggal_buka'  => today()->subYear()->toDateString(),
            'tanggal_tutup' => today()->addYear()->toDateString(),
            'aktif'         => false,
        ]);

        $mentorId = PembimbingMagang::query()->value('id');

        $akun = [
            [
                'name' => 'Rizky Pratama', 'email' => 'magang.aktif@gmail.com', 'status' => 'active',
                'nim' => '2111110001', 'jenjang' => 'smk', 'institusi' => 'SMK Negeri 1 Pekanbaru', 'jurusan' => 'Teknik Komputer dan Jaringan',
                'mulai' => today()->subMonths(2), 'selesai' => today()->addMonths(4),
            ],
            [
                'name' => 'Siti Rahma', 'email' => 'magang.nonaktif@gmail.com', 'status' => 'nonaktif',
                'nim' => '2111110002', 'jenjang' => 'kuliah', 'institusi' => 'Universitas Riau', 'jurusan' => 'Teknik Elektro',
                'mulai' => today()->subMonths(8), 'selesai' => today()->subMonths(2),
            ],
        ];

        foreach ($akun as $a) {
            $user = User::updateOrCreate(
                ['email' => $a['email']],
                ['name' => $a['name'], 'role' => 'magang', 'status' => $a['status'], 'password' => 'magang123']
            );

            Pendaftaran::updateOrCreate(['user_id' => $user->id], [
                'periode_id'      => $periode->id,
                'nama_lengkap'    => $a['name'],
                'jenjang'         => $a['jenjang'],
                'nim'             => $a['nim'],
                'institusi'       => $a['institusi'],
                'jurusan'         => $a['jurusan'],
                'no_hp'           => '081200000000',
                'alamat'          => 'Pekanbaru, Riau',
                'tanggal_mulai'   => $a['mulai']->toDateString(),
                'tanggal_selesai' => $a['selesai']->toDateString(),
                'status'          => 'diterima',
                'diajukan_at'     => $a['mulai']->copy()->subDays(14),
                'diverifikasi_at' => $a['mulai']->copy()->subDays(7),
            ]);

            ProfilMagang::updateOrCreate(['user_id' => $user->id], [
                'nim'                  => $a['nim'],
                'kampus'               => $a['institusi'],
                'jurusan'              => $a['jurusan'],
                'bidang_id'            => $bidang->id,
                'mentor_pembimbing_id' => $mentorId,
                'tgl_mulai'            => $a['mulai']->toDateString(),
                'tgl_selesai'          => $a['selesai']->toDateString(),
            ]);
        }
    }
}
