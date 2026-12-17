<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PembimbingMagang;
use App\Models\Pendaftaran;
use App\Models\Periode;
use App\Support\Notifikasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Pendaftar (peserta) / peserta magang: dashboard penuh hanya setelah pendaftaran DITERIMA
        if (in_array($user->role, ['peserta', 'magang'], true)) {
            if (! $user->sudahDiterima()) {
                return redirect()->route('pendaftaran.index');
            }

            // Peserta yang sudah diterima: absensi, izin, riwayat, logbook
            return redirect()->route('magang.index');
        }

        // Mentor langsung ke dashboard pembimbing
        if ($user->role === 'mentor') {
            return redirect()->route('mentor.dashboard');
        }

        // Petugas K3 langsung ke dashboard K3 (kartu akses)
        if ($user->role === 'k3') {
            return redirect()->route('k3.dashboard');
        }

        // Admin & superadmin: dashboard ringkasan
        return view('admin.dashboard', $this->dataAdmin($user));
    }

    /** Data dashboard admin & superadmin: semua dihitung dari data nyata. */
    private function dataAdmin($user): array
    {
        $hari      = Carbon::now('Asia/Jakarta')->startOfDay();
        $tgl       = $hari->toDateString();
        $hariKerja = $hari->dayOfWeekIso <= 5;

        // Peserta yang masa magangnya sedang berjalan
        $aktif = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereDate('p.tgl_mulai', '<=', $tgl)
            ->whereDate('p.tgl_selesai', '>=', $tgl);
        $aktifIds = (clone $aktif)->pluck('p.user_id');
        $jumlahAktif = $aktifIds->count();

        // Kehadiran hari ini (hanya berarti pada hari kerja)
        $absenHariIni = DB::table('absensis')->whereDate('tanggal', $tgl)->whereIn('user_id', $aktifIds)
            ->whereNotNull('jam_masuk')->get(['user_id', 'status']);
        $hadir     = $absenHariIni->where('status', '!=', 'terlambat')->count();
        $terlambat = $absenHariIni->where('status', 'terlambat')->count();

        // Izin / sakit yang masih menunggu persetujuan tetap dihitung sesuai yang diajukan
        $izinIds = DB::table('pengajuan_izins')
            ->whereRaw('LOWER(TRIM(status)) IN (?, ?)', ['disetujui', 'menunggu'])
            ->whereDate('tanggal_mulai', '<=', $tgl)->whereDate('tanggal_selesai', '>=', $tgl)
            ->whereIn('user_id', $aktifIds)->pluck('user_id')->unique()
            ->diff($absenHariIni->pluck('user_id'));
        $izin  = $izinIds->count();
        $belum = max(0, $jumlahAktif - $hadir - $terlambat - $izin);

        // Tren 10 hari kerja terakhir (hadir & terlambat per hari)
        $tren = [];
        $cur  = $hari->copy();
        while (count($tren) < 10) {
            if ($cur->dayOfWeekIso <= 5) {
                array_unshift($tren, ['tgl' => $cur->copy(), 'hadir' => 0, 'terlambat' => 0]);
            }
            $cur->subDay();
        }
        $mulaiTren = $tren[0]['tgl']->toDateString();
        $perHari = DB::table('absensis')->whereDate('tanggal', '>=', $mulaiTren)->whereDate('tanggal', '<=', $tgl)
            ->whereNotNull('jam_masuk')
            ->selectRaw('tanggal, status, count(*) as n')->groupBy('tanggal', 'status')->get();
        foreach ($tren as &$t) {
            foreach ($perHari as $r) {
                if (substr((string) $r->tanggal, 0, 10) === $t['tgl']->toDateString()) {
                    $t[$r->status === 'terlambat' ? 'terlambat' : 'hadir'] += (int) $r->n;
                }
            }
        }
        unset($t);

        // Peserta aktif per bidang
        $perBidang = (clone $aktif)->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->selectRaw("coalesce(b.nama_bidang, 'Belum ditempatkan') as nama, count(*) as jumlah")
            ->groupBy('nama')->orderByDesc('jumlah')->get();

        // Magang yang segera berakhir (14 hari)
        $segeraBerakhir = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->whereDate('p.tgl_selesai', '>=', $tgl)
            ->whereDate('p.tgl_selesai', '<=', $hari->copy()->addDays(14)->toDateString())
            ->orderBy('p.tgl_selesai')->limit(6)
            ->get(['u.name', 'b.nama_bidang', 'p.tgl_selesai']);

        // Periode pendaftaran: yang sedang dibuka, bila tidak ada pakai yang aktif terbaru
        $periode = Periode::withCount(['pendaftarans as diterima_count' => fn ($q) => $q->where('status', 'diterima')])
            ->where('aktif', true)->orderByDesc('tanggal_buka')->get()
            ->sortBy(fn ($p) => in_array($p->status(), ['dibuka', 'penuh'], true) ? 0 : 1)->first();

        return [
            'sapaanNama'   => $user->name,
            'tanggal'      => $hari,
            'hariKerja'    => $hariKerja,
            'kpi' => [
                'aktif'      => $jumlahAktif,
                'menunggu'   => Pendaftaran::where('status', 'diajukan')->count(),
                'mentor'     => PembimbingMagang::count(),
                'sertifikat' => DB::table('sertifikats')->count(),
            ],
            'hadirHariIni' => compact('hadir', 'terlambat', 'izin', 'belum') + ['total' => $jumlahAktif],
            'tren'         => $tren,
            'perBidang'    => $perBidang,
            'segeraBerakhir' => $segeraBerakhir,
            'periode'      => $periode,
            'pendaftarBaru' => Pendaftaran::where('status', '!=', 'draft')
                ->orderByRaw('coalesce(diajukan_at, created_at) desc')->limit(6)->get(),
            'perluTindakan' => Notifikasi::untuk($user),
        ];
    }
}
