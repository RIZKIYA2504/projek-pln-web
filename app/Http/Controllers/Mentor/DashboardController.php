<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Support\LayananMentor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Dashboard mentor: ringkasan peserta bimbingan. */
class DashboardController extends Controller
{
    public function __construct(private LayananMentor $layanan)
    {
    }

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD MENTOR
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $user = $request->user();
        $hariIni = Carbon::today();

        $isSuperAdmin = $user->role === 'superadmin';

        // Ambil konfigurasi jam masuk.
        $konfigurasi = Schema::hasTable('konfigurasi_absensi')
            ? DB::table('konfigurasi_absensi')->first()
            : null;

        $jamMasuk = $konfigurasi->jam_masuk ?? '07:30:00';
        $toleransi = (int) config('absensi.toleransi_menit', 0);

        $pembimbing = null;
        $semua = collect();
        $izinMenunggu = collect();
        $ids = collect();

        // Superadmin tidak perlu terdaftar sebagai pembimbing.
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

        // Periksa kesiapan tabel peserta.
        $tabelPesertaSiap =
            Schema::hasTable('profil_magang') &&
            Schema::hasTable('users') &&
            Schema::hasColumn('profil_magang', 'user_id') &&
            Schema::hasColumn('profil_magang', 'mentor_pembimbing_id') &&
            Schema::hasColumn('users', 'id') &&
            Schema::hasColumn('users', 'name') &&
            Schema::hasColumn('users', 'role');

        if (($isSuperAdmin || $pembimbing) && $tabelPesertaSiap) {

            // Ambil peserta.
            $queryPeserta = DB::table('profil_magang as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->where('u.role', 'magang')
                ->where('u.status', '!=', 'nonaktif') // akun nonaktif ada di Riwayat Peserta
                ->orderByDesc('p.id'); // peserta yang baru masuk di paling atas

            // Mentor hanya melihat peserta bimbingannya.
            if (!$isSuperAdmin) {
                $queryPeserta->where(
                    'p.mentor_pembimbing_id',
                    $pembimbing->id
                );
            }

            // Hanya akun peserta yang aktif.
            if (Schema::hasColumn('users', 'aktif')) {
                $queryPeserta->where('u.aktif', true);
            }

            // Pilih kolom yang tersedia.
            $kolomPeserta = [
                'u.id',
                'u.name',
            ];

            foreach (
                ['nim', 'kampus', 'tgl_mulai', 'tgl_selesai'] as $kolom
            ) {
                if (Schema::hasColumn('profil_magang', $kolom)) {
                    $kolomPeserta[] = 'p.' . $kolom;
                }
            }

            $peserta = $queryPeserta
                ->select($kolomPeserta)
                ->get()
                ->map(function ($p) {
                    $p->nim = $p->nim ?? '-';
                    $p->kampus = $p->kampus ?? '-';
                    $p->tgl_mulai = $p->tgl_mulai ?? null;
                    $p->tgl_selesai = $p->tgl_selesai ?? null;

                    return $p;
                });

            $ids = $peserta->pluck('id');

            // Ambil absensi bulan berjalan.
            $absensi = collect();

            if (
                Schema::hasTable('absensis') &&
                Schema::hasColumn('absensis', 'user_id') &&
                Schema::hasColumn('absensis', 'tanggal')
            ) {
                $absensi = DB::table('absensis')
                    ->whereIn('user_id', $ids)
                    ->whereBetween('tanggal', [
                        $hariIni->copy()->startOfMonth()->toDateString(),
                        $hariIni->copy()->endOfMonth()->toDateString(),
                    ])
                    ->get()
                    ->groupBy('user_id');
            }

            // Olah status dan rekap setiap peserta.
            $semua = $peserta->map(function ($p) use (
                $absensi,
                $hariIni,
                $jamMasuk,
                $toleransi
            ) {
                $rows = $absensi
                    ->get($p->id, collect())
                    ->keyBy(function ($r) {
                        return Carbon::parse($r->tanggal)->toDateString();
                    });

                return $this->olah(
                    $p,
                    $rows,
                    $hariIni,
                    $jamMasuk,
                    $toleransi
                );
            });

            // Ambil izin dan sakit yang disetujui untuk hari ini.
            $tabelIzin = $this->layanan->namaTabelIzin();

            if (
                $tabelIzin &&
                Schema::hasColumn($tabelIzin, 'user_id') &&
                Schema::hasColumn($tabelIzin, 'jenis') &&
                Schema::hasColumn($tabelIzin, 'status') &&
                Schema::hasColumn($tabelIzin, 'tanggal_mulai') &&
                Schema::hasColumn($tabelIzin, 'tanggal_selesai')
            ) {
                $izinDisetujui = DB::table($tabelIzin)
                    ->whereIn('user_id', $ids)
                    ->whereIn('status', ['disetujui', 'menunggu'])
                    ->whereDate(
                        'tanggal_mulai',
                        '<=',
                        $hariIni->toDateString()
                    )
                    ->whereDate(
                        'tanggal_selesai',
                        '>=',
                        $hariIni->toDateString()
                    )
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('user_id');

                $semua = $semua->map(function ($p) use ($izinDisetujui) {
                    $daftarIzin = $izinDisetujui->get($p->id, collect());

                    // Yang disetujui menang. Pengajuan yang masih menunggu ditulis sesuai yang diajukan
                    // selama peserta belum absen hari ini.
                    $pengajuan = $daftarIzin->first(
                        fn ($z) => strtolower(trim((string) $z->status)) === 'disetujui'
                    ) ?? ($p->status === 'belum' ? $daftarIzin->first() : null);

                    if ($pengajuan) {
                        $jenis = strtolower(
                            trim((string) $pengajuan->jenis)
                        );

                        if (in_array($jenis, ['izin', 'sakit'], true)) {
                            $p->status = $jenis;
                            $p->jam = null;
                        }
                    }

                    return $p;
                });
            }

            // Ambil pengajuan yang masih menunggu.
            if (
                $tabelIzin &&
                Schema::hasColumn($tabelIzin, 'user_id') &&
                Schema::hasColumn($tabelIzin, 'status') &&
                Schema::hasColumn($tabelIzin, 'id') &&
                Schema::hasColumn('users', 'name')
            ) {
                $izinMenunggu = DB::table($tabelIzin . ' as z')
                    ->join('users as u', 'u.id', '=', 'z.user_id')
                    ->whereIn('z.user_id', $ids)
                    ->where('z.status', 'menunggu')
                    ->orderByDesc('z.id')
                    ->limit(5)
                    ->select('z.*', 'u.name as nama_peserta')
                    ->get();
            }
        }

        // Kelompokkan peserta berdasarkan status.
        $statusList = [
            'hadir',
            'terlambat',
            'izin',
            'sakit',
            'belum',
        ];

        $kelompokStatus = [];

        foreach ($statusList as $kode) {
            $kelompokStatus[$kode] = $semua
                ->where('status', $kode)
                ->values();
        }

        // Hitung ringkasan dashboard.
        $hitung = [
            'semua' => $semua->count(),

            'hadir' => $semua->whereIn(
                'status',
                ['hadir', 'terlambat']
            )->count(),

            'tepat_waktu' => $semua->where('status', 'hadir')->count(),

            'terlambat' => $semua->where(
                'status',
                'terlambat'
            )->count(),

            'izin' => $semua->where('status', 'izin')->count(),

            'sakit' => $semua->where('status', 'sakit')->count(),

            'izin_sakit' => $semua->whereIn(
                'status',
                ['izin', 'sakit']
            )->count(),

            'belum' => $semua->where('status', 'belum')->count(),

            'libur' => $semua->where('status', 'libur')->count(),
        ];

        // Data tab filter.
        $tab = [
            'semua' => 'Semua',
            'hadir' => 'Hadir',
            'terlambat' => 'Terlambat',
            'izin_sakit' => 'Izin / Sakit',
            'belum' => 'Belum Absen',
        ];

        // Data chip status.
        $chip = [
            'hadir' => [
                'label' => 'Hadir',
                'class' => 'bg-green-100 text-green-700',
            ],
            'terlambat' => [
                'label' => 'Terlambat',
                'class' => 'bg-orange-100 text-orange-700',
            ],
            'izin' => [
                'label' => 'Izin',
                'class' => 'bg-blue-100 text-blue-700',
            ],
            'sakit' => [
                'label' => 'Sakit',
                'class' => 'bg-purple-100 text-purple-700',
            ],
            'belum' => [
                'label' => 'Belum Absen',
                'class' => 'bg-red-100 text-red-700',
            ],
            'libur' => [
                'label' => 'Libur',
                'class' => 'bg-slate-100 text-slate-600',
            ],
        ];

        // Filter peserta.
        $status = $request->query('status', 'semua');

        $kata = mb_strtolower(
            trim((string) $request->query('q', ''))
        );

        $tampil = $semua
            ->when(
                $status === 'hadir',
                fn ($c) => $c->whereIn(
                    'status',
                    ['hadir', 'terlambat']
                )
            )
            ->when(
                $status === 'terlambat',
                fn ($c) => $c->where('status', 'terlambat')
            )
            ->when(
                $status === 'izin_sakit',
                fn ($c) => $c->whereIn(
                    'status',
                    ['izin', 'sakit']
                )
            )
            ->when(
                $status === 'belum',
                fn ($c) => $c->where('status', 'belum')
            )
            ->when($kata !== '', function ($c) use ($kata) {
                return $c->filter(function ($p) use ($kata) {
                    $identitas = mb_strtolower(
                        ($p->nama ?? '') . ' ' . ($p->nim ?? '')
                    );

                    return str_contains($identitas, $kata);
                });
            })
            ->values();

        return view('mentor.dashboard', [
            'pembimbing' => $pembimbing,

            'namaBidang' => $isSuperAdmin
                ? 'Seluruh Bidang'
                : ($pembimbing->nama_bidang ?? '-'),

            'peserta' => $tampil,
            'semuaPeserta' => $semua,
            'kelompokStatus' => $kelompokStatus,
            'hitung' => $hitung,
            'izinMenunggu' => $izinMenunggu,
            'filterStatus' => $status,
            'tab' => $tab,
            'chip' => $chip,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | OLAH ABSENSI SETIAP PESERTA
    |--------------------------------------------------------------------------
    */

    private function olah(
        object $p,
        Collection $rows,
        Carbon $hariIni,
        string $jamMasuk,
        int $toleransi
    ): object {
        $rekap = [
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0,
        ];

        foreach ($rows as $tanggal => $r) {
            $status = $this->klasifikasi(
                $r,
                $tanggal,
                $jamMasuk,
                $toleransi
            );

            if ($status !== null && isset($rekap[$status])) {
                $rekap[$status]++;
            }
        }

        // Hitung alpha pada hari kerja yang telah berlalu.
        if ($p->tgl_mulai && $p->tgl_selesai) {
            $dari = Carbon::parse($p->tgl_mulai)
                ->max($hariIni->copy()->startOfMonth());

            $sampai = Carbon::parse($p->tgl_selesai)
                ->min($hariIni->copy()->subDay());

            if ($dari->lte($sampai)) {
                for (
                    $d = $dari->copy();
                    $d->lte($sampai);
                    $d->addDay()
                ) {
                    if (!$d->isWeekday()) {
                        continue;
                    }

                    $tanggal = $d->toDateString();
                    $row = $rows->get($tanggal);

                    if (!$row) {
                        $rekap['alpha']++;
                        continue;
                    }

                    $statusRow = strtolower(
                        (string) ($row->status ?? '')
                    );

                    if (
                        empty($row->jam_masuk) &&
                        !in_array($statusRow, ['izin', 'sakit'], true)
                    ) {
                        $rekap['alpha']++;
                    }
                }
            }
        }

        // Tentukan status absensi hari ini.
        $row = $rows->get($hariIni->toDateString());

        if ($hariIni->isWeekend()) {
            $statusHariIni = 'libur';
        } elseif (!$row) {
            $statusHariIni = 'belum';
        } else {
            $statusHariIni = $this->klasifikasi(
                $row,
                $hariIni->toDateString(),
                $jamMasuk,
                $toleransi
            ) ?? 'belum';
        }

        return (object) [
            'id' => $p->id,
            'nama' => $p->name,
            'nim' => $p->nim ?? '-',
            'kampus' => $p->kampus ?? '-',
            'status' => $statusHariIni,

            'jam' => ($row && !empty($row->jam_masuk))
                ? substr($row->jam_masuk, 0, 5)
                : null,

            'rekap' => $rekap,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | KLASIFIKASI STATUS ABSENSI
    |--------------------------------------------------------------------------
    */

    private function klasifikasi(
        object $r,
        string $tanggal,
        string $jamMasuk,
        int $toleransi
    ): ?string {
        $status = strtolower((string) ($r->status ?? ''));

        if (in_array($status, ['izin', 'sakit'], true)) {
            return $status;
        }

        if (empty($r->jam_masuk)) {
            return null;
        }

        $batas = Carbon::parse("{$tanggal} {$jamMasuk}")
            ->addMinutes($toleransi);

        $waktuMasuk = Carbon::parse(
            "{$tanggal} {$r->jam_masuk}"
        );

        return $waktuMasuk->gt($batas)
            ? 'terlambat'
            : 'hadir';
    }
}
