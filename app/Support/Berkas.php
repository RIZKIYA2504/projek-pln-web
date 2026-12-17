<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * SATU-SATUNYA pintu untuk semua file unggahan (semua role).
 *
 * Semua berkas disimpan di SATU tempat: disk 'local' (storage/app/private), folder `uploads/`.
 * Folder ini privat, tidak bisa dibuka lewat URL; berkas selalu dibuka lewat route yang memeriksa hak akses.
 *
 *   uploads/{user_id}/profil/...          foto profil (semua role)
 *   uploads/{user_id}/pendaftaran/...     surat pengantar, CV, transkrip, pas foto (saat mendaftar)
 *   uploads/{user_id}/logbook/...         foto kegiatan logbook
 *   uploads/{user_id}/izin/...            bukti izin / sakit
 *   uploads/{user_id}/laporan-akhir/...   laporan akhir
 *   uploads/sistem/sertifikat/...         desain sertifikat (milik admin, bukan milik satu akun)
 *
 * Berkas lama (sebelum penyatuan) yang masih di lokasi lama tetap bisa dibuka; jalankan
 * `php artisan berkas:rapikan` sekali untuk memindahkannya ke struktur di atas.
 */
final class Berkas
{
    /** Disk tunggal tempat semua unggahan disimpan. */
    public const DISK = 'local';

    /** Disk lama (sebelum penyatuan), hanya dibaca untuk berkas yang belum dipindahkan. */
    public const DISK_LAMA = 'public';

    public const AKAR = 'uploads';

    public const PROFIL       = 'profil';
    public const PENDAFTARAN  = 'pendaftaran';
    public const LOGBOOK      = 'logbook';
    public const IZIN         = 'izin';
    public const LAPORAN      = 'laporan-akhir';

    /** Folder milik satu akun, mis. uploads/12/logbook */
    public static function folder(int $userId, string $kategori): string
    {
        return self::AKAR . '/' . $userId . '/' . $kategori;
    }

    /** Folder berkas milik sistem (bukan milik satu akun), mis. uploads/sistem/sertifikat */
    public static function folderSistem(string $kategori): string
    {
        return self::AKAR . '/sistem/' . $kategori;
    }

    /** Seluruh folder milik satu akun (untuk dihapus saat akun dihapus). */
    public static function folderAkun(int $userId): string
    {
        return self::AKAR . '/' . $userId;
    }

    /** Simpan unggahan ke storage tunggal. Mengembalikan path relatif, atau false bila gagal. */
    public static function simpan(UploadedFile $file, string $folder): string|false
    {
        return $file->store($folder, self::DISK);
    }

    /** Path relatif => path absolut di server (disk tunggal dulu, lalu lokasi lama). Null bila berkas tidak ada. */
    public static function lokasi(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        foreach ([self::DISK, self::DISK_LAMA] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->path($path);
            }
        }

        return null;
    }

    public static function ada(?string $path): bool
    {
        return self::lokasi($path) !== null;
    }

    /** Kirim berkas ke browser (inline). 404 dilakukan oleh pemanggil lewat abort_unless(Berkas::ada()). */
    public static function kirim(?string $path, array $header = []): BinaryFileResponse
    {
        $lokasi = self::lokasi($path);
        abort_unless($lokasi, 404, 'Berkas tidak ditemukan.');

        return response()->file($lokasi, $header);
    }

    /** Hapus satu atau banyak berkas (di disk tunggal maupun lokasi lama). Path kosong diabaikan. */
    public static function hapus(string|array|null $path): void
    {
        $daftar = array_values(array_filter((array) $path));

        if (! $daftar) {
            return;
        }

        foreach ([self::DISK, self::DISK_LAMA] as $disk) {
            Storage::disk($disk)->delete($daftar);
        }
    }

    /** Hapus semua berkas satu akun: folder baru plus folder lama (berkas/{id}, laporan-akhir/{id}). */
    public static function hapusSemuaMilik(int $userId): void
    {
        Storage::disk(self::DISK)->deleteDirectory(self::folderAkun($userId));
        Storage::disk(self::DISK)->deleteDirectory("berkas/{$userId}");
        Storage::disk(self::DISK)->deleteDirectory("laporan-akhir/{$userId}");
    }
}
