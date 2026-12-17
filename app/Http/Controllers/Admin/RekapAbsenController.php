<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\User;
use Carbon\CarbonPeriod;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rekap Absen (admin & superadmin): rekap kehadiran seluruh peserta magang pada rentang tanggal,
 * rincian harian per peserta, dan unduh CSV.
 *
 * Aturan hitung (mengikuti halaman riwayat peserta): hanya hari kerja Senin-Jumat, dalam masa magang
 * peserta, sampai hari ini. Satu hari dihitung SATU status dengan prioritas:
 *   hadir / terlambat (absensi)  >  izin / sakit yang DISETUJUI  >  izin/sakit MENUNGGU  >  alpa.
 * Hari ini baru dihitung bila peserta sudah absen atau sudah punya izin (masih bisa absen sampai hari berakhir).
 * Hari libur nasional belum dikecualikan (sama seperti perhitungan yang sudah ada).
 */
class RekapAbsenController extends Controller
{
    private const MAKS_HARI = 366;

    public function index(Request $request)
    {
        [$dari, $sampai, $catatan] = $this->rentang($request);
        $hariIni = now()->startOfDay();

        $query = $this->kueriDasar()
            // Hanya peserta yang masa magangnya beririsan dengan rentang yang dipilih
            ->where(fn ($w) => $w->whereNull('p.tgl_mulai')->orWhereDate('p.tgl_mulai', '<=', $sampai->toDateString()))
            ->where(fn ($w) => $w->whereNull('p.tgl_selesai')->orWhereDate('p.tgl_selesai', '>=', $dari->toDateString()));

        $this->terapkanFilter($request, $query);

        $rows = $this->hitungSemua($query->get(), $dari, $sampai, $hariIni);

        $urut = in_array($request->query('urut'), ['kehadiran', 'alpa'], true) ? $request->query('urut') : 'nama';
        $rows = match ($urut) {
            // Kehadiran terendah dulu; peserta tanpa hari kerja (persen null) di paling bawah
            'kehadiran' => $rows->sortBy(fn ($r) => $r->rekap['persen'] ?? 999),
            'alpa'      => $rows->sortByDesc(fn ($r) => $r->rekap['alpa']),
            default     => $rows,
        };

        $denganData = $rows->filter(fn ($r) => $r->rekap['persen'] !== null);

        return view('admin.rekap-absen.index', [
            'rows'     => $rows->values(),
            'dari'     => $dari,
            'sampai'   => $sampai,
            'catatan'  => $catatan,
            'cari'     => trim((string) $request->query('cari', '')),
            'bidangId' => (int) $request->query('bidang', 0),
            'urut'     => $urut,
            'bidangList' => Bidang::orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'ringkasan' => [
                'peserta' => $rows->count(),
                'rata'    => $denganData->isNotEmpty() ? round($denganData->avg(fn ($r) => $r->rekap['persen']), 1) : null,
                'hadir'   => $rows->sum(fn ($r) => $r->rekap['hadir'] + $r->rekap['terlambat']),
                'izin'    => $rows->sum(fn ($r) => $r->rekap['izin'] + $r->rekap['sakit']),
                'alpa'    => $rows->sum(fn ($r) => $r->rekap['alpa']),
            ],
        ]);
    }

    public function show(Request $request, User $peserta)
    {
        abort_unless($peserta->role === 'magang', 404);

        [$dari, $sampai, $catatan] = $this->rentang($request);

        $profil = $this->kueriDasar()->where('p.user_id', $peserta->id)->first();
        abort_unless($profil, 404, 'Peserta ini belum diterima / belum punya profil magang.');

        $profil = $this->hitungSemua(collect([$profil]), $dari, $sampai, now()->startOfDay(), true)->first();

        return view('admin.rekap-absen.show', [
            'peserta' => $peserta,
            'profil'  => $profil,
            'rekap'   => $profil->rekap,
            'harian'  => array_reverse($profil->rekap['harian']), // tanggal terbaru di atas
            'dari'    => $dari,
            'sampai'  => $sampai,
            'catatan' => $catatan,
        ]);
    }

    /** Unduh Excel / PDF rekap absen sesuai rentang tanggal, pencarian, dan filter yang sedang dipakai. */
    public function csv(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);

        $query = $this->kueriDasar()
            ->where(fn ($w) => $w->whereNull('p.tgl_mulai')->orWhereDate('p.tgl_mulai', '<=', $sampai->toDateString()))
            ->where(fn ($w) => $w->whereNull('p.tgl_selesai')->orWhereDate('p.tgl_selesai', '>=', $dari->toDateString()));

        $this->terapkanFilter($request, $query);

        $rows = $this->hitungSemua($query->get(), $dari, $sampai, now()->startOfDay());

        $data = $rows->map(function ($r) {
            $k = $r->rekap;

            return [
                $r->name, $r->nim, $r->kampus, $r->nama_bidang, $r->nama_mentor,
                $k['hari_kerja'], $k['hadir'], $k['terlambat'], $k['izin'], $k['sakit'], $k['alpa'],
                $k['persen'] !== null ? number_format($k['persen'], 1, ',', '') . '%' : '-',
            ];
        })->all();

        $bidang = (int) $request->query('bidang', 0);

        return Ekspor::unduh($request, 'rekap-absen-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd'), 'Rekap Absen Peserta Magang',
            ['Nama', 'NIM/NIS', 'Sekolah/Kampus', 'Bidang', 'Mentor', 'Hari Kerja', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Kehadiran'],
            $data,
            [
                'info' => [
                    'Periode'   => $dari->format('d/m/Y') . ' - ' . $sampai->format('d/m/Y'),
                    'Pencarian' => trim((string) $request->query('cari', '')),
                    'Bidang'    => $bidang ? Bidang::whereKey($bidang)->value('nama_bidang') : null,
                    'Catatan'   => 'Izin/sakit yang masih menunggu persetujuan dihitung sesuai yang diajukan. Per hari kerja (Senin-Jumat).',
                ],
                'rata' => ['l', 'l', 'l', 'l', 'l', 'c', 'c', 'c', 'c', 'c', 'c', 'c'],
            ]);
    }

    /* =====================================================================
     |  PERHITUNGAN
     | ===================================================================== */

    /** Hitung rekap untuk banyak peserta sekaligus (2 kueri untuk semuanya, bukan per peserta). */
    private function hitungSemua($peserta, Carbon $dari, Carbon $sampai, Carbon $hariIni, bool $detail = false)
    {
        if ($peserta->isEmpty()) {
            return $peserta;
        }

        $ids = $peserta->pluck('user_id')->all();

        $absensi = DB::table('absensis')
            ->whereIn('user_id', $ids)
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->get()
            ->groupBy('user_id');

        $izin = DB::table('pengajuan_izins')
            ->whereIn('user_id', $ids)
            ->whereDate('tanggal_mulai', '<=', $sampai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $dari->toDateString())
            ->get()
            ->groupBy('user_id');

        return $peserta->map(function ($p) use ($absensi, $izin, $dari, $sampai, $hariIni, $detail) {
            $p->rekap = $this->hitung(
                $p,
                $absensi->get($p->user_id, collect()),
                $izin->get($p->user_id, collect()),
                $dari, $sampai, $hariIni, $detail
            );

            return $p;
        });
    }

    private function hitung(object $p, $absensi, $izin, Carbon $dari, Carbon $sampai, Carbon $hariIni, bool $detail): array
    {
        $hasil = [
            'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'menunggu' => 0, 'alpa' => 0,
            'hari_kerja' => 0, 'persen' => null, 'harian' => [],
        ];

        // Rentang efektif: irisan rentang pilihan, masa magang, dan "sampai hari ini"
        $awal  = $dari->copy();
        $akhir = $sampai->copy();

        if ($p->tgl_mulai && ($mulaiMagang = Carbon::parse($p->tgl_mulai)->startOfDay())->gt($awal)) {
            $awal = $mulaiMagang;
        }
        if ($p->tgl_selesai && ($selesaiMagang = Carbon::parse($p->tgl_selesai)->startOfDay())->lt($akhir)) {
            $akhir = $selesaiMagang;
        }
        if ($akhir->gt($hariIni)) {
            $akhir = $hariIni->copy();
        }
        if ($awal->gt($akhir)) {
            return $hasil;
        }

        $absen = [];
        foreach ($absensi as $a) {
            $absen[Carbon::parse($a->tanggal)->toDateString()] = $a;
        }

        // Tanggal yang tercakup izin/sakit (hanya hari kerja): disetujui & menunggu
        $disetujui = [];
        $menunggu  = [];

        foreach ($izin as $z) {
            $status = strtolower(trim($z->status ?? ''));
            $jenis  = strtolower(trim($z->jenis ?? ''));

            if (! in_array($jenis, ['izin', 'sakit'], true) || ! in_array($status, ['disetujui', 'menunggu'], true)) {
                continue;
            }

            $m = Carbon::parse($z->tanggal_mulai)->startOfDay();
            $s = Carbon::parse($z->tanggal_selesai)->startOfDay();

            if ($m->lt($awal)) {
                $m = $awal->copy();
            }
            if ($s->gt($akhir)) {
                $s = $akhir->copy();
            }
            if ($m->gt($s)) {
                continue;
            }

            foreach (CarbonPeriod::create($m, $s) as $tgl) {
                if ($tgl->isWeekend()) {
                    continue;
                }

                $kunci = $tgl->toDateString();
                $info  = ['jenis' => $jenis, 'keterangan' => $z->keterangan ?? null];

                if ($status === 'disetujui') {
                    // Bila ada dua pengajuan disetujui di tanggal sama, izin diprioritaskan atas sakit
                    if (! isset($disetujui[$kunci]) || $jenis === 'izin') {
                        $disetujui[$kunci] = $info;
                    }
                } else {
                    $menunggu[$kunci] = $info;
                }
            }
        }

        $kunciHariIni = $hariIni->toDateString();

        foreach (CarbonPeriod::create($awal, $akhir) as $tgl) {
            if ($tgl->isWeekend()) {
                continue;
            }

            $kunci = $tgl->toDateString();
            $baris = $absen[$kunci] ?? null;
            $st    = $baris ? strtolower(trim($baris->status ?? '')) : '';
            $ket   = null;
            $menungguHari = false;

            if ($baris && in_array($st, ['hadir', 'terlambat'], true)) {
                $status = $st;
                $ket    = $baris->keterangan ?? null;
            } elseif (isset($disetujui[$kunci])) {
                $status = $disetujui[$kunci]['jenis'];
                $ket    = $disetujui[$kunci]['keterangan'];
            } elseif (isset($menunggu[$kunci])) {
                // Belum diputuskan mentor: tertulis sesuai yang diajukan (izin / sakit).
                // Bila nanti ditolak, hari ini jadi alpa (kecuali peserta sempat absen).
                $status = $menunggu[$kunci]['jenis'];
                $ket    = '(Menunggu persetujuan mentor) ' . ($menunggu[$kunci]['keterangan'] ?? '');
                $menungguHari = true;
                $hasil['menunggu']++;
            } elseif ($kunci === $kunciHariIni && ! $baris) {
                // Hari ini belum berakhir: belum dihitung sebagai alpa
                if ($detail) {
                    $hasil['harian'][] = ['tanggal' => $tgl->copy(), 'status' => 'berjalan', 'jam_masuk' => null, 'jam_pulang' => null, 'keterangan' => 'Belum absen (hari ini belum berakhir).'];
                }
                continue;
            } else {
                $status = 'alpa';
                $ket    = $baris->keterangan ?? 'Tidak melakukan absensi.';
            }

            $hasil[$status]++;
            $hasil['hari_kerja']++;

            if ($detail) {
                $hasil['harian'][] = [
                    'tanggal'    => $tgl->copy(),
                    'status'     => $status,
                    'jam_masuk'  => $baris && $baris->jam_masuk ? substr($baris->jam_masuk, 0, 5) : null,
                    'jam_pulang' => $baris && $baris->jam_pulang ? substr($baris->jam_pulang, 0, 5) : null,
                    'keterangan' => $ket,
                    'menunggu'   => $menungguHari,
                ];
            }
        }

        if ($hasil['hari_kerja'] > 0) {
            $hasil['persen'] = round((($hasil['hadir'] + $hasil['terlambat']) / $hasil['hari_kerja']) * 100, 1);
        }

        return $hasil;
    }

    /* =====================================================================
     |  HELPER
     | ===================================================================== */

    /** Peserta yang sudah diterima (punya profil magang). */
    private function kueriDasar()
    {
        return DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('pembimbing_magangs as pm', 'pm.id', '=', 'p.mentor_pembimbing_id')
            ->where('u.role', 'magang')
            ->select(
                'u.id as user_id', 'u.name', 'u.email',
                'p.nim', 'p.kampus', 'p.tgl_mulai', 'p.tgl_selesai', 'p.bidang_id',
                'b.nama_bidang', 'pm.name as nama_mentor'
            )
            ->orderBy('u.name');
    }

    /** Pencarian (nama/email/NIM/kampus) dan filter bidang. */
    private function terapkanFilter(Request $request, $query): void
    {
        $cari = trim((string) $request->query('cari', ''));

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('u.name', 'like', $like)
                    ->orWhere('u.email', 'like', $like)
                    ->orWhere('p.nim', 'like', $like)
                    ->orWhere('p.kampus', 'like', $like);
            });
        }

        if ($bidang = (int) $request->query('bidang', 0)) {
            $query->where('p.bidang_id', $bidang);
        }
    }

    /**
     * Rentang tanggal dari query string (?dari=YYYY-MM-DD&sampai=YYYY-MM-DD).
     * Bawaan: tanggal 1 bulan ini sampai hari ini. Dibatasi maksimal 366 hari.
     *
     * @return array{0: Carbon, 1: Carbon, 2: ?string}
     */
    private function rentang(Request $request): array
    {
        $hariIni = now()->startOfDay();

        $sampai = $this->tanggal($request->query('sampai')) ?? $hariIni->copy();
        $dari   = $this->tanggal($request->query('dari')) ?? $hariIni->copy()->startOfMonth();

        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $catatan = null;

        if ((int) abs($dari->diffInDays($sampai)) > self::MAKS_HARI) {
            $dari    = $sampai->copy()->subDays(self::MAKS_HARI);
            $catatan = 'Rentang dibatasi maksimal ' . self::MAKS_HARI . ' hari; tanggal awal disesuaikan menjadi ' . $dari->format('d/m/Y') . '.';
        }

        return [$dari, $sampai, $catatan];
    }

    private function tanggal($nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nilai, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
    }

    /** Cegah "CSV injection": sel yang diawali = + - @ dibaca Excel sebagai rumus. */
    private function amanCsv($nilai)
    {
        return is_string($nilai) && $nilai !== '' && in_array($nilai[0], ['=', '+', '-', '@'], true)
            ? "'" . $nilai
            : $nilai;
    }
}
