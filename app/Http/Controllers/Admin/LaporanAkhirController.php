<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DaftarLaporanAkhir;
use Illuminate\Http\Request;

/** Laporan akhir - sisi admin & superadmin: seluruh peserta. */
class LaporanAkhirController extends Controller
{
    use DaftarLaporanAkhir;

    public function index(Request $request)
    {
        return $this->daftar($request, $this->kueriPeserta(), 'admin');
    }
}
