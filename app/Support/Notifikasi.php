<?php

namespace App\Support;

use App\Console\Commands\NonaktifkanAkunSelesai;
use App\Models\KartuAkses;
use App\Models\KartuAksesPengajuan;
use App\Models\KonfigurasiAbsensi;
use App\Models\PembimbingMagang;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\ProfilMagang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sumber tunggal notifikasi di lonceng navbar, untuk semua role
 * (superadmin, admin, k3, mentor, magang).
 *
 * Notifikasi dihitung dari kondisi data saat ini (bukan disimpan), jadi otomatis hilang
 * begitu urusannya selesai. Tiap item berbentuk:
 *   ['ikon' => 'fa-...', 'warna' => 'warning|danger|info|success', 'judul' => '...', 'teks' => '...', 'url' => '...']
 */
class Notifikasi
{
    /** @return array<int, array{ikon:string, warna:string, judul:string, teks:string, url:string}> */
    public static function untuk(?User $user): array
    {
        if (! $user) {
            return [];
        }

        try {
            return match ($user->role) {
                'peserta'    => self::magang($user),
                'magang'     => self::magang($user),
                'mentor'     => self::mentor($user),
                'k3'         => self::k3(),
                'admin'      => self::admin(),
                'superadmin' => self::admin(),
                default      => [],
            };
        } catch (Throwable $e) {
            // Lonceng tidak boleh merusak halaman bila ada tabel/kolom yang belum siap.
            report($e);

            return [];
        }
    }

    /**
     * Angka badge di menu sidebar. Memakai kriteria yang sama dengan lonceng, jadi angkanya selalu sejalan.
     *
     * @return array{ditempatkan:int, dinilai:int, kartu:int}
     */
    public static function badgeSidebar(?User $user): array
    {
        $hasil = ['ditempatkan' => 0, 'dinilai' => 0, 'kartu' => 0];

        if (! $user) {
            return $hasil;
        }

        try {
            $hariIni = Carbon::now('Asia/Jakarta')->startOfDay()->toDateString();

            // Admin & superadmin: peserta diterima yang bidang / mentornya belum diisi
            if (in_array($user->role, ['admin', 'superadmin'], true)) {
                $hasil['ditempatkan'] = Pendaftaran::where('status', 'diterima')
                    ->whereDoesntHave('user.profilMagang', fn ($q) => $q->whereNotNull('bidang_id')->whereNotNull('mentor_pembimbing_id'))
                    ->count();
            }

            // Mentor: peserta bimbingan yang sudah selesai magang tetapi belum dinilai
            if ($user->role === 'mentor' && ($pembimbing = PembimbingMagang::cari($user))) {
                $hasil['dinilai'] = DB::table('profil_magang as p')
                    ->join('users as u', 'u.id', '=', 'p.user_id')
                    ->where('p.mentor_pembimbing_id', $pembimbing->id)
                    ->whereDate('p.tgl_selesai', '<', $hariIni)
                    ->where('u.status', 'active')
                    ->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from('nilai_akhirs as n')->whereColumn('n.user_id', 'p.user_id'))
                    ->whereExists(fn ($s) => $s->select(DB::raw(1))->from('laporan_akhirs as l')->whereColumn('l.user_id', 'p.user_id'))
                    ->count();
            }

            // K3: kartu yang masa berlakunya habis tetapi belum dikembalikan
            if ($user->role === 'k3') {
                $hasil['kartu'] = KartuAkses::where('status', 'aktif')
                    ->whereDate('berlaku_sampai', '<', $hariIni)
                    ->count();
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $hasil;
    }

    private static function item(string $ikon, string $warna, string $judul, string $teks, string $url): array
    {
        return compact('ikon', 'warna', 'judul', 'teks', 'url');
    }

    /* ------------------------------------------------------------------ */
    /*  Peserta magang                                                     */
    /* ------------------------------------------------------------------ */

    /** Pengumuman yang belum ditandai "Mengerti" oleh pengguna: tampil sebagai pengingat di lonceng. */
    private static function pengumumanBaru(User $user): array
    {
        $untuk = Pengumuman::untukPengguna($user);

        if (! $untuk) {
            return [];
        }

        $url = $user->role === 'peserta' ? route('pendaftaran.index') : route('dashboard');

        return Pengumuman::aktifUntuk($untuk)->belumDibaca($user->id)->take(5)->get()
            ->map(fn ($u) => self::item(
                'fa-bullhorn',
                $u->jenisKelas() === 'info' ? 'info' : $u->jenisKelas(),
                'Pengumuman: ' . $u->judul,
                \Illuminate\Support\Str::limit(strip_tags((string) $u->isi), 90),
                $url
            ))->all();
    }

    private static function magang(User $user): array
    {
        // Pengumuman yang belum dibaca selalu di bagian atas
        $daftar = self::pengumumanBaru($user);

        // Peserta yang belum diterima: kabarkan status pendaftarannya.
        if (! $user->sudahDiterima()) {
            $p = $user->pendaftaran;

            if ($p && $p->status === 'diajukan') {
                $daftar[] = self::item('fa-hourglass-half', 'info', 'Pendaftaran sedang diverifikasi',
                    'Admin sedang memeriksa berkas kamu. Mohon tunggu.', route('pendaftaran.index'));
            } elseif ($p && $p->status === 'ditolak') {
                $daftar[] = self::item('fa-times-circle', 'danger', 'Pendaftaran ditolak',
                    $p->catatan_admin ? 'Catatan admin: '.$p->catatan_admin : 'Perbaiki data lalu ajukan kembali.',
                    route('pendaftaran.index'));
            }

            return $daftar;
        }

        $userId  = $user->id;
        $profil  = ProfilMagang::where('user_id', $userId)->first();
        $hariIni = Carbon::now('Asia/Jakarta')->startOfDay();

        $fase = null;
        $sisa = 0;
        if ($profil && $profil->tgl_mulai && $profil->tgl_selesai) {
            $mulai   = $profil->tgl_mulai->copy()->startOfDay();
            $selesai = $profil->tgl_selesai->copy()->startOfDay();

            if ($hariIni->lt($mulai)) {
                $fase = 'belum';
            } elseif ($hariIni->gt($selesai)) {
                $fase = 'selesai';
            } else {
                $fase = 'berjalan';
                $sisa = (int) round($hariIni->diffInDays($selesai, true));
            }
        }

        // ---- Absensi & logbook hari ini ----
        if ($fase === 'berjalan') {
            $konf    = KonfigurasiAbsensi::ambil();
            $waktu   = now($konf->zona_waktu ?? 'Asia/Jakarta');
            $tanggal = $waktu->toDateString();
            $hariKerja = $waktu->dayOfWeekIso >= 1 && $waktu->dayOfWeekIso <= 5;

            $izinHariIni = DB::table('pengajuan_izins')
                ->where('user_id', $userId)
                ->whereRaw('LOWER(TRIM(status)) = ?', ['disetujui'])
                ->whereRaw('LOWER(TRIM(jenis)) IN (?, ?)', ['izin', 'sakit'])
                ->whereDate('tanggal_mulai', '<=', $tanggal)
                ->whereDate('tanggal_selesai', '>=', $tanggal)
                ->exists();

            $absen = DB::table('absensis')->where('user_id', $userId)->whereDate('tanggal', $tanggal)->first();
            $sudahMasuk  = ! empty($absen?->jam_masuk);
            $sudahKeluar = ! empty($absen?->jam_pulang);
            $sudahLogbook = DB::table('logbooks')->where('user_id', $userId)->whereDate('tanggal', $tanggal)->exists();

            if ($hariKerja && ! $izinHariIni && ! $sudahMasuk) {
                $batas     = substr($konf->jam_masuk, 0, 5);
                $terlambat = $waktu->format('H:i') > $batas;

                $daftar[] = self::item(
                    $terlambat ? 'fa-exclamation-circle' : 'fa-clock',
                    $terlambat ? 'danger' : 'warning',
                    'Belum absen masuk',
                    $terlambat ? 'Kamu belum absen masuk. Status akan tercatat terlambat.' : 'Kamu belum absen masuk hari ini.',
                    route('magang.absensi')
                );
            }

            if ($sudahMasuk && ! $sudahKeluar && ! $sudahLogbook) {
                $daftar[] = self::item('fa-sign-out-alt', 'warning', 'Belum absen keluar',
                    'Isi logbook kegiatan saat absen keluar.', route('magang.absensi'));
            }
        }

        // ---- Laporan akhir, nilai, sertifikat ----
        $laporan    = DB::table('laporan_akhirs')->where('user_id', $userId)->exists();
        $nilai      = DB::table('nilai_akhirs')->where('user_id', $userId)->exists();
        $sertifikat = DB::table('sertifikats')->where('user_id', $userId)->exists();

        if (! $laporan && ($fase === 'selesai' || ($fase === 'berjalan' && $sisa <= \App\Models\LaporanAkhir::HARI_BUKA_SEBELUM_SELESAI))) {
            $daftar[] = self::item('fa-file-upload', $fase === 'selesai' ? 'danger' : 'warning', 'Laporan akhir belum diunggah',
                $fase === 'selesai'
                    ? 'Masa magang sudah selesai. Unggah laporan akhir kamu.'
                    : 'Masa magang tinggal '.$sisa.' hari lagi. Siapkan laporan akhir.',
                route('magang.laporan-akhir'));
        }

        if ($laporan && $nilai && ! $sertifikat) {
            $daftar[] = self::item('fa-certificate', 'success', 'Sertifikat siap diterbitkan',
                'Laporan dan nilai akhir sudah lengkap.', route('magang.sertifikat'));
        }

        // ---- Kartu akses ----
        $pengingat = KartuAkses::pengingat($userId);
        $kartuAktif = KartuAkses::where('user_id', $userId)->where('status', 'aktif')->latest('id')->first();
        $kartuStatus = $kartuAktif ? $kartuAktif->statusEfektif() : null;

        if ($pengingat) {
            if ($pengingat === 'ditolak') {
                [$judul, $teks] = ['Pengajuan kartu akses ditolak', 'Perbaiki datanya lalu ajukan kembali kartu akses kamu.'];
            } elseif ($kartuStatus === 'kedaluwarsa') {
                [$judul, $teks] = ['Kartu akses kedaluwarsa', 'Masa berlaku kartu akses kamu sudah habis. Ajukan kartu yang baru.'];
            } else {
                [$judul, $teks] = ['Kartu akses belum diajukan', 'Ajukan kartu akses supaya sudah bisa dipakai selama magang.'];
            }
            $daftar[] = self::item('fa-id-badge', 'warning', $judul, $teks, route('magang.kartu-akses'));
        } elseif ($kartuStatus === 'kedaluwarsa') {
            $daftar[] = self::item('fa-id-badge', 'warning', 'Kartu akses kedaluwarsa',
                'Kembalikan kartu ke petugas K3.', route('magang.kartu-akses'));
        }

        // ---- Akun akan dinonaktifkan (hitung mundur sejak magang selesai) ----
        // Akun masih aktif HARI hari setelah tgl_selesai, lalu dinonaktifkan sehari sesudahnya
        // (lihat perintah akun:nonaktifkan-selesai).
        if ($fase === 'selesai') {
            $nonaktifPada = $profil->tgl_selesai->copy()->startOfDay()
                ->addDays(NonaktifkanAkunSelesai::HARI)->addDay();
            $sisaAkun = (int) round($hariIni->diffInDays($nonaktifPada, false));

            if ($sisaAkun >= 1 && $sisaAkun <= NonaktifkanAkunSelesai::HARI) {
                $daftar[] = self::item('fa-user-lock', $sisaAkun <= 7 ? 'danger' : 'warning',
                    'Akun akan dinonaktifkan '.$sisaAkun.' hari lagi',
                    'Magang kamu sudah selesai, akun dinonaktifkan pada '.$nonaktifPada->format('d/m/Y')
                        .'. Segera unduh sertifikat.',
                    route('magang.sertifikat'));
            }
        }

        // ---- Izin / sakit yang masih menunggu ----
        $izinMenunggu = DB::table('pengajuan_izins')->where('user_id', $userId)
            ->whereRaw('LOWER(TRIM(status)) = ?', ['menunggu'])->count();

        if ($izinMenunggu > 0) {
            $daftar[] = self::item('fa-file-medical', 'info', 'Izin/sakit menunggu persetujuan',
                $izinMenunggu.' pengajuan menunggu persetujuan mentor. Jangan lupa lapor langsung ke mentor.',
                route('magang.izin'));
        }

        return $daftar;
    }

    /* ------------------------------------------------------------------ */
    /*  Admin                                                              */
    /* ------------------------------------------------------------------ */

    private static function admin(): array
    {
        $daftar = [];

        // ---- Pendaftar menunggu verifikasi: sebut nama pendaftarnya ----
        $pending = Pendaftaran::with('user:id,name')
            ->where('status', 'diajukan')
            ->orderBy('diajukan_at')
            ->get();

        if ($pending->isNotEmpty()) {
            $daftar[] = self::item('fa-user-check', 'danger',
                $pending->count().' pendaftar menunggu verifikasi',
                self::daftarNama($pending->map(fn ($p) => $p->nama_lengkap ?: ($p->user->name ?? '-'))->all())
                    .' perlu diperiksa berkasnya.',
                route('admin.pendaftar.index'));
        }

        // ---- Peserta diterima yang bidang / mentornya belum diisi ----
        $belumDitempatkan = Pendaftaran::with('user:id,name')
            ->where('status', 'diterima')
            ->whereDoesntHave('user.profilMagang', fn ($q) => $q->whereNotNull('bidang_id')->whereNotNull('mentor_pembimbing_id'))
            ->orderBy('diverifikasi_at')
            ->get();

        if ($belumDitempatkan->isNotEmpty()) {
            $daftar[] = self::item('fa-sitemap', 'warning',
                $belumDitempatkan->count().' peserta belum ditempatkan',
                self::daftarNama($belumDitempatkan->map(fn ($p) => $p->nama_lengkap ?: ($p->user->name ?? '-'))->all())
                    .' sudah diterima tetapi belum punya bidang dan mentor.',
                route('admin.penempatan.index'));
        }

        return $daftar;
    }

    /* ------------------------------------------------------------------ */
    /*  Mentor (superadmin ikut melihat izin seluruh peserta)              */
    /* ------------------------------------------------------------------ */

    private static function mentor(User $user): array
    {
        $daftar  = [];
        $isSuper = $user->role === 'superadmin';

        $pembimbing = $isSuper ? null : PembimbingMagang::cari($user);

        if (! $isSuper && ! $pembimbing) {
            return [self::item('fa-user-slash', 'danger', 'Akun belum terhubung ke data pembimbing',
                'Hubungi admin. Email akun login harus sama dengan email pembimbing.', route('profil.edit'))];
        }

        $hariIni = Carbon::now('Asia/Jakarta')->startOfDay();

        // ---- Izin / sakit menunggu: sebut nama pesertanya ----
        if (Schema::hasTable('pengajuan_izins')) {
            $q = DB::table('pengajuan_izins as z')
                ->join('users as u', 'u.id', '=', 'z.user_id')
                ->whereRaw('LOWER(TRIM(z.status)) = ?', ['menunggu'])
                ->orderBy('z.created_at');

            if ($pembimbing) {
                $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('profil_magang as p')
                    ->whereColumn('p.user_id', 'z.user_id')->where('p.mentor_pembimbing_id', $pembimbing->id));
            }

            $izin = $q->get(['u.name', 'z.jenis']);

            if ($izin->isNotEmpty()) {
                $nama = $izin->map(fn ($r) => $r->name.' ('.strtolower(trim((string) $r->jenis)).')')->all();

                $daftar[] = self::item('fa-file-medical', 'danger',
                    $izin->count().' pengajuan izin/sakit menunggu',
                    self::daftarNama($nama).' menunggu persetujuanmu.',
                    route('mentor.izin.index'));
            }
        }

        // Selanjutnya khusus mentor pembimbing (superadmin tidak punya peserta bimbingan sendiri)
        if (! $pembimbing || ! Schema::hasTable('profil_magang')) {
            return $daftar;
        }

        // ---- Peserta yang magangnya hampir selesai (<= 14 hari) ----
        $segera = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.mentor_pembimbing_id', $pembimbing->id)
            ->whereNotNull('p.tgl_selesai')
            ->whereDate('p.tgl_selesai', '>=', $hariIni->toDateString())
            ->whereDate('p.tgl_selesai', '<=', $hariIni->copy()->addDays(14)->toDateString())
            ->where('u.status', 'active')
            ->orderBy('p.tgl_selesai')
            ->get(['u.id', 'u.name', 'p.tgl_selesai']);

        foreach ($segera->take(3) as $r) {
            $selesai = Carbon::parse($r->tgl_selesai)->startOfDay();
            $sisa    = (int) round($hariIni->diffInDays($selesai, true));

            $daftar[] = self::item('fa-hourglass-end', $sisa <= 3 ? 'danger' : 'warning',
                $r->name.' hampir selesai magang',
                ($sisa === 0 ? 'Magang berakhir hari ini' : 'Magang berakhir '.$sisa.' hari lagi')
                    .' ('.$selesai->format('d/m/Y').'). Penilaian dibuka setelah peserta mengunggah laporan akhir.',
                route('mentor.penilaian'));
        }

        if ($segera->count() > 3) {
            $sisaNama = $segera->slice(3)->pluck('name')->all();

            $daftar[] = self::item('fa-hourglass-end', 'info',
                ($segera->count() - 3).' peserta lain segera selesai magang',
                self::daftarNama($sisaNama).' magangnya berakhir dalam 14 hari.',
                route('mentor.anakmagang'));
        }

        // ---- Peserta yang sudah selesai magang tetapi belum dinilai ----
        $belumDinilai = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.mentor_pembimbing_id', $pembimbing->id)
            ->whereDate('p.tgl_selesai', '<', $hariIni->toDateString())
            ->where('u.status', 'active')
            ->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from('nilai_akhirs as n')->whereColumn('n.user_id', 'p.user_id'))
            ->whereExists(fn ($s) => $s->select(DB::raw(1))->from('laporan_akhirs as l')->whereColumn('l.user_id', 'p.user_id'))
            ->orderBy('p.tgl_selesai')
            ->pluck('u.name')
            ->all();

        if ($belumDinilai) {
            $daftar[] = self::item('fa-star-half-alt', 'warning',
                count($belumDinilai).' peserta belum dinilai',
                self::daftarNama($belumDinilai).' sudah mengunggah laporan akhir dan menunggu nilai akhir.',
                route('mentor.penilaian'));
        }

        // ---- Sudah selesai magang tetapi laporan akhir belum diunggah (belum bisa dinilai) ----
        $belumLapor = DB::table('profil_magang as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.mentor_pembimbing_id', $pembimbing->id)
            ->whereDate('p.tgl_selesai', '<', $hariIni->toDateString())
            ->where('u.status', 'active')
            ->whereNotExists(fn ($s) => $s->select(DB::raw(1))->from('laporan_akhirs as l')->whereColumn('l.user_id', 'p.user_id'))
            ->orderBy('p.tgl_selesai')
            ->pluck('u.name')
            ->all();

        if ($belumLapor) {
            $daftar[] = self::item('fa-file-upload', 'info',
                count($belumLapor).' peserta belum mengunggah laporan akhir',
                self::daftarNama($belumLapor).' harus mengunggah laporan akhir sebelum bisa dinilai.',
                route('mentor.penilaian'));
        }

        return $daftar;
    }

    /** Gabungkan nama jadi satu kalimat pendek: "A, B, C dan 2 lainnya". */
    private static function daftarNama(array $nama, int $maks = 3): string
    {
        $nama = array_values(array_filter($nama));

        if (count($nama) <= $maks) {
            return implode(', ', $nama);
        }

        return implode(', ', array_slice($nama, 0, $maks)).' dan '.(count($nama) - $maks).' lainnya';
    }

    /* ------------------------------------------------------------------ */
    /*  Petugas K3                                                         */
    /* ------------------------------------------------------------------ */

    private static function k3(): array
    {
        $daftar  = [];
        $hariIni = Carbon::now('Asia/Jakarta')->startOfDay();

        // ---- Pengajuan kartu menunggu verifikasi: sebut nama dan jenis pengajuannya ----
        $menunggu = KartuAksesPengajuan::with('user:id,name')
            ->where('status', 'diajukan')
            ->orderBy('created_at')
            ->get();

        if ($menunggu->isNotEmpty()) {
            $nama = $menunggu->map(fn ($r) => ($r->user->name ?? '-')
                .' ('.($r->jenis === 'pengganti' ? 'penggantian' : 'kartu baru').')')->all();

            $daftar[] = self::item('fa-id-badge', 'danger',
                $menunggu->count().' pengajuan kartu menunggu verifikasi',
                self::daftarNama($nama).' perlu diperiksa.',
                route('k3.pengajuan'));
        }

        // ---- Kartu sudah kedaluwarsa tetapi belum dikembalikan ----
        $belumKembali = KartuAkses::with('user:id,name')
            ->where('status', 'aktif')
            ->whereDate('berlaku_sampai', '<', $hariIni->toDateString())
            ->orderBy('berlaku_sampai')
            ->get();

        if ($belumKembali->isNotEmpty()) {
            $daftar[] = self::item('fa-undo', 'warning',
                $belumKembali->count().' kartu belum dikembalikan',
                self::daftarNama($belumKembali->map(fn ($k) => $k->user->name ?? '-')->all())
                    .': masa berlaku kartu sudah habis, minta kartunya dikembalikan.',
                route('k3.pemakai'));
        }

        // ---- Kartu segera berakhir (<= 14 hari): sebut nama dan sisa harinya ----
        $segera = KartuAkses::with('user:id,name')
            ->where('status', 'aktif')
            ->whereBetween('berlaku_sampai', [$hariIni->toDateString(), $hariIni->copy()->addDays(14)->toDateString()])
            ->orderBy('berlaku_sampai')
            ->get();

        if ($segera->isNotEmpty()) {
            $nama = $segera->map(function ($k) use ($hariIni) {
                $sisa = (int) round($hariIni->diffInDays(Carbon::parse($k->berlaku_sampai)->startOfDay(), true));

                return ($k->user->name ?? '-').' ('.($sisa === 0 ? 'hari ini' : $sisa.' hari').')';
            })->all();

            $daftar[] = self::item('fa-hourglass-end', 'info',
                $segera->count().' kartu segera berakhir',
                self::daftarNama($nama).' masa berlaku kartunya habis dalam 14 hari.',
                route('k3.pemakai'));
        }

        return $daftar;
    }
}
