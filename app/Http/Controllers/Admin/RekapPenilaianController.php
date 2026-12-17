<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NilaiAkhir;
use App\Support\DaftarNilaiAkhir;
use Illuminate\Http\Request;

/** Nilai akhir - sisi admin & superadmin: rekap nilai seluruh peserta (+ unduh CSV). */
class RekapPenilaianController extends Controller
{
    use DaftarNilaiAkhir;

    public function index(Request $request)
    {
        return view('admin.rekap-penilaian.index', $this->dataDaftar($request, $this->kueriPeserta()));
    }

    /** Unduh Excel / PDF rekap nilai akhir sesuai pencarian dan filter yang sedang dipakai. */
    public function csv(Request $request)
    {
        return $this->unduhNilai($request, $this->kueriPeserta(), 'rekap-nilai-akhir', 'Rekap Nilai Akhir Peserta Magang');
    }

    /** Cegah "CSV injection": sel yang diawali = + - @ dibaca Excel sebagai rumus. */
    private function amanCsv($nilai)
    {
        return is_string($nilai) && $nilai !== '' && in_array($nilai[0], ['=', '+', '-', '@'], true)
            ? "'" . $nilai
            : $nilai;
    }
}
