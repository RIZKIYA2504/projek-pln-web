<?php

namespace App\Http\Controllers\K3;

use App\Http\Controllers\Controller;
use App\Models\KartuAkses;
use App\Models\KartuAksesPengajuan;
use Illuminate\Support\Facades\DB;

/** Dashboard petugas K3: ringkasan pengajuan & kartu akses. */
class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = today();
        $batas   = $hariIni->copy()->addDays(14);

        $aktif = fn () => KartuAkses::where('status', 'aktif');

        // Peserta yang sedang magang (hari ini di dalam masa magang) dan belum punya kartu yang masih berlaku
        $magangAktif = fn () => DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('u.role', 'magang')
            ->whereDate('p.tgl_mulai', '<=', $hariIni->toDateString())
            ->whereDate('p.tgl_selesai', '>=', $hariIni->toDateString());

        $tanpaKartu = fn () => $magangAktif()->whereNotExists(function ($q) use ($hariIni) {
            $q->select(DB::raw(1))->from('kartu_akses as k')
                ->whereColumn('k.user_id', 'p.user_id')
                ->where('k.status', 'aktif')
                ->whereDate('k.berlaku_sampai', '>=', $hariIni->toDateString());
        });

        return view('k3.dashboard', [
            'stat' => [
                'menunggu'        => KartuAksesPengajuan::where('status', 'diajukan')->count(),
                'disetujui_bulan' => KartuAksesPengajuan::where('status', 'disetujui')
                    ->where('diverifikasi_at', '>=', now()->startOfMonth())->count(),
                'aktif'           => $aktif()->whereDate('berlaku_sampai', '>=', $hariIni->toDateString())->count(),
                'segera_berakhir' => $aktif()->whereBetween('berlaku_sampai', [$hariIni->toDateString(), $batas->toDateString()])->count(),
                'kedaluwarsa'     => $aktif()->whereDate('berlaku_sampai', '<', $hariIni->toDateString())->count(),
                'hilang'          => KartuAkses::where('status', 'hilang')->count(),
                'magang_aktif'    => $magangAktif()->count(),
                'tanpa_kartu'     => $tanpaKartu()->count(),
            ],
            'tanpaKartu' => $tanpaKartu()
                ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
                ->select('u.name', 'p.nim', 'p.tgl_selesai', 'b.nama_bidang', DB::raw(
                    "(select count(*) from kartu_akses_pengajuans g where g.user_id = p.user_id and g.status = 'diajukan') as menunggu"
                ))
                ->orderBy('p.tgl_mulai')->limit(5)->get(),
            'belumKembali' => KartuAkses::with('user')->where('status', 'aktif')
                ->whereDate('berlaku_sampai', '<', $hariIni->toDateString())
                ->orderBy('berlaku_sampai')->limit(5)->get(),
            'menunggu' => KartuAksesPengajuan::with('user')->where('status', 'diajukan')->oldest('id')->limit(5)->get(),
            'segera'   => KartuAkses::with('user')->where('status', 'aktif')
                ->whereBetween('berlaku_sampai', [$hariIni->toDateString(), $batas->toDateString()])
                ->orderBy('berlaku_sampai')->limit(5)->get(),
        ]);
    }
}
