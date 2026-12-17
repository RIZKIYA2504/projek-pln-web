<?php

namespace App\Http\Controllers\K3;

use App\Http\Controllers\Controller;
use App\Models\KartuAkses;
use App\Support\Ekspor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data pemakai kartu akses: kartu yang masih dikelola, filter status, unduhan, dan penandaan dikembalikan / hilang.
 * Kartu yang sudah diganti dengan kartu baru ada di menu Riwayat Pemakai.
 */
class PemakaiKartuController extends Controller
{
    private const STATUS = ['aktif', 'kedaluwarsa', 'dikembalikan', 'hilang', 'semua'];

    public function index(Request $request)
    {
        $status = $this->status($request);
        $query  = $this->terapkan($this->kueri(), $request, $status);

        // Jumlah per status efektif untuk tab (dari seluruh kartu)
        $hariIni = today()->toDateString();
        $dasar   = fn () => DB::table('kartu_akses');
        $jumlah  = [
            'aktif'        => $dasar()->where('status', 'aktif')->whereDate('berlaku_sampai', '>=', $hariIni)->count(),
            'kedaluwarsa'  => $dasar()->where('status', 'aktif')->whereDate('berlaku_sampai', '<', $hariIni)->count(),
            'dikembalikan' => $dasar()->where('status', 'dikembalikan')->count(),
            'hilang'       => $dasar()->where('status', 'hilang')->count(),
            'semua'        => $dasar()->where('status', '!=', 'diganti')->count(),
        ];

        return view('k3.pemakai.index', [
            'rows'   => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'cari'   => trim((string) $request->query('cari', '')),
            'jumlah' => $jumlah,
        ]);
    }

    /** Unduh Excel / PDF data pemakai kartu sesuai tab status dan pencarian yang sedang dipakai. */
    public function csv(Request $request)
    {
        $status = $this->status($request);
        $rows   = $this->terapkan($this->kueri(), $request, $status)->get();

        $data = $rows->map(fn ($r) => [
            $r->nomor_kartu, $r->name, $r->nim, $r->kampus, $r->jurusan, $r->nama_bidang,
            $r->tgl_mulai ? Carbon::parse($r->tgl_mulai)->format('d/m/Y') : '',
            $r->tgl_selesai ? Carbon::parse($r->tgl_selesai)->format('d/m/Y') : '',
            Carbon::parse($r->berlaku_mulai)->format('d/m/Y'),
            Carbon::parse($r->berlaku_sampai)->format('d/m/Y'),
            KartuAkses::label(KartuAkses::efektif($r->status, $r->berlaku_sampai)),
            $r->penerbit,
            $r->status === 'hilang' && $r->kartu_pengganti ? 'Diganti dengan kartu ' . $r->kartu_pengganti : (string) ($r->catatan ?? ''),
        ])->all();

        return Ekspor::unduh($request, 'data-pemakai-kartu', 'Data Pemakai Kartu Akses',
            ['Nomor Kartu', 'Nama', 'NIM/NIS', 'Sekolah/Kampus', 'Jurusan', 'Bidang', 'Magang Mulai', 'Magang Selesai', 'Berlaku Mulai', 'Berlaku Sampai', 'Status', 'Diterbitkan Oleh', 'Keterangan'],
            $data,
            [
                'info' => [
                    'Status'    => $status === 'semua' ? 'Semua' : KartuAkses::label($status),
                    'Pencarian' => trim((string) $request->query('cari', '')),
                ],
                'rata' => ['c', 'l', 'l', 'l', 'l', 'l', 'c', 'c', 'c', 'c', 'c', 'l', 'l'],
            ]);
    }

    /** Tandai kartu aktif sebagai dikembalikan. Kartu hilang dicatat lewat tombol Ganti (alasan: hilang). */
    public function ubahStatus(Request $request, KartuAkses $kartu)
    {
        $data = $request->validate([
            'status'  => 'required|in:dikembalikan',
            'catatan' => 'nullable|string|max:500',
        ]);

        // Kondisi dicek di query: hanya kartu yang masih 'aktif' yang bisa diubah
        $diubah = KartuAkses::whereKey($kartu->id)->where('status', 'aktif')->update([
            'status'  => $data['status'],
            'catatan' => ($data['catatan'] ?? null) ?: $kartu->catatan,
        ]);

        if (! $diubah) {
            return back()->with('error', 'Status kartu ini sudah berubah sebelumnya.');
        }

        return back()->with('success', 'Kartu ' . $kartu->nomor_kartu . ' ditandai ' . KartuAkses::label($data['status']) . '.');
    }

    /**
     * Ganti kartu (kartu hilang / rusak / diganti). Peserta mengonfirmasi langsung ke petugas K3,
     * lalu petugas menerbitkan kartu pengganti di sini: kartu lama otomatis berstatus "diganti"
     * dan kartu baru langsung aktif sampai akhir masa magang.
     */
    public function ganti(Request $request, KartuAkses $kartu)
    {
        $request->merge(['nomor_kartu' => trim((string) $request->input('nomor_kartu'))]);

        $data = $request->validate([
            'nomor_kartu' => ['required', 'string', 'max:50', \Illuminate\Validation\Rule::unique('kartu_akses', 'nomor_kartu')->where(fn ($q) => $q->where('status', '!=', 'dikembalikan'))],
            'alasan'      => ['required', 'in:hilang,rusak,lainnya'],
            'catatan'     => ['nullable', 'string', 'max:500'],
        ], [
            'nomor_kartu.required' => 'Nomor kartu pengganti wajib diisi.',
            'nomor_kartu.unique'   => 'Nomor kartu ini masih dipakai (aktif, hilang, atau sudah diganti). Nomor kartu baru bisa dipakai lagi setelah kartunya berstatus Dikembalikan.',
            'alasan.required'      => 'Pilih alasan penggantian.',
        ]);

        $k3 = $request->user();

        $hasil = DB::transaction(function () use ($kartu, $data, $k3) {
            $lama = KartuAkses::lockForUpdate()->find($kartu->id);

            if (! $lama || ! in_array($lama->status, ['aktif', 'hilang'], true)) {
                return 'Kartu ini tidak bisa diganti karena statusnya sudah ' . KartuAkses::label($lama?->status) . '.';
            }

            // Kartu pengganti berlaku sampai akhir masa magang (bila jadwalnya ada), selain itu mengikuti kartu lama
            $profil = \App\Models\ProfilMagang::where('user_id', $lama->user_id)->first();
            $sampai = $profil && $profil->tgl_selesai ? $profil->tgl_selesai->toDateString() : $lama->berlaku_sampai->toDateString();

            if ($sampai < today()->toDateString()) {
                return 'Masa magang peserta ini sudah berakhir, jadi kartu pengganti tidak dapat diterbitkan.';
            }

            $alasan = ['hilang' => 'Kartu hilang', 'rusak' => 'Kartu rusak', 'lainnya' => 'Penggantian kartu'][$data['alasan']];

            // Sudah ada kartu pengganti (kartu hilang yang sebelumnya sudah diganti): tidak boleh diganti dua kali
            if ($lama->status === 'hilang' && KartuAkses::where('user_id', $lama->user_id)->where('id', '>', $lama->id)->exists()) {
                return 'Kartu ini sudah diganti dengan kartu baru.';
            }

            // Kartu yang hilang tetap berstatus 'hilang' supaya nomornya tercatat di daftar Kartu Hilang;
            // alasan lain (rusak / lainnya) berstatus 'diganti'.
            $lama->update([
                'status'  => $data['alasan'] === 'hilang' ? 'hilang' : 'diganti',
                'catatan' => $alasan . (! empty($data['catatan']) ? ': ' . $data['catatan'] : ''),
            ]);

            KartuAkses::create([
                'user_id'          => $lama->user_id,
                'pengajuan_id'     => $lama->pengajuan_id,
                'nomor_kartu'      => $data['nomor_kartu'],
                'berlaku_mulai'    => today()->toDateString(),
                'berlaku_sampai'   => $sampai,
                'status'           => 'aktif',
                'diterbitkan_oleh' => $k3->id,
            ]);

            return true;
        });

        if ($hasil !== true) {
            return back()->withInput()->with('error', $hasil);
        }

        return back()->with('success', 'Kartu ' . $kartu->nomor_kartu . ' diganti dengan kartu ' . $data['nomor_kartu'] . '.');
    }

    /* ---------------------------------------------------------------- */

    private function status(Request $request): string
    {
        return in_array($request->query('status'), self::STATUS, true) ? $request->query('status') : 'aktif';
    }

    private function kueri()
    {
        return DB::table('kartu_akses as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('profil_magang as p', 'p.user_id', '=', 'c.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('users as pn', 'pn.id', '=', 'c.diterbitkan_oleh')
            ->select(
                'c.id', 'c.nomor_kartu', 'c.berlaku_mulai', 'c.berlaku_sampai', 'c.status', 'c.catatan',
                'u.id as user_id', 'u.name', 'u.email',
                'p.nim', 'p.kampus', 'p.jurusan', 'p.tgl_mulai', 'p.tgl_selesai', 'b.nama_bidang', 'pn.name as penerbit'
            )
            // Nomor kartu pengganti (kartu berikutnya milik peserta yang sama), bila sudah ada
            ->selectSub(
                DB::table('kartu_akses as n')->select('n.nomor_kartu')
                    ->whereColumn('n.user_id', 'c.user_id')->whereColumn('n.id', '>', 'c.id')
                    ->orderBy('n.id')->limit(1),
                'kartu_pengganti'
            )
            ->orderByDesc('c.id');
    }

    private function terapkan($query, Request $request, string $status)
    {
        $hariIni = today()->toDateString();

        match ($status) {
            'aktif'       => $query->where('c.status', 'aktif')->whereDate('c.berlaku_sampai', '>=', $hariIni),
            'kedaluwarsa' => $query->where('c.status', 'aktif')->whereDate('c.berlaku_sampai', '<', $hariIni),
            'semua'       => $query->where('c.status', '!=', 'diganti'),
            default       => $query->where('c.status', $status),
        };

        $cari = trim((string) $request->query('cari', ''));

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';
            $query->where(fn ($q) => $q->where('c.nomor_kartu', 'like', $like)
                ->orWhere('u.name', 'like', $like)
                ->orWhere('p.nim', 'like', $like)
                ->orWhere('p.kampus', 'like', $like));
        }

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
