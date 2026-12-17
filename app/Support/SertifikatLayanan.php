<?php

namespace App\Support;

use App\Models\Bidang;
use App\Models\LaporanAkhir;
use App\Models\NilaiAkhir;
use App\Models\Pendaftaran;
use App\Models\ProfilMagang;
use App\Models\Sertifikat;
use App\Models\SertifikatTemplate;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Logika sertifikat: syarat penerbitan, penerbitan (nomor + data yang dikunci), dan pembuatan PDF.
 *
 * Desain sertifikat (kop: logo, judul, "Diberikan kepada") diunggah admin sebagai gambar latar. Sistem mencetak
 * sisanya: nama, masa magang, hasil, tanggal, jabatan dan nama Senior Manajer. Nomor dicatat tetapi tidak dicetak.
 *
 * Syarat peserta mendapat sertifikat: laporan akhir sudah diunggah dan nilai akhir sudah diberikan mentor.
 * Penempatan bidang dan desain sertifikat dikelola admin dan tidak lagi ditampilkan sebagai syarat peserta;
 * bila desain belum ada, peserta hanya tidak bisa melihat/mengunduh PDF-nya (lihat 'desain_siap').
 */
class SertifikatLayanan
{
    /** Ukuran A4 landscape dalam point (dompdf). */
    public const LEBAR  = 841.89;
    public const TINGGI = 595.28;

    /** @return array{daftar: array, lengkap: bool, terpenuhi: int, total: int, profil: ?ProfilMagang, template: ?SertifikatTemplate} */
    public static function syarat(User $peserta): array
    {
        $profil   = ProfilMagang::with('bidang')->where('user_id', $peserta->id)->first();
        $template = SertifikatTemplate::aktif();

        $daftar = [
            'laporan' => [
                'label' => 'Laporan akhir sudah diunggah',
                'ok'    => LaporanAkhir::where('user_id', $peserta->id)->exists(),
                'info'  => 'Unggah laporan akhir di menu Laporan Akhir.',
            ],
            'nilai' => [
                'label' => 'Nilai akhir sudah diberikan mentor',
                'ok'    => NilaiAkhir::where('user_id', $peserta->id)->exists(),
                'info'  => 'Menunggu mentor pembimbing memberi nilai.',
            ],
        ];

        $terpenuhi = collect($daftar)->where('ok', true)->count();

        return [
            'daftar'    => $daftar,
            'lengkap'   => $terpenuhi === count($daftar),
            'terpenuhi' => $terpenuhi,
            'total'     => count($daftar),
            'profil'    => $profil,
            'template'  => $template,
            // Desain sertifikat siap dipakai (admin sudah mengunggah dan filenya ada)
            'desain_siap' => (bool) ($template && Berkas::ada($template->file_path)),
        ];
    }

    /** Nama resmi di sertifikat: nama lengkap saat mendaftar, bila tidak ada pakai nama akun. */
    public static function namaPeserta(User $peserta): string
    {
        return trim((string) Pendaftaran::where('user_id', $peserta->id)->value('nama_lengkap')) ?: $peserta->name;
    }

    /**
     * Terbitkan sertifikat untuk peserta (sekali saja). Nomor urut per tahun dibuat di dalam transaksi
     * dengan mengunci baris desain, dan nama/bidang/periode dikunci pada saat penerbitan.
     * Syarat harus sudah dicek oleh pemanggil.
     */
    public static function terbitkan(User $peserta): Sertifikat
    {
        return DB::transaction(function () use ($peserta) {
            $template = SertifikatTemplate::lockForUpdate()->latest('id')->first();

            $ada = Sertifikat::where('user_id', $peserta->id)->first();
            if ($ada) {
                return $ada;
            }

            $profil = ProfilMagang::with('bidang')->where('user_id', $peserta->id)->firstOrFail();

            $tahun  = (int) now()->format('Y');
            $urut   = (int) Sertifikat::where('tahun', $tahun)->max('urut') + 1;
            $awalan = $template?->awalan_nomor ?: 'SERT-PLN';

            return Sertifikat::create([
                'user_id'        => $peserta->id,
                'nomor'          => sprintf('%s/%d/%04d', $awalan, $tahun, $urut),
                'nama'           => self::namaPeserta($peserta),
                'bidang'         => $profil->bidang?->nama_bidang ?? '-',
                'tgl_mulai'      => $profil->tgl_mulai,
                'tgl_selesai'    => $profil->tgl_selesai,
                'tahun'          => $tahun,
                'urut'           => $urut,
                'diterbitkan_at' => now(),
            ]);
        });
    }

    /** Kota dan penandatangan di blok tanda tangan. */
    public const KOTA       = 'Pekanbaru';
    public const JABATAN    = 'SENIOR MANAGER';
    public const UNIT       = 'PT PLN (PERSERO) UNIT INDUK DISTRIBUSI RIAU DAN KEPULAUAN RIAU';
    public const KEGIATAN   = 'Telah Melaksanakan Praktek Kerja Lapangan pada PT PLN (Persero) Unit Induk Distribusi Riau dan Kepulauan Riau';

    /**
     * Isi sertifikat dari sertifikat yang sudah terbit. Otomatis: nama, masa magang, hasil (dari nilai akhir),
     * tanggal (hari sertifikat dilihat/diunduh), jabatan (Senior Manager + nama bidang) dan nama Senior Manajer
     * (diisi di menu Bidang).
     */
    public static function data(Sertifikat $s): array
    {
        $bidang = ProfilMagang::with('bidang')->where('user_id', $s->user_id)->first()?->bidang;
        $predikat = NilaiAkhir::where('user_id', $s->user_id)->value('predikat');

        return self::susun(
            $s->nama,
            $s->tgl_mulai,
            $s->tgl_selesai,
            $predikat ? NilaiAkhir::labelPredikat($predikat) : null,
            $bidang?->nama_bidang ?? $s->bidang,
            $bidang?->nama_senior_manajer
        );
    }

    /** Data contoh untuk pratinjau desain di halaman admin: memakai bidang pertama yang sudah diisi nama Senior Manajer-nya. */
    public static function dataContoh(SertifikatTemplate $t): array
    {
        $bidang = Bidang::whereNotNull('nama_senior_manajer')->where('nama_senior_manajer', '!=', '')->orderBy('nama_bidang')->first();

        return self::susun(
            'Nama Lengkap Peserta Magang',
            Carbon::now()->startOfMonth(),
            Carbon::now()->startOfMonth()->addMonths(3)->subDay(),
            'Sangat Baik',
            $bidang?->nama_bidang ?? 'Niaga dan Manajemen Pelanggan',
            $bidang?->nama_senior_manajer ?: 'Nama Senior Manajer'
        );
    }

    private static function susun(string $nama, $mulai, $selesai, ?string $hasil, ?string $bidang, ?string $senior): array
    {
        $tgl = fn ($t) => $t ? Carbon::parse($t)->locale('id')->translatedFormat('d F Y') : '-';

        return [
            'nama'     => mb_strtoupper($nama),
            'kegiatan' => self::KEGIATAN,
            'periode'  => 'Terhitung mulai tanggal ' . $tgl($mulai) . ' sampai dengan ' . $tgl($selesai),
            'hasil'    => $hasil ? 'Dengan hasil “' . $hasil . '”' : '',
            'tanggal'  => self::KOTA . ', ' . Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y'),
            'jabatan'  => trim(self::JABATAN . ' ' . mb_strtoupper((string) $bidang)),
            'unit'     => self::UNIT,
            'senior'   => mb_strtoupper(trim((string) $senior)),
        ];
    }

    public static function teksPeriode($mulai, $selesai): string
    {
        if (! $mulai || ! $selesai) {
            return '';
        }

        $fmt = fn ($t) => Carbon::parse($t)->locale('id')->translatedFormat('j F Y');

        return 'Periode magang: ' . $fmt($mulai) . ' s.d. ' . $fmt($selesai);
    }

    /** Buat PDF sertifikat: gambar desain (Canva) sebagai latar + nama peserta pada posisi yang diatur admin. */
    public static function pdf(array $data, SertifikatTemplate $t)
    {
        abort_unless(Berkas::ada($t->file_path), 404, 'File desain sertifikat tidak ditemukan. Unggah ulang desain.');

        // Gambar latar beresolusi tinggi butuh memori besar saat dirender dompdf
        @ini_set('memory_limit', '512M');

        $ext   = strtolower(pathinfo($t->file_path, PATHINFO_EXTENSION));
        $mime  = $ext === 'png' ? 'image/png' : 'image/jpeg';
        $latar = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents(Berkas::lokasi($t->file_path)));

        // Kotak nama selebar halaman dikurangi 40pt di tiap sisi, titik tengahnya di pos_nama_x (% dari kiri)
        $lebarKotak = self::LEBAR - 80;
        $xTengah    = ((float) ($t->pos_nama_x ?? 50) / 100) * self::LEBAR;
        $huruf      = SertifikatTemplate::HURUF[$t->huruf_nama ?? 'serif'] ?? SertifikatTemplate::HURUF['serif'];

        // Nama panjang dikecilkan agar tidak keluar halaman
        $panjang = mb_strlen($data['nama']);
        $faktor  = $panjang > 48 ? 0.55 : ($panjang > 36 ? 0.7 : ($panjang > 24 ? 0.85 : 1));

        return Pdf::loadView('magang.sertifikat.pdf', [
            'latar'         => $latar,
            'lebar'         => self::LEBAR,
            'tinggi'        => self::TINGGI,
            'warna'         => $t->warna,
            'data'          => $data,
            'yNama'         => round(((float) $t->pos_nama / 100) * self::TINGGI, 2),
            'xNama'         => round($xTengah - $lebarKotak / 2, 2),
            'lebarKotak'    => round($lebarKotak, 2),
            'hurufNama'     => $huruf[1],
            'ukuranNama'    => round($t->ukuran_nama * $faktor, 1),
            'ukuranTeks'    => max(8, (int) ($t->ukuran_teks ?: 12)),
            'yIsi'          => round(((float) ($t->pos_isi ?? 58) / 100) * self::TINGGI, 2),
            'yTtd'          => round(((float) ($t->pos_ttd ?? 71) / 100) * self::TINGGI, 2),
            'xTengah'       => round($xTengah, 2),
            'lebarGaris'    => round(self::LEBAR * 0.6, 2),
        ])->setPaper('a4', 'landscape');
    }
}
