<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use App\Support\Berkas;
// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, CanResetPassword;

    protected $fillable = [
        'name',
        'email',
        'role',
        'status',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        // Titik tunggal sinkronisasi: data mentor di pembimbing_magangs selalu mengikuti akunnya,
        // dari mana pun nama/email diubah (Kelola Akun, Profil, dst.).
        static::saved(function (User $user) {
            if ($user->role === 'mentor' && ($user->wasChanged('name') || $user->wasChanged('email'))) {
                DB::table('pembimbing_magangs')->where('user_id', $user->id)->update([
                    'name'       => $user->name,
                    'email'      => $user->email,
                    'updated_at' => now(),
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Data pendaftaran magang (satu akun = satu pendaftaran) */
    /**
     * Lokasi berkas foto profil di storage tunggal (private), atau null bila belum ada.
     * Urutan: foto yang diunggah sendiri di Biodata (semua role); bila belum ada, peserta magang memakai
     * pas foto dari berkas pendaftarannya. Selain itu memakai gambar bawaan.
     */
    public function fotoPath(): ?string
    {
        if ($this->foto_profil && Berkas::ada($this->foto_profil)) {
            return $this->foto_profil;
        }

        $path = in_array($this->role, ['peserta', 'magang'], true)
            ? optional($this->pendaftaran)->berkas_foto
            : null;

        return $path && Berkas::ada($path) ? $path : null;
    }

    /** URL foto profil untuk akun ini (pengguna yang sedang login), atau gambar bawaan bila belum ada foto. */
    public function fotoUrl(): string
    {
        $path = $this->fotoPath();

        return $path
            ? route('profil.foto', ['v' => substr(md5($path), 0, 8)])
            : asset('dist/img/user2-160x160.jpg');
    }

    public function pendaftaran()
    {
        return $this->hasOne(Pendaftaran::class);
    }

    /** Profil peserta yang sudah diterima (dibuat otomatis saat pendaftaran diterima) */
    public function profilMagang()
    {
        return $this->hasOne(ProfilMagang::class);
    }

    /**
     * Sumber kebenaran tunggal: PROFIL MAGANG. Profil dibuat otomatis di dalam transaksi saat admin
     * menekan "Terima", dan semua modul (absensi, logbook, nilai, sertifikat, kartu) bergantung padanya.
     *
     * Bila pendaftaran sudah 'diterima' tetapi profilnya belum ada (data lama / diubah lewat SQL),
     * profil dibuat saat itu juga supaya kedua sisi tidak pernah berbeda.
     */
    public function sudahDiterima(): bool
    {
        // 'peserta' = baru mendaftar; 'magang' = sudah diterima. Role lain tidak ikut proses pendaftaran.
        if (! in_array($this->role, ['peserta', 'magang'], true)) {
            return false;
        }

        if ($this->profilMagang) {
            $this->jadikanMagang();

            return true;
        }

        $pendaftaran = $this->pendaftaran;

        if ($pendaftaran && $pendaftaran->status === 'diterima') {
            ProfilMagang::dariPendaftaran($pendaftaran, false);
            $this->unsetRelation('profilMagang');
            $this->refresh();

            return true;
        }

        return false;
    }

    /** Akun berrole 'peserta' yang ternyata sudah punya profil magang (data lama) dinaikkan menjadi 'magang'. */
    private function jadikanMagang(): void
    {
        if ($this->role === 'peserta') {
            $this->update(['role' => 'magang']);
        }
    }
}
