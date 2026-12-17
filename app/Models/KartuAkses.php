<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KartuAkses extends Model
{
    protected $table = 'kartu_akses';

    protected $fillable = [
        'user_id',
        'pengajuan_id',
        'nomor_kartu',
        'berlaku_mulai',
        'berlaku_sampai',
        'status',
        'catatan',
        'diterbitkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'berlaku_mulai'  => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(KartuAksesPengajuan::class, 'pengajuan_id');
    }

    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    /** Status yang ditampilkan: kartu 'aktif' yang lewat masa berlaku dianggap kedaluwarsa. */
    public function statusEfektif(): string
    {
        return self::efektif($this->status, $this->berlaku_sampai);
    }

    /** Sama seperti statusEfektif(), untuk baris hasil query builder (tanggal berupa string). */
    public static function efektif(?string $status, $berlakuSampai): string
    {
        if ($status === 'aktif' && $berlakuSampai && \Illuminate\Support\Carbon::parse($berlakuSampai)->startOfDay()->lt(today())) {
            return 'kedaluwarsa';
        }

        return (string) $status;
    }

    /**
     * Pengingat untuk peserta magang yang belum punya kartu akses yang berlaku.
     * Mengembalikan 'perlu_ajukan', 'ditolak' (pengajuan terakhir ditolak), atau null bila tidak perlu mengingatkan
     * (kartu masih berlaku, pengajuan sedang diproses, atau masa magang sudah selesai).
     */
    public static function pengingat(int $userId): ?string
    {
        $hari = today()->toDateString();

        $berlaku = static::where('user_id', $userId)
            ->where('status', 'aktif')
            ->whereDate('berlaku_sampai', '>=', $hari)
            ->exists();

        if ($berlaku) {
            return null;
        }

        // Sudah pernah mengajukan (apa pun hasilnya): tidak perlu diingatkan lagi, pengajuan hanya satu kali
        if (KartuAksesPengajuan::where('user_id', $userId)->exists()) {
            return null;
        }

        if (ProfilMagang::where('user_id', $userId)->whereDate('tgl_selesai', '<', $hari)->exists()) {
            return null;
        }

        $terakhir = KartuAksesPengajuan::where('user_id', $userId)->latest('id')->value('status');

        return $terakhir === 'ditolak' ? 'ditolak' : 'perlu_ajukan';
    }

    public static function label(?string $status): string
    {
        return match ($status) {
            'aktif'        => 'Aktif',
            'kedaluwarsa'  => 'Kedaluwarsa',
            'dikembalikan' => 'Dikembalikan',
            'hilang'       => 'Hilang',
            'diganti'      => 'Diganti',
            default        => '-',
        };
    }

    public static function warna(?string $status): string
    {
        return match ($status) {
            'aktif'        => 'success',
            'kedaluwarsa'  => 'warning',
            'dikembalikan' => 'secondary',
            'hilang'       => 'danger',
            'diganti'      => 'dark',
            default        => 'secondary',
        };
    }
}
