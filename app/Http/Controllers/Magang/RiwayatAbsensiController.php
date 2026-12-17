<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Support\Ekspor;
use App\Support\LayananMagang;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Riwayat absensi peserta magang beserta cetak PDF / unduh Excel laporan bulanan. */
class RiwayatAbsensiController extends Controller
{
    public function __construct(private LayananMagang $layanan)
    {
    }

    /**
     * RIWAYAT ABSENSI, IZIN, SAKIT DAN LAPORAN.
     *
     * Parameter query:
     * - bulan = 1..12 -> satu bulan, bulan = 0 -> semua bulan dalam setahun
     * - tahun = tahun yang dipilih
     */
    public function riwayat(Request $request): View
    {
        $userId = Auth::id();

        $semuaBulan = $request->query('bulan') === '0';

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        if (!$semuaBulan && ($bulan < 1 || $bulan > 12)) {
            $bulan = now()->month;
        }

        if ($tahun < 2020 || $tahun > now()->year + 1) {
            $tahun = now()->year;
        }

        if ($semuaBulan) {
            $awalBulan = Carbon::create($tahun, 1, 1)->startOfYear();
            $akhirBulan = $awalBulan->copy()->endOfYear();
        } else {
            $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth();
            $akhirBulan = $awalBulan->copy()->endOfMonth();
        }

        $profilMagang = $this->layanan->ambilProfilMagang($userId);

        // Seluruh absensi (untuk ringkasan keseluruhan dan riwayat gabungan)
        $semuaAbsensi = DB::table('absensis')
            ->where('user_id', $userId)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        // Absensi & pengajuan pada periode terpilih
        $absensiBulanan = $this->ambilAbsensiBulanan($userId, $awalBulan, $akhirBulan);
        $pengajuanBulanan = $this->layanan->ambilPengajuanBulanan($userId, $awalBulan, $akhirBulan);

        // Tabel riwayat absensi pada periode terpilih (terbaru di atas)
        $riwayatAbsensi = $absensiBulanan->sortByDesc('tanggal')->values();

        // Riwayat gabungan absensi + izin + sakit (semua periode)
        $riwayatGabungan = $this->buatRiwayatGabungan($semuaAbsensi, $userId);

        // Riwayat izin, sakit, dan alpa pada periode terpilih
        $riwayatIzinSakitAlpa = $this->buatRiwayatIzinSakitAlpa(
            $absensiBulanan,
            $pengajuanBulanan,
            $awalBulan,
            $akhirBulan,
            $profilMagang
        );

        $laporanBulanan = $this->layanan->hitungLaporanBulanan(
            $absensiBulanan,
            $pengajuanBulanan,
            $awalBulan,
            $akhirBulan,
            $profilMagang
        );

        if ($semuaBulan) {
            $laporanBulanan['bulan'] = 0;
            $laporanBulanan['nama_bulan'] = 'Semua Bulan';
        }

        // Ringkasan keseluruhan (semua periode)
        $ringkasan = [
            'total_hari' => $semuaAbsensi->count(),
            'hadir' => $semuaAbsensi->whereIn('status', ['hadir', 'terlambat'])->count(),
            'izin_sakit' => $semuaAbsensi->whereIn('status', ['izin', 'sakit'])->count(),
            'tidak_hadir' => $this->hitungAlpaKeseluruhan($semuaAbsensi, $userId, $profilMagang),
            'terlambat' => $semuaAbsensi->where('status', 'terlambat')->count(),
        ];

        return view('magang.riwayat.index', compact(
            'ringkasan',
            'riwayatAbsensi',
            'riwayatGabungan',
            'laporanBulanan',
            'absensiBulanan',
            'pengajuanBulanan',
            'riwayatIzinSakitAlpa'
        ));
    }

    /**
     * CETAK PDF LAPORAN ABSENSI BULANAN
     */
    public function cetakLaporanBulanan(Request $request)
    {
        $userId = Auth::id();

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        if ($bulan < 1 || $bulan > 12) {
            abort(422, 'Bulan laporan tidak valid.');
        }

        if ($tahun < 2020 || $tahun > now()->year + 1) {
            abort(422, 'Tahun laporan tidak valid.');
        }

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $user = DB::table('users')->where('id', $userId)->first();

        abort_unless((bool) $user, 404, 'Data pengguna tidak ditemukan.');

        $profilMagang = $this->layanan->ambilProfilMagang($userId);
        $absensiBulanan = $this->ambilAbsensiBulanan($userId, $awalBulan, $akhirBulan);
        $pengajuanBulanan = $this->layanan->ambilPengajuanBulanan($userId, $awalBulan, $akhirBulan);

        $laporanBulanan = $this->layanan->hitungLaporanBulanan(
            $absensiBulanan,
            $pengajuanBulanan,
            $awalBulan,
            $akhirBulan,
            $profilMagang
        );

        $riwayatIzinSakitAlpa = $this->buatRiwayatIzinSakitAlpa(
            $absensiBulanan,
            $pengajuanBulanan,
            $awalBulan,
            $akhirBulan,
            $profilMagang
        );

        // ?format=xlsx -> Excel; selain itu PDF seperti biasa
        if ($request->query('format') === 'xlsx') {
            return $this->excelRiwayat($request, $user, $profilMagang, $laporanBulanan, $absensiBulanan, $riwayatIzinSakitAlpa);
        }

        $pdf = Pdf::loadView('magang.riwayat.pdf', compact(
            'user',
            'profilMagang',
            'laporanBulanan',
            'absensiBulanan',
            'pengajuanBulanan',
            'riwayatIzinSakitAlpa'
        ))->setPaper('a4', 'portrait');

        return $pdf->download("Laporan-Absensi-{$userId}-{$bulan}-{$tahun}.pdf");
    }

    /** Excel riwayat absensi sebulan: absensi, izin/sakit, dan hari alpa digabung urut tanggal. */
    private function excelRiwayat(Request $request, $user, $profilMagang, array $laporan, $absensiBulanan, $riwayat)
    {
        $entri = [];

        foreach ($absensiBulanan as $a) {
            $tgl = Carbon::parse($a->tanggal)->toDateString();

            $entri[] = [$tgl . '0', [
                Carbon::parse($tgl)->format('d/m/Y'),
                ucfirst((string) $a->status),
                $a->jam_masuk ? substr((string) $a->jam_masuk, 0, 5) : '-',
                $a->jam_pulang ? substr((string) $a->jam_pulang, 0, 5) : '-',
                '-',
            ]];
        }

        foreach ($riwayat as $r) {
            $mulai   = Carbon::parse($r->tanggal_mulai);
            $selesai = Carbon::parse($r->tanggal_selesai);

            $entri[] = [$mulai->toDateString() . '1', [
                $mulai->equalTo($selesai) ? $mulai->format('d/m/Y') : $mulai->format('d/m/Y') . ' - ' . $selesai->format('d/m/Y'),
                ucfirst((string) $r->jenis),
                '-',
                '-',
                ucfirst(strtolower((string) $r->status)),
            ]];
        }

        usort($entri, fn ($x, $y) => strcmp($x[0], $y[0]));
        $baris = array_map(fn ($e) => $e[1], $entri);

        $periode = ($laporan['nama_bulan'] ?? '') . ' ' . ($laporan['tahun'] ?? '');

        return Ekspor::unduh($request, 'riwayat-absensi-' . ($laporan['tahun'] ?? '') . '-' . str_pad((string) ($laporan['bulan'] ?? ''), 2, '0', STR_PAD_LEFT),
            'Riwayat Absensi ' . trim($periode),
            ['Tanggal', 'Kategori', 'Jam Masuk', 'Jam Pulang', 'Status Pengajuan'],
            $baris,
            [
                'info' => [
                    'Nama'    => $user->name ?? null,
                    'NIM/NIS' => data_get($profilMagang, 'nim'),
                    'Periode' => trim($periode),
                    'Ringkasan' => 'Hadir ' . ($laporan['hadir'] ?? 0) . ', Terlambat ' . ($laporan['terlambat'] ?? 0)
                        . ', Izin ' . ($laporan['izin'] ?? 0) . ', Sakit ' . ($laporan['sakit'] ?? 0) . ', Alpa ' . ($laporan['alpha'] ?? 0),
                ],
                'rata'    => ['c', 'c', 'c', 'c', 'c'],
                'gayaSel' => fn (int $i, $nilai) => $i !== 1 ? null : match (strtolower((string) $nilai)) {
                    'hadir'     => 'hadir',
                    'terlambat' => 'telat',
                    'izin'      => 'izin',
                    'sakit'     => 'sakit',
                    'alpa'      => 'alpa',
                    default     => null,
                },
            ]);
    }

    /**
     * GABUNGKAN RIWAYAT ABSENSI + IZIN + SAKIT (SEMUA PERIODE)
     * Izin/sakit beberapa hari dipecah per hari kerja (Senin-Jumat).
     */
    private function buatRiwayatGabungan($semuaAbsensi, int $userId)
    {
        $baris = collect();

        // 1. Absensi
        foreach ($semuaAbsensi as $absensi) {
            $baris->push((object) [
                'tipe' => 'absensi',
                'tanggal' => Carbon::parse($absensi->tanggal)->toDateString(),
                'absensi' => $absensi,
                'status_pengajuan' => null,
                'keterangan' => null,
            ]);
        }

        // 2. Izin dan sakit
        if (Schema::hasTable('pengajuan_izins')) {
            $pengajuan = DB::table('pengajuan_izins')
                ->where('user_id', $userId)
                ->get();

            foreach ($pengajuan as $p) {
                $jenis = strtolower(trim($p->jenis ?? ''));

                if (!in_array($jenis, ['izin', 'sakit'], true)) {
                    continue;
                }

                $status = strtolower(trim($p->status ?? 'menunggu'));

                foreach (CarbonPeriod::create($p->tanggal_mulai, $p->tanggal_selesai) as $tanggal) {
                    if ($tanggal->isWeekend()) {
                        continue;
                    }

                    $baris->push((object) [
                        'tipe' => $jenis,
                        'tanggal' => $tanggal->toDateString(),
                        'absensi' => null,
                        'status_pengajuan' => $status,
                        'keterangan' => $p->keterangan ?? null,
                    ]);
                }
            }
        }

        return $baris->sortByDesc('tanggal')->values();
    }

    /**
     * MEMBUAT RIWAYAT IZIN, SAKIT, DAN ALPA (PERIODE TERPILIH)
     */
    private function buatRiwayatIzinSakitAlpa(
        $absensiBulanan,
        $pengajuanBulanan,
        Carbon $awalBulan,
        Carbon $akhirBulan,
        $profilMagang = null
    ) {
        $riwayat = collect();

        // 1. Pengajuan izin dan sakit (semua status ditampilkan, termasuk yang ditolak)
        foreach ($pengajuanBulanan as $pengajuan) {
            $jenis = strtolower(trim($pengajuan->jenis ?? ''));

            if (!in_array($jenis, ['izin', 'sakit'], true)) {
                continue;
            }

            [$mulaiTampil, $selesaiTampil] = $this->layanan->batasiPeriode(
                $pengajuan->tanggal_mulai,
                $pengajuan->tanggal_selesai,
                $awalBulan,
                $akhirBulan
            );

            $riwayat->push((object) [
                'jenis' => $jenis,
                'tanggal_mulai' => $mulaiTampil->toDateString(),
                'tanggal_selesai' => $selesaiTampil->toDateString(),
                'status' => $pengajuan->status ?? 'menunggu',
                'keterangan' => $pengajuan->keterangan ?? '-',
            ]);
        }

        // 2. Hari kerja tanpa absensi dan tanpa izin/sakit yang sah = alpa
        foreach ($this->layanan->hariAlpa($absensiBulanan, $pengajuanBulanan, $awalBulan, $akhirBulan, $profilMagang) as $tanggal => $keterangan) {
            $riwayat->push($this->barisAlpa($tanggal, $keterangan));
        }

        return $riwayat->sortBy('tanggal_mulai')->values();
    }

    /**
     * Jumlah hari alpa selama seluruh masa magang (sampai kemarin).
     */
    private function hitungAlpaKeseluruhan($semuaAbsensi, int $userId, $profilMagang): int
    {
        if (!$profilMagang || !$profilMagang->tgl_mulai) {
            return $semuaAbsensi->filter(fn ($item) => $this->layanan->statusAlpa($item->status))->count();
        }

        $awal  = Carbon::parse($profilMagang->tgl_mulai)->startOfDay();
        $akhir = $profilMagang->tgl_selesai
            ? Carbon::parse($profilMagang->tgl_selesai)->endOfDay()
            : Carbon::now('Asia/Jakarta')->endOfDay();

        return count($this->layanan->hariAlpa(
            $semuaAbsensi,
            $this->layanan->ambilPengajuanBulanan($userId, $awal, $akhir),
            $awal,
            $akhir,
            $profilMagang
        ));
    }

    /**
     * Baris riwayat untuk hari tidak hadir (alpa).
     */
    private function barisAlpa(string $tanggal, string $keterangan): object
    {
        return (object) [
            'jenis' => 'alpa',
            'tanggal_mulai' => $tanggal,
            'tanggal_selesai' => $tanggal,
            'status' => 'Tidak hadir',
            'keterangan' => $keterangan,
        ];
    }

    /**
     * AMBIL ABSENSI PADA PERIODE TERTENTU
     */
    private function ambilAbsensiBulanan(int $userId, Carbon $awal, Carbon $akhir)
    {
        return DB::table('absensis')
            ->where('user_id', $userId)
            ->whereBetween('tanggal', [
                $awal->toDateString(),
                $akhir->toDateString(),
            ])
            ->orderBy('tanggal')
            ->get();
    }
}
