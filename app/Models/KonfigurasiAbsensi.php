<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KonfigurasiAbsensi extends Model
{
    protected $table = 'konfigurasi_absensi';

    protected $fillable = [
        'nama_lokasi',
        'latitude',
        'longitude',
        'radius_meter',
        'jam_masuk',
        'jam_keluar',
        'jam_keluar_jumat',
        'zona_waktu',
    ];

    /**
     * Nilai bawaan jika tabel konfigurasi masih kosong.
     */
    public const DEFAULT = [
        'nama_lokasi'      => 'Kantor PLN UID RKR',
        'latitude'         => 0.502197803,
        'longitude'        => 101.410148689,
        'radius_meter'     => 100,
        'jam_masuk'        => '07:30:00',
        'jam_keluar'       => '16:30:00',
        'jam_keluar_jumat' => '17:00:00',
        'zona_waktu'       => 'Asia/Jakarta',
    ];

    /**
     * Ambil satu baris konfigurasi.
     * Jika belum ada, buat dari nilai bawaan.
     */
    public static function ambil(): self
    {
        return static::query()->first() ?? static::create(self::DEFAULT);
    }
}