<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AkunLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Kelola Akun (superadmin): daftar, tambah, dan ubah akun dalam satu halaman.
 * Penghapusan akun sengaja tidak ada di sini; dilakukan lewat menu Kelola Data (Akun Pengguna).
 */
class UsersController extends Controller
{
    public function index(Request $request)
    {
        $cari   = trim((string) $request->query('q', ''));
        $role   = $request->query('role');
        $status = $request->query('status');
        $hari   = now('Asia/Jakarta')->toDateString();

        // Akun berrole 'peserta' (pendaftar yang belum diterima) tidak dikelola di sini
        $query = User::query()->where('users.role', '!=', 'peserta');

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';
            $query->where(fn ($w) => $w->where('users.name', 'like', $like)->orWhere('users.email', 'like', $like));
        }
        if (in_array($role, ['superadmin', 'admin', 'k3', 'mentor', 'magang'], true)) {
            $query->where('users.role', $role);
        }
        if (in_array($status, ['verify', 'active', 'banned', 'nonaktif'], true)) {
            $query->where('users.status', $status);
        }

        $rolePetugas = ['superadmin', 'admin', 'k3', 'mentor'];

        // Akun peserta magang dibagi tiga menurut masa magangnya (tanggal selesai di profil magang):
        //  - magang   : belum selesai
        //  - selesai  : magang sudah selesai, akun masih aktif sampai dinonaktifkan otomatis 30 hari kemudian
        //  - nonaktif : akun sudah dinonaktifkan
        $magang = fn () => (clone $query)
            ->where('users.role', 'magang')
            ->leftJoin('profil_magang as pm', 'pm.user_id', '=', 'users.id')
            ->select('users.*', 'pm.tgl_selesai as tgl_selesai');

        $tampilMagang  = ! in_array($role, $rolePetugas, true);
        $tampilPetugas = $role !== 'magang';

        $petugasData = $tampilPetugas
            ? (clone $query)->whereIn('users.role', $rolePetugas)->orderByDesc('users.id')->paginate(15, ['*'], 'page_petugas')->withQueryString()
            : null;

        // Mentor yang masih membimbing peserta: rolenya dikunci, alasannya ditampilkan di form ubah
        $halangan = [];
        foreach ($petugasData?->items() ?? [] as $u) {
            if ($u->role === 'mentor' && ($pesan = AkunLayanan::halanganMentor($u))) {
                $halangan[$u->id] = $pesan;
            }
        }

        return view('admin.akun.index', [
            'halangan' => $halangan,
            'aktif' => $tampilMagang
                ? $magang()->where('users.status', '!=', 'nonaktif')
                    ->where(fn ($w) => $w->whereNull('pm.tgl_selesai')->orWhereDate('pm.tgl_selesai', '>=', $hari))
                    ->orderByDesc('users.id')->paginate(15, ['*'], 'page_magang')->withQueryString()
                : null,
            'selesai' => $tampilMagang
                ? $magang()->where('users.status', '!=', 'nonaktif')
                    ->whereNotNull('pm.tgl_selesai')->whereDate('pm.tgl_selesai', '<', $hari)
                    ->orderBy('pm.tgl_selesai')->orderByDesc('users.id')->paginate(15, ['*'], 'page_selesai')->withQueryString()
                : null,
            'alumni' => $tampilMagang
                ? $magang()->where('users.status', 'nonaktif')
                    ->orderByDesc('pm.tgl_selesai')->orderByDesc('users.id')->paginate(15, ['*'], 'page_alumni')->withQueryString()
                : null,
            'petugas' => $petugasData,
            'cari'   => $cari,
            'role'   => $role,
            'status' => $status,
            'jumlah' => User::where('role', '!=', 'peserta')->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:50|unique:users,email',
            'password' => 'required|min:8|max:50|confirmed',
            'role' => 'required|in:admin,k3,mentor,magang',
        ], [
            'email.unique' => 'Email sudah terpakai',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // di-hash oleh cast pada model User
            'role' => $request->role,
            'status' => 'active',
        ]);

        return redirect()->route('user.index')->with('success', 'Akun berhasil dibuat');
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        abort_if($user->role === 'peserta', 404); // pendaftar tidak dikelola lewat menu ini
        $isSuperadmin = $user->role === 'superadmin';

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        // Akun superadmin hanya boleh diubah nama/emailnya; role & status dikunci
        $request->validate([
            'email' => ['required', 'email', 'max:50', Rule::unique('users', 'email')->ignore($user->id)],
            'name' => 'required|string|max:255',
            'role' => $isSuperadmin ? 'nullable' : 'required|in:admin,k3,mentor,magang',
            'status' => $isSuperadmin ? 'nullable' : 'required|in:verify,active,banned,nonaktif',
            'password' => 'nullable|min:8|max:50|confirmed',
        ], [
            'email.unique' => 'Email sudah terpakai',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $role = $isSuperadmin ? 'superadmin' : $request->role;
        $status = $isSuperadmin ? 'active' : $request->status;

        // Mentor yang masih membimbing peserta tidak boleh diubah rolenya
        if ($user->role === 'mentor' && $role !== 'mentor' && ($halangan = AkunLayanan::halanganMentor($user))) {
            return back()->withInput()->withErrors(['role' => $halangan]);
        }

        DB::transaction(function () use ($user, $request, $role, $status) {
            $data = ['name' => $request->name, 'email' => $request->email, 'role' => $role, 'status' => $status];

            // Password hanya diganti bila diisi
            if ($request->filled('password')) {
                $data['password'] = $request->password;
            }

            $user->update($data);

            AkunLayanan::sinkronMentor($user->fresh());
        });

        return redirect()->route('user.index')->with('success', 'Akun berhasil diperbarui');
    }
}
