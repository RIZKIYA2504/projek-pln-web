<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sertifikat;
use App\Models\SertifikatTemplate;
use App\Support\SertifikatLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\AturanUnggah;
use App\Support\Berkas;
use Illuminate\Support\Str;

/**
 * Sertifikat (admin & superadmin): mengunggah desain kop (logo, judul, "Diberikan kepada"), mengatur posisi teks yang
 * dicetak sistem (nama, isi, tanggal dan tanda tangan), pratinjau, dan memantau penerima sertifikat.
 */
class SertifikatController extends Controller
{
    /* =====================================================================
     |  DESAIN
     | ===================================================================== */

    public function desain()
    {
        $template = SertifikatTemplate::aktif();

        return view('admin.sertifikat.desain', [
            'template'     => $template,
            'adaFile'      => $template && Berkas::ada($template->file_path),
            'jumlahTerbit' => Sertifikat::count(),
        ]);
    }

    public function simpan(Request $request)
    {
        $ada = SertifikatTemplate::aktif();

        $data = $request->validate([
            'nama_desain'   => 'required|string|max:100',
            'gambar'        => AturanUnggah::desainSertifikat((bool) $ada),
            'pos_nama'      => 'required|numeric|between:0,95',
            'pos_nama_x'    => 'required|numeric|between:0,100',
            'ukuran_nama'   => 'required|integer|between:12,80',
            'ukuran_teks'   => 'required|integer|between:8,24',
            'pos_isi'       => 'required|numeric|between:0,95',
            'pos_ttd'       => 'required|numeric|between:0,95',
            'huruf_nama'    => ['required', \Illuminate\Validation\Rule::in(array_keys(SertifikatTemplate::HURUF))],
            'warna'         => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'awalan_nomor'  => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/'],
        ], [
            'gambar.required'   => 'Unggah gambar desain sertifikat (JPG atau PNG).',
            'gambar.image'      => 'File harus berupa gambar JPG atau PNG.',
            'gambar.mimes'      => 'Format gambar harus JPG atau PNG.',
            'gambar.max'        => 'Ukuran gambar maksimal 5 MB.',
            'gambar.dimensions' => 'Ukuran gambar harus antara 1000x700 dan 5000x4000 piksel.',
            'warna.regex'       => 'Warna harus berformat #RRGGBB.',
            'awalan_nomor.regex' => 'Awalan nomor hanya boleh huruf, angka, titik, garis bawah, dan strip.',
        ]);

        $isian = collect($data)->only([
            'nama_desain', 'pos_nama', 'pos_nama_x', 'ukuran_nama', 'ukuran_teks', 'pos_isi', 'pos_ttd', 'huruf_nama', 'awalan_nomor',
        ])->all();
        $isian['warna'] = strtolower($data['warna']);

        $pathBaru = null;
        $catatan  = '';

        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            [$lebar, $tinggi] = getimagesize($file->getRealPath());

            $pathBaru = Berkas::simpan($file, Berkas::folderSistem('sertifikat')); // storage tunggal (privat)

            $isian += [
                'file_path'     => $pathBaru,
                'nama_asli'     => mb_substr($file->getClientOriginalName(), 0, 255),
                'lebar_px'      => $lebar,
                'tinggi_px'     => $tinggi,
                'diunggah_oleh' => $request->user()->id,
            ];

            // Halaman sertifikat A4 landscape (rasio 1,41); gambar yang rasionya jauh berbeda akan diregangkan
            $rasio = $lebar / $tinggi;
            if (abs($rasio - 1.414) > 0.08) {
                $catatan = ' Catatan: rasio gambar ' . number_format($rasio, 2, ',', '') . ' berbeda dari A4 landscape (1,41), sehingga gambar akan diregangkan memenuhi halaman.';
            }
        }

        try {
            $ada ? $ada->update($isian) : SertifikatTemplate::create($isian);
        } catch (\Throwable $e) {
            if ($pathBaru) {
                Berkas::hapus($pathBaru);
            }
            report($e);

            return back()->withInput()->with('error', 'Desain gagal disimpan. Silakan coba lagi.');
        }

        // File desain lama dihapus setelah yang baru tersimpan
        if ($pathBaru && $ada && $ada->file_path && $ada->file_path !== $pathBaru) {
            Berkas::hapus($ada->file_path);
        }

        return redirect()->route('admin.sertifikat')->with('success', 'Desain sertifikat berhasil disimpan.' . $catatan);
    }

    /** Gambar desain tersimpan (file privat), untuk pratinjau langsung di halaman desain. */
    public function gambar()
    {
        $template = SertifikatTemplate::aktif();
        abort_unless($template && Berkas::ada($template->file_path), 404);

        return Berkas::kirim($template->file_path, [
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /** Pratinjau PDF dengan data contoh (memakai pengaturan yang tersimpan). */
    public function preview()
    {
        $template = SertifikatTemplate::aktif();
        abort_unless($template, 404, 'Belum ada desain sertifikat.');

        return SertifikatLayanan::pdf(SertifikatLayanan::dataContoh($template), $template)->stream('pratinjau-sertifikat.pdf');
    }

    /* =====================================================================
     |  PENERIMA
     | ===================================================================== */

    public function penerima(Request $request)
    {
        $template  = SertifikatTemplate::aktif();
        $desainAda = $template && Berkas::ada($template->file_path);

        $semua = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->leftJoin('laporan_akhirs as l', 'l.user_id', '=', 'p.user_id')
            ->leftJoin('nilai_akhirs as n', 'n.user_id', '=', 'p.user_id')
            ->leftJoin('sertifikats as s', 's.user_id', '=', 'p.user_id')
            ->where('u.role', 'magang')
            ->select(
                'u.id as user_id', 'u.name', 'u.email', 'p.nim', 'p.kampus',
                'b.nama_bidang', 'l.id as laporan_id', 'n.id as nilai_id', 'n.nilai_akhir', 'n.predikat',
                's.id as sertifikat_id', 's.nomor', 's.diterbitkan_at'
            )
            ->orderBy('u.name')
            ->get()
            ->map(function ($r) use ($desainAda) {
                $kurang = [];
                if (! $r->laporan_id)   { $kurang[] = 'Laporan akhir'; }
                if (! $r->nilai_id)     { $kurang[] = 'Nilai akhir'; }
                if (! $desainAda)       { $kurang[] = 'Desain'; }

                $r->kurang = $kurang;
                $r->status = $r->sertifikat_id ? 'terbit' : ($kurang ? 'belum' : 'siap');

                return $r;
            });

        $status = in_array($request->query('status'), ['terbit', 'siap', 'belum'], true) ? $request->query('status') : '';
        $cari   = trim((string) $request->query('cari', ''));

        $rows = $semua
            ->when($status !== '', fn ($c) => $c->where('status', $status))
            ->when($cari !== '', function ($c) use ($cari) {
                $kata = mb_strtolower($cari);

                return $c->filter(fn ($r) => str_contains(mb_strtolower($r->name . ' ' . $r->nim . ' ' . $r->kampus . ' ' . $r->nomor), $kata));
            })
            ->values();

        return view('admin.sertifikat.penerima', [
            'rows'   => $rows,
            'status' => $status,
            'cari'   => $cari,
            'jumlah' => [
                'semua' => $semua->count(),
                'terbit' => $semua->where('status', 'terbit')->count(),
                'siap'   => $semua->where('status', 'siap')->count(),
                'belum'  => $semua->where('status', 'belum')->count(),
            ],
            'desainAda' => $desainAda,
        ]);
    }

    /** Lihat / unduh (?unduh=1) sertifikat yang sudah terbit milik peserta. */
    public function pdf(Request $request, Sertifikat $sertifikat)
    {
        $template = SertifikatTemplate::aktif();
        abort_unless($template, 404, 'Belum ada desain sertifikat.');

        $pdf  = SertifikatLayanan::pdf(SertifikatLayanan::data($sertifikat), $template);
        $nama = 'Sertifikat-Magang-' . Str::slug($sertifikat->nama) . '.pdf';

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }

    /** Hapus sertifikat yang sudah terbit; peserta dapat menerbitkan ulang (nomor baru, data terbaru). */
    public function hapus(Sertifikat $sertifikat)
    {
        $nomor = $sertifikat->nomor;
        $sertifikat->delete();

        return back()->with('success', 'Sertifikat ' . $nomor . ' dihapus. Peserta dapat menerbitkannya ulang dengan nomor baru dan data terbaru.');
    }
}
