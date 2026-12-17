<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pengumuman extends Model
{
    // Ditulis eksplisit karena Laravel menebak nama tabel dengan aturan bahasa Inggris
    protected $table = 'pengumumans';

    public const JENIS = [
        'info'         => 'Informasi Umum',
        'kuota_habis'  => 'Kuota Habis',
        'periode_baru' => 'Pembukaan Periode Baru',
    ];

    /** Sasaran pengumuman: kunci => label. Disimpan di kolom pengumumans.untuk */
    public const UNTUK = [
        'pendaftar' => 'Pendaftar (calon peserta)',
        'magang'    => 'Anak Magang',
    ];

    protected $fillable = ['judul', 'isi', 'jenis', 'untuk', 'tampil', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tampil' => 'boolean'];
    }

    /** Pengumuman yang sedang ditampilkan untuk satu sasaran ('pendaftar' atau 'magang'), terbaru dulu. */
    public function scopeAktifUntuk($query, string $untuk)
    {
        return $query->where('tampil', true)->where('untuk', $untuk)->latest();
    }

    /** Sasaran pengumuman yang berlaku untuk pengguna: peserta = pendaftar, magang = anak magang. */
    public static function untukPengguna(?User $user): ?string
    {
        return match ($user?->role) {
            'peserta' => 'pendaftar',
            'magang'  => 'magang',
            default   => null,
        };
    }

    /**
     * Pengumuman yang belum ditandai "Mengerti" oleh pengguna ini.
     * Muncul lagi bila admin mengubah isinya setelah pengguna membacanya.
     */
    public function scopeBelumDibaca($query, int $userId)
    {
        return $query->whereNotExists(function ($q) use ($userId) {
            $q->select(DB::raw(1))->from('pengumuman_dibaca as d')
                ->whereColumn('d.pengumuman_id', 'pengumumans.id')
                ->where('d.user_id', $userId)
                ->whereColumn('d.dibaca_pada', '>=', 'pengumumans.updated_at');
        });
    }

    /** Tandai pengumuman (yang sedang tampil dan sesuai sasaran pengguna) sebagai sudah dibaca. */
    public static function tandaiDibaca(User $user, array $ids): int
    {
        $sasaran = $user->role === 'peserta' ? ['pendaftar'] : ['magang', 'pendaftar'];

        $daftar = static::where('tampil', true)
            ->whereIn('untuk', $sasaran)
            ->whereIn('id', array_map('intval', $ids))
            ->pluck('id');

        foreach ($daftar as $id) {
            DB::table('pengumuman_dibaca')->updateOrInsert(
                ['user_id' => $user->id, 'pengumuman_id' => $id],
                ['dibaca_pada' => now(), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return $daftar->count();
    }

    public function untukLabel(): string
    {
        return self::UNTUK[$this->untuk] ?? '-';
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Kelas warna Bootstrap */
    public function jenisKelas(): string
    {
        return ['info' => 'info', 'kuota_habis' => 'danger', 'periode_baru' => 'success'][$this->jenis] ?? 'info';
    }

    public function jenisIkon(): string
    {
        return [
            'info'         => 'fas fa-info-circle',
            'kuota_habis'  => 'fas fa-exclamation-circle',
            'periode_baru' => 'fas fa-bullhorn',
        ][$this->jenis] ?? 'fas fa-info-circle';
    }
}
