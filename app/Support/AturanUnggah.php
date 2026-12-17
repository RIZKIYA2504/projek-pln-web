<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * SATU tempat untuk aturan tipe & ukuran semua unggahan (ukuran dalam KB).
 * Dipakai oleh controller dan Form Request supaya batasnya tidak berbeda-beda antar fitur.
 */
final class AturanUnggah
{
    public const FOTO_PROFIL_KB      = 2048;   // 2 MB
    public const BERKAS_DAFTAR_KB    = 2048;   // 2 MB (surat, CV, transkrip, pas foto)
    public const BUKTI_IZIN_KB       = 10240;  // 10 MB
    public const FOTO_LOGBOOK_KB     = 10240;  // 10 MB
    public const LAPORAN_AKHIR_KB    = 10240;  // 10 MB
    public const DESAIN_SERTIFIKAT_KB = 5120;  // 5 MB

    /** Foto profil semua role (opsional). */
    public static function fotoProfil(): array
    {
        return ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::FOTO_PROFIL_KB];
    }

    /** Berkas pendaftaran: pas foto = JPG/PNG, lainnya = PDF. */
    public static function berkasPendaftaran(string $jenis, bool $wajib): array
    {
        return [
            $wajib ? 'required' : 'nullable',
            'file',
            $jenis === 'foto' ? 'mimes:jpg,jpeg,png' : 'mimes:pdf',
            'max:' . self::BERKAS_DAFTAR_KB,
        ];
    }

    /** Bukti izin / sakit. */
    public static function buktiIzin(): array
    {
        return ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:' . self::BUKTI_IZIN_KB];
    }

    /** Foto kegiatan logbook. */
    public static function fotoLogbook(): array
    {
        return ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::FOTO_LOGBOOK_KB];
    }

    /** Gambar desain sertifikat (admin). */
    public static function desainSertifikat(bool $sudahAda): array
    {
        return [
            $sudahAda ? 'nullable' : 'required',
            'image', 'mimes:jpg,jpeg,png', 'max:' . self::DESAIN_SERTIFIKAT_KB,
            'dimensions:min_width=1000,min_height=700,max_width=5000,max_height=4000',
        ];
    }

    /**
     * Bila PHP menolak unggahan (bukan karena batas aplikasi), pesan "ukuran maksimal ..." menyesatkan.
     * Hook ini mengganti semua error field tsb dengan penyebab sebenarnya dari PHP.
     */
    public static function periksaUnggahan(Validator $validator, string $field): void
    {
        $validator->after(function (Validator $v) use ($field) {
            $file = request()->file($field);

            if ($file instanceof UploadedFile && ! $file->isValid()) {
                $v->errors()->forget($field);
                $v->errors()->add($field, self::pesanUnggahGagal($file));
            }
        });
    }

    public static function pesanUnggahGagal(UploadedFile $file): string
    {
        return match ($file->getError()) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                'Server menolak berkas ini karena batas PHP terlalu kecil (upload_max_filesize = '
                . ini_get('upload_max_filesize') . ', post_max_size = ' . ini_get('post_max_size')
                . '). Hubungi admin untuk menaikkannya.',
            UPLOAD_ERR_PARTIAL => 'Unggahan terputus di tengah jalan. Periksa koneksi lalu coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE =>
                'Server gagal menyimpan berkas sementara (folder temporary PHP tidak ada atau tidak bisa ditulis). Hubungi admin.',
            default => 'Berkas gagal diunggah (' . $file->getErrorMessage() . ').',
        };
    }
}
