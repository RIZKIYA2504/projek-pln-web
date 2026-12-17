<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\Sertifikat;
use App\Support\SertifikatLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Sertifikat (sisi peserta magang). Syarat: laporan akhir sudah diunggah dan nilai akhir sudah keluar.
 * Sertifikat mencetak nama peserta di atas desain yang disiapkan admin.
 */
class SertifikatController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('magang.sertifikat.index', [
            'syarat'     => SertifikatLayanan::syarat($user),
            'sertifikat' => Sertifikat::where('user_id', $user->id)->first(),
            'namaResmi'  => SertifikatLayanan::namaPeserta($user),
        ]);
    }

    /** Terbitkan sertifikat (hanya bila semua syarat terpenuhi). Nomor dibuat saat ini. */
    public function terbitkan(Request $request)
    {
        $user   = $request->user();
        $syarat = SertifikatLayanan::syarat($user);

        if (! $syarat['lengkap']) {
            return redirect()->route('magang.sertifikat')
                ->with('error', 'Sertifikat belum bisa diterbitkan. Lengkapi dulu semua syarat di bawah.');
        }

        $sudahAda = Sertifikat::where('user_id', $user->id)->exists();
        $sertifikat = SertifikatLayanan::terbitkan($user);

        return redirect()->route('magang.sertifikat')->with(
            'success',
            $sudahAda ? 'Sertifikat kamu sudah diterbitkan sebelumnya.' : 'Sertifikat berhasil diterbitkan dengan nomor ' . $sertifikat->nomor . '.'
        );
    }

    /** Lihat (di browser) atau unduh (?unduh=1) PDF sertifikat. */
    public function pdf(Request $request)
    {
        $user = $request->user();

        $sertifikat = Sertifikat::where('user_id', $user->id)->first();
        if (! $sertifikat) {
            return redirect()->route('magang.sertifikat')->with('error', 'Sertifikat belum diterbitkan.');
        }

        $syarat = SertifikatLayanan::syarat($user);
        if (! $syarat['desain_siap']) {
            return redirect()->route('magang.sertifikat')->with('error', 'Desain sertifikat belum tersedia. Hubungi admin.');
        }

        $pdf  = SertifikatLayanan::pdf(SertifikatLayanan::data($sertifikat), $syarat['template']);
        $nama = 'Sertifikat-Magang-' . Str::slug($sertifikat->nama) . '.pdf';

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }
}
