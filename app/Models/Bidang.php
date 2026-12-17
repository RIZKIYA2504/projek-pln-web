<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bidang extends Model
{
    use HasFactory;

    protected $table = 'bidang';

    protected $fillable = [
        'nama_bidang',
        'keterangan',
        'nama_senior_manajer',
    ];

    /** Peserta magang yang ditempatkan di bidang ini (lewat profil_magang) */
    public function pesertaMagang(): HasMany
    {
        return $this->hasMany(ProfilMagang::class, 'bidang_id');
    }

    public function pembimbing(): HasMany
    {
        return $this->hasMany(PembimbingMagang::class, 'bidang_id');
    }
}
