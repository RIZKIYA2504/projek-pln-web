<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\PembimbingMagang;
use App\Models\Pendaftaran;
use App\Models\ProfilMagang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Penempatan & Mentor (admin & superadmin, lihat routes/web.php).
 * Peserta yang sudah diterima ditempatkan di sebuah bidang dan diberi mentor.
 * Hasilnya tersimpan di profil_magang (bidang_id + mentor_pembimbing_id).
 */
class PenempatanController extends Controller
{
    public function index(Request $request)
    {
        $siap = $this->tabelSiap();
        $tampil = $request->query('tampil', 'semua');   // semua | belum | sudah
        $cari   = trim((string) $request->query('cari', ''));

        $daftar = Pendaftaran::query()->whereRaw('1 = 0')->paginate(15);
        $jumlah = ['semua' => 0, 'belum' => 0, 'sudah' => 0];

        if ($siap) {
            // "Sudah ditempatkan" = bidang DAN mentor sudah terisi
            $lengkap = fn ($q) => $q->whereNotNull('bidang_id')->whereNotNull('mentor_pembimbing_id');

            $dasar = Pendaftaran::where('status', 'diterima');

            $jumlah = [
                'semua' => (clone $dasar)->count(),
                'sudah' => (clone $dasar)->whereHas('user.profilMagang', $lengkap)->count(),
            ];
            $jumlah['belum'] = $jumlah['semua'] - $jumlah['sudah'];

            $query = (clone $dasar)->with(['user.profilMagang.bidang', 'user.profilMagang.mentor']);

            if ($tampil === 'sudah') {
                $query->whereHas('user.profilMagang', $lengkap);
            } elseif ($tampil === 'belum') {
                $query->whereDoesntHave('user.profilMagang', $lengkap);
            }

            if ($cari !== '') {
                $query->where(fn ($q) => $q
                    ->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('nim', 'like', "%{$cari}%")
                    ->orWhere('institusi', 'like', "%{$cari}%"));
            }

            $daftar = $query->orderBy('nama_lengkap')->paginate(15)->withQueryString();
        }

        $mentors = User::where('role', 'mentor')->orderBy('name')->get();

        // Mentor per bidang (untuk dropdown yang menyesuaikan bidang). Nilai option = id akun mentor.
        $mentorPerBidang = [];
        if (Schema::hasTable('pembimbing_magangs')) {
            $beban = Schema::hasTable('profil_magang')
                ? ProfilMagang::whereNotNull('mentor_pembimbing_id')
                    ->selectRaw('mentor_pembimbing_id, count(*) as total')
                    ->groupBy('mentor_pembimbing_id')
                    ->pluck('total', 'mentor_pembimbing_id')
                : collect();

            foreach (PembimbingMagang::all() as $pb) {
                $akun = $mentors->firstWhere('id', $pb->user_id) ?? $mentors->firstWhere('email', $pb->email);
                if (! $akun || ! $pb->bidang_id) {
                    continue;
                }
                $mentorPerBidang[$pb->bidang_id][] = [
                    'id'    => $akun->id,
                    'nama'  => $akun->name,
                    'email' => $akun->email,
                    'beban' => (int) ($beban[$pb->id] ?? 0),
                ];
            }
        }

        return view('admin.penempatan.index', [
            'siap'    => $siap,
            'daftar'  => $daftar,
            'jumlah'  => $jumlah,
            'tampil'  => $tampil,
            'cari'    => $cari,
            'bidangs' => Bidang::orderBy('nama_bidang')->get(),
            'mentors' => $mentors,
            'mentorPerBidang' => $mentorPerBidang,
        ]);
    }

    public function update(Request $request, Pendaftaran $pendaftaran)
    {
        abort_unless($pendaftaran->status === 'diterima', 422, 'Pendaftar belum diterima.');

        if (! $this->tabelSiap()) {
            return back()->with('error', 'Tabel profil_magang atau pembimbing_magangs belum ada. Jalankan migrasi/SQL dulu.');
        }

        $data = $request->validate([
            'bidang_id' => ['required', Rule::exists('bidang', 'id')],
            'mentor_id' => ['required', Rule::exists('users', 'id')->where('role', 'mentor')],
        ], [
            'bidang_id.required' => 'Pilih bidang penempatan.',
            'mentor_id.required' => 'Pilih mentor pembimbing.',
        ], [
            'bidang_id' => 'Bidang',
            'mentor_id' => 'Mentor',
        ]);

        $mentor     = User::findOrFail($data['mentor_id']);
        $pembimbing = PembimbingMagang::cari($mentor);

        // Mentor hanya boleh dipilih dari bidang yang sama dengan bidang penempatan
        if (! $pembimbing || (int) $pembimbing->bidang_id !== (int) $data['bidang_id']) {
            return back()->withInput()->withErrors([
                'mentor_id' => $mentor->name.' belum terdaftar sebagai mentor di bidang itu. Tambahkan dulu di menu Bidang.',
            ]);
        }

        DB::transaction(function () use ($pendaftaran, $data, $pembimbing) {
            $profil = ProfilMagang::firstOrCreate(
                ['user_id' => $pendaftaran->user_id],
                [
                    'nim'         => $pendaftaran->nim,
                    'kampus'      => $pendaftaran->institusi,
                    'jurusan'     => $pendaftaran->jurusan,
                    'tgl_mulai'   => $pendaftaran->tanggal_mulai,
                    'tgl_selesai' => $pendaftaran->tanggal_selesai,
                ]
            );

            $profil->update([
                'bidang_id'            => $data['bidang_id'],
                'mentor_pembimbing_id' => $pembimbing->id,
            ]);

            ProfilMagang::naikkanKeMagang($pendaftaran->user_id);
        });

        return back()->with('success', $pendaftaran->nama_lengkap.' berhasil ditempatkan.');
    }

    private function tabelSiap(): bool
    {
        return Schema::hasTable('profil_magang')
            && Schema::hasTable('pembimbing_magangs')
            && Schema::hasTable('bidang');
    }
}
