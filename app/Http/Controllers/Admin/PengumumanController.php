<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use Illuminate\Http\Request;

/**
 * Pengumuman untuk pendaftar dan anak magang (admin & superadmin, lihat routes/web.php).
 */
class PengumumanController extends Controller
{
    public function index(Request $request)
    {
        // Dua tab: pengumuman untuk pendaftar dan untuk anak magang
        $tab = array_key_exists($request->query('untuk'), Pengumuman::UNTUK) ? $request->query('untuk') : 'pendaftar';

        return view('admin.pengumuman.index', [
            'tab'    => $tab,
            'jumlah' => Pengumuman::selectRaw('untuk, count(*) as n')->groupBy('untuk')->pluck('n', 'untuk'),
            'daftar' => Pengumuman::with('pembuat')->where('untuk', $tab)->latest()->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request)
    {
        $untuk = array_key_exists($request->query('untuk'), Pengumuman::UNTUK) ? $request->query('untuk') : 'pendaftar';

        return view('admin.pengumuman.form', [
            'pengumuman' => new Pengumuman(['jenis' => 'info', 'untuk' => $untuk, 'tampil' => true]),
        ]);
    }

    public function store(Request $request)
    {
        Pengumuman::create($this->validasi($request) + ['dibuat_oleh' => $request->user()->id]);

        return redirect()->route('admin.pengumuman.index', ['untuk' => $request->input('untuk')])
            ->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function edit(Pengumuman $pengumuman)
    {
        return view('admin.pengumuman.form', ['pengumuman' => $pengumuman]);
    }

    public function update(Request $request, Pengumuman $pengumuman)
    {
        $pengumuman->update($this->validasi($request));

        return redirect()->route('admin.pengumuman.index', ['untuk' => $pengumuman->untuk])
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        $untuk = $pengumuman->untuk;
        $pengumuman->delete();

        return redirect()->route('admin.pengumuman.index', ['untuk' => $untuk])->with('success', 'Pengumuman dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'isi'   => 'required|string|max:2000',
            'jenis' => 'required|in:' . implode(',', array_keys(Pengumuman::JENIS)),
            'untuk' => 'required|in:' . implode(',', array_keys(Pengumuman::UNTUK)),
        ], [], [
            'judul' => 'Judul',
            'isi'   => 'Isi pengumuman',
            'jenis' => 'Jenis',
            'untuk' => 'Ditujukan untuk',
        ]);

        // "Kuota habis" dan "Pembukaan periode baru" hanya berarti bagi pendaftar
        if ($data['untuk'] === 'magang') {
            $data['jenis'] = 'info';
        }

        $data['tampil'] = $request->boolean('tampil');

        return $data;
    }
}
