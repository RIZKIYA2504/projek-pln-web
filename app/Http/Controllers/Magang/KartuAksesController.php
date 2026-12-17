<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\KartuAkses;
use App\Models\KartuAksesPengajuan;
use App\Models\Pendaftaran;
use App\Models\ProfilMagang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Kartu akses (sisi peserta magang): mengajukan kartu baru / penggantian, melihat status
 * pengajuan dan kartu miliknya. Verifikasi & penerbitan kartu dilakukan petugas K3.
 */
class KartuAksesController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $profil = ProfilMagang::where('user_id', $user->id)->first();

        return view('magang.kartu-akses.index', [
            'profil'       => $profil,
            'masaBerakhir' => $this->masaBerakhir($profil),
            'aktif'        => KartuAkses::where('user_id', $user->id)->where('status', 'aktif')->latest('id')->first(),
            'menunggu'     => KartuAksesPengajuan::where('user_id', $user->id)->where('status', 'diajukan')->first(),
            'terakhir'     => KartuAksesPengajuan::where('user_id', $user->id)->latest('id')->first(),
            'kartuTerakhir' => KartuAkses::where('user_id', $user->id)->latest('id')->first(),
            'user'         => $user,
            'punyaFoto'    => (bool) optional(Pendaftaran::where('user_id', $user->id)->first())->berkas_foto,
        ]);
    }

    public function ajukan(Request $request)
    {
        $user = $request->user();

        // Hanya pengajuan kartu baru. Kartu hilang / rusak / ingin diganti: peserta konfirmasi langsung ke petugas K3.
        $data = $request->validate([
            'jenis'  => 'required|in:baru',
            'alasan' => ['nullable', 'string', 'max:500'],
        ], [
            'jenis.required' => 'Pilih jenis pengajuan.',
        ]);

        if ($this->masaBerakhir(ProfilMagang::where('user_id', $user->id)->first())) {
            return back()->with('error', 'Masa magang kamu sudah berakhir, kartu akses tidak dapat diajukan.');
        }

        // Dikunci per peserta supaya klik ganda / dua tab tidak menghasilkan pengajuan ganda
        $hasil = DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->first();

            // Pengajuan kartu akses hanya boleh satu kali per peserta
            if (KartuAksesPengajuan::where('user_id', $user->id)->exists()) {
                return 'Kamu sudah pernah mengajukan kartu akses. Pengajuan hanya bisa dilakukan satu kali.';
            }

            if (KartuAkses::where('user_id', $user->id)->exists()) {
                return 'Kamu sudah memiliki kartu akses. Bila kartu hilang atau rusak, konfirmasi langsung ke petugas K3.';
            }

            KartuAksesPengajuan::create([
                'user_id' => $user->id,
                'jenis'   => $data['jenis'],
                'alasan'  => $data['alasan'] ?? null,
                'status'  => 'diajukan',
            ]);

            return true;
        });

        if ($hasil !== true) {
            return back()->withInput()->with('error', $hasil);
        }

        return redirect()->route('magang.kartu-akses')
            ->with('success', 'Pengajuan kartu akses berhasil dikirim. Silakan menunggu verifikasi petugas K3.');
    }

    public function batal(Request $request, KartuAksesPengajuan $pengajuan)
    {
        abort_unless($pengajuan->user_id === $request->user()->id, 403);

        // Hanya yang masih menunggu; kondisi dicek di query agar aman bila K3 sedang memprosesnya
        $terhapus = KartuAksesPengajuan::whereKey($pengajuan->id)->where('status', 'diajukan')->delete();

        if (! $terhapus) {
            return back()->with('error', 'Pengajuan ini sudah diproses K3 sehingga tidak bisa dibatalkan.');
        }

        return redirect()->route('magang.kartu-akses')->with('success', 'Pengajuan kartu akses dibatalkan.');
    }

    private function masaBerakhir(?ProfilMagang $profil): bool
    {
        return $profil && $profil->tgl_selesai && $profil->tgl_selesai->lt(today());
    }
}
