<?php

namespace App\Http\Controllers\K3;

use App\Http\Controllers\Controller;
use App\Models\KartuAkses;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat pemakai kartu akses: kartu yang sudah tidak dipakai lagi
 * (dikembalikan, hilang, atau diganti dengan kartu baru).
 */
class RiwayatPemakaiController extends Controller
{
    private const STATUS = ['dikembalikan', 'hilang', 'diganti'];

    public function index(Request $request)
    {
        $status = $this->status($request);
        $cari   = trim((string) $request->query('cari', ''));
        $query  = $this->terapkan($this->kueri(), $status, $cari);

        // ?format=xlsx|pdf -> unduhan sesuai tab dan pencarian yang sedang dipakai
        if (Ekspor::diminta($request)) {
            return $this->unduh($request, $query->get(), $status, $cari);
        }

        $jumlah = ['semua' => DB::table('kartu_akses')->whereIn('status', self::STATUS)->count()];
        foreach (self::STATUS as $s) {
            $jumlah[$s] = DB::table('kartu_akses')->where('status', $s)->count();
        }

        return view('k3.riwayat.index', [
            'rows'   => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'cari'   => $cari,
            'jumlah' => $jumlah,
        ]);
    }

    private function unduh(Request $request, $rows, string $status, string $cari)
    {
        $data = $rows->map(fn ($r) => [
            $r->nomor_kartu, $r->name, $r->nim, $r->kampus, $r->nama_bidang,
            Carbon::parse($r->berlaku_mulai)->format('d/m/Y'),
            Carbon::parse($r->berlaku_sampai)->format('d/m/Y'),
            KartuAkses::label($r->status),
            $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
            $this->keterangan($r),
            $r->penerbit,
        ])->all();

        return Ekspor::unduh($request, 'riwayat-pemakai-kartu', 'Riwayat Pemakai Kartu Akses',
            ['Nomor Kartu', 'Nama', 'NIM/NIS', 'Sekolah/Kampus', 'Bidang', 'Berlaku Mulai', 'Berlaku Sampai', 'Status', 'Berakhir Pada', 'Keterangan', 'Diterbitkan Oleh'],
            $data,
            [
                'info' => [
                    'Status'    => $status === 'semua' ? 'Semua riwayat' : KartuAkses::label($status),
                    'Pencarian' => $cari,
                ],
                'rata' => ['c', 'l', 'l', 'l', 'l', 'c', 'c', 'c', 'c', 'l', 'l'],
            ]);
    }

    private function status(Request $request): string
    {
        return in_array($request->query('status'), [...self::STATUS, 'semua'], true) ? $request->query('status') : 'semua';
    }

    private function keterangan($r): string
    {
        if (in_array($r->status, ['diganti', 'hilang'], true) && $r->kartu_pengganti) {
            return 'Diganti dengan kartu ' . $r->kartu_pengganti;
        }

        return (string) ($r->catatan ?? '');
    }

    private function kueri()
    {
        return DB::table('kartu_akses as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('profil_magang as p', 'p.user_id', '=', 'c.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('users as pn', 'pn.id', '=', 'c.diterbitkan_oleh')
            ->whereIn('c.status', self::STATUS)
            ->select(
                'c.id', 'c.nomor_kartu', 'c.berlaku_mulai', 'c.berlaku_sampai', 'c.status', 'c.catatan', 'c.updated_at',
                'u.name', 'u.email',
                'p.nim', 'p.kampus', 'p.jurusan', 'p.tgl_mulai', 'p.tgl_selesai', 'b.nama_bidang', 'pn.name as penerbit'
            )
            // Nomor kartu pengganti (kartu berikutnya milik peserta yang sama)
            ->selectSub(
                DB::table('kartu_akses as n')->select('n.nomor_kartu')
                    ->whereColumn('n.user_id', 'c.user_id')->whereColumn('n.id', '>', 'c.id')
                    ->orderBy('n.id')->limit(1),
                'kartu_pengganti'
            )
            ->orderByDesc('c.updated_at')
            ->orderByDesc('c.id');
    }

    private function terapkan($query, string $status, string $cari)
    {
        if ($status !== 'semua') {
            $query->where('c.status', $status);
        }

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';
            $query->where(fn ($q) => $q->where('c.nomor_kartu', 'like', $like)
                ->orWhere('u.name', 'like', $like)
                ->orWhere('p.nim', 'like', $like)
                ->orWhere('p.kampus', 'like', $like));
        }

        return $query;
    }
}
