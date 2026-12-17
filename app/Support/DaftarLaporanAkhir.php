<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Daftar laporan akhir peserta, dipakai bersama oleh halaman Mentor dan Admin.
 * $mode ('admin' / 'mentor') menentukan folder view yang dipakai.
 */
trait DaftarLaporanAkhir
{
    /** Peserta aktif yang sudah diterima (punya profil magang), yang baru masuk di atas, + laporan akhirnya bila ada. */
    protected function kueriPeserta()
    {
        return DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('pembimbing_magangs as pm', 'pm.id', '=', 'p.mentor_pembimbing_id')
            ->leftJoin('laporan_akhirs as l', 'l.user_id', '=', 'p.user_id')
            ->leftJoin('pendaftarans as pd', 'pd.user_id', '=', 'p.user_id')
            ->where('u.role', 'magang')
            // Akun yang sudah nonaktif pindah ke Riwayat Peserta (laporan akhir dan nilainya dilihat di detail di sana)
            ->where('u.status', '!=', 'nonaktif')
            ->select(
                'u.id as user_id', 'u.name', 'u.email', 'pd.jenjang',
                'p.nim', 'p.kampus', 'p.jurusan', 'p.tgl_mulai', 'p.tgl_selesai',
                'b.nama_bidang', 'pm.name as nama_mentor',
                'l.id as laporan_id', 'l.judul', 'l.nama_asli', 'l.ukuran', 'l.updated_at as diunggah_at'
            )
            // Peserta yang baru masuk di paling atas
            ->orderByDesc('p.id');
    }

    protected function daftar(Request $request, $query, string $mode)
    {
        $cari   = trim((string) $request->query('cari', ''));
        $status = $request->query('status', '');
        $status = in_array($status, ['sudah', 'belum'], true) ? $status : '';

        // Hitungan ringkasan dari seluruh peserta yang boleh dilihat (sebelum pencarian/filter)
        $total = (clone $query)->reorder()->count();
        $sudah = (clone $query)->reorder()->whereNotNull('l.id')->count();

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('u.name', 'like', $like)
                    ->orWhere('p.nim', 'like', $like)
                    ->orWhere('p.kampus', 'like', $like)
                    ->orWhere('l.judul', 'like', $like);
            });
        }

        if ($status === 'sudah') {
            $query->whereNotNull('l.id');
        } elseif ($status === 'belum') {
            $query->whereNull('l.id');
        }

        if (Ekspor::diminta($request)) {
            return $this->unduhLaporanAkhir($request, $query->get());
        }

        return view($mode . '.laporan-akhir.index', [
            'rows'   => $query->get(),
            'mode'   => $mode,
            'cari'   => $cari,
            'status' => $status,
            'total'  => $total,
            'sudah'  => $sudah,
            'belum'  => $total - $sudah,
            'aksi'   => $request->url(), // form filter dikirim ke halaman yang sama
        ]);
    }

    /** Unduh Excel / PDF daftar laporan akhir sesuai pencarian dan filter yang sedang dipakai. */
    protected function unduhLaporanAkhir(Request $request, $baris)
    {
        $data = $baris->map(fn ($r) => [
            $r->name, $r->nim, \App\Models\Pendaftaran::jenjangPendek($r->jenjang), $r->kampus, $r->jurusan,
            $r->nama_bidang, $r->nama_mentor,
            $r->laporan_id ? 'Sudah mengunggah' : 'Belum mengunggah',
            $r->judul,
            $r->laporan_id && $r->ukuran ? round($r->ukuran / 1024) . ' KB' : '',
            $r->diunggah_at ? \Illuminate\Support\Carbon::parse($r->diunggah_at)->format('d/m/Y') : '',
        ])->all();

        return Ekspor::unduh($request, 'laporan-akhir-peserta', 'Laporan Akhir Peserta Magang',
            ['Nama', 'NIM/NIS', 'Jenjang', 'Sekolah/Kampus', 'Jurusan', 'Bidang', 'Mentor', 'Status Laporan', 'Judul Laporan', 'Ukuran', 'Diunggah'],
            $data,
            [
                'info' => [
                    'Pencarian' => trim((string) $request->query('cari', '')),
                    'Status'    => ['sudah' => 'Sudah mengunggah', 'belum' => 'Belum mengunggah'][$request->query('status')] ?? null,
                ],
                'rata' => ['l', 'l', 'c', 'l', 'l', 'l', 'l', 'c', 'l', 'c', 'c'],
            ]);
    }
}
