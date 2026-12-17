<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\NilaiAkhir;
use App\Models\Pendaftaran;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat Anak Magang (admin & superadmin): peserta yang akunnya sudah nonaktif,
 * yaitu magangnya selesai lebih dari 30 hari (lihat perintah akun:nonaktifkan-selesai)
 * atau akunnya diubah ke Nonaktif lewat Kelola Akun. Datanya tetap tersimpan lengkap.
 */
class RiwayatMagangController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->kueri();

        $ringkasan = [
            'total'  => (clone $query)->reorder()->count(),
            'smk'    => (clone $query)->reorder()->where('pd.jenjang', 'smk')->count(),
            'kuliah' => (clone $query)->reorder()->where('pd.jenjang', 'kuliah')->count(),
        ];

        return view('admin.riwayat-magang.index', [
            'rows'       => $this->terapkanFilter($request, $query)->paginate(15)->withQueryString(),
            'ringkasan'  => $ringkasan,
            'bidangList' => Bidang::orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'cari'       => trim((string) $request->query('cari', '')),
            'jenjang'    => $this->jenjang($request),
            'bidangId'   => (int) $request->query('bidang', 0),
        ]);
    }

    /** Unduh Excel / PDF riwayat anak magang sesuai pencarian dan filter yang sedang dipakai. */
    public function csv(Request $request)
    {
        $baris = $this->terapkanFilter($request, $this->kueri())->get();

        $data = $baris->map(fn ($r) => [
            $r->name, $r->nim, Pendaftaran::jenjangPendek($r->jenjang), $r->kampus, $r->jurusan,
            $r->nama_bidang, $r->nama_mentor,
            $r->tgl_mulai ? Carbon::parse($r->tgl_mulai)->format('d/m/Y') : '',
            $r->tgl_selesai ? Carbon::parse($r->tgl_selesai)->format('d/m/Y') : '',
            \App\Models\ProfilMagang::statusMasa($r->tgl_mulai, $r->tgl_selesai, now()->toDateString())['label'],
            $r->nilai_akhir !== null ? NilaiAkhir::format($r->nilai_akhir) : 'Belum dinilai',
            $r->predikat,
            $r->laporan_id ? 'Sudah' : 'Belum',
        ])->all();

        $bidang = (int) $request->query('bidang', 0);

        return Ekspor::unduh($request, 'riwayat-anak-magang', 'Riwayat Anak Magang (Akun Nonaktif)',
            ['Nama', 'NIM/NIS', 'Jenjang', 'Sekolah/Kampus', 'Jurusan', 'Bidang', 'Mentor', 'Mulai', 'Selesai', 'Status Magang', 'Nilai Akhir', 'Predikat', 'Laporan Akhir'],
            $data,
            [
                'info' => [
                    'Pencarian' => trim((string) $request->query('cari', '')),
                    'Jenjang'   => $this->jenjang($request) ? Pendaftaran::jenjangPendek($this->jenjang($request)) : null,
                    'Bidang'    => $bidang ? Bidang::whereKey($bidang)->value('nama_bidang') : null,
                ],
                'rata' => ['l', 'l', 'c', 'l', 'l', 'l', 'l', 'c', 'c', 'c', 'c', 'c', 'c'],
            ]);
    }

    /** Peserta dengan akun nonaktif, yang paling baru selesai di atas. */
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
            ->where('u.status', 'nonaktif')
            ->select(
                'u.id as user_id', 'u.name', 'u.email', 'pd.jenjang',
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
            ->orderByDesc('p.tgl_selesai')
            ->orderBy('u.name');
    }

    private function jenjang(Request $request): string
    {
        return in_array($request->query('jenjang'), ['smk', 'kuliah'], true) ? $request->query('jenjang') : '';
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

        if ($bidang = (int) $request->query('bidang', 0)) {
            $query->where('p.bidang_id', $bidang);
        }

        if ($jenjang = $this->jenjang($request)) {
            $query->where('pd.jenjang', $jenjang);
        }

        return $query;
    }
}
