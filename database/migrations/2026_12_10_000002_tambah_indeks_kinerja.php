<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks untuk query yang sering jalan: rekap per peserta per tanggal, daftar menunggu verifikasi,
 * filter akun per role/status. Idempotent: indeks yang sudah ada dilewati.
 * (absensis sudah punya unique user_id+tanggal, jadi tidak ditambah di sini.)
 */
return new class extends Migration
{
    /** tabel => [nama indeks => [kolom...]] */
    private const INDEKS = [
        'logbooks'               => ['logbooks_user_tanggal_idx' => ['user_id', 'tanggal']],
        'pengajuan_izins'        => [
            'pengajuan_izins_status_user_idx'   => ['status', 'user_id'],
            'pengajuan_izins_user_mulai_idx'    => ['user_id', 'tanggal_mulai'],
        ],
        'pendaftarans'           => ['pendaftarans_status_idx' => ['status']],
        'users'                  => ['users_role_status_idx' => ['role', 'status']],
        'profil_magang'          => ['profil_magang_tgl_selesai_idx' => ['tgl_selesai']],
        'kartu_akses_pengajuans' => ['kartu_pengajuans_status_idx' => ['status']],
        'kartu_akses'            => ['kartu_akses_user_status_idx' => ['user_id', 'status']],
    ];

    public function up(): void
    {
        foreach (self::INDEKS as $tabel => $daftar) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            $ada = collect(Schema::getIndexes($tabel))->pluck('name')->all();

            foreach ($daftar as $nama => $kolom) {
                if (in_array($nama, $ada, true) || ! $this->kolomLengkap($tabel, $kolom)) {
                    continue;
                }

                Schema::table($tabel, fn (Blueprint $t) => $t->index($kolom, $nama));
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEKS as $tabel => $daftar) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            $ada = collect(Schema::getIndexes($tabel))->pluck('name')->all();

            foreach (array_keys($daftar) as $nama) {
                if (in_array($nama, $ada, true)) {
                    Schema::table($tabel, fn (Blueprint $t) => $t->dropIndex($nama));
                }
            }
        }
    }

    private function kolomLengkap(string $tabel, array $kolom): bool
    {
        foreach ($kolom as $k) {
            if (! Schema::hasColumn($tabel, $k)) {
                return false;
            }
        }

        return true;
    }
};
