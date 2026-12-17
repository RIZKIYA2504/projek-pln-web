<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Bidang;
use App\Models\KartuAkses;
use App\Models\LaporanAkhir;
use App\Models\NilaiAkhir;
use App\Models\Pendaftaran;
use App\Models\ProfilMagang;
use App\Models\Sertifikat;
use App\Models\User;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data Peserta Magang (admin & superadmin): daftar semua peserta yang sudah diterima,
 * halaman detail per peserta, dan unduh CSV.
 */
class PesertaController extends Controller
{
    public function index(Request $request)
    {
        $hariIni = now()->toDateString();
        $query   = $this->kueriBerjalan();

        // Ringkasan dihitung dari seluruh peserta (sebelum pencarian/filter)
        $ringkasan = [
            'total'        => (clone $query)->reorder()->count(),
            'aktif'        => (clone $query)->reorder()->whereDate('p.tgl_mulai', '<=', $hariIni)->whereDate('p.tgl_selesai', '>=', $hariIni)->count(),
            'selesai'      => (clone $query)->reorder()->whereDate('p.tgl_selesai', '<', $hariIni)->count(),
            'belum'        => (clone $query)->reorder()->whereDate('p.tgl_mulai', '>', $hariIni)->count(),
            'tanpa_mentor' => (clone $query)->reorder()->whereNull('p.mentor_pembimbing_id')->count(),
        ];

        $status = in_array($request->query('status'), ['aktif', 'selesai', 'belum'], true) ? $request->query('status') : '';

        return view('admin.peserta.index', [
            'rows'      => $this->terapkanFilter($request, $query, $hariIni)->paginate(15)->withQueryString(),
            'ringkasan' => $ringkasan,
            'bidangList' => Bidang::orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'cari'      => trim((string) $request->query('cari', '')),
            'status'    => $status,
            'bidangId'  => (int) $request->query('bidang', 0),
            'hariIni'   => $hariIni,
        ]);
    }

    public function show(Request $request, User $peserta)
    {
        // Peserta nonaktif dibuka dari Riwayat, peserta yang masih berjalan dari Data Peserta
        if ($peserta->role === 'magang') {
            if ($peserta->status === 'nonaktif' && $request->routeIs('admin.peserta.show')) {
                return redirect()->route('admin.riwayat-magang.show', $peserta);
            }
            if ($peserta->status !== 'nonaktif' && $request->routeIs('admin.riwayat-magang.show')) {
                return redirect()->route('admin.peserta.show', $peserta);
            }
        }

        abort_unless($peserta->role === 'magang', 404);

        $profil = $this->kueri()->where('p.user_id', $peserta->id)->first();
        abort_unless($profil, 404, 'Peserta ini belum diterima / belum punya profil magang.');

        // Ringkasan aktivitas
        $absen = DB::table('absensis')
            ->where('user_id', $peserta->id)
            ->select('status', DB::raw('count(*) as jumlah'))
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $hariIzin = ['izin' => 0, 'sakit' => 0];
        // Pengajuan yang masih menunggu persetujuan ikut dihitung sesuai yang diajukan
        $izinDisetujui = DB::table('pengajuan_izins')
            ->where('user_id', $peserta->id)
            ->whereRaw('LOWER(TRIM(status)) IN (?, ?)', ['disetujui', 'menunggu'])
            ->get();

        foreach ($izinDisetujui as $z) {
            $hari = \App\Models\PengajuanIzin::hariKerja($z->tanggal_mulai, $z->tanggal_selesai);
            $hariIzin[$z->jenis] = ($hariIzin[$z->jenis] ?? 0) + $hari;
        }

        // Peserta yang akunnya nonaktif: tampilan detail riwayat, sama dengan yang dilihat mentor
        $tampilan = $peserta->status === 'nonaktif' ? 'mentor.riwayat.show' : 'admin.peserta.show';

        return view($tampilan, [
            'peserta'     => $peserta,
            'profil'      => $profil,
            'pendaftaran' => Pendaftaran::with('periode')->where('user_id', $peserta->id)->first(),
            'nilai'       => NilaiAkhir::with('penilai')->where('user_id', $peserta->id)->first(),
            'laporan'     => LaporanAkhir::where('user_id', $peserta->id)->first(),
            'kartu'       => KartuAkses::where('user_id', $peserta->id)->latest('id')->first(),
            'hadir'       => (int) $absen->get('hadir', 0),
            'terlambat'   => (int) $absen->get('terlambat', 0),
            'hariIzin'    => $hariIzin,
            'jumlahLogbook' => DB::table('logbooks')->where('user_id', $peserta->id)->count(),
            'sudahSertifikat' => Sertifikat::where('user_id', $peserta->id)->exists(),
            'kembali'       => route('admin.riwayat-magang'),
            'labelKembali'  => 'Kembali ke Riwayat Anak Magang',
        ]);
    }

    /**
     * Percepat tanggal selesai magang seorang peserta (admin & superadmin).
     * Hanya boleh memajukan tanggal; tidak boleh bila sertifikat sudah terbit.
     */
    public function percepatSelesai(Request $request, User $peserta)
    {
        abort_unless($peserta->role === 'magang', 404);

        $profil = ProfilMagang::where('user_id', $peserta->id)->first();
        abort_unless($profil, 404, 'Peserta ini belum diterima / belum punya profil magang.');

        if (! $profil->tgl_mulai || ! $profil->tgl_selesai) {
            return back()->withErrors(['tanggal_selesai' => 'Masa magang peserta ini belum lengkap, jadi tanggalnya tidak bisa diubah.']);
        }

        if (Sertifikat::where('user_id', $peserta->id)->exists()) {
            return back()->withErrors(['tanggal_selesai' => 'Sertifikat peserta ini sudah terbit, jadi masa magangnya tidak bisa diubah lagi.']);
        }

        $lama = $profil->tgl_selesai->toDateString();

        $data = $request->validate([
            'tanggal_selesai' => [
                'required', 'date',
                'after_or_equal:' . $profil->tgl_mulai->toDateString(),
                'before:' . $lama,
            ],
            'alasan' => 'required|string|min:5|max:500',
        ], [
            'tanggal_selesai.required'       => 'Tanggal selesai baru wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai baru tidak boleh sebelum tanggal mulai (' . $profil->tgl_mulai->format('d/m/Y') . ').',
            'tanggal_selesai.before'         => 'Tanggal selesai baru harus lebih awal dari tanggal selesai saat ini (' . $profil->tgl_selesai->format('d/m/Y') . ').',
            'alasan.required'                => 'Alasan wajib diisi.',
            'alasan.min'                     => 'Alasan minimal 5 karakter.',
        ]);

        $baru = Carbon::parse($data['tanggal_selesai'])->toDateString();

        DB::transaction(function () use ($profil, $baru) {
            ProfilMagang::lockForUpdate()->find($profil->id)->ubahTanggalSelesai($baru);
        });

        // Data setelah tanggal baru tidak dihapus; hanya tidak masuk masa magang lagi.
        $setelah = DB::table('absensis')->where('user_id', $peserta->id)->whereDate('tanggal', '>', $baru)->count()
            + DB::table('logbooks')->where('user_id', $peserta->id)->whereDate('tanggal', '>', $baru)->count();

        ActivityLog::catat(
            'ubah',
            "Mempercepat masa magang {$peserta->name}: selesai {$profil->tgl_selesai->format('d/m/Y')} menjadi "
                . Carbon::parse($baru)->format('d/m/Y') . ". Alasan: {$data['alasan']}",
            'Data Peserta',
            $peserta,
            ['tgl_selesai' => $lama],
            ['tgl_selesai' => $baru, 'alasan' => $data['alasan']],
        );

        $pesan = "Tanggal selesai magang {$peserta->name} dipercepat menjadi " . Carbon::parse($baru)->format('d/m/Y') . '.';
        if ($setelah > 0) {
            $pesan .= " Ada {$setelah} data absensi/logbook setelah tanggal itu; datanya tetap tersimpan, tetapi peserta tidak bisa mengisi lagi.";
        }

        return back()->with('success', $pesan);
    }

    /**
     * Perlambat tanggal selesai magang seorang peserta (admin & superadmin), kebalikan dari percepat.
     * Hanya boleh memundurkan tanggal; tidak boleh bila sertifikat sudah terbit atau akun sudah nonaktif.
     */
    public function perlambatSelesai(Request $request, User $peserta)
    {
        abort_unless($peserta->role === 'magang', 404);

        $profil = ProfilMagang::where('user_id', $peserta->id)->first();
        abort_unless($profil, 404, 'Peserta ini belum diterima / belum punya profil magang.');

        if (! $profil->tgl_mulai || ! $profil->tgl_selesai) {
            return back()->withErrors(['perlambat_tanggal' => 'Masa magang peserta ini belum lengkap, jadi tanggalnya tidak bisa diubah.']);
        }

        if ($peserta->status === 'nonaktif') {
            return back()->withErrors(['perlambat_tanggal' => 'Akun peserta ini sudah nonaktif. Aktifkan akunnya dulu lewat Kelola Akun bila magangnya diperpanjang.']);
        }

        if (Sertifikat::where('user_id', $peserta->id)->exists()) {
            return back()->withErrors(['perlambat_tanggal' => 'Sertifikat peserta ini sudah terbit, jadi masa magangnya tidak bisa diubah lagi.']);
        }

        $lama = $profil->tgl_selesai->toDateString();

        $data = $request->validate([
            'perlambat_tanggal' => ['required', 'date', 'after:' . $lama, 'before_or_equal:' . Carbon::parse($lama)->addYear()->toDateString()],
            'perlambat_alasan'  => 'required|string|min:5|max:500',
        ], [
            'perlambat_tanggal.required'        => 'Tanggal selesai baru wajib diisi.',
            'perlambat_tanggal.after'           => 'Tanggal selesai baru harus lebih akhir dari tanggal selesai saat ini (' . $profil->tgl_selesai->format('d/m/Y') . ').',
            'perlambat_tanggal.before_or_equal' => 'Perpanjangan maksimal 1 tahun dari tanggal selesai saat ini.',
            'perlambat_alasan.required'         => 'Alasan wajib diisi.',
            'perlambat_alasan.min'              => 'Alasan minimal 5 karakter.',
        ]);

        $baru = Carbon::parse($data['perlambat_tanggal'])->toDateString();

        DB::transaction(function () use ($profil, $baru, $lama) {
            $profil = ProfilMagang::lockForUpdate()->find($profil->id);
            $profil->ubahTanggalSelesai($baru);

            // Kartu akses yang masih berlaku sampai tanggal selesai lama ikut diperpanjang
            KartuAkses::where('user_id', $profil->user_id)
                ->where('status', 'aktif')
                ->whereDate('berlaku_sampai', $lama)
                ->update(['berlaku_sampai' => $baru]);
        });

        ActivityLog::catat(
            'ubah',
            "Memperlambat masa magang {$peserta->name}: selesai " . Carbon::parse($lama)->format('d/m/Y') . ' menjadi '
                . Carbon::parse($baru)->format('d/m/Y') . ". Alasan: {$data['perlambat_alasan']}",
            'Data Peserta',
            $peserta,
            ['tgl_selesai' => $lama],
            ['tgl_selesai' => $baru, 'alasan' => $data['perlambat_alasan']],
        );

        return back()->with('success', "Tanggal selesai magang {$peserta->name} diperlambat menjadi " . Carbon::parse($baru)->format('d/m/Y') . '.');
    }

    /** Unduh Excel / PDF data peserta sesuai pencarian dan filter yang sedang dipakai. */
    public function csv(Request $request)
    {
        $hariIni = now()->toDateString();
        $baris   = $this->terapkanFilter($request, $this->kueriBerjalan(), $hariIni)->get();

        $data = $baris->map(function ($r) use ($hariIni) {
            $masa = ProfilMagang::statusMasa($r->tgl_mulai, $r->tgl_selesai, $hariIni);

            return [
                $r->name, $r->nim, Pendaftaran::jenjangPendek($r->jenjang), $r->kampus, $r->jurusan,
                $r->nama_bidang, $r->nama_mentor,
                $r->tgl_mulai ? Carbon::parse($r->tgl_mulai)->format('d/m/Y') : '',
                $r->tgl_selesai ? Carbon::parse($r->tgl_selesai)->format('d/m/Y') : '',
                $masa['label'],
                $r->nilai_akhir !== null ? NilaiAkhir::format($r->nilai_akhir) : 'Belum dinilai',
                $r->predikat,
                $r->laporan_id ? 'Sudah' : 'Belum',
            ];
        })->all();

        $bidang = (int) $request->query('bidang', 0);

        return Ekspor::unduh($request, 'data-peserta-magang', 'Data Peserta Magang',
            ['Nama', 'NIM/NIS', 'Jenjang', 'Sekolah/Kampus', 'Jurusan', 'Bidang', 'Mentor', 'Mulai', 'Selesai', 'Status Magang', 'Nilai Akhir', 'Predikat', 'Laporan Akhir'],
            $data,
            [
                'info' => [
                    'Pencarian'     => trim((string) $request->query('cari', '')),
                    'Bidang'        => $bidang ? Bidang::whereKey($bidang)->value('nama_bidang') : null,
                    'Status magang' => ['aktif' => 'Sedang berjalan', 'selesai' => 'Sudah selesai', 'belum' => 'Belum mulai'][$request->query('status')] ?? null,
                ],
                'rata' => ['l', 'l', 'c', 'l', 'l', 'l', 'l', 'c', 'c', 'c', 'c', 'c', 'c'],
            ]);
    }

    /* =====================================================================
     |  HELPER
     | ===================================================================== */

    /** Semua peserta yang sudah diterima (punya profil magang) + ringkasan nilai/laporan/kehadiran. */
    private function kueri()
    {
        return DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('pembimbing_magangs as pm', 'pm.id', '=', 'p.mentor_pembimbing_id')
            ->leftJoin('nilai_akhirs as n', 'n.user_id', '=', 'p.user_id')
            ->leftJoin('laporan_akhirs as l', 'l.user_id', '=', 'p.user_id')
            ->leftJoin('pendaftarans as pd', 'pd.user_id', '=', 'p.user_id')
            ->where('u.role', 'magang')
            ->select(
                'u.id as user_id', 'u.name', 'u.email', 'u.status as status_akun',
                'pd.jenjang',
                'p.nim', 'p.kampus', 'p.jurusan', 'p.tgl_mulai', 'p.tgl_selesai', 'p.bidang_id',
                'b.nama_bidang', 'pm.name as nama_mentor',
                'n.nilai_akhir', 'n.predikat',
                'l.id as laporan_id'
            )
            ->selectSub(
                DB::table('absensis')->selectRaw('count(*)')
                    ->whereColumn('absensis.user_id', 'p.user_id')
                    ->whereIn('absensis.status', ['hadir', 'terlambat']),
                'jumlah_hadir'
            )
            ->orderBy('u.name');
    }

    /**
     * Peserta yang masih ada di daftar utama: akun yang sudah nonaktif (magang selesai lebih dari
     * 30 hari) pindah ke menu Riwayat Anak Magang. Peserta yang magangnya sudah selesai tetapi
     * akunnya belum nonaktif tetap tampil, diurutkan di bagian bawah tabel. Di setiap kelompok, yang baru masuk ada di paling atas.
     */
    private function kueriBerjalan()
    {
        $hariIni = now()->toDateString();

        return $this->kueri()
            ->where('u.status', '!=', 'nonaktif')
            ->reorder()
            ->orderByRaw('CASE WHEN p.tgl_selesai IS NOT NULL AND DATE(p.tgl_selesai) < ? THEN 1 ELSE 0 END', [$hariIni])
            ->orderByDesc('p.id'); // peserta yang baru masuk di paling atas
    }

    /** Pencarian + filter bidang + filter status masa magang dari query string. */
    private function terapkanFilter(Request $request, $query, string $hariIni)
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

        if ($bidang = (int) $request->query('bidang', 0)) {
            $query->where('p.bidang_id', $bidang);
        }

        match ($request->query('status')) {
            'aktif'   => $query->whereDate('p.tgl_mulai', '<=', $hariIni)->whereDate('p.tgl_selesai', '>=', $hariIni),
            'selesai' => $query->whereDate('p.tgl_selesai', '<', $hariIni),
            'belum'   => $query->whereDate('p.tgl_mulai', '>', $hariIni),
            default   => null,
        };

        return $query;
    }

    /** Cegah "CSV injection": sel yang diawali = + - @ dibaca Excel sebagai rumus. */
    private function amanCsv($nilai)
    {
        return is_string($nilai) && $nilai !== '' && in_array($nilai[0], ['=', '+', '-', '@'], true)
            ? "'" . $nilai
            : $nilai;
    }
}
