<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\PembimbingMagang;
use App\Models\ProfilMagang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Data bidang + mentor tiap bidang (admin & superadmin, lihat routes/web.php).
 * Tambah/ubah bidang dan tambah mentor dilakukan lewat modal di halaman index.
 *
 * Mentor milik sebuah bidang lewat pembimbing_magangs.bidang_id; baris itu terhubung ke
 * akun login mentor lewat email dan user_id.
 */
class BidangController extends Controller
{
    public function index()
    {
        $adaMentor = Schema::hasTable('pembimbing_magangs');
        $adaProfil = Schema::hasTable('profil_magang');

        $query = Bidang::query()->orderBy('nama_bidang');
        if ($adaMentor) {
            $query->with('pembimbing');
        }
        if ($adaProfil) {
            $query->withCount('pesertaMagang');
        }
        $daftar = $query->get();

        // jumlah peserta yang dibimbing tiap mentor (kunci: id pembimbing_magangs)
        $pesertaPerMentor = ($adaMentor && $adaProfil)
            ? ProfilMagang::whereNotNull('mentor_pembimbing_id')
                ->selectRaw('mentor_pembimbing_id, count(*) as total')
                ->groupBy('mentor_pembimbing_id')
                ->pluck('total', 'mentor_pembimbing_id')
            : collect();

        // data untuk modal "Mentor bidang" (dipakai JavaScript)
        $mentorData = [];
        foreach ($daftar as $b) {
            $mentorData[$b->id] = $adaMentor
                ? $b->pembimbing->map(fn ($m) => [
                    'nama'   => $m->name,
                    'email'  => $m->email,
                    'peserta' => (int) ($pesertaPerMentor[$m->id] ?? 0),
                ])->values()->all()
                : [];
        }

        // semua akun mentor, lengkap dengan bidangnya saat ini
        $bidangMentor = $adaMentor ? PembimbingMagang::with('bidang')->get() : collect();
        $akunMentor = User::where('role', 'mentor')->orderBy('name')->get()->map(fn ($u) => [
            'id'    => $u->id,
            'label' => $u->name.' ('.$u->email.')'
                .(($asal = ($bidangMentor->firstWhere('user_id', $u->id) ?? $bidangMentor->firstWhere('email', $u->email))?->bidang?->nama_bidang) ? ' — kini di bidang: '.$asal : ''),
        ]);

        return view('admin.bidang.index', [
            'daftar'           => $daftar,
            'adaMentor'        => $adaMentor,
            'mentorData'       => $mentorData,
            'pesertaPerMentor' => $pesertaPerMentor,
            'akunMentor'       => $akunMentor,
        ]);
    }

    public function store(Request $request)
    {
        Bidang::create($this->validasi($request));

        return redirect()->route('admin.bidang.index')->with('success', 'Bidang berhasil ditambahkan.');
    }

    public function update(Request $request, Bidang $bidang)
    {
        $bidang->update($this->validasi($request, $bidang));

        return redirect()->route('admin.bidang.index')->with('success', 'Bidang berhasil diperbarui.');
    }

    /**
     * Masukkan akun mentor ke bidang ini. Baris pembimbing_magangs dibuat bila belum ada, dan
     * dihubungkan ke akun mentor (email + user_id). Mentor yang sudah ada di bidang lain dipindahkan.
     */
    public function tambahMentor(Request $request, Bidang $bidang)
    {
        if (! Schema::hasTable('pembimbing_magangs')) {
            return back()->with('error', 'Tabel pembimbing_magangs belum ada. Jalankan migrasi/SQL dulu.');
        }

        $request->validate([
            'mentor_id' => ['required', Rule::exists('users', 'id')->where('role', 'mentor')],
        ], [
            'mentor_id.required' => 'Pilih akun mentor yang mau ditambahkan.',
            'mentor_id.exists'   => 'Akun mentor tidak ditemukan.',
        ]);

        $akun = User::findOrFail($request->mentor_id);
        $pb   = PembimbingMagang::cari($akun);
        $asal = $pb?->bidang?->nama_bidang;

        if ($pb && (int) $pb->bidang_id === (int) $bidang->id) {
            return redirect()->route('admin.bidang.index')
                ->with('error', $akun->name.' sudah menjadi mentor di bidang '.$bidang->nama_bidang.'.')
                ->with('buka_mentor', $bidang->id);
        }

        if ($pb) {
            $pb->update(['name' => $akun->name, 'email' => $akun->email, 'bidang_id' => $bidang->id, 'user_id' => $akun->id]);
        } else {
            PembimbingMagang::create([
                'name' => $akun->name, 'email' => $akun->email,
                'bidang_id' => $bidang->id, 'user_id' => $akun->id,
            ]);
        }

        $pesan = $akun->name.' ditambahkan sebagai mentor bidang '.$bidang->nama_bidang.'.';
        if ($asal) {
            $pesan .= " (dipindahkan dari bidang {$asal})";
        }

        return redirect()->route('admin.bidang.index')->with('success', $pesan)->with('buka_mentor', $bidang->id);
    }

    private function validasi(Request $request, ?Bidang $bidang = null): array
    {
        return $request->validate([
            'nama_bidang' => [
                'required', 'string', 'max:100',
                Rule::unique('bidang', 'nama_bidang')->ignore($bidang?->id),
            ],
            'keterangan'  => 'nullable|string|max:500',
            'nama_senior_manajer' => 'nullable|string|max:100',
        ], [
            'nama_bidang.unique' => 'Nama bidang sudah ada.',
        ], [
            'nama_bidang' => 'Nama bidang',
            'keterangan'  => 'Keterangan',
            'nama_senior_manajer' => 'Nama Senior Manajer',
        ]);
    }
}
