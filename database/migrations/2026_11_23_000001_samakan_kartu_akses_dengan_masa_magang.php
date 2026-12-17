<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kartu akses dipakai peserta selama masa magang. Kartu aktif yang masa berlakunya melewati akhir
 * masa magang peserta dipotong sampai tanggal selesai magang. Aman dijalankan berulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kartu_akses') || ! Schema::hasTable('profil_magang')) {
            return;
        }

        $baris = DB::table('kartu_akses as k')
            ->join('profil_magang as p', 'p.user_id', '=', 'k.user_id')
            ->where('k.status', 'aktif')
            ->whereNotNull('p.tgl_selesai')
            ->whereColumn('k.berlaku_sampai', '>', 'p.tgl_selesai')
            ->select('k.id', 'k.berlaku_mulai', 'k.catatan', 'p.tgl_selesai')
            ->get();

        foreach ($baris as $r) {
            $catatan = trim(($r->catatan ? $r->catatan."\n" : '')
                .'Masa berlaku disesuaikan otomatis dengan akhir masa magang ('
                .Carbon::parse($r->tgl_selesai)->format('d/m/Y').').');

            DB::table('kartu_akses')->where('id', $r->id)->update([
                'berlaku_sampai' => $r->tgl_selesai,
                'berlaku_mulai'  => $r->berlaku_mulai > $r->tgl_selesai ? $r->tgl_selesai : $r->berlaku_mulai,
                'catatan'        => $catatan,
                'updated_at'     => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Perbaikan data; tidak dibalik.
    }
};
