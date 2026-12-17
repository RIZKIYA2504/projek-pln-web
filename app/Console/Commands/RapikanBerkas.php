<?php

namespace App\Console\Commands;

use App\Support\Berkas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Memindahkan (salin lalu hapus) SEMUA berkas unggahan lama ke satu tempat (lihat App\Support\Berkas) dan memperbarui path di database.
 *
 *   berkas/{id}/xxx          => uploads/{user_id}/pendaftaran/xxx
 *   logbook/xxx   (public)   => uploads/{user_id}/logbook/xxx
 *   bukti-izin/xxx           => uploads/{user_id}/izin/xxx
 *   laporan-akhir/{id}/xxx   => uploads/{user_id}/laporan-akhir/xxx
 *   sertifikat/desain/xxx    => uploads/sistem/sertifikat/xxx
 *
 * Aman dijalankan berulang: path yang sudah berawalan "uploads/" dilewati.
 *
 *   php artisan berkas:rapikan --dry-run   (hanya menampilkan rencana)
 *   php artisan berkas:rapikan
 */
class RapikanBerkas extends Command
{
    protected $signature = 'berkas:rapikan {--dry-run : Tampilkan rencana pemindahan tanpa mengubah apa pun}';

    protected $description = 'Pindahkan semua berkas unggahan lama ke storage tunggal (uploads/) dan perbarui path di database';

    /** [tabel, kolom path, kolom pemilik (null = milik sistem), kategori] */
    private const SUMBER = [
        ['pendaftarans',        'berkas_surat_pengantar', 'user_id', Berkas::PENDAFTARAN],
        ['pendaftarans',        'berkas_cv',              'user_id', Berkas::PENDAFTARAN],
        ['pendaftarans',        'berkas_transkrip',       'user_id', Berkas::PENDAFTARAN],
        ['pendaftarans',        'berkas_foto',            'user_id', Berkas::PENDAFTARAN],
        ['logbooks',            'foto',                   'user_id', Berkas::LOGBOOK],
        ['pengajuan_izins',     'bukti',                  'user_id', Berkas::IZIN],
        ['laporan_akhirs',      'file_path',              'user_id', Berkas::LAPORAN],
        ['sertifikat_templates', 'file_path',             null,      'sertifikat'],
    ];

    public function handle(): int
    {
        $uji = (bool) $this->option('dry-run');
        $pindah = $hilang = $gagal = 0;
        $sudah = [];       // "path lama|folder tujuan" => path baru (beberapa baris bisa memakai file yang sama)
        $hapusNanti = [];  // [disk => [path lama]] dihapus setelah SEMUA baris diproses

        foreach (self::SUMBER as [$tabel, $kolom, $kolomPemilik, $kategori]) {
            if (! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, $kolom)) {
                continue;
            }

            $baris = DB::table($tabel)
                ->whereNotNull($kolom)
                ->where($kolom, '!=', '')
                ->where($kolom, 'not like', Berkas::AKAR . '/%')
                ->get(array_filter(['id', $kolom, $kolomPemilik]));

            foreach ($baris as $b) {
                $lama = $b->$kolom;
                $disk = $this->diskSumber($lama);

                if (! $disk) {
                    $this->warn("[hilang] {$tabel}#{$b->id}.{$kolom}: {$lama} (berkas tidak ada di storage)");
                    $hilang++;

                    continue;
                }

                $folder = $kolomPemilik
                    ? Berkas::folder((int) $b->$kolomPemilik, $kategori)
                    : Berkas::folderSistem($kategori);

                $kunci = $lama . '|' . $folder;
                $baru  = $sudah[$kunci] ?? $folder . '/' . $this->namaUnik($folder, basename($lama));

                $this->line(($uji ? '[rencana] ' : '[pindah] ') . "{$lama}  =>  {$baru}");

                if ($uji) {
                    $pindah++;

                    continue;
                }

                // File yang sama dipakai beberapa baris di folder yang sama: cukup disalin sekali
                if (! isset($sudah[$kunci])) {
                    if (! $this->salin($disk, $lama, $baru)) {
                        $this->error("[gagal] {$lama}");
                        $gagal++;

                        continue;
                    }

                    $sudah[$kunci] = $baru;
                    $hapusNanti[$disk][$lama] = true;
                }

                DB::table($tabel)->where('id', $b->id)->update([$kolom => $baru]);
                $pindah++;
            }
        }

        if (! $uji) {
            // Berkas lama dihapus hanya setelah semua baris selesai dipindahkan
            foreach ($hapusNanti as $disk => $daftar) {
                Storage::disk($disk)->delete(array_keys($daftar));
            }

            $this->bersihkanFolderLama();
        }

        $this->info(($uji ? 'Rencana: ' : 'Selesai: ') . "{$pindah} berkas dipindahkan, {$hilang} tidak ditemukan, {$gagal} gagal.");

        return $gagal > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** Disk tempat berkas lama berada ('local' atau 'public'), atau null bila tidak ada. */
    private function diskSumber(string $path): ?string
    {
        foreach ([Berkas::DISK, Berkas::DISK_LAMA] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    private function namaUnik(string $folder, string $nama): string
    {
        if (! Storage::disk(Berkas::DISK)->exists($folder . '/' . $nama)) {
            return $nama;
        }

        return pathinfo($nama, PATHINFO_FILENAME) . '-' . substr(md5(uniqid('', true)), 0, 8)
            . (($e = pathinfo($nama, PATHINFO_EXTENSION)) !== '' ? '.' . $e : '');
    }

    private function salin(string $disk, string $dari, string $ke): bool
    {
        $tujuan = Storage::disk(Berkas::DISK);

        if ($disk === Berkas::DISK) {
            return $tujuan->copy($dari, $ke);
        }

        $aliran = Storage::disk($disk)->readStream($dari);

        if (! is_resource($aliran)) {
            return false;
        }

        $ok = $tujuan->writeStream($ke, $aliran);
        fclose($aliran);

        return (bool) $ok && $tujuan->exists($ke);
    }

    /** Hapus folder lama yang sudah kosong. */
    private function bersihkanFolderLama(): void
    {
        foreach ([Berkas::DISK, Berkas::DISK_LAMA] as $disk) {
            foreach (['berkas', 'laporan-akhir', 'logbook', 'bukti-izin', 'sertifikat'] as $folder) {
                $d = Storage::disk($disk);

                if ($d->exists($folder) && ! $d->allFiles($folder)) {
                    $d->deleteDirectory($folder);
                }
            }
        }
    }
}
