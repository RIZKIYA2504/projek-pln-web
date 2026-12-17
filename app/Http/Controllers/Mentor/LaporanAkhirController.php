<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\PembimbingMagang;
use App\Support\DaftarLaporanAkhir;
use Illuminate\Http\Request;

/**
 * Laporan akhir - sisi mentor: hanya peserta bimbingannya.
 * (Superadmin yang membuka halaman ini melihat semua peserta.)
 */
class LaporanAkhirController extends Controller
{
    use DaftarLaporanAkhir;

    public function index(Request $request)
    {
        $user  = $request->user();
        $query = $this->kueriPeserta();

        if ($user->role !== 'mentor') {
            return $this->daftar($request, $query, 'admin');
        }

        // Hanya peserta yang dipasangkan ke mentor ini
        $pembimbing = PembimbingMagang::cari($user);
        $query->where('p.mentor_pembimbing_id', $pembimbing?->id ?? 0);

        return $this->daftar($request, $query, 'mentor');
    }
}
