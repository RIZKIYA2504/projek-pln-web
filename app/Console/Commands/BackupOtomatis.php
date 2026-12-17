<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Support\BackupData;
use Illuminate\Console\Command;
use Throwable;

/**
 * Backup terjadwal (dipanggil scheduler, lihat routes/console.php).
 *
 *   php artisan backup:otomatis --jenis=sql   (database saja)
 *   php artisan backup:otomatis --jenis=zip   (database + berkas unggahan)
 *
 * Berkas diberi akhiran "_otomatis" dan hanya yang berakhiran itu yang dibersihkan oleh retensi,
 * jadi backup manual dan backup "prarestore" tidak pernah terhapus otomatis.
 */
class BackupOtomatis extends Command
{
    protected $signature = 'backup:otomatis {--jenis=sql : sql (database) atau zip (database + berkas)}';

    protected $description = 'Buat backup terjadwal, salin ke folder cadangan (jika diatur), dan rapikan backup otomatis lama';

    public const AKHIRAN = '_otomatis';

    public function handle(): int
    {
        $jenis = $this->option('jenis') === 'zip' ? 'zip' : 'sql';

        try {
            $hasil = BackupData::buat($jenis === 'zip', self::AKHIRAN);
        } catch (Throwable $e) {
            report($e);
            $this->error('Backup gagal: ' . $e->getMessage());
            ActivityLog::catat('backup_gagal', "Backup otomatis ({$jenis}) GAGAL: " . $e->getMessage(), 'Backup & Restore');

            return self::FAILURE;
        }

        $ukuran = BackupData::ukuranTeks($hasil['ukuran']);
        $this->info("Backup {$hasil['nama']} dibuat ({$ukuran}).");

        $salinan = $this->salinKeLuar($hasil['path'], $hasil['nama']);
        $dihapus = $this->rapikan($jenis);

        ActivityLog::catat(
            'backup',
            "Backup otomatis {$hasil['nama']} ({$hasil['tabel']} tabel, {$hasil['baris']} baris, {$hasil['berkas']} berkas, {$ukuran})"
            . ($salinan ? ' + disalin ke folder cadangan' : '') . ($dihapus ? "; {$dihapus} backup lama dibersihkan" : ''),
            'Backup & Restore'
        );

        return self::SUCCESS;
    }

    /** Salin ke BACKUP_SALIN_KE bila diatur. Gagal menyalin tidak membatalkan backup yang sudah jadi. */
    private function salinKeLuar(string $path, string $nama): bool
    {
        $tujuan = config('backup.salin_ke');

        if (! $tujuan) {
            return false;
        }

        if (! is_dir($tujuan) && ! @mkdir($tujuan, 0775, true)) {
            $this->warn("Folder cadangan tidak bisa dibuat: {$tujuan}");

            return false;
        }

        if (! @copy($path, rtrim($tujuan, '/\\') . DIRECTORY_SEPARATOR . $nama)) {
            $this->warn("Gagal menyalin {$nama} ke {$tujuan}");

            return false;
        }

        $this->info("Disalin ke {$tujuan}");

        return true;
    }

    /** Hapus backup otomatis sejenis yang melebihi jumlah simpan. Mengembalikan jumlah yang dihapus. */
    private function rapikan(string $jenis): int
    {
        $simpan = max(1, (int) config($jenis === 'zip' ? 'backup.simpan_mingguan' : 'backup.simpan_harian'));

        $kandidat = array_values(array_filter(
            BackupData::daftar(),
            fn ($b) => str_ends_with($b['nama'], self::AKHIRAN . '.' . $jenis)
        )); // daftar() sudah terurut dari yang terbaru

        $dihapus = 0;

        foreach (array_slice($kandidat, $simpan) as $lama) {
            if (@unlink(BackupData::folder() . DIRECTORY_SEPARATOR . $lama['nama'])) {
                $dihapus++;
            }
        }

        return $dihapus;
    }
}
