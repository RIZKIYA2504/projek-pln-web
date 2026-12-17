<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BidangController;
use App\Http\Controllers\Admin\KelolaDataController;
use App\Http\Controllers\Admin\KonfigurasiAbsensiController;
use App\Http\Controllers\Admin\LaporanAkhirController as AdminLaporanAkhirController;
use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\PendaftarController;
use App\Http\Controllers\Admin\PenempatanController;
use App\Http\Controllers\Admin\PengumumanController;
use App\Http\Controllers\Admin\PeriodeController;
use App\Http\Controllers\Admin\PesertaController;
use App\Http\Controllers\Admin\RekapAbsenController;
use App\Http\Controllers\Admin\RekapPenilaianController;
use App\Http\Controllers\Admin\RiwayatMagangController;
use App\Http\Controllers\Admin\SertifikatController as AdminSertifikatController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfilController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\K3\DashboardController as K3DashboardController;
use App\Http\Controllers\K3\PemakaiKartuController;
use App\Http\Controllers\K3\RiwayatPemakaiController;
use App\Http\Controllers\PengumumanDibacaController;
use App\Http\Controllers\K3\PengajuanKartuController;
use App\Http\Controllers\Magang\AbsensiController as MagangAbsensiController;
use App\Http\Controllers\Magang\DashboardController as MagangDashboardController;
use App\Http\Controllers\Magang\IzinController as MagangIzinController;
use App\Http\Controllers\Magang\RiwayatAbsensiController as MagangRiwayatAbsensiController;
use App\Http\Controllers\Magang\KartuAksesController;
use App\Http\Controllers\Magang\LaporanAkhirController;
use App\Http\Controllers\Magang\LogbookController;
use App\Http\Controllers\Magang\NilaiAkhirController;
use App\Http\Controllers\Magang\PendaftaranController;
use App\Http\Controllers\Magang\SertifikatController as MagangSertifikatController;
use App\Http\Controllers\Mentor\AnakMagangController as MentorAnakMagangController;
use App\Http\Controllers\Mentor\DashboardController as MentorDashboardController;
use App\Http\Controllers\Mentor\IzinController as MentorIzinController;
use App\Http\Controllers\Mentor\LaporanBulananController as MentorLaporanBulananController;
use App\Http\Controllers\Mentor\LogbookController as MentorLogbookController;
use App\Http\Controllers\Mentor\LaporanAkhirController as MentorLaporanAkhirController;
use App\Http\Controllers\Mentor\PenilaianController;
use App\Http\Controllers\Mentor\RiwayatPesertaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', fn () => view('auth.login'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

/* ---------------- Lupa & reset password ---------------- */
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'forgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

/* ---------------- Register ---------------- */
Route::get('/register', fn () => view('auth.register'))->name('register');
Route::post('/register', [AuthController::class, 'register']);

/* ---------------- Dashboard (semua role; peserta dicek di controller) ---------------- */
Route::group(['middleware' => ['auth', 'check_role:superadmin,admin,k3,mentor,magang,peserta']], function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

/* ---------------- Pendaftaran magang (peserta) ---------------- */
Route::group(['middleware' => ['auth', 'check_role:peserta,magang']], function () {
    // Tombol "Mengerti" pada pengumuman (dicatat per pengguna)
    Route::post('/pengumuman/mengerti', [PengumumanDibacaController::class, 'store'])->name('pengumuman.mengerti');

    Route::get('/pendaftaran', [PendaftaranController::class, 'index'])->name('pendaftaran.index');
    Route::post('/pendaftaran', [PendaftaranController::class, 'simpan'])->name('pendaftaran.simpan');
});

// Lihat berkas: pemilik atau admin (dicek di controller)
Route::get('/berkas/{pendaftaran}/{jenis}', [PendaftaranController::class, 'berkas'])
    ->middleware('auth')->name('berkas.lihat');

/* ---------------- Peserta magang yang sudah diterima (dari proyek KP) ---------------- */
Route::middleware(['auth', 'check_role:magang', 'diterima'])
    ->prefix('magang')
    ->name('magang.')
    ->group(function () {

        // Dashboard (ringkasan) dan Absensi adalah dua halaman terpisah
        Route::get('/', [MagangDashboardController::class, 'index'])->name('index');
        Route::get('/absensi', [MagangAbsensiController::class, 'absensi'])->name('absensi');

        // Absensi masuk dan keluar
        Route::post('/absensi/masuk', [MagangAbsensiController::class, 'absenMasuk'])->name('absensi.masuk');
        Route::post('/absensi/keluar', [MagangAbsensiController::class, 'absenKeluar'])->name('absensi.keluar');

        // Izin / sakit
        Route::get('/izin', [MagangIzinController::class, 'indexIzin'])->name('izin');
        Route::get('/izin/form', [MagangIzinController::class, 'formIzin'])->name('izin.form');
        Route::get('/izin/unduh', [MagangIzinController::class, 'unduhIzin'])->name('izin.unduh');
        Route::post('/izin', [MagangIzinController::class, 'storeIzin'])->name('izin.store');
        Route::get('/izin/bukti/{id}', [MagangIzinController::class, 'lihatBukti'])->name('izin.bukti');

        // Riwayat absensi + PDF
        Route::get('/riwayat', [MagangRiwayatAbsensiController::class, 'riwayat'])->name('riwayat');
        Route::get('/riwayat-absensi/pdf', [MagangRiwayatAbsensiController::class, 'cetakLaporanBulanan'])->name('riwayat.pdf');

        // Logbook + PDF
        Route::get('/logbook', [LogbookController::class, 'index'])->name('logbook');
        Route::get('/logbook/pdf', [LogbookController::class, 'cetakPdf'])->name('logbook.pdf');

        // Laporan akhir: peserta mengunggah / mengganti laporannya sendiri
        Route::get('/laporan-akhir', [LaporanAkhirController::class, 'index'])->name('laporan-akhir');
        Route::post('/laporan-akhir', [LaporanAkhirController::class, 'simpan'])->name('laporan-akhir.simpan');

        // Sertifikat: syarat laporan akhir + nilai akhir + bidang + desain dari admin; terbitkan lalu lihat/unduh PDF
        Route::get('/sertifikat', [MagangSertifikatController::class, 'index'])->name('sertifikat');
        Route::post('/sertifikat/terbitkan', [MagangSertifikatController::class, 'terbitkan'])->name('sertifikat.terbitkan');
        Route::get('/sertifikat/pdf', [MagangSertifikatController::class, 'pdf'])->name('sertifikat.pdf');

        // Kartu akses: peserta mengajukan kartu (baru / penggantian), membatalkan pengajuan yang menunggu
        Route::get('/kartu-akses', [KartuAksesController::class, 'index'])->name('kartu-akses');
        Route::post('/kartu-akses', [KartuAksesController::class, 'ajukan'])->name('kartu-akses.ajukan');
        Route::delete('/kartu-akses/{pengajuan}', [KartuAksesController::class, 'batal'])->name('kartu-akses.batal');

        // Nilai akhir: peserta hanya melihat nilai dari mentornya
        Route::get('/nilai-akhir', [NilaiAkhirController::class, 'index'])->name('nilai-akhir');
    });

/* ---------------- Area Mentor / Pembimbing (dari proyek KP, role admin kp -> mentor) ---------------- */
Route::middleware(['auth', 'check_role:mentor,superadmin'])
    ->prefix('mentor')
    ->name('mentor.')
    ->group(function () {

        Route::get('/', [MentorDashboardController::class, 'index'])->name('dashboard');

        // Logbook peserta
        Route::get('/logbook', [MentorLogbookController::class, 'logbook'])->name('logbook');
        Route::get('/logbook/unduh', [MentorLogbookController::class, 'unduhLogbook'])->name('logbook.unduh');
        Route::get('/logbook/{id}', [MentorLogbookController::class, 'logbookDetail'])->name('logbookdetail');

        // Pengajuan izin peserta
        Route::get('/izin', [MentorIzinController::class, 'izinIndex'])->name('izin.index');
        Route::get('/izin/unduh', [MentorIzinController::class, 'unduhIzin'])->name('izin.unduh');
        Route::post('/izin/{id}/setujui', [MentorIzinController::class, 'setujuiIzin'])->name('izin.setujui');
        Route::post('/izin/{id}/tolak', [MentorIzinController::class, 'tolakIzin'])->name('izin.tolak');
        Route::get('/izin/{id}/bukti', [MentorIzinController::class, 'lihatBuktiIzin'])->name('izin.bukti');

        // Laporan bulanan
        Route::get('/laporan-bulanan', [MentorLaporanBulananController::class, 'laporanIndex'])->name('laporan.index');
        Route::get('/laporan-bulanan/cetak', [MentorLaporanBulananController::class, 'laporanCetak'])->name('laporan.cetak');
        Route::get('/laporan-bulanan/unduh', [MentorLaporanBulananController::class, 'unduhLaporan'])->name('laporan.unduh');

        // Data anak magang
        Route::get('/anak-magang', [MentorAnakMagangController::class, 'anakMagang'])->name('anakmagang');
        Route::get('/anak-magang/unduh', [MentorAnakMagangController::class, 'unduhAnakMagang'])->name('anakmagang.unduh');
        // Detail peserta bimbingan (Data Peserta); rute unduh harus sebelum {peserta}
        Route::get('/anak-magang/{peserta}', [RiwayatPesertaController::class, 'showAktif'])->name('anakmagang.detail');
    });

/* ---------------- Petugas K3: verifikasi pengajuan & data pemakai kartu akses ---------------- */
Route::middleware(['auth', 'check_role:k3'])->prefix('k3')->name('k3.')->group(function () {
    Route::get('/dashboard', [K3DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pengajuan-kartu', [PengajuanKartuController::class, 'index'])->name('pengajuan');
    Route::get('/pengajuan-kartu/{pengajuan}', [PengajuanKartuController::class, 'show'])->name('pengajuan.show');
    Route::post('/pengajuan-kartu/{pengajuan}/setujui', [PengajuanKartuController::class, 'setujui'])->name('pengajuan.setujui');
    Route::post('/pengajuan-kartu/{pengajuan}/tolak', [PengajuanKartuController::class, 'tolak'])->name('pengajuan.tolak');

    // Rute csv harus sebelum {kartu}
    Route::get('/pemakai-kartu', [PemakaiKartuController::class, 'index'])->name('pemakai');
    Route::get('/pemakai-kartu/csv', [PemakaiKartuController::class, 'csv'])->name('pemakai.csv');
    Route::post('/pemakai-kartu/{kartu}/status', [PemakaiKartuController::class, 'ubahStatus'])->name('pemakai.status');
    Route::post('/pemakai-kartu/{kartu}/ganti', [PemakaiKartuController::class, 'ganti'])->name('pemakai.ganti');

    // Riwayat pemakai: kartu yang sudah dikembalikan / hilang / diganti
    Route::get('/riwayat-pemakai', [RiwayatPemakaiController::class, 'index'])->name('riwayat-pemakai');
});

// Riwayat peserta (akun nonaktif) + detail dengan laporan akhir dan nilai: mentor (bimbingannya) dan superadmin.
// Rute statis (unduh) harus sebelum {peserta}.
Route::middleware(['auth', 'check_role:mentor,superadmin'])->prefix('mentor/riwayat-peserta')->name('mentor.riwayat.')->group(function () {
    Route::get('/', [RiwayatPesertaController::class, 'index'])->name('index');
    Route::get('/unduh', [RiwayatPesertaController::class, 'unduh'])->name('unduh');
    Route::get('/{peserta}', [RiwayatPesertaController::class, 'show'])->name('show');
});

// Penilaian peserta: khusus mentor, dan hanya untuk peserta bimbingannya
Route::middleware(['auth', 'check_role:mentor'])->prefix('mentor')->group(function () {
    Route::get('/penilaian', [PenilaianController::class, 'index'])->name('mentor.penilaian');
    Route::get('/penilaian/{peserta}', [PenilaianController::class, 'form'])->name('mentor.penilaian.form');
    Route::post('/penilaian/{peserta}', [PenilaianController::class, 'simpan'])->name('mentor.penilaian.simpan');
});

// Laporan akhir peserta bimbingan (mentor; superadmin melihat semua)
Route::get('/mentor/laporan-akhir', [MentorLaporanAkhirController::class, 'index'])
    ->middleware(['auth', 'check_role:mentor,superadmin'])->name('mentor.laporan-akhir');

// Lihat / unduh berkas laporan akhir: otorisasi (pemilik, mentor pembimbing, admin) dicek di controller
Route::get('/laporan-akhir/{laporan}/unduh', [LaporanAkhirController::class, 'unduh'])
    ->middleware(['auth', 'check_role:superadmin,admin,mentor,magang'])->name('laporan-akhir.unduh');

/* ---------------- Verifikasi pendaftar, periode & pengumuman (admin) ---------------- */
Route::group(['middleware' => ['auth', 'check_role:superadmin,admin'], 'prefix' => 'admin'], function () {
    Route::get('/pendaftar', [PendaftarController::class, 'index'])->name('admin.pendaftar.index');
    Route::get('/pendaftar/{pendaftaran}', [PendaftarController::class, 'show'])->name('admin.pendaftar.show');
    Route::post('/pendaftar/{pendaftaran}/terima', [PendaftarController::class, 'terima'])->name('admin.pendaftar.terima');
    Route::post('/pendaftar/{pendaftaran}/tolak', [PendaftarController::class, 'tolak'])->name('admin.pendaftar.tolak');
    Route::post('/pendaftar/{pendaftaran}/pembimbing', [PendaftarController::class, 'setPembimbing'])->name('admin.pendaftar.pembimbing');

    // Periode pendaftaran + kuota, dan pengumuman untuk peserta
    Route::resource('periode', PeriodeController::class)
        ->except('show')->names('admin.periode')->parameters(['periode' => 'periode']);
    Route::resource('pengumuman', PengumumanController::class)
        ->except('show')->names('admin.pengumuman')->parameters(['pengumuman' => 'pengumuman']);

    // Bidang: tabel + tambah/ubah lewat modal
    Route::resource('bidang', BidangController::class)
        ->only(['index', 'store', 'update'])->names('admin.bidang')->parameters(['bidang' => 'bidang']);
    Route::post('/bidang/{bidang}/mentor', [BidangController::class, 'tambahMentor'])->name('admin.bidang.mentor.tambah');

    // Penempatan & Mentor: admin menentukan bidang dan mentor untuk peserta yang sudah diterima
    Route::get('/penempatan', [PenempatanController::class, 'index'])->name('admin.penempatan.index');
    Route::put('/penempatan/{pendaftaran}', [PenempatanController::class, 'update'])->name('admin.penempatan.update');

    // Data peserta magang (daftar, detail, unduh CSV). Rute csv harus sebelum {peserta}.
    Route::get('/peserta', [PesertaController::class, 'index'])->name('admin.peserta');
    Route::get('/peserta/csv', [PesertaController::class, 'csv'])->name('admin.peserta.csv');
    Route::get('/peserta/{peserta}', [PesertaController::class, 'show'])->name('admin.peserta.show');
    Route::post('/peserta/{peserta}/percepat-selesai', [PesertaController::class, 'percepatSelesai'])->name('admin.peserta.percepat');
    Route::post('/peserta/{peserta}/perlambat-selesai', [PesertaController::class, 'perlambatSelesai'])->name('admin.peserta.perlambat');

    // Riwayat anak magang: peserta dengan akun nonaktif (daftar + unduh CSV)
    Route::get('/riwayat-magang', [RiwayatMagangController::class, 'index'])->name('admin.riwayat-magang');
    Route::get('/riwayat-magang/csv', [RiwayatMagangController::class, 'csv'])->name('admin.riwayat-magang.csv');
    // Detail dari Riwayat Anak Magang: alamat sendiri supaya menu Riwayat tetap menyala di sidebar
    Route::get('/riwayat-magang/{peserta}', [PesertaController::class, 'show'])->name('admin.riwayat-magang.show');

    // Rekap absen seluruh peserta (rekap, rincian harian per peserta, unduh CSV). Rute csv sebelum {peserta}.
    Route::get('/rekap-absen', [RekapAbsenController::class, 'index'])->name('admin.rekap-absen');
    Route::get('/rekap-absen/csv', [RekapAbsenController::class, 'csv'])->name('admin.rekap-absen.csv');
    Route::get('/rekap-absen/{peserta}', [RekapAbsenController::class, 'show'])->name('admin.rekap-absen.show');

    // Pengaturan absensi: jam masuk/keluar dan lokasi GPS kantor
    Route::get('/pengaturan-absen', [KonfigurasiAbsensiController::class, 'edit'])->name('admin.konfigurasi-absen');
    Route::put('/pengaturan-absen', [KonfigurasiAbsensiController::class, 'update'])->name('admin.konfigurasi-absen.update');

    // Sertifikat: desain + pengaturan teks, pratinjau, penerima. Rute statis sebelum {sertifikat}.
    Route::get('/sertifikat', [AdminSertifikatController::class, 'desain'])->name('admin.sertifikat');
    Route::post('/sertifikat', [AdminSertifikatController::class, 'simpan'])->name('admin.sertifikat.simpan');
    Route::get('/sertifikat/preview', [AdminSertifikatController::class, 'preview'])->name('admin.sertifikat.preview');
    Route::get('/sertifikat/gambar', [AdminSertifikatController::class, 'gambar'])->name('admin.sertifikat.gambar');
    Route::get('/sertifikat/penerima', [AdminSertifikatController::class, 'penerima'])->name('admin.sertifikat.penerima');
    Route::get('/sertifikat/{sertifikat}/pdf', [AdminSertifikatController::class, 'pdf'])->name('admin.sertifikat.pdf');
    Route::delete('/sertifikat/{sertifikat}', [AdminSertifikatController::class, 'hapus'])->name('admin.sertifikat.hapus');

    // Laporan akhir seluruh peserta
    Route::get('/laporan-akhir', [AdminLaporanAkhirController::class, 'index'])->name('admin.laporan-akhir');

    // Rekap nilai akhir seluruh peserta (+ unduh CSV)
    Route::get('/rekap-penilaian', [RekapPenilaianController::class, 'index'])->name('admin.rekap-penilaian');
    Route::get('/rekap-penilaian/csv', [RekapPenilaianController::class, 'csv'])->name('admin.rekap-penilaian.csv');
});

/* ---------------- Kelola akun (superadmin) ---------------- */
Route::group(['middleware' => ['auth', 'check_role:superadmin']], function () {
    Route::resource('user', UsersController::class)->only(['index', 'store', 'update']);
});
/* ---------------- Log aktivitas, backup & restore, kelola data (superadmin) ---------------- */
Route::group(['middleware' => ['auth', 'check_role:superadmin'], 'prefix' => 'admin'], function () {
    // Log aktivitas. Rute statis (csv, bersihkan) tidak bentrok karena tidak ada rute dengan parameter.
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('admin.log');
    Route::get('/log-aktivitas/csv', [LogAktivitasController::class, 'csv'])->name('admin.log.csv');
    Route::delete('/log-aktivitas/bersihkan', [LogAktivitasController::class, 'bersihkan'])->name('admin.log.bersihkan');

    // Backup & restore. Nama berkas dibatasi pola aman (tanpa slash / titik ganda).
    Route::get('/backup', [BackupController::class, 'index'])->name('admin.backup');
    Route::post('/backup', [BackupController::class, 'buat'])->name('admin.backup.buat');
    Route::post('/backup/unggah', [BackupController::class, 'unggah'])->name('admin.backup.unggah');
    Route::get('/backup/{berkas}', [BackupController::class, 'unduh'])
        ->where('berkas', '[A-Za-z0-9_\-]+\.(?:sql|zip)')->name('admin.backup.unduh');
    Route::post('/backup/{berkas}/pulihkan', [BackupController::class, 'pulihkan'])
        ->where('berkas', '[A-Za-z0-9_\-]+\.(?:sql|zip)')->name('admin.backup.pulihkan');
    Route::delete('/backup/{berkas}', [BackupController::class, 'hapus'])
        ->where('berkas', '[A-Za-z0-9_\-]+\.(?:sql|zip)')->name('admin.backup.hapus');

    // Kelola data: ubah / hapus baris data (whitelist tabel ada di KelolaDataController)
    Route::get('/kelola-data', [KelolaDataController::class, 'index'])->name('admin.data');
    Route::get('/kelola-data/{tabel}', [KelolaDataController::class, 'tabel'])->name('admin.data.tabel');
    Route::get('/kelola-data/{tabel}/{id}/edit', [KelolaDataController::class, 'edit'])->whereNumber('id')->name('admin.data.edit');
    Route::put('/kelola-data/{tabel}/{id}', [KelolaDataController::class, 'update'])->whereNumber('id')->name('admin.data.update');
    Route::delete('/kelola-data/{tabel}/{id}', [KelolaDataController::class, 'destroy'])->whereNumber('id')->name('admin.data.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::patch('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::get('/profil/foto', [ProfilController::class, 'foto'])->name('profil.foto');

    // Keamanan akun (ganti password)
    Route::get('/profil/keamanan', [ProfilController::class, 'keamanan'])->name('profil.keamanan');
    Route::put('/profil/keamanan', [ProfilController::class, 'keamananUpdate'])->name('profil.keamanan.update');

    // Foto kegiatan logbook: pemilik, mentor pembimbing, atau admin (dicek di controller)
    Route::get('/logbook/{logbook}/foto', [LogbookController::class, 'foto'])
        ->whereNumber('logbook')->name('logbook.foto');
});
/* ---------------- Logout (POST + CSRF) ---------------- */
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');