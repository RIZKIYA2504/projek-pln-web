<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\KartuAkses;
use App\Models\KartuAksesPengajuan;
use App\Models\LaporanAkhir;
use App\Models\NilaiAkhir;
use App\Models\Pengumuman;
use App\Models\ProfilMagang;
use App\Models\Sertifikat;
use App\Support\LayananMagang;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Dashboard ringkasan peserta magang. */
class DashboardController extends Controller
{
    public function __construct(private LayananMagang $layanan)
    {
    }

    /** Dashboard: ringkasan magang saja (tanpa form absensi). */
    public function index(): View
    {
        $user = Auth::user();
        $data = $this->layanan->dataAbsensiHariIni($user);

        $dashboard = $this->dataDashboard($user, $data['profilMagang']);

        return view('magang.dashboard', $data + ['dashboard' => $dashboard]);
    }

    /**
     * DATA DASHBOARD PESERTA
     * Profil & penempatan, progres masa magang, strip kehadiran minggu ini, ringkasan kehadiran,
     * logbook terbaru, izin, tahap akhir magang (laporan, nilai, sertifikat, kartu akses), pengumuman.
     */
    private function dataDashboard($user, $profilDb): array
    {
        $userId  = $user->id;
        $hariIni = Carbon::now('Asia/Jakarta')->startOfDay();
        $profil  = ProfilMagang::with(['bidang', 'mentor'])->where('user_id', $userId)->first();

        // ---- Progres masa magang ----
        $masa = null;
        if ($profil && $profil->tgl_mulai && $profil->tgl_selesai) {
            $mulai   = $profil->tgl_mulai->copy()->startOfDay();
            $selesai = $profil->tgl_selesai->copy()->startOfDay();
            $total   = max(1, (int) round($mulai->diffInDays($selesai, true)) + 1);

            if ($hariIni->lt($mulai)) {
                $fase = 'belum';    $berjalan = 0;       $sisa = $total;
            } elseif ($hariIni->gt($selesai)) {
                $fase = 'selesai';  $berjalan = $total;  $sisa = 0;
            } else {
                $fase = 'berjalan';
                $berjalan = (int) round($mulai->diffInDays($hariIni, true)) + 1;
                $sisa     = (int) round($hariIni->diffInDays($selesai, true));
            }

            $masa = [
                'mulai'    => $mulai,
                'selesai'  => $selesai,
                'total'    => $total,
                'berjalan' => $berjalan,
                'sisa'     => $sisa,
                'fase'     => $fase,
                'persen'   => (int) round(min(100, $berjalan / $total * 100)),
            ];
        }

        // ---- Ringkasan kehadiran selama masa magang (aturan alpa sama dengan Rekap Absen admin) ----
        $kehadiran = [
            'hadir' => 0, 'terlambat' => 0, 'total_kehadiran' => 0,
            'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'total_tercatat' => 0, 'persentase' => 0,
        ];

        if ($masa) {
            $kehadiran = $this->layanan->hitungLaporanBulanan(
                DB::table('absensis')->where('user_id', $userId)->get(),
                $this->layanan->ambilPengajuanBulanan($userId, $masa['mulai'], $masa['selesai']),
                $masa['mulai'],
                $masa['selesai'],
                $profilDb
            );
        }

        // ---- Strip kehadiran minggu ini (Senin-Jumat) ----
        $senin  = $hariIni->copy()->startOfWeek();
        $jumat  = $senin->copy()->addDays(4);
        $absensiMinggu   = DB::table('absensis')->where('user_id', $userId)
            ->whereBetween('tanggal', [$senin->toDateString(), $jumat->toDateString()])->get();
        $pengajuanMinggu = $this->layanan->ambilPengajuanBulanan($userId, $senin, $jumat);
        $alpaMinggu      = $this->layanan->hariAlpa($absensiMinggu, $pengajuanMinggu, $senin, $jumat, $profilDb);
        $absensiPerTgl   = $absensiMinggu->keyBy(fn ($a) => Carbon::parse($a->tanggal)->toDateString());
        $namaHari        = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum'];

        $minggu = [];
        for ($i = 0; $i < 5; $i++) {
            $tgl = $senin->copy()->addDays($i);
            $key = $tgl->toDateString();

            $statusHari = 'akan';
            $ket        = '';

            $diLuarMasa = $masa && ($tgl->lt($masa['mulai']) || $tgl->gt($masa['selesai']));
            $absen      = $absensiPerTgl->get($key);

            // Izin/sakit yang menutup hari ini
            $izinHari = null;
            foreach ($pengajuanMinggu as $p) {
                $st = strtolower(trim($p->status ?? ''));
                if (in_array($st, ['disetujui', 'menunggu'], true)
                    && $key >= Carbon::parse($p->tanggal_mulai)->toDateString()
                    && $key <= Carbon::parse($p->tanggal_selesai)->toDateString()) {
                    $izinHari = [strtolower(trim($p->jenis ?? 'izin')), $st];
                    if ($st === 'disetujui') { break; }
                }
            }

            if ($diLuarMasa) {
                $statusHari = 'luar';
            } elseif ($absen && in_array(strtolower($absen->status), ['hadir', 'terlambat'], true)) {
                $statusHari = strtolower($absen->status);
                $ket        = $absen->jam_masuk ? substr($absen->jam_masuk, 0, 5) : '';
            } elseif ($izinHari) {
                $statusHari = $izinHari[1] === 'menunggu' ? 'menunggu' : $izinHari[0];
            } elseif (isset($alpaMinggu[$key])) {
                $statusHari = 'alpa';
            } elseif ($key === $hariIni->toDateString()) {
                $statusHari = 'hariini';
            }

            $minggu[] = [
                'hari'    => $namaHari[$i],
                'tanggal' => (int) $tgl->day,
                'label'   => $tgl->copy()->locale('id')->translatedFormat('d M'),
                'status'  => $statusHari,
                'ket'     => $ket,
                'hariIni' => $key === $hariIni->toDateString(),
            ];
        }

        // ---- Logbook ----
        $logbook = [
            'total'  => DB::table('logbooks')->where('user_id', $userId)->count(),
            'minggu' => DB::table('logbooks')->where('user_id', $userId)
                ->whereBetween('tanggal', [$senin->toDateString(), $senin->copy()->endOfWeek()->toDateString()])->count(),
            'terbaru' => DB::table('logbooks')->where('user_id', $userId)
                ->orderByDesc('tanggal')->orderByDesc('id')->limit(5)
                ->get(['tanggal', 'nama_aktivitas', 'jam_mulai', 'jam_selesai']),
        ];

        // ---- Izin ----
        $izinBase = DB::table('pengajuan_izins')->where('user_id', $userId);
        $izin = [
            'menunggu' => (clone $izinBase)->whereRaw('LOWER(TRIM(status)) = ?', ['menunggu'])->count(),
        ];

        // ---- Tahap akhir magang ----
        $kartuAktif = KartuAkses::where('user_id', $userId)->where('status', 'aktif')->latest('id')->first();

        $akhir = [
            'laporan'        => LaporanAkhir::where('user_id', $userId)->first(),
            'laporan_status' => LaporanAkhir::statusUnggah($profil),
            'nilai'          => NilaiAkhir::where('user_id', $userId)->first(),
            'sertifikat'     => Sertifikat::where('user_id', $userId)->first(),
            'kartu_status'   => $kartuAktif ? $kartuAktif->statusEfektif() : null,
            'kartu_menunggu' => KartuAksesPengajuan::where('user_id', $userId)->where('status', 'diajukan')->exists(),
            'kartu_pengingat' => KartuAkses::pengingat($userId),
            'kartu_ditolak'  => ! $kartuAktif
                && KartuAksesPengajuan::where('user_id', $userId)->latest('id')->value('status') === 'ditolak',
        ];

        // Ringkasan untuk kartu "Kartu Akses dan Tahap Akhir": statusnya dibaca dari data yang sama dengan menu masing-masing
        $akhir['tahap'] = $this->ringkasTahap($userId, $akhir, $kartuAktif);

        return [
            'profil'     => $profil,
            'masa'       => $masa,
            'kehadiran'  => $kehadiran,
            'minggu'     => $minggu,
            'logbook'    => $logbook,
            'izin'       => $izin,
            'akhir'      => $akhir,
            'pengumuman' => Pengumuman::aktifUntuk('magang')->take(5)->get(),
            // Yang belum ditandai "Mengerti" oleh peserta ini: tampil sebagai pop-up dan pengingat di lonceng
            'pengumuman_baru' => Pengumuman::aktifUntuk('magang')->belumDibaca($userId)->take(10)->get(),
        ];
    }

    /** Empat baris ringkasan tahap akhir magang untuk dashboard peserta. */
    private function ringkasTahap(int $userId, array $akhir, $kartuAktif): array
    {
        // --- Kartu akses (sama dengan menu Kartu Akses) ---
        $pengajuan     = KartuAksesPengajuan::where('user_id', $userId)->latest('id')->first();
        $kartuTerakhir = KartuAkses::where('user_id', $userId)->latest('id')->first();

        if ($kartuAktif) {
            $kartu = $kartuAktif->statusEfektif() === 'kedaluwarsa'
                ? ['Kedaluwarsa', 'danger', 'Kartu ' . $kartuAktif->nomor_kartu . ' sudah habis masa berlakunya, segera kembalikan ke K3']
                : ['Aktif', 'success', 'No. ' . $kartuAktif->nomor_kartu . ' · berlaku s.d. ' . $kartuAktif->berlaku_sampai->format('d/m/Y')];
        } elseif ($pengajuan && $pengajuan->status === 'diajukan') {
            $kartu = ['Sudah diajukan', 'warning', 'Diajukan ' . $pengajuan->created_at->format('d/m/Y') . ', menunggu verifikasi K3'];
        } elseif ($pengajuan && $pengajuan->status === 'ditolak' && ! $kartuTerakhir) {
            $kartu = ['Ditolak', 'danger', $pengajuan->catatan_k3 ?: 'Hubungi petugas K3'];
        } elseif ($kartuTerakhir) {
            $kartu = [KartuAkses::label($kartuTerakhir->status), KartuAkses::warna($kartuTerakhir->status), 'Kartu ' . $kartuTerakhir->nomor_kartu];
        } elseif ($pengajuan) {
            $kartu = ['Sudah diajukan', 'primary', 'Pengajuan sudah dilakukan'];
        } else {
            $kartu = ['Belum diajukan', 'secondary', 'Ajukan di menu Kartu Akses'];
        }

        // --- Laporan akhir ---
        $lap  = $akhir['laporan'];
        $buka = $akhir['laporan_status'];

        if ($lap) {
            $laporan = ['Sudah diunggah', 'success', \Illuminate\Support\Str::limit((string) $lap->judul, 42)];
        } elseif (! ($buka['boleh'] ?? true)) {
            $laporan = ['Belum dibuka', 'secondary', 'Dibuka ' . optional($buka['buka'] ?? null)->format('d/m/Y')];
        } else {
            $laporan = ['Belum diunggah', 'warning', 'Unggah di menu Laporan Akhir'];
        }

        // --- Nilai akhir ---
        $nil = $akhir['nilai'];
        $nilai = $nil
            ? [NilaiAkhir::format($nil->nilai_akhir) . ' (' . $nil->predikat . ')', NilaiAkhir::warna($nil->predikat), 'Sudah dinilai mentor']
            : ['Menunggu mentor', 'secondary', 'Nilai diberikan mentor pembimbing'];

        // --- Sertifikat ---
        $ser = $akhir['sertifikat'];

        if ($ser) {
            $sertifikat = ['Terbit', 'success', 'No. ' . $ser->nomor];
        } elseif ($lap && $nil) {
            $sertifikat = ['Siap diterbitkan', 'primary', 'Terbitkan di menu Sertifikat'];
        } else {
            $sertifikat = ['Belum', 'secondary', 'Perlu laporan akhir dan nilai akhir'];
        }

        $baris = [
            ['Kartu Akses', 'fa-id-badge', $kartu],
            ['Laporan Akhir', 'fa-file-alt', $laporan],
            ['Nilai Akhir', 'fa-star', $nilai],
            ['Sertifikat', 'fa-certificate', $sertifikat],
        ];

        return array_map(fn ($b) => [
            'judul' => $b[0], 'ikon' => $b[1], 'label' => $b[2][0], 'warna' => $b[2][1], 'info' => $b[2][2],
        ], $baris);
    }
}
