<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiAkhir extends Model
{
    protected $table = 'nilai_akhirs';

    /** Aspek penilaian: kolom => label. Nilai tiap aspek 0-100. */
    public const ASPEK = [
        'disiplin'       => 'Kedisiplinan',
        'kualitas_kerja' => 'Kualitas Pekerjaan',
        'inisiatif'      => 'Inisiatif & Kreativitas',
        'kerja_sama'     => 'Kerja Sama',
        'komunikasi'     => 'Komunikasi',
        'tanggung_jawab' => 'Tanggung Jawab',
    ];

    protected $fillable = [
        'user_id',
        'disiplin',
        'kualitas_kerja',
        'inisiatif',
        'kerja_sama',
        'komunikasi',
        'tanggung_jawab',
        'nilai_akhir',
        'predikat',
        'catatan',
        'dinilai_oleh',
    ];

    protected function casts(): array
    {
        return [
            'nilai_akhir' => 'float',
        ];
    }

    /** Peserta yang dinilai. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Akun mentor yang memberi nilai. */
    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    /** Nilai akhir = rata-rata semua aspek (bobot sama), dibulatkan 2 desimal. */
    public static function hitung(array $skor): float
    {
        $nilai = array_map(fn ($kolom) => (int) ($skor[$kolom] ?? 0), array_keys(self::ASPEK));

        return round(array_sum($nilai) / count($nilai), 2);
    }

    /** A >= 85, B >= 70, C >= 55, selain itu D. */
    public static function predikat(float $nilai): string
    {
        return $nilai >= 85 ? 'A' : ($nilai >= 70 ? 'B' : ($nilai >= 55 ? 'C' : 'D'));
    }

    public static function labelPredikat(?string $predikat): string
    {
        return match ($predikat) {
            'A'     => 'Sangat Baik',
            'B'     => 'Baik',
            'C'     => 'Cukup',
            'D'     => 'Kurang',
            default => '-',
        };
    }

    /** Warna badge Bootstrap untuk predikat. */
    public static function warna(?string $predikat): string
    {
        return match ($predikat) {
            'A'     => 'success',
            'B'     => 'primary',
            'C'     => 'warning',
            'D'     => 'danger',
            default => 'secondary',
        };
    }

    /** Nilai dalam teks Indonesia, mis. 85,50 */
    public static function format(int|float|string|null $nilai): string
    {
        return $nilai === null || $nilai === '' ? '-' : number_format((float) $nilai, 2, ',', '.');
    }
}
