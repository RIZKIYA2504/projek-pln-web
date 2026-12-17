<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Periode extends Model
{
    protected $table = 'periodes';

    /** Zona waktu untuk menentukan "hari ini" (tanggal buka/tutup dihitung per hari, WIB) */
    public const ZONA = 'Asia/Jakarta';

    protected $fillable = ['nama', 'kuota', 'tanggal_buka', 'tanggal_tutup', 'aktif', 'catatan'];

    protected function casts(): array
    {
        return [
            'kuota'         => 'integer',
            'tanggal_buka'  => 'date',
            'tanggal_tutup' => 'date',
            'aktif'         => 'boolean',
        ];
    }

    public function pendaftarans()
    {
        return $this->hasMany(Pendaftaran::class);
    }

    /* ---------------- Kuota ---------------- */

    /** Kuota hanya berkurang oleh pendaftar yang DITERIMA admin. */
    public function jumlahDiterima(): int
    {
        // Memakai hasil withCount() bila ada, supaya daftar periode tidak banyak query
        return $this->getAttribute('diterima_count')
            ?? $this->pendaftarans()->where('status', 'diterima')->count();
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - $this->jumlahDiterima());
    }

    public function penuh(): bool
    {
        return $this->jumlahDiterima() >= $this->kuota;
    }

    /* ---------------- Status ---------------- */

    public static function hariIni(): string
    {
        return Carbon::now(self::ZONA)->toDateString();
    }

    /** akan_dibuka | dibuka | penuh | ditutup */
    public function status(): string
    {
        if (! $this->aktif) {
            return 'ditutup';
        }

        $hari = static::hariIni();

        if ($hari < $this->tanggal_buka->toDateString()) {
            return 'akan_dibuka';
        }
        if ($hari > $this->tanggal_tutup->toDateString()) {
            return 'ditutup';
        }

        return $this->penuh() ? 'penuh' : 'dibuka';
    }

    public function statusLabel(): string
    {
        return [
            'akan_dibuka' => 'Akan Dibuka',
            'dibuka'      => 'Dibuka',
            'penuh'       => 'Kuota Penuh',
            'ditutup'     => 'Ditutup',
        ][$this->status()] ?? '-';
    }

    /** Kelas badge Bootstrap */
    public function statusBadge(): string
    {
        return [
            'akan_dibuka' => 'info',
            'dibuka'      => 'success',
            'penuh'       => 'danger',
            'ditutup'     => 'secondary',
        ][$this->status()] ?? 'secondary';
    }

    /* ---------------- Periode yang berlaku untuk peserta ---------------- */

    /**
     * Periode yang ditampilkan ke peserta. Urutan prioritas:
     * dibuka > penuh > akan dibuka > ditutup (yang terakhir) > tidak ada.
     */
    public static function terkini(): ?self
    {
        $semua = static::where('aktif', true)->orderBy('tanggal_buka')->get();

        foreach (['dibuka', 'penuh', 'akan_dibuka'] as $status) {
            $ketemu = $semua->first(fn (self $p) => $p->status() === $status);
            if ($ketemu) {
                return $ketemu;
            }
        }

        return $semua->filter(fn (self $p) => $p->status() === 'ditutup')
            ->sortByDesc('tanggal_tutup')
            ->first();
    }

    /** Periode berikutnya yang belum dibuka (selain $kecuali). */
    public static function berikutnya(?self $kecuali = null): ?self
    {
        return static::where('aktif', true)
            ->where('tanggal_buka', '>', static::hariIni())
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali->id))
            ->orderBy('tanggal_buka')
            ->first();
    }

    /**
     * Ringkasan untuk halaman pendaftaran peserta.
     * status: dibuka | penuh | akan_dibuka | ditutup | belum_ada
     */
    public static function infoPendaftaran(): array
    {
        $periode = static::terkini();
        $status  = $periode ? $periode->status() : 'belum_ada';

        return [
            'periode'    => $periode,
            'status'     => $status,
            'boleh'      => $status === 'dibuka',
            'berikutnya' => static::berikutnya($periode),
        ];
    }

    /** Pesan singkat kenapa pendaftaran tidak bisa diajukan. */
    public static function pesanTutup(array $info): string
    {
        $p = $info['periode'];

        return match ($info['status']) {
            'penuh'       => "Kuota {$p->nama} sudah penuh. Pendaftaran baru tidak dapat diajukan.",
            'akan_dibuka' => "Pendaftaran {$p->nama} belum dibuka. Dibuka pada {$p->tanggal_buka->format('d/m/Y')}.",
            'ditutup'     => "Pendaftaran {$p->nama} sudah ditutup.",
            default       => 'Pendaftaran magang belum dibuka.',
        };
    }
}
