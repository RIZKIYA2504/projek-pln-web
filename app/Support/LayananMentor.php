<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bahan bersama untuk halaman-halaman mentor: identitas pembimbing dari akun login
 * dan nama tabel izin yang dipakai.
 */
class LayananMentor
{
    /*
    |--------------------------------------------------------------------------
    | HELPER: AMBIL DATA PEMBIMBING
    |--------------------------------------------------------------------------
    */

    public function ambilDataPembimbing(string $email): ?object
    {
        // Mentor yang dibuat lewat Kelola Akun otomatis didaftarkan sebagai pembimbing.
        // Barisnya dicari lewat user_id, sehingga tetap ketemu walau email akun diganti.
        $pembimbingId = null;

        if (Schema::hasTable('pembimbing_magangs') && Schema::hasTable('bidang')) {
            $akun = \App\Models\User::where('email', $email)->where('role', 'mentor')->first();

            if ($akun) {
                $pembimbingId = \App\Models\PembimbingMagang::untukUser($akun)->id;
            }
        }

        if (
            !Schema::hasTable('pembimbing_magangs') ||
            !Schema::hasColumn('pembimbing_magangs', 'email')
        ) {
            return null;
        }

        $query = DB::table('pembimbing_magangs as pm')
            ->when(
                $pembimbingId,
                fn ($q) => $q->where('pm.id', $pembimbingId),
                fn ($q) => $q->where('pm.email', $email)
            );

        if (
            Schema::hasTable('bidang') &&
            Schema::hasColumn('pembimbing_magangs', 'bidang_id') &&
            Schema::hasColumn('bidang', 'id') &&
            Schema::hasColumn('bidang', 'nama_bidang')
        ) {
            $query
                ->leftJoin('bidang as b', 'b.id', '=', 'pm.bidang_id')
                ->addSelect('pm.*', 'b.nama_bidang');
        } else {
            $query->select('pm.*');
        }

        $pembimbing = $query->first();

        if ($pembimbing && !isset($pembimbing->nama_bidang)) {
            $pembimbing->nama_bidang = '-';
        }

        return $pembimbing;
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER: MENENTUKAN TABEL PENGAJUAN IZIN
    |--------------------------------------------------------------------------
    */

    public function namaTabelIzin(): ?string
    {
        if (Schema::hasTable('pengajuan_izins')) {
            return 'pengajuan_izins';
        }

        if (Schema::hasTable('pengajuan_izin')) {
            return 'pengajuan_izin';
        }

        return null;
    }
}
