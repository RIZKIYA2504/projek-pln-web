<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\NilaiAkhir;
use Illuminate\Http\Request;

/** Nilai akhir - sisi peserta magang: hanya melihat nilai dari mentornya. */
class NilaiAkhirController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('magang.nilai-akhir.index', [
            'nilai' => NilaiAkhir::with('penilai')->where('user_id', $user->id)->first(),
        ]);
    }
}
