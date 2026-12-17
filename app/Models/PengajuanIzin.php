<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan izin / sakit peserta (tabel pengajuan_izins).
 * Alur utama (peserta mengajukan, mentor menyetujui) masih memakai DB::table; model ini dipakai
 * menu Kelola Data supaya data izin bisa dikoreksi dan perubahannya tercatat di Log Aktivitas.
 */
class PengajuanIzin extends Model
{
    protected $table = 'pengajuan_izins';

    /** Batas hari kerja (Senin-Jumat) per pengajuan: izin hanya satu hari, sakit boleh beberapa hari (maksimal 7). */
    public const MAKS_HARI = ['izin' => 1, 'sakit' => 7];

    /** Jumlah hari kerja (Senin-Jumat) dalam rentang tanggal, termasuk hari pertama dan terakhir. */
    public static function hariKerja($mulai, $selesai): int
    {
        $awal  = \Illuminate\Support\Carbon::parse($mulai)->startOfDay();
        $akhir = \Illuminate\Support\Carbon::parse($selesai)->startOfDay();
        $jumlah = 0;

        for ($t = $awal->copy(); $t->lte($akhir); $t->addDay()) {
            if (! $t->isWeekend()) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    protected $fillable = [
        'user_id', 'jenis', 'tanggal_mulai', 'tanggal_selesai',
        'keterangan', 'bukti', 'status', 'catatan_mentor',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai'   => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
