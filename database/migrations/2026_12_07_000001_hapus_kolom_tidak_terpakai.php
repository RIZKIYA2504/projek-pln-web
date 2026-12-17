<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus kolom yang sudah tidak dipakai aplikasi:
 *  - absensis.foto_masuk, absensis.foto_keluar  (foto absen tidak pernah diisi)
 *  - laporan_akhirs.catatan                     (catatan laporan akhir dihapus dari form peserta)
 *  - logbooks.keterangan                        (keterangan logbook dihapus dari form dan tampilan)
 *  - users.foto_profil                          (unggah foto profil dihapus; peserta memakai pas foto pendaftaran)
 *
 * Aman dijalankan berulang: kolom yang sudah tidak ada dilewati.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->hapus('absensis', ['foto_masuk', 'foto_keluar']);
        $this->hapus('laporan_akhirs', ['catatan']);
        $this->hapus('logbooks', ['keterangan']);
        $this->hapus('users', ['foto_profil']);
    }

    public function down(): void
    {
        $this->tambah('absensis', function (Blueprint $t) {
            $t->string('foto_masuk')->nullable();
            $t->string('foto_keluar')->nullable();
        }, 'foto_masuk');

        $this->tambah('laporan_akhirs', function (Blueprint $t) {
            $t->text('catatan')->nullable();
        }, 'catatan');

        $this->tambah('logbooks', function (Blueprint $t) {
            $t->text('keterangan')->nullable();
        }, 'keterangan');

        $this->tambah('users', function (Blueprint $t) {
            $t->string('foto_profil')->nullable();
        }, 'foto_profil');
    }

    private function hapus(string $tabel, array $kolom): void
    {
        $ada = array_values(array_filter($kolom, fn ($k) => Schema::hasColumn($tabel, $k)));

        if ($ada) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn($ada));
        }
    }

    private function tambah(string $tabel, callable $definisi, string $kolomPenanda): void
    {
        if (! Schema::hasColumn($tabel, $kolomPenanda)) {
            Schema::table($tabel, $definisi);
        }
    }
};
