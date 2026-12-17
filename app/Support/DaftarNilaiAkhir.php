<?php

namespace App\Support;

use App\Models\NilaiAkhir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Daftar peserta + nilai akhirnya, dipakai bersama oleh halaman Mentor (penilaian) dan Admin (rekap). */
trait DaftarNilaiAkhir
{
    /** Peserta aktif yang sudah diterima (punya profil magang), yang baru masuk di atas, + nilainya bila sudah ada. */
    protected function kueriPeserta()
    {
        return DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('pembimbing_magangs as pm', 'pm.id', '=', 'p.mentor_pembimbing_id')
            ->leftJoin('nilai_akhirs as n', 'n.user_id', '=', 'p.user_id')
            ->leftJoin('users as up', 'up.id', '=', 'n.dinilai_oleh')
            ->where('u.role', 'magang')
            // Akun yang sudah nonaktif pindah ke Riwayat Peserta (laporan akhir dan nilainya dilihat di detail di sana)
            ->where('u.status', '!=', 'nonaktif')
            ->select(
                'u.id as user_id', 'u.name', 'u.email',
                'p.nim', 'p.kampus', 'p.jurusan',
                'b.nama_bidang', 'pm.name as nama_mentor',
                'n.id as nilai_id',
                'n.disiplin', 'n.kualitas_kerja', 'n.inisiatif', 'n.kerja_sama', 'n.komunikasi', 'n.tanggung_jawab',
                'n.nilai_akhir', 'n.predikat', 'n.catatan', 'n.updated_at as dinilai_at',
                'up.name as nama_penilai',
                // Penilaian baru dibuka setelah peserta mengunggah laporan akhir
                DB::raw('EXISTS (SELECT 1 FROM laporan_akhirs la WHERE la.user_id = p.user_id) as sudah_laporan')
            )
            // Peserta yang baru masuk di paling atas
            ->orderByDesc('p.id');
    }

    /** Pencarian (nama / NIM / kampus) dan filter status dari query string. */
    protected function terapkanFilter(Request $request, $query)
    {
        $cari = trim((string) $request->query('cari', ''));

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('u.name', 'like', $like)
                    ->orWhere('p.nim', 'like', $like)
                    ->orWhere('p.kampus', 'like', $like);
            });
        }

        $status = $request->query('status', '');

        if ($status === 'sudah') {
            $query->whereNotNull('n.id');
        } elseif ($status === 'belum') {
            $query->whereNull('n.id');
        }

        return $query;
    }

    /** Data untuk halaman daftar mentor & rekap admin (ringkasan + baris terfilter). */
    protected function dataDaftar(Request $request, $query): array
    {
        $status = in_array($request->query('status'), ['sudah', 'belum'], true) ? $request->query('status') : '';

        // Ringkasan dihitung dari semua peserta yang boleh dilihat (sebelum pencarian/filter)
        $total = (clone $query)->reorder()->count();
        $sudah = (clone $query)->reorder()->whereNotNull('n.id')->count();
        $rata  = (clone $query)->reorder()->whereNotNull('n.id')->avg('n.nilai_akhir');

        return [
            'rows'   => $this->terapkanFilter($request, $query)->get(),
            'cari'   => trim((string) $request->query('cari', '')),
            'status' => $status,
            'total'  => $total,
            'sudah'  => $sudah,
            'belum'  => $total - $sudah,
            'rata'   => $rata,
            'aksi'   => $request->url(), // form filter dikirim ke halaman yang sama
        ];
    }

    /** Unduh Excel / PDF rekap nilai akhir sesuai pencarian dan filter yang sedang dipakai. */
    protected function unduhNilai(Request $request, $query, string $berkas, string $judul)
    {
        $baris = $this->terapkanFilter($request, $query)->get();

        $kepala = array_merge(
            ['Nama', 'NIM/NIS', 'Sekolah/Kampus', 'Bidang', 'Mentor'],
            array_values(NilaiAkhir::ASPEK),
            ['Nilai Akhir', 'Predikat', 'Dinilai Oleh', 'Tanggal Dinilai']
        );

        $data = $baris->map(function ($r) {
            $isi = [$r->name, $r->nim, $r->kampus, $r->nama_bidang, $r->nama_mentor];

            foreach (array_keys(NilaiAkhir::ASPEK) as $kolom) {
                $isi[] = $r->nilai_id && is_numeric($r->{$kolom}) ? (float) $r->{$kolom} : '';
            }

            $isi[] = $r->nilai_id ? NilaiAkhir::format($r->nilai_akhir) : 'Belum dinilai';
            $isi[] = $r->predikat;
            $isi[] = $r->nama_penilai;
            $isi[] = $r->dinilai_at ? \Illuminate\Support\Carbon::parse($r->dinilai_at)->format('d/m/Y') : '';

            return $isi;
        })->all();

        $rata = array_merge(['l', 'l', 'l', 'l', 'l'], array_fill(0, count(NilaiAkhir::ASPEK), 'c'), ['c', 'c', 'l', 'c']);

        return Ekspor::unduh($request, $berkas, $judul, $kepala, $data, [
            'info' => ['Pencarian' => trim((string) $request->query('cari', ''))],
            'rata' => $rata,
        ]);
    }
}
