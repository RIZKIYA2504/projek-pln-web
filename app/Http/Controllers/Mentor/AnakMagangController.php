<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Support\Ekspor;
use App\Support\LayananMentor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Daftar anak magang bimbingan: tampil dan unduh. */
class AnakMagangController extends Controller
{
    public function __construct(private LayananMentor $layanan)
    {
    }

    /*
    |--------------------------------------------------------------------------
    | DATA ANAK MAGANG
    |--------------------------------------------------------------------------
    | Mentor: peserta bimbingannya. Superadmin: seluruh peserta.
    */
    public function anakMagang(Request $request): View
    {
        $user = $request->user();
        $isSuperAdmin = $user->role === 'superadmin';
        $pembimbing = $isSuperAdmin ? null : $this->layanan->ambilDataPembimbing($user->email);
        $cari = trim((string) $request->query('cari', ''));

        $query = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('pembimbing_magangs as pb', 'pb.id', '=', 'p.mentor_pembimbing_id')
            ->where('u.role', 'magang')
            ->where('u.status', '!=', 'nonaktif') // akun nonaktif ada di Riwayat Peserta
            ->select([
                'u.id', 'u.name', 'u.email',
                'p.nim', 'p.kampus', 'p.jurusan', 'p.tgl_mulai', 'p.tgl_selesai',
                'b.nama_bidang', 'pb.name as nama_pembimbing',
            ]);

        if (! $isSuperAdmin) {
            $query->where('p.mentor_pembimbing_id', $pembimbing->id ?? 0);
        }

        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('u.name', 'like', "%{$cari}%")
                    ->orWhere('p.nim', 'like', "%{$cari}%")
                    ->orWhere('p.kampus', 'like', "%{$cari}%");
            });
        }

        return view('mentor.anak-magang.index', [
            'peserta'      => $query->orderByDesc('p.id')->get(), // yang baru masuk di paling atas
            'pembimbing'   => $pembimbing,
            'cari'         => $cari,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    /** Data anak magang, mengikuti pencarian yang sedang dipakai. */
    public function unduhAnakMagang(Request $request)
    {
        $data    = $this->anakMagang($request)->getData();
        $hariIni = now()->toDateString();

        $baris = collect($data['peserta'])->map(fn ($p) => [
            $p->name, $p->email, $p->nim, $p->kampus, $p->jurusan,
            $p->nama_bidang ?? '-',
            $p->tgl_mulai ? Carbon::parse($p->tgl_mulai)->format('d/m/Y') : '',
            $p->tgl_selesai ? Carbon::parse($p->tgl_selesai)->format('d/m/Y') : '',
            \App\Models\ProfilMagang::statusMasa($p->tgl_mulai, $p->tgl_selesai, $hariIni)['label'],
            $p->nama_pembimbing ?? 'Belum dipasang',
        ])->all();

        return Ekspor::unduh($request, 'data-anak-magang', 'Data Anak Magang',
            ['Nama', 'Email', 'NIM/NIS', 'Sekolah/Kampus', 'Jurusan', 'Bidang', 'Mulai', 'Selesai', 'Status', 'Pembimbing'],
            $baris,
            [
                'info' => ['Pencarian' => trim((string) $request->query('cari', ''))],
                'rata' => ['l', 'l', 'l', 'l', 'l', 'l', 'c', 'c', 'c', 'l'],
            ]);
    }
}
