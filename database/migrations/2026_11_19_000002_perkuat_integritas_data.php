<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memperkuat konsistensi data antar modul.
 *
 *  1. Mentor: baris pembimbing_magangs harus tertaut ke akun (users) dan nama/emailnya sama dengan akun.
 *  2. Peserta diterima: setiap pendaftaran 'diterima' wajib punya profil_magang
 *     (profil_magang adalah sumber kebenaran status diterima).
 *  3. NIM: tidak lagi unik di tingkat database. Aturannya pindah ke aplikasi
 *     (Pendaftaran::nimDipakai): hanya pendaftaran yang masih berjalan yang mengunci NIM,
 *     sehingga pendaftar yang ditolak / peserta lama yang selesai bisa mendaftar lagi.
 *
 * Aman dijalankan berulang dan di database yang sudah berisi data.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Perbaikan data di bawah memakai sintaks UPDATE ... JOIN khusus MySQL/MariaDB; di database baru
        // (mis. SQLite untuk tes) tidak ada data yang perlu diperbaiki.
        $mysql = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);

        // ---- 3. NIM: unik -> indeks biasa (dilakukan dulu agar langkah 2 tidak bentrok) ----
        $this->unikJadiIndeks('pendaftarans', 'pendaftarans_nim_unique', 'pendaftarans_nim_index');
        $this->unikJadiIndeks('profil_magang', 'profil_magang_nim_unique', 'profil_magang_nim_index');

        // ---- 1. Mentor: tautkan, samakan, bersihkan ----
        if ($mysql && Schema::hasTable('pembimbing_magangs')) {
            // Baris lama tanpa user_id ditautkan ke akun mentor dengan email yang sama
            // (tabel turunan memakai GROUP BY/DISTINCT supaya dimaterialisasi dan tidak memicu error 1093)
            DB::statement("
                UPDATE pembimbing_magangs pm
                JOIN (SELECT MIN(p2.id) AS id FROM pembimbing_magangs p2 WHERE p2.user_id IS NULL GROUP BY p2.email) pilih ON pilih.id = pm.id
                JOIN users u ON u.email = pm.email AND u.role = 'mentor'
                LEFT JOIN (SELECT DISTINCT user_id FROM pembimbing_magangs WHERE user_id IS NOT NULL) terpakai ON terpakai.user_id = u.id
                SET pm.user_id = u.id
                WHERE pm.user_id IS NULL AND terpakai.user_id IS NULL
            ");

            // Nama & email mengikuti akun
            DB::statement('
                UPDATE pembimbing_magangs pm
                JOIN users u ON u.id = pm.user_id
                SET pm.name = u.name, pm.email = u.email
            ');

            // Baris yatim (tanpa akun) yang tidak membimbing siapa pun dibuang
            DB::statement('
                DELETE FROM pembimbing_magangs
                WHERE user_id IS NULL
                  AND NOT EXISTS (SELECT 1 FROM profil_magang p WHERE p.mentor_pembimbing_id = pembimbing_magangs.id)
            ');
        }

        // ---- 2. Pendaftaran diterima tanpa profil_magang -> buatkan ----
        if ($mysql && Schema::hasTable('profil_magang')) {
            DB::statement("
                INSERT INTO profil_magang (user_id, nim, kampus, jurusan, tgl_mulai, tgl_selesai, created_at, updated_at)
                SELECT d.user_id, d.nim, d.institusi, d.jurusan, d.tanggal_mulai, d.tanggal_selesai, NOW(), NOW()
                FROM pendaftarans d
                LEFT JOIN profil_magang p ON p.user_id = d.user_id
                WHERE d.status = 'diterima' AND p.id IS NULL
            ");
        }
    }

    public function down(): void
    {
        // Data hasil perbaikan dibiarkan. Hanya indeks unik NIM yang dikembalikan,
        // dan hanya bila tidak ada NIM ganda (kalau ada, indeks biasa dipertahankan).
        foreach ([['pendaftarans', 'nim'], ['profil_magang', 'nim']] as [$tabel, $kolom]) {
            $ganda = DB::table($tabel)->whereNotNull($kolom)->groupBy($kolom)->havingRaw('COUNT(*) > 1')->exists();

            if (! $ganda && Schema::hasTable($tabel) && ! Schema::hasIndex($tabel, "{$tabel}_{$kolom}_unique")) {
                Schema::table($tabel, fn (Blueprint $t) => $t->unique($kolom));
            }
        }
    }

    /** Ganti indeks unik pada kolom nim menjadi indeks biasa (bila belum). */
    private function unikJadiIndeks(string $tabel, string $namaUnik, string $namaIndeks): void
    {
        if (! Schema::hasTable($tabel)) {
            return;
        }

        if (Schema::hasIndex($tabel, $namaUnik)) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropUnique($namaUnik));
        }

        if (! Schema::hasIndex($tabel, $namaIndeks)) {
            Schema::table($tabel, fn (Blueprint $t) => $t->index('nim', $namaIndeks));
        }
    }
};
