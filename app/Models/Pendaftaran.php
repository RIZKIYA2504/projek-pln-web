<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    protected $table = 'pendaftarans';

    /** kunci => label. Kolom di database: berkas_{kunci} */
    public const BERKAS = [
        'surat_pengantar' => 'Surat Pengantar',
        'cv'              => 'CV',
        'transkrip'       => 'Transkrip Nilai / Rapor',
        'foto'            => 'Pas Foto',
    ];

    /** Jenjang pendidikan pendaftar: kunci => label. Disimpan di kolom pendaftarans.jenjang */
    public const JENJANG = [
        'smk'    => 'SMK / SMA sederajat',
        'kuliah' => 'Mahasiswa (D3 / D4 / S1)',
    ];

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'user_id', 'periode_id', 'nama_lengkap', 'jenjang', 'nim', 'institusi', 'jurusan', 'no_hp', 'alamat',
        'tanggal_mulai', 'tanggal_selesai',
        'berkas_surat_pengantar', 'berkas_cv', 'berkas_transkrip', 'berkas_foto',
        'status', 'catatan_admin', 'diverifikasi_oleh', 'diajukan_at', 'diverifikasi_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai'   => 'date',
            'tanggal_selesai' => 'date',
            'diajukan_at'     => 'datetime',
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /** Periode pendaftaran (kuota) tempat pendaftaran ini diajukan */
    public function periode()
    {
        return $this->belongsTo(Periode::class);
    }

    /** Label jenjang singkat untuk kolom tabel; "-" bila belum memilih. */
    public static function jenjangPendek(?string $jenjang): string
    {
        return ['smk' => 'SMK / SMA', 'kuliah' => 'Mahasiswa'][$jenjang ?? ''] ?? '-';
    }

    /** Warna badge Bootstrap untuk jenjang. */
    public static function jenjangWarna(?string $jenjang): string
    {
        return ['smk' => 'info', 'kuliah' => 'primary'][$jenjang ?? ''] ?? 'secondary';
    }

    /** Label jenjang untuk tampilan; "-" untuk data lama yang belum memilih. */
    public function jenjangLabel(): string
    {
        return self::JENJANG[$this->jenjang] ?? '-';
    }

    /** NIM dibandingkan tanpa spasi, titik, strip, garis miring, dan tidak peka huruf besar/kecil. */
    public static function normalisasiNim(string $nim): string
    {
        return strtoupper((string) preg_replace('/[\s.\-\/]+/u', '', $nim));
    }

    /** Nomor HP dibandingkan hanya angkanya; awalan 62 dianggap sama dengan 0. */
    public static function normalisasiHp(string $hp): string
    {
        $angka = (string) preg_replace('/\D+/', '', $hp);

        return str_starts_with($angka, '62') ? '0' . substr($angka, 2) : $angka;
    }

    /** Nama dibandingkan huruf/angkanya saja, huruf kecil. */
    public static function normalisasiNama(string $nama): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower($nama));
    }

    /**
     * Pendaftaran yang MASIH BERJALAN: menunggu verifikasi, atau sudah diterima dan masa magangnya belum berakhir.
     * $hanyaDiterima = true: hanya yang sudah diterima.
     */
    private static function berjalan(bool $hanyaDiterima = false)
    {
        $hari = Periode::hariIni();

        return static::query()->where(function ($q) use ($hari, $hanyaDiterima) {
            $q->where(fn ($d) => $d->where('status', 'diterima')->whereDate('tanggal_selesai', '>=', $hari));

            if (! $hanyaDiterima) {
                $q->orWhere('status', 'diajukan');
            }
        });
    }

    /**
     * Apakah NIM/NIS dipakai pendaftaran lain yang MASIH BERJALAN?
     * Berjalan = sedang menunggu verifikasi, atau sudah diterima dan masa magangnya belum berakhir.
     * Pendaftaran yang ditolak atau yang masa magangnya sudah selesai tidak lagi mengunci NIM,
     * sehingga peserta lama bisa magang lagi dan pendaftar yang ditolak bisa mendaftar ulang.
     * Perbandingan memakai NIM yang sudah dinormalisasi ("23.04.02.046" sama dengan "230402046").
     *
     * $hanyaDiterima = true: hanya memeriksa peserta yang sudah diterima (dipakai saat admin menerima).
     */
    public static function nimDipakai(string $nim, ?int $kecualiId = null, bool $hanyaDiterima = false): bool
    {
        $target = static::normalisasiNim($nim);

        if ($target === '') {
            return false;
        }

        return static::berjalan($hanyaDiterima)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->pluck('nim')
            ->contains(fn ($n) => static::normalisasiNim((string) $n) === $target);
    }

    /** Apakah nomor HP ini dipakai pendaftaran lain yang MASIH BERJALAN? */
    public static function hpDipakai(string $hp, ?int $kecualiId = null): bool
    {
        $target = static::normalisasiHp($hp);

        if (strlen($target) < 8) {
            return false;
        }

        return static::berjalan()
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->pluck('no_hp')
            ->contains(fn ($n) => static::normalisasiHp((string) $n) === $target);
    }

    /**
     * Pendaftaran lain yang kemungkinan orang yang sama (untuk peringatan di halaman admin).
     * Cocok bila NIM sama, nomor HP sama, atau nama hampir sama di institusi yang sama
     * (selisih paling banyak 1 huruf, mis. salah ketik). Pendaftaran draft diabaikan.
     *
     * @return \Illuminate\Support\Collection<int, array{p: self, alasan: array<int, string>}>
     */
    public static function mirip(self $p): \Illuminate\Support\Collection
    {
        $nim   = static::normalisasiNim((string) $p->nim);
        $hp    = static::normalisasiHp((string) $p->no_hp);
        $nama  = static::normalisasiNama((string) $p->nama_lengkap);
        $kampus = static::normalisasiNama((string) $p->institusi);

        return static::where('id', '!=', $p->id)
            ->where('status', '!=', 'draft')
            ->get()
            ->map(function (self $o) use ($nim, $hp, $nama, $kampus) {
                $alasan = [];

                if ($nim !== '' && static::normalisasiNim((string) $o->nim) === $nim) {
                    $alasan[] = 'NIM sama';
                }

                if (strlen($hp) >= 8 && static::normalisasiHp((string) $o->no_hp) === $hp) {
                    $alasan[] = 'nomor HP sama';
                }

                $namaLain = static::normalisasiNama((string) $o->nama_lengkap);

                if ($nama !== '' && $kampus === static::normalisasiNama((string) $o->institusi)
                    && strlen($nama) <= 255 && strlen($namaLain) <= 255
                    && levenshtein($nama, $namaLain) <= 1) {
                    $alasan[] = 'nama (hampir) sama di institusi yang sama';
                }

                return $alasan ? ['p' => $o, 'alasan' => $alasan] : null;
            })
            ->filter()
            ->values();
    }

    /** Peserta hanya boleh mengubah formulir saat masih draft atau setelah ditolak. */
    public function bisaDiedit(): bool
    {
        return in_array($this->status, ['draft', 'ditolak'], true);
    }

    public function statusLabel(): string
    {
        return [
            'draft'    => 'Belum Diajukan',
            'diajukan' => 'Menunggu Verifikasi',
            'diterima' => 'Diterima',
            'ditolak'  => 'Ditolak',
        ][$this->status] ?? $this->status;
    }

    /** Kelas badge Bootstrap */
    public function statusBadge(): string
    {
        return [
            'draft'    => 'secondary',
            'diajukan' => 'warning',
            'diterima' => 'success',
            'ditolak'  => 'danger',
        ][$this->status] ?? 'secondary';
    }
}
