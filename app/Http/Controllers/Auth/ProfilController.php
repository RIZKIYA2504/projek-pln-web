<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Requests\GantiPasswordRequest;
use App\Http\Requests\UpdateBiodataRequest;
use App\Support\Berkas;
use App\Models\Pendaftaran;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfilController extends Controller
{
    /**
     * Halaman BIODATA: foto profil, nama, email, kontak, dan info penempatan.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        $profilMagang = null;
        $pembimbing = null;

        /*
        |--------------------------------------------------------------------------
        | ROLE USER / ANAK MAGANG
        |--------------------------------------------------------------------------
        */
        if (
            $user->role === 'magang' &&
            Schema::hasTable('profil_magang') &&
            Schema::hasColumn('profil_magang', 'user_id')
        ) {
            $query = DB::table('profil_magang as p')
                ->where('p.user_id', $user->id)
                ->select('p.*');

            // Ambil nama bidang jika tersedia.
            if (
                Schema::hasTable('bidang') &&
                Schema::hasColumn('profil_magang', 'bidang_id') &&
                Schema::hasColumn('bidang', 'id') &&
                Schema::hasColumn('bidang', 'nama_bidang')
            ) {
                $query->leftJoin(
                    'bidang as b',
                    'b.id',
                    '=',
                    'p.bidang_id'
                )->addSelect('b.nama_bidang');
            }

            // Ambil nama mentor pembimbing jika tersedia.
            if (
                Schema::hasTable('pembimbing_magangs') &&
                Schema::hasColumn('profil_magang', 'mentor_pembimbing_id') &&
                Schema::hasColumn('pembimbing_magangs', 'id') &&
                Schema::hasColumn('pembimbing_magangs', 'name')
            ) {
                $query->leftJoin(
                    'pembimbing_magangs as pm',
                    'pm.id',
                    '=',
                    'p.mentor_pembimbing_id'
                )->addSelect('pm.name as nama_pembimbing');
            }

            $profilMagang = $query->first();
        }

        /*
        |--------------------------------------------------------------------------
        | ROLE ADMIN / ADMIN PEMBIMBING
        |--------------------------------------------------------------------------
        */
        elseif (
            $user->role === 'mentor' &&
            Schema::hasTable('pembimbing_magangs') &&
            Schema::hasColumn('pembimbing_magangs', 'email')
        ) {
            $query = DB::table('pembimbing_magangs as pm')
                ->where(fn ($q) => $q->where('pm.user_id', $user->id)->orWhere('pm.email', $user->email))
                ->select('pm.*');

            // Ambil nama bidang jika relasi tersedia.
            if (
                Schema::hasTable('bidang') &&
                Schema::hasColumn('pembimbing_magangs', 'bidang_id') &&
                Schema::hasColumn('bidang', 'id') &&
                Schema::hasColumn('bidang', 'nama_bidang')
            ) {
                $query->leftJoin(
                    'bidang as b',
                    'b.id',
                    '=',
                    'pm.bidang_id'
                )->addSelect('b.nama_bidang');
            }

            $pembimbing = $query->first();
        }

        $kontak = null;

        if ($user->role === 'magang') {
            $kontak = Pendaftaran::where('user_id', $user->id)->where('status', 'diterima')->first();
        }

        return view('auth.profil', [
            'user' => $user,
            'profilMagang' => $profilMagang,
            'pembimbing' => $pembimbing,
            'kontak' => $kontak,
        ]);
    }

    /** Menampilkan foto profil milik pengguna yang sedang login (file ada di storage tunggal, privat). */
    public function foto(Request $request)
    {
        $path = $request->user()->fotoPath();
        abort_unless($path, 404);

        return Berkas::kirim($path, ['Cache-Control' => 'private, max-age=86400']);
    }

    /**
     * Memperbarui BIODATA: foto profil, nama, email, dan kontak (peserta diterima).
     * Password dikelola di halaman Keamanan Akun. Mengubah email tetap wajib disertai password saat ini.
     */
    public function update(UpdateBiodataRequest $request): RedirectResponse
    {
        $user      = $request->user();
        $kontak    = $request->kontak();
        $validated = $request->validated();

        // Foto profil: unggah baru (menggantikan yang lama) atau hapus (kembali ke foto bawaan / pas foto pendaftaran)
        $fotoLama = $user->foto_profil;
        $fotoBaru = null;

        if ($request->hasFile('foto')) {
            $fotoBaru = Berkas::simpan($request->file('foto'), Berkas::folder($user->id, Berkas::PROFIL));

            if (! $fotoBaru) {
                return back()->withInput()->with('error', 'Foto profil gagal disimpan ke server. Periksa izin tulis folder storage/app/private.');
            }
        }

        try {
            DB::transaction(function () use ($user, $validated, $kontak, $request, $fotoBaru) {
                $user->name  = $validated['name'];
                $user->email = $validated['email'];

                if ($fotoBaru) {
                    $user->foto_profil = $fotoBaru;
                } elseif ($request->boolean('hapus_foto')) {
                    $user->foto_profil = null;
                }

                // Nama/email mentor di pembimbing_magangs ikut otomatis (User::booted)
                $user->save();

                if ($kontak) {
                    $kontak->update([
                        'no_hp'  => $validated['no_hp'],
                        'alamat' => $validated['alamat'],
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Berkas::hapus($fotoBaru);
            report($e);

            return back()->withInput()->with('error', 'Biodata gagal disimpan. Silakan coba lagi.');
        }

        // Foto lama dibuang setelah perubahan tersimpan
        if ($fotoLama && $fotoLama !== $user->foto_profil) {
            Berkas::hapus($fotoLama);
        }

        return Redirect::route('profil.edit')
            ->with('success', 'Biodata berhasil diperbarui.');
    }

    /** Halaman KEAMANAN AKUN: ganti password. */
    public function keamanan(Request $request): View
    {
        return view('auth.keamanan', ['user' => $request->user()]);
    }

    /** Ganti password: wajib password saat ini, password baru minimal 8 karakter dan harus berbeda. */
    public function keamananUpdate(GantiPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Cast 'hashed' di model User yang meng-hash password
        $user->password = $request->input('password');
        $user->save();

        return Redirect::route('profil.keamanan')
            ->with('success', 'Password berhasil diganti.');
    }
}
