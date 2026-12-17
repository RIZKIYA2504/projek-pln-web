<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Backup & restore database (dan berkas unggahan) tanpa bergantung pada mysqldump/exec,
 * sehingga jalan di XAMPP/Laragon maupun hosting biasa.
 *
 * Format .sql buatan aplikasi ini: tiap perintah dipisahkan baris "-- @@", INSERT selalu satu baris
 * (karakter baris-baru di dalam data di-escape), diawali header dan ditutup penanda "-- SELESAI"
 * supaya backup yang terpotong tidak pernah dipulihkan.
 *
 * Backup .zip berisi: database.sql + files/private/... + files/public/... (isi storage/app/private dan public).
 */
class BackupData
{
    public const PEMISAH = '-- @@';
    public const HEADER  = '-- SIMMA PLN BACKUP v1';
    public const AKHIR   = '-- SELESAI';

    /** Tabel sementara yang tidak perlu (dan berbahaya) ikut di-backup: sesi login, cache, antrean. */
    private const LEWATI = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    /* ---------------- Folder & daftar berkas ---------------- */

    public static function folder(): string
    {
        $dir = storage_path('app/backups');

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    public static function namaValid(string $nama): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_\-]+\.(sql|zip)$/', $nama);
    }

    /** Path lengkap sebuah backup; 404 bila nama tidak valid / berkas tidak ada (mencegah path traversal). */
    public static function path(string $nama): string
    {
        abort_unless(self::namaValid($nama), 404);

        $path = self::folder().DIRECTORY_SEPARATOR.$nama;
        abort_unless(is_file($path), 404);

        return $path;
    }

    public static function zipTersedia(): bool
    {
        return class_exists(ZipArchive::class);
    }

    public static function daftar(): array
    {
        $hasil = [];

        foreach (scandir(self::folder()) ?: [] as $nama) {
            if (! self::namaValid($nama) || str_starts_with($nama, 'tmp_')) {
                continue;
            }

            $path = self::folder().DIRECTORY_SEPARATOR.$nama;

            $hasil[] = [
                'nama'   => $nama,
                'ukuran' => filesize($path),
                'waktu'  => Carbon::createFromTimestamp(filemtime($path), config('app.timezone')),
                'tipe'   => str_ends_with($nama, '.zip') ? 'Database + berkas' : 'Database',
                'pra'    => str_contains($nama, 'prarestore'),
            ];
        }

        usort($hasil, fn ($a, $b) => $b['waktu']->timestamp <=> $a['waktu']->timestamp);

        return $hasil;
    }

    public static function ukuranTeks(int|float $byte): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $i => $satuan) {
            if ($byte < 1024 || $satuan === 'GB') {
                return ($i === 0 ? (int) $byte : number_format($byte, 1, ',', '.')).' '.$satuan;
            }
            $byte /= 1024;
        }

        return '';
    }

    /* ---------------- Membuat backup ---------------- */

    /** @return array{nama:string,path:string,tabel:int,baris:int,berkas:int,ukuran:int} */
    public static function buat(bool $denganBerkas, string $akhiran = ''): array
    {
        @set_time_limit(0);

        $dasar  = 'backup_'.now()->format('Ymd_His').$akhiran;
        $folder = self::folder();

        if (! $denganBerkas) {
            $path = "{$folder}/{$dasar}.sql";
            $stat = self::tulisSql($path);

            return ['nama' => "{$dasar}.sql", 'path' => $path, 'berkas' => 0, 'ukuran' => filesize($path)] + $stat;
        }

        if (! self::zipTersedia()) {
            throw new RuntimeException('Ekstensi PHP zip belum aktif. Aktifkan extension=zip di php.ini, atau pilih backup database saja.');
        }

        $tmp  = "{$folder}/tmp_{$dasar}.sql";
        $path = "{$folder}/{$dasar}.zip";

        try {
            $stat = self::tulisSql($tmp);

            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat berkas zip.');
            }

            $zip->addFile($tmp, 'database.sql');
            $jumlah = 0;

            foreach (self::akarBerkas() as $nama => $akar) {
                if (! is_dir($akar)) {
                    continue;
                }

                $iter = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($akar, \FilesystemIterator::SKIP_DOTS)
                );

                foreach ($iter as $f) {
                    if (! $f->isFile() || $f->getFilename() === '.gitignore') {
                        continue;
                    }

                    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($akar) + 1));
                    $zip->addFile($f->getPathname(), "files/{$nama}/{$rel}");
                    $jumlah++;
                }
            }

            if (! $zip->close()) {
                throw new RuntimeException('Gagal menulis berkas zip (cek ruang disk).');
            }
        } finally {
            @unlink($tmp);
        }

        return ['nama' => "{$dasar}.zip", 'path' => $path, 'berkas' => $jumlah, 'ukuran' => filesize($path)] + $stat;
    }

    private static function akarBerkas(): array
    {
        return [
            'private' => storage_path('app/private'),
            'public'  => storage_path('app/public'),
        ];
    }

    /** @return array{tabel:int,baris:int} */
    private static function tulisSql(string $path): array
    {
        $fh = @fopen($path, 'w');
        if (! $fh) {
            throw new RuntimeException('Tidak bisa menulis ke folder backup (storage/app/backups).');
        }

        $pdo   = DB::connection()->getPdo();
        $stmt  = function (string $sql) use ($fh) {
            fwrite($fh, $sql."\n".self::PEMISAH."\n");
        };
        $tabelN = 0;
        $barisN = 0;

        try {
            fwrite($fh, self::HEADER."\n-- Dibuat: ".now()->toDateTimeString()."\n-- Database: ".DB::getDatabaseName()."\n".self::PEMISAH."\n");
            $stmt('SET NAMES utf8mb4;');
            $stmt('SET FOREIGN_KEY_CHECKS=0;');

            $daftarTabel = collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
                ->map(fn ($r) => array_values((array) $r)[0])
                ->reject(fn ($t) => in_array($t, self::LEWATI, true))
                ->values();

            foreach ($daftarTabel as $t) {
                $q      = '`'.str_replace('`', '``', $t).'`';
                $create = array_values((array) DB::selectOne("SHOW CREATE TABLE {$q}"))[1];

                $stmt("DROP TABLE IF EXISTS {$q};");
                $stmt($create.';');
                $tabelN++;

                $kolom = null;
                $buf   = [];
                $byte  = 0;

                foreach (DB::table($t)->cursor() as $row) {
                    $row = (array) $row;

                    $kolom ??= '(`'.implode('`,`', array_map(fn ($c) => str_replace('`', '``', $c), array_keys($row))).'`)';

                    $nilai = '('.implode(',', array_map(
                        fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v),
                        $row
                    )).')';

                    $buf[] = $nilai;
                    $byte += strlen($nilai);
                    $barisN++;

                    if (count($buf) >= 100 || $byte >= 500000) {
                        $stmt("INSERT INTO {$q} {$kolom} VALUES ".implode(',', $buf).';');
                        $buf  = [];
                        $byte = 0;
                    }
                }

                if ($buf) {
                    $stmt("INSERT INTO {$q} {$kolom} VALUES ".implode(',', $buf).';');
                }
            }

            $stmt('SET FOREIGN_KEY_CHECKS=1;');
            fwrite($fh, self::AKHIR."\n");
        } catch (\Throwable $e) {
            fclose($fh);
            @unlink($path); // jangan tinggalkan backup setengah jadi
            throw $e;
        }

        fclose($fh);

        return ['tabel' => $tabelN, 'baris' => $barisN];
    }

    /* ---------------- Memulihkan (restore) ---------------- */

    /**
     * Pulihkan dari backup .sql / .zip. Urutan aman:
     * 1) periksa berkas (header + penanda akhir), 2) buat backup cadangan "_prarestore",
     * 3) jalankan SQL, 4) bila zip: kembalikan berkas unggahan.
     *
     * @return array{pra:string,berkas:int}
     */
    public static function pulihkan(string $path): array
    {
        @set_time_limit(0);
        ignore_user_abort(true);

        $zip = str_ends_with($path, '.zip');
        $tmp = null;

        try {
            if ($zip) {
                $tmp = self::ekstrakSql($path);
                $sql = $tmp;
            } else {
                $sql = $path;
            }

            self::periksaSql($sql);

            $pra = self::buat($zip, '_prarestore');

            self::jalankanSql($sql);
            $berkas = $zip ? self::ekstrakBerkas($path) : 0;

            return ['pra' => $pra['nama'], 'berkas' => $berkas];
        } finally {
            if ($tmp) {
                @unlink($tmp);
            }
        }
    }

    private static function periksaSql(string $path): void
    {
        $fh    = fopen($path, 'r');
        $awal  = ltrim((string) fgets($fh), "\xEF\xBB\xBF");
        fclose($fh);

        if (trim($awal) !== self::HEADER) {
            throw new RuntimeException('Berkas ini bukan backup SIMMA PLN yang valid (header tidak cocok).');
        }

        $fh = fopen($path, 'r');
        fseek($fh, max(0, filesize($path) - 64));
        $ekor = (string) stream_get_contents($fh);
        fclose($fh);

        if (! str_contains($ekor, self::AKHIR)) {
            throw new RuntimeException('Backup tidak lengkap (kemungkinan terpotong saat dibuat/diunggah). Pemulihan dibatalkan, data tidak diubah.');
        }
    }

    private static function jalankanSql(string $path): void
    {
        $fh  = fopen($path, 'r');
        $buf = '';

        try {
            DB::unprepared('SET FOREIGN_KEY_CHECKS=0');

            while (($baris = fgets($fh)) !== false) {
                if (rtrim($baris, "\r\n") === self::PEMISAH) {
                    self::eksekusi($buf);
                    $buf = '';
                } else {
                    $buf .= $baris;
                }
            }

            self::eksekusi($buf);
        } finally {
            fclose($fh);
            DB::unprepared('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private static function eksekusi(string $sql): void
    {
        $sql = trim($sql);
        if ($sql === '') {
            return;
        }

        // Lewati blok yang seluruhnya komentar (header)
        $semuaKomentar = true;
        foreach (preg_split('/\R/', $sql) as $baris) {
            if (trim($baris) !== '' && ! str_starts_with(trim($baris), '--')) {
                $semuaKomentar = false;
                break;
            }
        }
        if ($semuaKomentar) {
            return;
        }

        DB::unprepared($sql);
    }

    private static function ekstrakSql(string $zipPath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Berkas zip tidak bisa dibuka (rusak?).');
        }

        $in = $zip->getStream('database.sql');
        if (! $in) {
            $zip->close();
            throw new RuntimeException('database.sql tidak ditemukan di dalam zip.');
        }

        $tmp = self::folder().'/tmp_pulih_'.Str::random(8).'.sql';
        $out = fopen($tmp, 'w');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        $zip->close();

        return $tmp;
    }

    /** Kembalikan berkas unggahan dari zip. Hanya path di bawah files/private dan files/public yang diterima. */
    private static function ekstrakBerkas(string $zipPath): int
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Berkas zip tidak bisa dibuka (rusak?).');
        }

        $akar = self::akarBerkas();
        $n    = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = $zip->getNameIndex($i);

            if ($nama === false || str_ends_with($nama, '/') || ! preg_match('#^files/(private|public)/(.+)$#', $nama, $m)) {
                continue;
            }

            $rel = $m[2];
            // Cegah zip-slip: tolak ".." , path absolut, drive Windows, dan karakter null
            if (in_array('..', explode('/', $rel), true) || str_starts_with($rel, '/') || str_contains($rel, "\0") || preg_match('#^[A-Za-z]:#', $rel)) {
                continue;
            }

            $tujuan = $akar[$m[1]].'/'.$rel;
            if (! is_dir(dirname($tujuan))) {
                mkdir(dirname($tujuan), 0775, true);
            }

            $in = $zip->getStream($nama);
            if (! $in) {
                continue;
            }

            $out = fopen($tujuan, 'w');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);
            $n++;
        }

        $zip->close();

        return $n;
    }
}
