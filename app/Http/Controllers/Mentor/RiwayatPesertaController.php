<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\KartuAkses;
use App\Models\LaporanAkhir;
use App\Models\NilaiAkhir;
use App\Models\Pendaftaran;
use App\Models\PembimbingMagang;
use App\Models\ProfilMagang;
use App\Models\User;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat Peserta (mentor & superadmin): peserta yang akunnya sudah nonaktif.
 * Mentor hanya melihat peserta bimbingannya; superadmin melihat semuanya.
 * Laporan akhir dan nilai akhir peserta yang sudah selesai dilihat di halaman detail di sini.
 */
class RiwayatPesertaController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->kueri($request);

        return view('mentor.riwayat.index', [
            'rows'         => $this->terapkanFilter($request, $query)->paginate(15)->withQueryString(),
            'total'        => (clone $query)->reorder()->count(),
            'cari'         => trim((string) $request->query('cari', '')),
            'isSuperAdmin' => $request->user()->role === 'superadmin',
        ]);
    }

    /** Unduh Excel / PDF riwayat peserta sesuai pencarian yang sedang dipakai. */
    public function unduh(Request $request)
    {
        $baris = $this->terapkanFilter($request, $this->kueri($request))->get();

        $hariIni = now()->toDateString();

        // Kolom sama dengan unduhan Data Peserta
        $data = $baris->map(fn ($p) => [
            $p->name, $p->email, $p->nim, $p->kampus, $p->jurusan,
            $p->nama_bidang ?? '-',
            $p->tgl_mulai ? Carbon::parse($p->tgl_mulai)->format('d/m/Y') : '',
            $p->tgl_selesai ? Carbon::parse($p->tgl_selesai)->format('d/m/Y') : '',
            ProfilMagang::statusMasa($p->tgl_mulai, $p->tgl_selesai, $hariIni)['label'],
            $p->nama_pembimbing ?? 'Belum dipasang',
        ])->all();

        return Ekspor::unduh($request, 'riwayat-peserta', 'Riwayat Peserta Magang (Akun Nonaktif)',
            ['Nama', 'Email', 'NIM/NIS', 'Sekolah/Kampus', 'Jurusan', 'Bidang', 'Mulai', 'Selesai', 'Status', 'Pembimbing'],
            $data,
            [
                'info' => ['Pencarian' => trim((string) $request->query('cari', ''))],
                'rata' => ['l', 'l', 'l', 'l', 'l', 'l', 'c', 'c', 'c', 'l'],
            ]);
    }

    /** Detail peserta yang akunnya nonaktif (dibuka dari Riwayat Peserta). */
    public function show(Request $request, User $peserta)
    {
        abort_unless($peserta->role === 'magang' && $peserta->status === 'nonaktif', 404);

        return $this->detail($request, $peserta, route('mentor.riwayat.index'), 'Kembali ke Riwayat Peserta');
    }

    /** Detail peserta yang masih berjalan (dibuka dari Data Peserta). Akun nonaktif dialihkan ke detail riwayat. */
    public function showAktif(Request $request, User $peserta)
    {
        abort_unless($peserta->role === 'magang', 404);

        if ($peserta->status === 'nonaktif') {
            return redirect()->route('mentor.riwayat.show', $peserta);
        }

        return $this->detail($request, $peserta, route('mentor.anakmagang'), 'Kembali ke Data Peserta');
    }

    /** Biodata, masa magang, kehadiran, nilai akhir, dan laporan akhir satu peserta. */
    private function detail(Request $request, User $peserta, string $kembali, string $labelKembali)
    {
        $profil = $this->kueri($request, false)->where('p.user_id', $peserta->id)->first();
        abort_unless($profil, 404, 'Peserta ini bukan bimbingan Anda atau belum punya profil magang.');

        $absen = DB::table('absensis')
            ->where('user_id', $peserta->id)
            ->select('status', DB::raw('count(*) as jumlah'))
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return view('mentor.riwayat.show', [
            'peserta'       => $peserta,
            'profil'        => $profil,
            'pendaftaran'   => Pendaftaran::where('user_id', $peserta->id)->first(),
            'nilai'         => NilaiAkhir::with('penilai')->where('user_id', $peserta->id)->first(),
            'laporan'       => LaporanAkhir::where('user_id', $peserta->id)->first(),
            'kartu'         => KartuAkses::where('user_id', $peserta->id)->latest('id')->first(),
            'hadir'         => (int) $absen->get('hadir', 0),
            'terlambat'     => (int) $absen->get('terlambat', 0),
            'jumlahLogbook' => DB::table('logbooks')->where('user_id', $peserta->id)->count(),
            'kembali'       => $kembali,
            'labelKembali'  => $labelKembali,
        ]);
    }

    /** Peserta dengan akun nonaktif (atau semua status bila $hanyaNonaktif false); mentor dibatasi ke bimbingannya. */
    private function kueri(Request $request, bool $hanyaNonaktif = true)
    {
        $query = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('pembimbing_magangs as pm', 'pm.id', '=', 'p.mentor_pembimbing_id')
            ->leftJoin('nilai_akhirs as n', 'n.user_id', '=', 'p.user_id')
            ->leftJoin('laporan_akhirs as l', 'l.user_id', '=', 'p.user_id')
            ->leftJoin('pendaftarans as pd', 'pd.user_id', '=', 'p.user_id')
            ->where('u.role', 'magang')
            ->when($hanyaNonaktif, fn ($q) => $q->where('u.status', 'nonaktif'))
            ->select(
                'u.id as user_id', 'u.name', 'u.email', 'pd.jenjang',
                'p.nim', 'p.kampus', 'p.jurusan', 'p.tgl_mulai', 'p.tgl_selesai', 'p.bidang_id',
                'b.nama_bidang', 'pm.name as nama_mentor', 'pm.name as nama_pembimbing',
                'n.nilai_akhir', 'n.predikat',
                'l.id as laporan_id'
            )
            ->selectSub(
                DB::table('absensis')->selectRaw('count(*)')
                    ->whereColumn('absensis.user_id', 'p.user_id')
                    ->whereIn('absensis.status', ['hadir', 'terlambat']),
                'jumlah_hadir'
            )
            ->orderByDesc('p.tgl_selesai')
            ->orderByDesc('p.id');

        if ($request->user()->role === 'mentor') {
            $pembimbing = PembimbingMagang::cari($request->user());
            $query->where('p.mentor_pembimbing_id', $pembimbing?->id ?? 0);
        }

        return $query;
    }

    private function terapkanFilter(Request $request, $query)
    {
        $cari = trim((string) $request->query('cari', ''));

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('u.name', 'like', $like)
                    ->orWhere('u.email', 'like', $like)
                    ->orWhere('p.nim', 'like', $like)
                    ->orWhere('p.kampus', 'like', $like)
                    ->orWhere('p.jurusan', 'like', $like);
            });
        }

        return $query;
    }
}
