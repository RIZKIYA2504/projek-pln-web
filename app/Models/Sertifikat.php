<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sertifikat extends Model
{
    protected $table = 'sertifikats';

    protected $fillable = [
        'user_id',
        'nomor',
        'nama',
        'bidang',
        'tgl_mulai',
        'tgl_selesai',
        'tahun',
        'urut',
        'diterbitkan_at',
    ];

    protected function casts(): array
    {
        return [
            'tgl_mulai'      => 'date',
            'tgl_selesai'    => 'date',
            'diterbitkan_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
