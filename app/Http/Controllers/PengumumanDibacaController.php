<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\Request;

/** Tombol "Mengerti" pada pengumuman: dicatat per pengguna, jadi tidak mempengaruhi pengguna lain. */
class PengumumanDibacaController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'max:50'],
            'ids.*' => ['integer'],
        ]);

        $jumlah = Pengumuman::tandaiDibaca($request->user(), $data['ids']);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'jumlah' => $jumlah])
            : back();
    }
}
