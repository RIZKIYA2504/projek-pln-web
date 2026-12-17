<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Nonaktifkan akun peserta yang magangnya sudah lama selesai (lama = NonaktifkanAkunSelesai::HARI; butuh cron: php artisan schedule:run)
Schedule::command('akun:nonaktifkan-selesai')->dailyAt('01:00');

// Backup otomatis (butuh cron: php artisan schedule:run tiap menit; lihat README).
// Harian: database saja. Mingguan (Minggu): database + berkas unggahan. Retensi & salinan luar: config/backup.php
Schedule::command('backup:otomatis --jenis=sql')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('backup:otomatis --jenis=zip')->weeklyOn(0, '02:30')->withoutOverlapping();
