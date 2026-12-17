<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilMagang extends Model
{
    protected $table = 'profil_magang';

    protected $fillable = [
        'user_id', 'nim', 'kampus', 'jurusan',
        'mentor_pembimbing_id', 'bidang_id', 'tgl_mulai', 'tgl_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tgl_mulai'   => 'date',
            'tgl_selesai' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Bidang tempat peserta ditempatkan (diatur admin di menu Penempatan & Mentor) */
    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }

    /** Mentor pembimbing (baris pembimbing_magangs) */
    public function mentor()
    {
        return $this->belongsTo(PembimbingMagang::class, 'mentor_pembimbing_id');
    }

    /**
     * Satu-satunya tempat data pendaftaran disalin ke profil magang.
     * $timpa = true  : profil disamakan dengan pendaftaran (dipakai saat pendaftar diterima).
     * $timpa = false : profil hanya dibuat bila belum ada; profil yang sudah ada tidak diubah.
     */
    public static function dariPendaftaran(Pendaftaran $p, bool $timpa = true): self
    {
        $data = [
            'nim'         => $p->nim,
            'kampus'      => $p->institusi,
            'jurusan'     => $p->jurusan,
            'tgl_mulai'   => $p->tanggal_mulai,
            'tgl_selesai' => $p->tanggal_selesai,
        ];

        $profil = $timpa
            ? static::updateOrCreate(['user_id' => $p->user_id], $data)
            : static::firstOrCreate(['user_id' => $p->user_id], $data);

        static::naikkanKeMagang($p->user_id);

        return $profil;
    }

    /**
     * Pendaftar (role 'peserta') yang diterima menjadi peserta magang (role 'magang').
     * Semua jalur penerimaan melewati dariPendaftaran(), jadi perubahan role cukup di satu tempat.
     */
    public static function naikkanKeMagang(int $userId): void
    {
        User::where('id', $userId)->where('role', 'peserta')->update(['role' => 'magang']);
    }

    /**
     * Ubah tanggal selesai magang. Tanggal selesai disimpan di dua tabel (pendaftarans dan profil_magang),
     * jadi keduanya diubah bersamaan supaya tidak berbeda: profil_magang dipakai absensi/logbook/izin/sertifikat,
     * pendaftarans dipakai pengecekan NIM.
     */
    public function ubahTanggalSelesai(string $tanggalBaru): void
    {
        $this->update(['tgl_selesai' => $tanggalBaru]);

        $pendaftaran = Pendaftaran::where('user_id', $this->user_id)
            ->where('status', 'diterima')
            ->orderByDesc('tanggal_selesai')
            ->first();

        $pendaftaran?->update(['tanggal_selesai' => $tanggalBaru]);

        // Kartu akses hanya berlaku selama masa magang
        $this->sesuaikanKartuAkses($tanggalBaru);
    }

    /**
     * Kartu akses peserta dipakai selama masa magang. Bila magang selesai lebih awal dari masa berlaku kartu,
     * masa berlaku kartu yang masih aktif dipotong sampai tanggal selesai magang (K3 tetap perlu menerima
     * kartunya kembali). Mengembalikan jumlah kartu yang disesuaikan.
     */
    public function sesuaikanKartuAkses(?string $tanggalSelesai = null): int
    {
        $batas = $tanggalSelesai ?? $this->tgl_selesai?->toDateString();

        if (! $batas) {
            return 0;
        }

        $diubah = 0;

        $kartuLebih = KartuAkses::where('user_id', $this->user_id)
            ->where('status', 'aktif')
            ->whereDate('berlaku_sampai', '>', $batas)
            ->get();

        foreach ($kartuLebih as $kartu) {
            $catatan = trim(($kartu->catatan ? $kartu->catatan."\n" : '')
                .'Masa berlaku disesuaikan otomatis dengan akhir masa magang ('
                .\Illuminate\Support\Carbon::parse($batas)->format('d/m/Y').').');

            $kartu->update([
                'berlaku_mulai'  => $kartu->berlaku_mulai->toDateString() > $batas ? $batas : $kartu->berlaku_mulai->toDateString(),
                'berlaku_sampai' => $batas,
                'catatan'        => $catatan,
            ]);

            $diubah++;
        }

        return $diubah;
    }

    /** Hari ini (WIB) sebelum tanggal mulai magang. */
    public function belumMulai(?string $hari = null): bool
    {
        $hari ??= Periode::hariIni();

        return $this->tgl_mulai !== null && $hari < $this->tgl_mulai->toDateString();
    }

    /** Hari ini (WIB) sudah lewat tanggal selesai magang. */
    public function sudahSelesai(?string $hari = null): bool
    {
        $hari ??= Periode::hariIni();

        return $this->tgl_selesai !== null && $hari > $this->tgl_selesai->toDateString();
    }

    /**
     * Pesan kesalahan bila peserta mencoba absen / izin di luar masa magangnya.
     * null = boleh (di dalam masa magang, atau profil/jadwalnya belum ada).
     */
    public static function pesanDiLuarMasa(int $userId, ?string $hari = null): ?string
    {
        $profil = static::where('user_id', $userId)->first();

        if (! $profil) {
            return null;
        }

        if ($profil->belumMulai($hari)) {
            return 'Masa magang kamu baru dimulai pada '.$profil->tgl_mulai->format('d/m/Y').'.';
        }

        if ($profil->sudahSelesai($hari)) {
            return 'Masa magang kamu sudah berakhir pada '.$profil->tgl_selesai->format('d/m/Y').'.';
        }

        return null;
    }

    /**
     * Status masa magang dari tanggal mulai/selesai, dibanding hari ini (WIB).
     * Hasil: ['label' => ..., 'warna' => kelas badge Bootstrap].
     */
    public static function statusMasa($mulai, $selesai, ?string $hariIni = null): array
    {
        $hariIni ??= now()->toDateString();

        if (! $mulai || ! $selesai) {
            return ['label' => 'Belum ada jadwal', 'warna' => 'secondary'];
        }

        $mulai   = \Illuminate\Support\Carbon::parse($mulai)->toDateString();
        $selesai = \Illuminate\Support\Carbon::parse($selesai)->toDateString();

        if ($hariIni < $mulai) {
            return ['label' => 'Belum mulai', 'warna' => 'info'];
        }

        if ($hariIni > $selesai) {
            return ['label' => 'Selesai', 'warna' => 'dark'];
        }

        return ['label' => 'Aktif', 'warna' => 'success'];
    }
}
