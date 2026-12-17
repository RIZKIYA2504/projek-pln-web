<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request){
        $request->validate([
            'email' => 'required|email|max:50',
            'password' => 'required|max:50',
        ]);

        // Hanya akun berstatus 'active' yang boleh masuk (verify / banned ditolak)
        $kredensial = $request->only('email', 'password') + ['status' => 'active'];

        if (Auth::attempt($kredensial, $request->boolean('remember'))) {
            $request->session()->regenerate();
            ActivityLog::catat('login', 'Login berhasil', 'Autentikasi');

            return redirect('/dashboard');
        }

        // Bedakan "akun tidak aktif" dari "email/password salah"
        $akun = User::where('email', $request->email)->first();

        if ($akun && $akun->status !== 'active' && Hash::check($request->password, $akun->password)) {
            ActivityLog::catat('login_gagal', 'Login ditolak (akun tidak aktif): '.$request->email, 'Autentikasi');

            if ($akun->status === 'nonaktif' && $akun->role === 'magang') {
                return back()->with('failed', 'Akun ini sudah nonaktif karena masa magang telah selesai. '
                    .'Untuk magang lagi, silakan daftar kembali dengan email yang sama.');
            }

            return back()->with('failed', 'Akun kamu tidak aktif. Hubungi admin.');
        }

        ActivityLog::catat('login_gagal', 'Login gagal (email/password salah): '.$request->email, 'Autentikasi');

        return back()->with('failed', 'Email atau password salah');
    }

    public function register(Request $request){
        $request->validate([
            'name' => 'required|max:50',
            // Email milik akun peserta magang yang sudah nonaktif boleh dipakai untuk daftar ulang
            'email' => ['required', 'email', 'max:50', Rule::unique('users', 'email')->where(
                fn ($q) => $q->where(fn ($w) => $w->where('role', '!=', 'magang')->orWhere('status', '!=', 'nonaktif'))
            )],
            'password' => 'required|max:50|min:8',
            'confirm-password' => 'required|max:50|min:8|same:password',
        ]);

        // Pendaftaran mandiri membuat akun berrole 'peserta'. Role berubah menjadi 'magang'
        // setelah pendaftarannya diverifikasi admin (diterima).
        // Bila email ini milik akun magang lama yang sudah nonaktif, akun lama diarsipkan (emailnya diberi
        // awalan "arsip-") supaya seluruh datanya tetap utuh, lalu dibuat akun baru untuk magang yang baru.
        $user = DB::transaction(function () use ($request) {
            $lama = User::where('email', $request->email)
                ->where('role', 'magang')
                ->where('status', 'nonaktif')
                ->lockForUpdate()
                ->first();

            if ($lama) {
                $lama->update(['email' => 'arsip-'.$lama->id.'-'.$lama->email]);
            }

            $baru = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => 'peserta',
                'status' => 'active',
            ]);

            if ($lama) {
                ActivityLog::catat(
                    'daftar_ulang',
                    'Daftar magang ulang: akun lama (#'.$lama->id.') diarsipkan, akun baru #'.$baru->id.' dibuat',
                    'Autentikasi',
                    $baru,
                    null,
                    null,
                    $baru
                );
            }

            return $baru;
        });

        // Langsung login lalu masuk ke dashboard
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/pendaftaran');
    }

    /** Dipanggil lewat POST /logout (form + @csrf di navbar). */
    public function logout(Request $request){
        ActivityLog::catat('logout', 'Logout', 'Autentikasi');
        Auth::logout();

        // Matikan sesi lama dan buat token CSRF baru
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}