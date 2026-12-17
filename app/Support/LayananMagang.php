<?php

namespace App\Support;

use App\Models\KonfigurasiAbsensi;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aturan & perhitungan yang dipakai bersama oleh halaman peserta magang
 * (dashboard, absensi, riwayat). Dipisah dari controller supaya bisa dites sendiri.
 */
class LayananMagang
{
    /** Status absensi yang dianggap tidak hadir. */
    private const STATUS_ALPA = ['alpha', 'alpa', 'tidak hadir'];

    /**
     * AMBIL KONFIGURASI ABSENSI
     * Jika tabel masih kosong, diisi nilai bawaan (lihat KonfigurasiAbsensi::ambil()).
     */
    public function ambilKonfigurasi(): object
    {
        return KonfigurasiAbsensi::ambil();
    }

    public function waktuSekarang(object $konfigurasi): Carbon
    {
        return now($konfigurasi->zona_waktu ?: 'Asia/Jakarta');
    }

    public function ambilProfilMagang(int $userId)
    {
        if (
            !Schema::hasTable('profil_magang') ||
            !Schema::hasColumn('profil_magang', 'user_id')
        ) {
            return null;
        }

        return DB::table('profil_magang')
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * CEK PENGAJUAN IZIN / SAKIT YANG DISETUJUI
     */
    public function pengajuanDisetujuiHariIni(int $userId, string $tanggal)
    {
        if (
            !Schema::hasTable('pengajuan_izins') ||
            !Schema::hasColumn('pengajuan_izins', 'user_id') ||
            !Schema::hasColumn('pengajuan_izins', 'tanggal_mulai') ||
            !Schema::hasColumn('pengajuan_izins', 'tanggal_selesai') ||
            !Schema::hasColumn('pengajuan_izins', 'status') ||
            !Schema::hasColumn('pengajuan_izins', 'jenis')
        ) {
            return null;
        }

        return DB::table('pengajuan_izins')
            ->where('user_id', $userId)
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->whereRaw('LOWER(TRIM(status)) = ?', ['disetujui'])
            ->whereRaw('LOWER(TRIM(jenis)) IN (?, ?)', ['izin', 'sakit'])
            ->first();
    }

    /**
     * CEK APAKAH LOGBOOK HARI INI SUDAH DIISI
     */
    public function sudahIsiLogbookHariIni(int $userId, string $tanggal): bool
    {
        if (
            !Schema::hasTable('logbooks') ||
            !Schema::hasColumn('logbooks', 'user_id') ||
            !Schema::hasColumn('logbooks', 'tanggal')
        ) {
            return false;
        }

        return DB::table('logbooks')
            ->where('user_id', $userId)
            ->whereDate('tanggal', $tanggal)
            ->exists();
    }

    /** Data status absensi hari ini (dipakai halaman Absensi dan ringkasan di Dashboard). */
    public function dataAbsensiHariIni($user): array
    {
        $userId = $user->id;
        $konfigurasi = $this->ambilKonfigurasi();
        $waktu = $this->waktuSekarang($konfigurasi);
        $tanggal = $waktu->toDateString();

        $pengajuanHariIni = $this->pengajuanDisetujuiHariIni($userId, $tanggal);
        $sudahIsiLogbook = $this->sudahIsiLogbookHariIni($userId, $tanggal);

        $profilMagang = $this->ambilProfilMagang($userId);

        $absensiHariIni = null;

        if (
            Schema::hasTable('absensis') &&
            Schema::hasColumn('absensis', 'user_id') &&
            Schema::hasColumn('absensis', 'tanggal')
        ) {
            $absensiHariIni = DB::table('absensis')
                ->where('user_id', $userId)
                ->whereDate('tanggal', $tanggal)
                ->select([
                    'id',
                    'user_id',
                    'tanggal',
                    'jam_masuk',
                    'jam_pulang as jam_keluar',
                    'status',
                    'keterangan',
                ])
                ->first();
        }

        // Pesan bila hari ini di luar masa magang (null = masih dalam masa magang)
        $pesanMasa = \App\Models\ProfilMagang::pesanDiLuarMasa(
            (int) $user->id,
            now($konfigurasi->zona_waktu ?? 'Asia/Jakarta')->toDateString()
        );

        return compact(
            'profilMagang',
            'absensiHariIni',
            'konfigurasi',
            'pengajuanHariIni',
            'sudahIsiLogbook',
            'pesanMasa'
        );
    }

    /**
     * AMBIL PENGAJUAN IZIN YANG BERIRISAN DENGAN PERIODE TERTENTU
     */
    public function ambilPengajuanBulanan(int $userId, Carbon $awal, Carbon $akhir)
    {
        if (!Schema::hasTable('pengajuan_izins')) {
            return collect();
        }

        return DB::table('pengajuan_izins')
            ->where('user_id', $userId)
            ->whereDate('tanggal_mulai', '<=', $akhir->toDateString())
            ->whereDate('tanggal_selesai', '>=', $awal->toDateString())
            ->orderBy('tanggal_mulai')
            ->get();
    }

    /**
     * DAFTAR HARI ALPA pada rentang tertentu: [ 'Y-m-d' => keterangan ].
     *
     * Aturan (sama dengan Rekap Absen admin):
     *  - hanya hari kerja (Senin-Jumat) di dalam masa magang dan sampai KEMARIN
     *    (hari ini belum berakhir, jadi belum dihitung alpa);
     *  - hari yang punya absensi hadir/terlambat tidak alpa; baris absensi berstatus alpa dihitung alpa;
     *  - hari yang tercakup izin/sakit berstatus disetujui atau masih menunggu tidak alpa;
     *    izin/sakit yang DITOLAK tidak menutup hari itu, jadi tetap alpa.
     */
    public function hariAlpa(
        $absensiBulanan,
        $pengajuanBulanan,
        Carbon $awalBulan,
        Carbon $akhirBulan,
        $profilMagang = null
    ): array {
        $tertutup = [];

        foreach ($pengajuanBulanan as $pengajuan) {
            $jenis  = strtolower(trim($pengajuan->jenis ?? ''));
            $status = strtolower(trim($pengajuan->status ?? 'menunggu'));

            if (!in_array($jenis, ['izin', 'sakit'], true) || !in_array($status, ['disetujui', 'menunggu'], true)) {
                continue;
            }

            [$mulai, $selesai] = $this->batasiPeriode(
                $pengajuan->tanggal_mulai,
                $pengajuan->tanggal_selesai,
                $awalBulan,
                $akhirBulan
            );

            foreach (CarbonPeriod::create($mulai, $selesai) as $tanggal) {
                if (!$tanggal->isWeekend()) {
                    $tertutup[$tanggal->toDateString()] = true;
                }
            }
        }

        $absensiPerTanggal = $absensiBulanan->keyBy(
            fn ($item) => Carbon::parse($item->tanggal)->toDateString()
        );

        $hariIni = Carbon::now('Asia/Jakarta')->toDateString();

        $batasAkhir = $akhirBulan->copy()->startOfDay();
        if ($batasAkhir->toDateString() > $hariIni) {
            $batasAkhir = Carbon::parse($hariIni)->startOfDay();
        }

        $batasMulai = ($profilMagang && $profilMagang->tgl_mulai)
            ? Carbon::parse($profilMagang->tgl_mulai)->startOfDay()
            : $awalBulan->copy()->startOfDay();

        if ($profilMagang && $profilMagang->tgl_selesai) {
            $selesaiMagang = Carbon::parse($profilMagang->tgl_selesai)->startOfDay();

            if ($selesaiMagang->lt($batasAkhir)) {
                $batasAkhir = $selesaiMagang;
            }
        }

        if ($batasMulai->lt($awalBulan)) {
            $batasMulai = $awalBulan->copy()->startOfDay();
        }

        $hasil = [];

        if ($batasMulai->gt($batasAkhir)) {
            return $hasil;
        }

        foreach (CarbonPeriod::create($batasMulai, $batasAkhir) as $tanggal) {
            if ($tanggal->isWeekend()) {
                continue;
            }

            $key = $tanggal->toDateString();

            if (isset($tertutup[$key])) {
                continue;
            }

            $absensi = $absensiPerTanggal->get($key);

            if ($absensi) {
                if ($this->statusAlpa($absensi->status)) {
                    $hasil[$key] = $absensi->keterangan ?? 'Tidak melakukan absensi.';
                }

                continue;
            }

            // Hari ini belum berakhir
            if ($key >= $hariIni) {
                continue;
            }

            $hasil[$key] = 'Tidak melakukan absensi.';
        }

        return $hasil;
    }

    /**
     * PERHITUNGAN LAPORAN (SATU BULAN ATAU SATU TAHUN)
     */
    public function hitungLaporanBulanan(
        $absensiBulanan,
        $pengajuanBulanan,
        Carbon $awalBulan,
        Carbon $akhirBulan,
        $profilMagang = null
    ): array {
        $hadir = $absensiBulanan->where('status', 'hadir')->count();
        $terlambat = $absensiBulanan->where('status', 'terlambat')->count();

        // Alpa dihitung dari hari kerja tanpa absensi / izin sah (sama dengan Rekap Absen admin),
        // bukan hanya dari baris absensi berstatus alpa (baris itu tidak pernah dibuat otomatis).
        $alpha = count($this->hariAlpa($absensiBulanan, $pengajuanBulanan, $awalBulan, $akhirBulan, $profilMagang));

        $tanggalIzin = [];
        $tanggalSakit = [];

        foreach ($pengajuanBulanan as $pengajuan) {
            // Hanya pengajuan yang disetujui yang dihitung
            if (strtolower(trim($pengajuan->status ?? '')) !== 'disetujui') {
                continue;
            }

            $jenis = strtolower(trim($pengajuan->jenis ?? ''));

            [$mulai, $selesai] = $this->batasiPeriode(
                $pengajuan->tanggal_mulai,
                $pengajuan->tanggal_selesai,
                $awalBulan,
                $akhirBulan
            );

            foreach (CarbonPeriod::create($mulai, $selesai) as $tanggal) {
                if ($tanggal->isWeekend()) {
                    continue;
                }

                $key = $tanggal->toDateString();

                if ($jenis === 'izin') {
                    $tanggalIzin[$key] = true;
                } elseif ($jenis === 'sakit') {
                    $tanggalSakit[$key] = true;
                }
            }
        }

        // Hindari tanggal dihitung dua kali (izin diprioritaskan)
        foreach (array_keys($tanggalIzin) as $tanggal) {
            unset($tanggalSakit[$tanggal]);
        }

        $izin = count($tanggalIzin);
        $sakit = count($tanggalSakit);

        $totalKehadiran = $hadir + $terlambat;
        $totalTercatat = $totalKehadiran + $izin + $sakit + $alpha;

        $persentase = $totalTercatat > 0
            ? round(($totalKehadiran / $totalTercatat) * 100, 1)
            : 0;

        return [
            'bulan' => (int) $awalBulan->month,
            'tahun' => (int) $awalBulan->year,
            'nama_bulan' => $awalBulan->locale('id')->translatedFormat('F'),

            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'total_kehadiran' => $totalKehadiran,

            'izin' => $izin,
            'sakit' => $sakit,
            'alpha' => $alpha,

            'total_tercatat' => $totalTercatat,
            'persentase' => $persentase,
        ];
    }

    /**
     * Potong periode pengajuan agar tidak keluar dari rentang yang dipilih.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function batasiPeriode($mulai, $selesai, Carbon $awal, Carbon $akhir): array
    {
        $mulai = Carbon::parse($mulai);
        $selesai = Carbon::parse($selesai);

        if ($mulai->lt($awal)) {
            $mulai = $awal->copy();
        }

        if ($selesai->gt($akhir)) {
            $selesai = $akhir->copy();
        }

        return [$mulai, $selesai];
    }

    public function statusAlpa(?string $status): bool
    {
        return in_array(strtolower(trim($status ?? '')), self::STATUS_ALPA, true);
    }
}
