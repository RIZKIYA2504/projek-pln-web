<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Support\Ekspor;
use App\Support\LayananMentor;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Laporan absensi bulanan peserta bimbingan: tampil, cetak, dan unduh. */
class LaporanBulananController extends Controller
{
    public function __construct(private LayananMentor $layanan)
    {
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN LAPORAN KEHADIRAN BULANAN
    |--------------------------------------------------------------------------
    */

    public function laporanIndex(Request $request): View
    {
        // 1. Validasi bulan dan tahun.
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }

        if ($tahun < 2020 || $tahun > 2100) {
            $tahun = now()->year;
        }

        $awalBulan = Carbon::createFromDate($tahun, $bulan, 1)
            ->startOfMonth();

        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $jumlahHari = $awalBulan->daysInMonth;

        $namaBulan = $awalBulan
            ->copy()
            ->locale('id')
            ->translatedFormat('F');

        $user = $request->user();
        $isSuperAdmin = $user->role === 'superadmin';

        $peserta = collect();

        // 2. Ambil data pembimbing.
        if ($isSuperAdmin) {
            $pembimbing = (object) [
                'id' => null,
                'name' => $user->name,
                'email' => $user->email,
                'nama_bidang' => 'Seluruh Bidang',
            ];
        } else {
            $pembimbing = $this->layanan->ambilDataPembimbing($user->email);
        }

        // 3. Ambil konfigurasi jam masuk.
        $konfigurasi = Schema::hasTable('konfigurasi_absensi')
            ? DB::table('konfigurasi_absensi')->first()
            : null;

        $jamMasuk = $konfigurasi->jam_masuk ?? '07:30:00';

        // 4. Periksa kesiapan tabel peserta.
        $tabelPesertaSiap =
            Schema::hasTable('profil_magang') &&
            Schema::hasTable('users') &&
            Schema::hasColumn('profil_magang', 'user_id') &&
            Schema::hasColumn('profil_magang', 'tgl_mulai') &&
            Schema::hasColumn('profil_magang', 'tgl_selesai') &&
            Schema::hasColumn('users', 'id') &&
            Schema::hasColumn('users', 'name') &&
            Schema::hasColumn('users', 'role');

        if (
            ($isSuperAdmin || $pembimbing) &&
            $tabelPesertaSiap
        ) {
            // Ambil peserta berdasarkan jadwal magang.
            $queryPeserta = DB::table('profil_magang as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->where('u.role', 'magang')

                // Jadwal magang harus beririsan dengan bulan laporan.
                ->whereNotNull('p.tgl_mulai')
                ->whereNotNull('p.tgl_selesai')
                ->whereDate(
                    'p.tgl_mulai',
                    '<=',
                    $akhirBulan->toDateString()
                )
                ->whereDate(
                    'p.tgl_selesai',
                    '>=',
                    $awalBulan->toDateString()
                )
                ->orderBy('u.name');

            // Mentor hanya melihat peserta bimbingannya.
            if (!$isSuperAdmin) {
                if (
                    !Schema::hasColumn(
                        'profil_magang',
                        'mentor_pembimbing_id'
                    )
                ) {
                    abort(
                        500,
                        'Kolom mentor_pembimbing_id belum tersedia.'
                    );
                }

                $queryPeserta->where(
                    'p.mentor_pembimbing_id',
                    $pembimbing->id
                );
            }

            if (Schema::hasColumn('users', 'aktif')) {
                $queryPeserta->where('u.aktif', true);
            }

            // Pilih kolom yang tersedia.
            $kolomPeserta = [
                'u.id',
                'u.name',
            ];

            foreach (
                ['nim', 'tgl_mulai', 'tgl_selesai'] as $kolom
            ) {
                if (Schema::hasColumn('profil_magang', $kolom)) {
                    $kolomPeserta[] = 'p.' . $kolom;
                }
            }

            $daftarPeserta = $queryPeserta
                ->select($kolomPeserta)
                ->get()
                ->map(function ($p) {
                    $p->nim = $p->nim ?? '-';
                    $p->tgl_mulai = $p->tgl_mulai ?? null;
                    $p->tgl_selesai = $p->tgl_selesai ?? null;

                    return $p;
                });

            $ids = $daftarPeserta->pluck('id');

            // 5. Ambil data absensi.
            $absensi = collect();

            $absensiSiap =
                Schema::hasTable('absensis') &&
                Schema::hasColumn('absensis', 'user_id') &&
                Schema::hasColumn('absensis', 'tanggal') &&
                Schema::hasColumn('absensis', 'jam_masuk');

            if ($absensiSiap && $ids->isNotEmpty()) {
                $absensi = DB::table('absensis')
                    ->whereIn('user_id', $ids)
                    ->whereBetween('tanggal', [
                        $awalBulan->toDateString(),
                        $akhirBulan->toDateString(),
                    ])
                    ->get()
                    ->groupBy('user_id');
            }

            // 6. Ambil pengajuan izin dan sakit yang disetujui.
            $pengajuan = collect();

            $tabelIzin = $this->layanan->namaTabelIzin();

            $pengajuanSiap = $tabelIzin &&
                Schema::hasColumn($tabelIzin, 'user_id') &&
                Schema::hasColumn($tabelIzin, 'status') &&
                Schema::hasColumn($tabelIzin, 'jenis') &&
                Schema::hasColumn($tabelIzin, 'tanggal_mulai') &&
                Schema::hasColumn($tabelIzin, 'tanggal_selesai');

            if ($pengajuanSiap && $ids->isNotEmpty()) {
                $queryPengajuan = DB::table($tabelIzin)
                    ->whereIn('user_id', $ids)
                    ->whereIn('status', ['disetujui', 'menunggu'])
                    ->whereDate(
                        'tanggal_mulai',
                        '<=',
                        $akhirBulan->toDateString()
                    )
                    ->whereDate(
                        'tanggal_selesai',
                        '>=',
                        $awalBulan->toDateString()
                    );

                if (Schema::hasColumn($tabelIzin, 'id')) {
                    $queryPengajuan->orderByDesc('id');
                }

                $pengajuan = $queryPengajuan
                    ->get()
                    ->groupBy('user_id');
            }

            // 7. Bentuk rekap kehadiran setiap peserta.
            $peserta = $daftarPeserta->map(function ($p) use (
                $absensi,
                $pengajuan,
                $awalBulan,
                $jumlahHari,
                $jamMasuk,
                $absensiSiap
            ) {
                $rows = $absensi
                    ->get($p->id, collect())
                    ->keyBy(function ($row) {
                        return Carbon::parse($row->tanggal)->toDateString();
                    });

                $daftarPengajuan = $pengajuan
                    ->get($p->id, collect());

                $kehadiran = [];
                $menungguHari = [];

                $rekap = [
                    'hadir' => 0,
                    'telat' => 0,
                    'izin' => 0,
                    'sakit' => 0,
                    'alpha' => 0,
                ];

                for (
                    $tanggal = 1;
                    $tanggal <= $jumlahHari;
                    $tanggal++
                ) {
                    $hari = $awalBulan->copy()->day($tanggal);
                    $tanggalString = $hari->toDateString();

                    // A. Di luar periode magang.
                    if (
                        $tanggalString < Carbon::parse(
                            $p->tgl_mulai
                        )->toDateString() ||
                        $tanggalString > Carbon::parse(
                            $p->tgl_selesai
                        )->toDateString()
                    ) {
                        $kehadiran[$tanggal] = '—';
                        continue;
                    }

                    // B. Akhir pekan.
                    if ($hari->isWeekend()) {
                        $kehadiran[$tanggal] = '—';
                        continue;
                    }

                    $row = $rows->get($tanggalString);

                    $adaAbsenMasuk = $absensiSiap && $row && !empty($row->jam_masuk);

                    // Pengajuan izin / sakit yang mencakup tanggal ini, menurut statusnya.
                    $cariPengajuan = function (string $status) use ($daftarPengajuan, $tanggalString) {
                        return $daftarPengajuan->first(
                            function ($izin) use ($tanggalString, $status) {
                                if (strtolower(trim((string) ($izin->status ?? ''))) !== $status) {
                                    return false;
                                }

                                $mulai = Carbon::parse($izin->tanggal_mulai)->toDateString();
                                $selesai = Carbon::parse($izin->tanggal_selesai)->toDateString();

                                return $tanggalString >= $mulai && $tanggalString <= $selesai;
                            }
                        );
                    };

                    // C. Izin / sakit yang disetujui mentor. Pengajuan yang masih menunggu tetap ditulis
                    // sesuai yang diajukan, kecuali peserta sudah absen masuk. Pengajuan yang ditolak
                    // tidak dihitung, jadi harinya alpa bila peserta tidak absen.
                    $disetujui = $cariPengajuan('disetujui');
                    $menunggu = $adaAbsenMasuk ? null : $cariPengajuan('menunggu');
                    $pengajuan = $disetujui ?: $menunggu;

                    if ($pengajuan) {
                        $jenis = strtolower(trim((string) $pengajuan->jenis));

                        if ($jenis === 'izin') {
                            $kehadiran[$tanggal] = 'I';
                            $rekap['izin']++;
                        } elseif ($jenis === 'sakit') {
                            $kehadiran[$tanggal] = 'S';
                            $rekap['sakit']++;
                        } else {
                            $kehadiran[$tanggal] = '—';
                        }

                        if (!$disetujui && in_array($jenis, ['izin', 'sakit'], true)) {
                            $menungguHari[$tanggal] = true;
                        }

                        continue;
                    }

                    // D. Tanggal mendatang.
                    if ($hari->gt(Carbon::today())) {
                        $kehadiran[$tanggal] = '—';
                        continue;
                    }

                    // E. Tidak ada absensi masuk.
                    if (!$adaAbsenMasuk) {
                        if ($hari->lt(Carbon::today())) {
                            $kehadiran[$tanggal] = 'A';
                            $rekap['alpha']++;
                        } else {
                            $kehadiran[$tanggal] = '—';
                        }

                        continue;
                    }

                    // F. Hitung keterlambatan berdasarkan jam masuk.
                    $batasMasuk = Carbon::parse(
                        $tanggalString . ' ' . $jamMasuk
                    );

                    $waktuMasuk = Carbon::parse(
                        $tanggalString . ' ' . $row->jam_masuk
                    );

                    $terlambatMasuk = $waktuMasuk->gt($batasMasuk);

                    // G. Jam pulang untuk membedakan T dan T/H.
                    $sudahAbsenPulang = !empty(
                        $row->jam_pulang ?? null
                    );

                    if ($terlambatMasuk) {
                        $kehadiran[$tanggal] = $sudahAbsenPulang
                            ? 'T/H'
                            : 'T';

                        $rekap['telat']++;
                    } else {
                        $kehadiran[$tanggal] = 'H';
                        $rekap['hadir']++;
                    }
                }

                return (object) [
                    'id' => $p->id,
                    'nama' => $p->name,
                    'nim' => $p->nim,
                    'kehadiran' => $kehadiran,
                    'menunggu' => $menungguHari,
                    'rekap' => $rekap,
                ];
            });
        }

        // 8. Kirim data ke halaman laporan.
        return view('mentor.laporan.index', [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'namaBulan' => $namaBulan,
            'jumlahHari' => $jumlahHari,
            'peserta' => $peserta,
            'pembimbing' => $pembimbing,

            'namaBidang' => $isSuperAdmin
                ? 'Seluruh Bidang'
                : ($pembimbing->nama_bidang ?? '-'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CETAK LAPORAN KEHADIRAN BULANAN
    |--------------------------------------------------------------------------
    */

    public function laporanCetak(Request $request)
    {
        // Gunakan data yang sama dengan halaman laporan.
        $viewLaporan = $this->laporanIndex($request);

        $data = $viewLaporan->getData();

        $pdf = Pdf::loadView(
            'mentor.laporan.cetak',
            $data
        );

        $pdf->setPaper('a3', 'landscape');

        return $pdf->download('laporan-kehadiran-' . ($data['tahun'] ?? '') . '-' . str_pad((string) ($data['bulan'] ?? ''), 2, '0', STR_PAD_LEFT) . '.pdf');
    }

    /** Laporan kehadiran bulanan: Excel berwarna per kode kehadiran; PDF memakai cetak yang sudah ada. */
    public function unduhLaporan(Request $request)
    {
        if (Ekspor::format($request) === 'pdf') {
            return $this->laporanCetak($request);
        }

        $data       = $this->laporanIndex($request)->getData();
        $jumlahHari = (int) $data['jumlahHari'];

        $kepala = array_merge(['Nama', 'NIM/NIS'], array_map('strval', range(1, $jumlahHari)), ['Hadir', 'Telat', 'Izin', 'Sakit', 'Alpa']);

        $baris = collect($data['peserta'])->map(function ($p) use ($jumlahHari) {
            $isi = [$p->nama, $p->nim ?? '-'];

            for ($t = 1; $t <= $jumlahHari; $t++) {
                $isi[] = $p->kehadiran[$t] ?? '—';
            }

            foreach (['hadir', 'telat', 'izin', 'sakit', 'alpha'] as $k) {
                $isi[] = (int) ($p->rekap[$k] ?? 0);
            }

            return $isi;
        })->all();

        return Ekspor::unduh($request, 'laporan-kehadiran-' . $data['tahun'] . '-' . str_pad((string) $data['bulan'], 2, '0', STR_PAD_LEFT),
            'Laporan Kehadiran Bulanan ' . $data['namaBulan'] . ' ' . $data['tahun'],
            $kepala,
            $baris,
            [
                'info' => [
                    'Bidang'     => $data['namaBidang'] ?? null,
                    'Pembimbing' => data_get($data['pembimbing'] ?? null, 'name'),
                    'Keterangan' => 'H = hadir, T = terlambat (T/H: sudah absen pulang), I = izin, S = sakit, A = alpa. Izin/sakit yang masih menunggu persetujuan ditulis sesuai pengajuan.',
                ],
                'rata'    => array_merge(['l', 'l'], array_fill(0, $jumlahHari + 5, 'c')),
                'gayaSel' => function (int $i, $nilai) use ($jumlahHari) {
                    if ($i < 2 || $i >= 2 + $jumlahHari) {
                        return null;
                    }

                    return match ($nilai) {
                        'H', 'H/H', 'H/T' => 'hadir',
                        'T', 'T/H', 'T/T' => 'telat',
                        'I'               => 'izin',
                        'S'               => 'sakit',
                        'A'               => 'alpa',
                        default           => null,
                    };
                },
            ]);
    }
}
