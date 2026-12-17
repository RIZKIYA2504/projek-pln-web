<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class LaporanAkhir extends Model
{
    protected $table = 'laporan_akhirs';

    /** Unggah laporan dibuka sekian hari sebelum masa magang berakhir (dan tetap terbuka sesudahnya). */
    public const HARI_BUKA_SEBELUM_SELESAI = 7;

    protected $fillable = [
        'user_id',
        'judul',
        'file_path',
        'nama_asli',
        'ukuran',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Apakah peserta sudah boleh mengunggah laporan akhir?
     * Boleh bila hari ini >= (tanggal selesai magang - HARI_BUKA_SEBELUM_SELESAI hari).
     * Bila tanggal selesai tidak diketahui, tidak diblokir (datanya yang kurang, bukan salah peserta).
     *
     * @return array{boleh: bool, buka: ?Carbon, selesai: ?Carbon, sisa_hari: int}
     */
    public static function statusUnggah(?ProfilMagang $profil): array
    {
        if (! $profil || ! $profil->tgl_selesai) {
            return ['boleh' => true, 'buka' => null, 'selesai' => null, 'sisa_hari' => 0];
        }

        $hariIni = Carbon::now('Asia/Jakarta')->startOfDay();
        $selesai = $profil->tgl_selesai->copy()->startOfDay();
        $buka    = $selesai->copy()->subDays(self::HARI_BUKA_SEBELUM_SELESAI);

        return [
            'boleh'     => $hariIni->gte($buka),
            'buka'      => $buka,
            'selesai'   => $selesai,
            'sisa_hari' => $hariIni->lt($buka) ? (int) round($hariIni->diffInDays($buka, true)) : 0,
        ];
    }

    /** Ukuran berkas dalam teks, mis. "1,4 MB" atau "320 KB". */
    public static function formatUkuran(int|string|null $byte): string
    {
        $byte = (int) $byte;

        return $byte >= 1048576
            ? number_format($byte / 1048576, 1, ',', '.') . ' MB'
            : number_format(max($byte, 1) / 1024, 0, ',', '.') . ' KB';
    }
}
