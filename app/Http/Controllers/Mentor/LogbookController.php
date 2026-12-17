<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Support\Ekspor;
use App\Support\LayananMentor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Logbook peserta bimbingan: daftar, detail, dan unduh. */
class LogbookController extends Controller
{
    public function __construct(private LayananMentor $layanan)
    {
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN LOGBOOK PESERTA
    |--------------------------------------------------------------------------
    */

    public function logbook(Request $request): View
    {
        $user = $request->user();

        // Filter bulan YYYY-MM.
        $bulan = $request->query('bulan', now()->format('Y-m'));

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $awalBulan = Carbon::createFromFormat('!Y-m', $bulan)
            ->startOfMonth();

        $akhirBulan = $awalBulan->copy()->endOfMonth();

        $pembimbing = $this->layanan->ambilDataPembimbing($user->email);
        $namaBidang = $pembimbing->nama_bidang ?? '-';

        $peserta = collect();

        $tabelSiap =
            $pembimbing &&
            Schema::hasTable('profil_magang') &&
            Schema::hasTable('users') &&
            Schema::hasTable('logbooks') &&
            Schema::hasColumn('profil_magang', 'user_id') &&
            Schema::hasColumn('profil_magang', 'mentor_pembimbing_id') &&
            Schema::hasColumn('users', 'name') &&
            Schema::hasColumn('users', 'role') &&
            Schema::hasColumn('logbooks', 'user_id') &&
            Schema::hasColumn('logbooks', 'tanggal');

        if ($tabelSiap) {
            // Ambil peserta bimbingan.
            $queryPeserta = DB::table('profil_magang as p')
                ->join('users as u', 'u.id', '=', 'p.user_id')
                ->where('p.mentor_pembimbing_id', $pembimbing->id)
                ->where('u.role', 'magang')
                ->orderBy('u.name');

            if (Schema::hasColumn('users', 'aktif')) {
                $queryPeserta->where('u.aktif', true);
            }

            $kolom = [
                'u.id',
                'u.name as nama',
            ];

            foreach (['nim', 'kampus'] as $kolomProfil) {
                if (Schema::hasColumn('profil_magang', $kolomProfil)) {
                    $kolom[] = 'p.' . $kolomProfil;
                }
            }

            $daftarPeserta = $queryPeserta
                ->select($kolom)
                ->get();

            $ids = $daftarPeserta->pluck('id');

            // Ambil logbook berdasarkan peserta dan bulan.
            $logbooks = collect();

            if ($ids->isNotEmpty()) {
                $logbooks = DB::table('logbooks')
                    ->whereIn('user_id', $ids)
                    ->whereBetween('tanggal', [
                        $awalBulan->toDateString(),
                        $akhirBulan->toDateString(),
                    ])
                    ->orderByDesc('tanggal')
                    ->get()
                    ->groupBy('user_id');
            }

            // Gabungkan logbook dengan data peserta.
            $peserta = $daftarPeserta->map(function ($p) use ($logbooks) {
                $p->nim = $p->nim ?? '-';
                $p->kampus = $p->kampus ?? '-';

                $p->logbooks = $logbooks->get(
                    $p->id,
                    collect()
                );

                return $p;
            });
        }

        // Pencarian berdasarkan nama atau NIM.
        $kata = mb_strtolower(
            trim((string) $request->query('q', ''))
        );

        if ($kata !== '') {
            $peserta = $peserta->filter(function ($p) use ($kata) {
                $identitas = mb_strtolower(
                    ($p->nama ?? '') . ' ' . ($p->nim ?? '')
                );

                return str_contains($identitas, $kata);
            })->values();
        }

        return view('mentor.logbook.index', [
            'peserta' => $peserta,
            'namaBidang' => $namaBidang,
            'bulan' => $bulan,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL LOGBOOK PESERTA
    |--------------------------------------------------------------------------
    */

    public function logbookDetail(
        Request $request,
        int $id
    ): View {
        $user = $request->user();
        $isSuperAdmin = $user->role === 'superadmin';

        abort_unless(
            Schema::hasTable('profil_magang') &&
            Schema::hasTable('users') &&
            Schema::hasTable('logbooks'),
            500,
            'Tabel logbook atau profil magang belum tersedia.'
        );

        $query = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('u.id', $id)
            ->where('u.role', 'magang');

        // Mentor hanya melihat peserta bimbingannya.
        if (!$isSuperAdmin) {
            $pembimbing = $this->layanan->ambilDataPembimbing($user->email);

            abort_unless(
                $pembimbing,
                403,
                'Data pembimbing tidak ditemukan.'
            );

            $query->where(
                'p.mentor_pembimbing_id',
                $pembimbing->id
            );
        }

        $kolomPeserta = [
            'u.id',
            'u.name as nama',
        ];

        if (Schema::hasColumn('profil_magang', 'nim')) {
            $kolomPeserta[] = 'p.nim';
        }

        if (Schema::hasColumn('profil_magang', 'kampus')) {
            $kolomPeserta[] = 'p.kampus';
        }

        $peserta = $query
            ->select($kolomPeserta)
            ->first();

        abort_unless(
            $peserta,
            404,
            'Peserta tidak ditemukan atau bukan peserta yang dapat Anda akses.'
        );

        $peserta->nim = $peserta->nim ?? '-';
        $peserta->kampus = $peserta->kampus ?? '-';

        $logbooks = DB::table('logbooks')
            ->where('user_id', $peserta->id)
            ->orderByDesc('tanggal')
            ->get();

        return view('mentor.logbook.show', [
            'peserta' => $peserta,
            'logbooks' => $logbooks,
        ]);
    }

    /** Logbook peserta pada bulan yang dipilih (satu baris per aktivitas). */
    public function unduhLogbook(Request $request)
    {
        $data  = $this->logbook($request)->getData();
        $baris = [];

        foreach ($data['peserta'] as $p) {
            foreach ($p->logbooks->sortBy('tanggal') as $l) {
                $baris[] = [
                    $p->nama, $p->nim,
                    Carbon::parse($l->tanggal)->format('d/m/Y'),
                    substr((string) $l->jam_mulai, 0, 5),
                    substr((string) $l->jam_selesai, 0, 5),
                    $l->nama_aktivitas,
                    $l->nama_pic ?? '',
                ];
            }
        }

        $bulan = Carbon::createFromFormat('!Y-m', $data['bulan'])->locale('id')->translatedFormat('F Y');

        return Ekspor::unduh($request, 'logbook-peserta-' . $data['bulan'], 'Logbook Peserta Magang',
            ['Peserta', 'NIM/NIS', 'Tanggal', 'Mulai', 'Selesai', 'Aktivitas', 'Nama PIC'],
            $baris,
            [
                'info' => [
                    'Bidang'    => $data['namaBidang'] ?? null,
                    'Bulan'     => $bulan,
                    'Pencarian' => trim((string) $request->query('q', '')),
                ],
                'rata' => ['l', 'l', 'c', 'c', 'c', 'l', 'l'],
            ]);
    }
}
