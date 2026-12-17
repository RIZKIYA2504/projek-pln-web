<?php

namespace App\View\Composers;

use App\Models\KartuAksesPengajuan;
use App\Models\PembimbingMagang;
use App\Models\Pendaftaran;
use App\Support\Notifikasi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Semua angka badge di sidebar dihitung di sini (sekali per halaman), bukan di dalam view,
 * supaya view hanya menampilkan dan aturan hitungnya ada di satu tempat.
 */
class SidebarComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();
        $role = $user->role ?? '';

        $view->with([
            // Pendaftaran menunggu verifikasi (admin & superadmin)
            'pending'             => in_array($role, ['superadmin', 'admin'], true)
                ? Pendaftaran::where('status', 'diajukan')->count() : 0,
            // Pengajuan kartu akses menunggu verifikasi (petugas K3)
            'pendingK3'           => $role === 'k3'
                ? KartuAksesPengajuan::where('status', 'diajukan')->count() : 0,
            // Badge menu lain (sama dengan kriteria lonceng notifikasi)
            'badgeMenu'           => Notifikasi::badgeSidebar($user),
            // Pengajuan izin menunggu (mentor: hanya bimbingannya; superadmin: semua)
            'jumlahIzinMenunggu'  => $this->izinMenunggu($user),
        ]);
    }

    private function izinMenunggu($user): int
    {
        if (! $user || ! in_array($user->role, ['mentor', 'superadmin'], true)
            || ! Schema::hasTable('pengajuan_izins') || ! Schema::hasTable('profil_magang')) {
            return 0;
        }

        $query = DB::table('pengajuan_izins as z')->where('z.status', 'menunggu');

        if ($user->role === 'mentor') {
            $pembimbing = PembimbingMagang::cari($user);

            if (! $pembimbing) {
                return 0;
            }

            $query->whereExists(function ($q) use ($pembimbing) {
                $q->select(DB::raw(1))
                    ->from('profil_magang as p')
                    ->whereColumn('p.user_id', 'z.user_id')
                    ->where('p.mentor_pembimbing_id', $pembimbing->id);
            });
        }

        return $query->count();
    }
}
