<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pengiriman email notifikasi penting (izin, nilai, laporan akhir).
 *
 * - Dikirim SESUDAH respons dikirim ke browser (afterResponse), jadi halaman tidak menunggu SMTP
 *   dan TIDAK butuh queue worker.
 * - Kegagalan kirim (SMTP salah / mati) hanya dicatat di log; tidak pernah membatalkan aksi utamanya.
 * - Notifikasi di dalam aplikasi (lonceng) tetap jalan; email hanya tambahan.
 */
final class EmailNotifikasi
{
    public static function kirim(?string $email, Mailable $mail): void
    {
        $email = trim((string) $email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        dispatch(function () use ($email, $mail) {
            try {
                Mail::to($email)->send($mail);
            } catch (Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }

    /** Mentor pembimbing seorang peserta (objek dengan ->name dan ->email), atau null bila belum ditempatkan. */
    public static function mentorDari(int $pesertaId): ?object
    {
        return DB::table('profil_magang as p')
            ->join('pembimbing_magangs as pm', 'pm.id', '=', 'p.mentor_pembimbing_id')
            ->where('p.user_id', $pesertaId)
            ->select('pm.name', 'pm.email')
            ->first();
    }

    /** "12/12/2026" atau "12/12/2026 - 14/12/2026". */
    public static function rentang(string $mulai, ?string $selesai): string
    {
        $m = \Illuminate\Support\Carbon::parse($mulai)->format('d/m/Y');
        $s = $selesai ? \Illuminate\Support\Carbon::parse($selesai)->format('d/m/Y') : $m;

        return $m === $s ? $m : "{$m} - {$s}";
    }
}
