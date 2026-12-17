<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KartuAksesPengajuan extends Model
{
    protected $table = 'kartu_akses_pengajuans';

    public const JENIS = [
        'baru'      => 'Kartu Baru',
        'pengganti' => 'Penggantian (hilang/rusak)',
    ];

    protected $fillable = [
        'user_id',
        'jenis',
        'alasan',
        'status',
        'catatan_k3',
        'diverifikasi_oleh',
        'diverifikasi_at',
    ];

    protected function casts(): array
    {
        return [
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /** Kartu yang diterbitkan dari pengajuan ini (ada bila disetujui). */
    public function kartu(): HasOne
    {
        return $this->hasOne(KartuAkses::class, 'pengajuan_id');
    }

    public static function labelStatus(?string $status): string
    {
        return match ($status) {
            'diajukan'  => 'Menunggu verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak'   => 'Ditolak',
            default     => '-',
        };
    }

    public static function warnaStatus(?string $status): string
    {
        return match ($status) {
            'diajukan'  => 'warning',
            'disetujui' => 'success',
            'ditolak'   => 'danger',
            default     => 'secondary',
        };
    }

    public static function labelJenis(?string $jenis): string
    {
        return self::JENIS[$jenis] ?? '-';
    }
}
