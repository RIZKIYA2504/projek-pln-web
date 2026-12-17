<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\Logbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\Berkas;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class LogbookController extends Controller
{
    /**
     * Validasi filter riwayat dan PDF.
     */
    private function validasiFilter(Request $request)
    {
        return $request->validate([
            'tanggal' => ['nullable', 'integer', 'between:1,31'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2020,2100'],
        ]);
    }

    /**
     * Query logbook hanya milik akun yang sedang login.
     * Digunakan untuk halaman riwayat dan PDF.
     */
    private function queryLogbook(Request $request)
    {
        $query = Logbook::where('user_id', Auth::id());

        // Filter tanggal: 1 sampai 31
        if ($request->filled('tanggal')) {
            $query->whereDay('tanggal', (int) $request->tanggal);
        }

        // Filter bulan: 1 sampai 12
        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal', (int) $request->bulan);
        }

        // Filter tahun
        if ($request->filled('tahun')) {
            $query->whereYear('tanggal', (int) $request->tahun);
        }

        return $query;
    }

    /**
     * Menampilkan form dan riwayat logbook.
     */
    public function index(Request $request)
    {
        $this->validasiFilter($request);

        $logbooks = $this->queryLogbook($request)
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        // Mengambil daftar tahun yang tersedia.
        $tahunTersedia = Logbook::where('user_id', Auth::id())
            ->selectRaw('YEAR(tanggal) as tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun)
            ->toArray();

        // Tetap tampilkan tahun sekarang meskipun belum ada logbook.
        if (!in_array((int) now()->year, $tahunTersedia, true)) {
            array_unshift($tahunTersedia, (int) now()->year);
        }

        rsort($tahunTersedia);

        return view('magang.logbook.index', compact(
            'logbooks',
            'tahunTersedia'
        ));
    }

    /**
     * Foto kegiatan logbook (storage tunggal, privat).
     * Boleh dibuka oleh: pemilik logbook, superadmin/admin, dan mentor pembimbing peserta tersebut.
     */
    public function foto(Request $request, Logbook $logbook)
    {
        $user = $request->user();

        $boleh = $user->id === $logbook->user_id
            || in_array($user->role, ['superadmin', 'admin'], true)
            || ($user->role === 'mentor' && $this->mentorPembimbing($user, $logbook->user_id));

        abort_unless($boleh, 403, 'Kamu tidak berhak membuka foto ini.');
        abort_unless($logbook->foto && Berkas::ada($logbook->foto), 404, 'Foto kegiatan tidak ditemukan.');

        return Berkas::kirim($logbook->foto, ['Cache-Control' => 'private, max-age=86400']);
    }

    /** Apakah mentor ini pembimbing peserta tersebut (profil_magang.mentor_pembimbing_id -> pembimbing_magangs). */
    private function mentorPembimbing($mentor, int $pesertaId): bool
    {
        return DB::table('profil_magang as p')
            ->join('pembimbing_magangs as pm', 'pm.id', '=', 'p.mentor_pembimbing_id')
            ->where('p.user_id', $pesertaId)
            ->where(fn ($q) => $q->where('pm.user_id', $mentor->id)->orWhere('pm.email', $mentor->email))
            ->exists();
    }

    /**
     * Mencetak riwayat logbook menjadi PDF A4.
     */
    public function cetakPdf(Request $request)
    {
        $this->validasiFilter($request);

        $user = Auth::user();

        $logbooks = $this->queryLogbook($request)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $profilMagang = \Illuminate\Support\Facades\Schema::hasTable('profil_magang')
            ? DB::table('profil_magang')->where('user_id', $user->id)->first()
            : null;

        // Penempatan bidang (relasi profil_magang.bidang_id -> bidang)
        $namaBidang = ($profilMagang && ! empty($profilMagang->bidang_id))
            ? DB::table('bidang')->where('id', $profilMagang->bidang_id)->value('nama_bidang')
            : null;

        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        // Menentukan periode laporan PDF.
        $periode = 'Seluruh Riwayat Kegiatan';

        $filterTanggal = $request->filled('tanggal');
        $filterBulan = $request->filled('bulan');
        $filterTahun = $request->filled('tahun');

        if ($filterTanggal || $filterBulan || $filterTahun) {
            $bagianPeriode = [];

            if ($filterTanggal) {
                $bagianPeriode[] = 'Tanggal ' . (int) $request->tanggal;
            }

            if ($filterBulan) {
                $bagianPeriode[] = $namaBulan[(int) $request->bulan];
            }

            if ($filterTahun) {
                $bagianPeriode[] = $request->tahun;
            }

            $periode = implode(' ', $bagianPeriode);
        }

        // ?format=xlsx -> Excel; selain itu PDF seperti biasa
        if ($request->query('format') === 'xlsx') {
            $baris = $logbooks->map(fn ($l) => [
                Carbon::parse($l->tanggal)->format('d/m/Y'),
                substr((string) $l->jam_mulai, 0, 5),
                substr((string) $l->jam_selesai, 0, 5),
                (string) $l->nama_aktivitas,
                (string) ($l->nama_pic ?? ''),
            ])->all();

            return \App\Support\Ekspor::unduh($request, 'logbook-saya', 'Logbook Kegiatan Magang',
                ['Tanggal', 'Mulai', 'Selesai', 'Aktivitas', 'Nama PIC'],
                $baris,
                [
                    'info' => [
                        'Nama'              => $user->name,
                        'NIM/NIS'           => data_get($profilMagang, 'nim'),
                        'Penempatan Bidang' => $namaBidang,
                        'Periode'           => $periode,
                    ],
                    'rata' => ['c', 'c', 'c', 'l', 'l'],
                ]);
        }

        $pdf = Pdf::loadView('magang.logbook.pdf', [
            'user' => $user,
            'profilMagang' => $profilMagang,
            'logbooks' => $logbooks,
            'periode' => $periode,
            'namaBidang' => $namaBidang,
        ]);

        $pdf->setPaper('A4', 'portrait');

        return $pdf->download(
            'Logbook-' . $user->id . '-' . now()->format('YmdHis') . '.pdf'
        );
    }
}
