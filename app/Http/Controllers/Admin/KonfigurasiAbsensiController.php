<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KonfigurasiAbsensi;
use Illuminate\Http\Request;

/**
 * Pengaturan absensi (admin & superadmin, lihat routes/web.php):
 * jam masuk, jam keluar, jam keluar hari Jumat, serta lokasi GPS kantor dan radiusnya.
 * Perubahan langsung dipakai halaman absensi peserta (KonfigurasiAbsensi::ambil() tanpa cache)
 * dan otomatis tercatat di Log Aktivitas lewat ActivityLog::MODEL.
 */
class KonfigurasiAbsensiController extends Controller
{
    public function edit()
    {
        return view('admin.konfigurasi-absen.index', [
            'konf' => KonfigurasiAbsensi::ambil(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama_lokasi'      => 'required|string|max:255',
            'latitude'         => 'required|numeric|between:-90,90',
            'longitude'        => 'required|numeric|between:-180,180',
            'radius_meter'     => 'required|integer|min:20|max:5000',
            'jam_masuk'        => 'required|date_format:H:i',
            'jam_keluar'       => 'required|date_format:H:i|after:jam_masuk',
            'jam_keluar_jumat' => 'required|date_format:H:i|after:jam_masuk',
        ], [
            'latitude.between'            => 'Latitude harus di antara -90 dan 90.',
            'longitude.between'           => 'Longitude harus di antara -180 dan 180.',
            'radius_meter.min'            => 'Radius minimal 20 meter, karena akurasi GPS ponsel biasanya belasan meter.',
            'radius_meter.max'            => 'Radius maksimal 5000 meter.',
            'jam_keluar.after'            => 'Jam keluar harus setelah jam masuk.',
            'jam_keluar_jumat.after'      => 'Jam keluar hari Jumat harus setelah jam masuk.',
            'jam_masuk.date_format'       => 'Format jam masuk tidak valid.',
            'jam_keluar.date_format'      => 'Format jam keluar tidak valid.',
            'jam_keluar_jumat.date_format' => 'Format jam keluar Jumat tidak valid.',
        ], [
            'nama_lokasi'      => 'Nama lokasi',
            'latitude'         => 'Latitude',
            'longitude'        => 'Longitude',
            'radius_meter'     => 'Radius',
            'jam_masuk'        => 'Jam masuk',
            'jam_keluar'       => 'Jam keluar',
            'jam_keluar_jumat' => 'Jam keluar Jumat',
        ]);

        // Samakan format dengan isi database (H:i:s dan 9 angka desimal) supaya
        // nilai yang tidak berubah tidak dianggap berubah di Log Aktivitas.
        $konf = KonfigurasiAbsensi::ambil();
        $konf->update([
            'nama_lokasi'      => trim($data['nama_lokasi']),
            'latitude'         => number_format((float) $data['latitude'], 9, '.', ''),
            'longitude'        => number_format((float) $data['longitude'], 9, '.', ''),
            'radius_meter'     => (int) $data['radius_meter'],
            'jam_masuk'        => $data['jam_masuk'] . ':00',
            'jam_keluar'       => $data['jam_keluar'] . ':00',
            'jam_keluar_jumat' => $data['jam_keluar_jumat'] . ':00',
        ]);

        return redirect()->route('admin.konfigurasi-absen')
            ->with('success', 'Pengaturan absensi disimpan dan langsung berlaku untuk semua peserta.');
    }
}
