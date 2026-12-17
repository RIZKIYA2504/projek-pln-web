<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembimbingMagang extends Model
{
    protected $table = 'pembimbing_magangs';

    protected $fillable = [
        'name',
        'email',
        'bidang_id',
        'user_id',
    ];

    /**
     * Relasi ke tabel bidang.
     */
    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    /**
     * Relasi ke akun login pembimbing.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Cari baris pembimbing milik akun mentor.
     * Utama: user_id (tidak berubah walau email diganti). Cadangan: email, hanya untuk
     * baris lama yang user_id-nya masih kosong.
     */
    public static function cari(User $akun): ?self
    {
        return static::where('user_id', $akun->id)->first()
            ?? static::where('email', $akun->email)->whereNull('user_id')->first();
    }

    /**
     * Pastikan akun mentor punya baris pembimbing_magangs, dan datanya (user_id, nama, email)
     * selalu sama dengan akunnya. Dibuat otomatis (bidang pertama, atau 'Umum' bila belum ada
     * bidang), sehingga mentor yang dibuat lewat Kelola Akun langsung bisa dipakai.
     */
    public static function untukUser(User $akun): self
    {
        $ada = static::cari($akun);

        if ($ada) {
            $sinkron = [];

            if ($ada->user_id === null) {
                $sinkron['user_id'] = $akun->id;
            }
            if ($ada->email !== $akun->email) {
                $sinkron['email'] = $akun->email;
            }
            if ($ada->name !== $akun->name) {
                $sinkron['name'] = $akun->name;
            }
            if ($sinkron) {
                $ada->update($sinkron);
            }

            return $ada;
        }

        $bidangId = Bidang::query()->orderBy('id')->value('id')
            ?? Bidang::create(['nama_bidang' => 'Umum'])->id;

        return static::create([
            'name'      => $akun->name,
            'email'     => $akun->email,
            'bidang_id' => $bidangId,
            'user_id'   => $akun->id,
        ]);
    }
}
