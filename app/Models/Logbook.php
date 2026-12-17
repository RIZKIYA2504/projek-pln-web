<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Logbook extends Model
{
    protected $table = 'logbooks';

    protected $fillable = [
        'user_id',
        'tanggal',
        'nama_aktivitas',
        'nama_pic',
        'jam_mulai',
        'jam_selesai',
        'foto',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    /**
     * Relasi logbook dengan peserta magang.
     */
    public function peserta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
}
