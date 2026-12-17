<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SertifikatTemplate extends Model
{
    protected $table = 'sertifikat_templates';

    /**
     * Jenis huruf nama: kunci => [label, keluarga huruf di PDF (dompdf), keluarga huruf di pratinjau browser].
     * Hanya huruf bawaan dompdf, karena huruf Canva tidak ikut tersimpan di gambar.
     */
    public const HURUF = [
        'serif'     => ['Serif (DejaVu Serif)', "'DejaVu Serif', serif", "'DejaVu Serif', Georgia, serif"],
        'sans'      => ['Sans-serif (DejaVu Sans)', "'DejaVu Sans', sans-serif", "'DejaVu Sans', Verdana, sans-serif"],
        'times'     => ['Times New Roman', "'Times', serif", "'Times New Roman', Times, serif"],
        'helvetica' => ['Helvetica / Arial', "'Helvetica', sans-serif", "Helvetica, Arial, sans-serif"],
    ];

    protected $fillable = [
        'nama_desain',
        'file_path',
        'nama_asli',
        'lebar_px',
        'tinggi_px',
        'pos_nama',
        'pos_nama_x',
        'huruf_nama',
        'pos_isi',
        'pos_ttd',
        'pos_bidang',
        'pos_periode',
        'pos_nomor',
        'ukuran_nama',
        'ukuran_bidang',
        'ukuran_teks',
        'warna',
        'awalan_nomor',
        'diunggah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'pos_nama'    => 'float',
            'pos_nama_x'  => 'float',
            'pos_isi'     => 'float',
            'pos_ttd'     => 'float',
            'pos_bidang'  => 'float',
            'pos_periode' => 'float',
            'pos_nomor'   => 'float',
        ];
    }

    /** Desain yang dipakai saat ini (yang terakhir diunggah/diubah admin). */
    public static function aktif(): ?self
    {
        return static::latest('id')->first();
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
