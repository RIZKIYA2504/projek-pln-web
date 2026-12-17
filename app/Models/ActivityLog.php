<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $table = 'activity_logs';

    protected $guarded = [];

    /**
     * Model yang dicatat otomatis (tambah / ubah / hapus): class => [nama modul, hanya bila pelakunya admin].
     * Absensi dan Logbook dicatat hanya bila admin/superadmin yang mengubahnya, supaya absen harian
     * peserta tidak membanjiri log.
     */
    public const MODEL = [
        User::class                => ['Akun', false],
        Pendaftaran::class         => ['Pendaftaran', false],
        Periode::class             => ['Periode', false],
        Pengumuman::class          => ['Pengumuman', false],
        Bidang::class              => ['Bidang', false],
        PembimbingMagang::class    => ['Mentor', false],
        ProfilMagang::class        => ['Profil Magang', false],
        NilaiAkhir::class          => ['Nilai Akhir', false],
        LaporanAkhir::class        => ['Laporan Akhir', false],
        Sertifikat::class          => ['Sertifikat', false],
        SertifikatTemplate::class  => ['Desain Sertifikat', false],
        KartuAkses::class          => ['Kartu Akses', false],
        KartuAksesPengajuan::class => ['Pengajuan Kartu', false],
        KonfigurasiAbsensi::class  => ['Konfigurasi Absensi', false],
        PengajuanIzin::class       => ['Pengajuan Izin', false],
        Absensi::class             => ['Absensi', true],
        Logbook::class             => ['Logbook', true],
    ];

    /** Nama kolom yang ramah dibaca di deskripsi log. */
    private const NAMA_KOLOM = [
        'name' => 'Nama', 'email' => 'Email', 'role' => 'Role', 'status' => 'Status', 'jenis' => 'Jenis',
        'alasan' => 'Alasan', 'catatan' => 'Catatan', 'catatan_k3' => 'Catatan K3', 'catatan_admin' => 'Catatan admin',
        'nomor_kartu' => 'Nomor kartu', 'berlaku_mulai' => 'Berlaku mulai', 'berlaku_sampai' => 'Berlaku sampai',
        'diverifikasi_oleh' => 'Diverifikasi oleh', 'diverifikasi_at' => 'Waktu verifikasi', 'diajukan_at' => 'Waktu pengajuan',
        'diterbitkan_oleh' => 'Diterbitkan oleh', 'dibuat_oleh' => 'Dibuat oleh', 'user_id' => 'Pemilik',
        'bidang_id' => 'Bidang', 'mentor_pembimbing_id' => 'Mentor', 'periode_id' => 'Periode', 'pengajuan_id' => 'Pengajuan',
        'nama_lengkap' => 'Nama lengkap', 'jenjang' => 'Jenjang', 'pos_nama_x' => 'Posisi nama (kiri-kanan)', 'huruf_nama' => 'Jenis huruf nama', 'untuk' => 'Ditujukan untuk', 'nim' => 'NIM/NIS', 'institusi' => 'Sekolah/Kampus', 'kampus' => 'Sekolah/Kampus', 'jurusan' => 'Jurusan',
        'no_hp' => 'No. HP', 'alamat' => 'Alamat', 'tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai',
        'tgl_mulai' => 'Tanggal mulai', 'tgl_selesai' => 'Tanggal selesai', 'tanggal' => 'Tanggal',
        'jam_masuk' => 'Jam masuk', 'jam_pulang' => 'Jam pulang', 'nama_bidang' => 'Nama bidang', 'kuota' => 'Kuota',
        'tanggal_buka' => 'Tanggal buka', 'tanggal_tutup' => 'Tanggal tutup', 'aktif' => 'Aktif', 'tampil' => 'Ditampilkan',
        'judul' => 'Judul', 'isi' => 'Isi', 'nilai' => 'Nilai', 'nomor' => 'Nomor', 'nama' => 'Nama', 'keterangan' => 'Keterangan',
        'nama_aktivitas' => 'Aktivitas',
        'nama_lokasi' => 'Nama lokasi', 'latitude' => 'Latitude', 'longitude' => 'Longitude', 'radius_meter' => 'Radius (m)',
        'jam_keluar' => 'Jam keluar', 'jam_keluar_jumat' => 'Jam keluar Jumat', 'diverifikasi_at' => 'Waktu verifikasi',
    ];

    /** Kolom yang berisi id akun: ditampilkan sebagai nama akunnya. */
    private const KOLOM_AKUN = ['user_id', 'diverifikasi_oleh', 'diterbitkan_oleh', 'dibuat_oleh'];

    /** Kolom relasi lain => [tabel, kolom nama]. */
    private const KOLOM_RELASI = [
        'bidang_id'            => ['bidang', 'nama_bidang'],
        'mentor_pembimbing_id' => ['pembimbing_magangs', 'name'],
        'periode_id'           => ['periodes', 'nama'],
    ];

    /** Kolom bernilai ya/tidak. */
    private const KOLOM_BOOLEAN = ['aktif', 'tampil'];

    /** Kolom yang tidak pernah disimpan ke log. */
    private const ABAIKAN = ['password', 'remember_token', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return [
            'data_lama'  => 'array',
            'data_baru'  => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Catat satu aktivitas. Tidak pernah melempar error supaya tidak mengganggu proses utama. */
    public static function catat(
        string $aksi,
        string $deskripsi,
        ?string $modul = null,
        ?Model $subjek = null,
        ?array $lama = null,
        ?array $baru = null,
        ?Authenticatable $user = null,
    ): void {
        static $tabelAda = null;

        try {
            $tabelAda ??= Schema::hasTable('activity_logs');
            if (! $tabelAda) {
                return;
            }

            $user ??= Auth::user();
            $req = app()->runningInConsole() ? null : request();

            static::create([
                'user_id'     => $user?->getAuthIdentifier(),
                'user_nama'   => $user?->name,
                'role'        => $user?->role,
                'aksi'        => $aksi,
                'modul'       => $modul,
                'deskripsi'   => $deskripsi,
                'subjek_tipe' => $subjek ? class_basename($subjek) : null,
                'subjek_id'   => $subjek?->getKey(),
                'data_lama'   => $lama,
                'data_baru'   => $baru,
                'ip_address'  => $req?->ip(),
                'user_agent'  => $req ? Str::limit((string) $req->userAgent(), 250, '') : null,
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Dipanggil dari listener event Eloquent (lihat AppServiceProvider). */
    public static function dariModel(string $peristiwa, Model $model): void
    {
        $pengaturan = self::MODEL[$model::class] ?? null;
        if (! $pengaturan) {
            return;
        }

        [$modul, $hanyaAdmin] = $pengaturan;
        $user = Auth::user();

        if ($hanyaAdmin && (! $user || ! in_array($user->role, ['superadmin', 'admin'], true))) {
            return;
        }

        $label = self::labelModel($model);
        $aksi  = ['created' => 'tambah', 'updated' => 'ubah', 'deleted' => 'hapus'][$peristiwa] ?? $peristiwa;
        $lama  = $baru = null;

        if ($peristiwa === 'updated') {
            $perubahan = Arr::except($model->getChanges(), self::ABAIKAN);
            if (! $perubahan) {
                return;
            }

            $baru = self::bersihkan($perubahan);
            $lama = self::bersihkan(Arr::only($model->getOriginal(), array_keys($perubahan)));

            $ringkas = collect($baru)
                ->map(fn ($v, $k) => self::namaKolom($k).': '.self::teks($lama[$k] ?? null, $k).' → '.self::teks($v, $k))
                ->take(5)
                ->implode('; ');

            $deskripsi = "Mengubah {$modul} {$label} ({$ringkas})";
        } elseif ($peristiwa === 'created') {
            $baru      = self::bersihkan(Arr::except($model->getAttributes(), self::ABAIKAN));
            $deskripsi = "Menambah {$modul}: {$label}";
        } else {
            $lama      = self::bersihkan(Arr::except($model->getAttributes(), self::ABAIKAN));
            $deskripsi = "Menghapus {$modul}: {$label}";
        }

        self::catat($aksi, $deskripsi, $modul, $model, $lama, $baru, $user);
    }

    /**
     * Nama yang mudah dibaca untuk sebuah data, tanpa id mentah: nama/judul/nomor datanya,
     * atau "milik <nama pemilik>" bila datanya punya pemilik (peserta), ditambah tanggal bila ada.
     */
    private static function labelModel(Model $model): string
    {
        foreach (['nama_lengkap', 'nama', 'name', 'nama_bidang', 'nama_desain', 'nama_lokasi', 'judul', 'nomor_kartu', 'nomor'] as $kolom) {
            $nilai = $model->getAttribute($kolom);
            if (filled($nilai)) {
                $teks = Str::limit((string) $nilai, 60);

                // Akun: sertakan email supaya tidak tertukar dengan nama yang sama
                if ($model instanceof User && filled($model->email)) {
                    $teks .= ' ('.$model->email.')';
                }

                return $teks;
            }
        }

        if ($model instanceof User) {
            return (string) $model->email;
        }

        $pemilik = $model->getAttribute('user_id') ? self::namaAkun($model->getAttribute('user_id')) : null;
        $tanggal = filled($model->getAttribute('tanggal')) ? self::tanggal($model->getAttribute('tanggal')) : null;

        if ($pemilik) {
            return 'milik '.$pemilik.($tanggal ? ' ('.$tanggal.')' : '');
        }

        return $tanggal ?: 'nomor '.$model->getKey();
    }

    private static function namaKolom(string $kolom): string
    {
        return self::NAMA_KOLOM[$kolom] ?? Str::of($kolom)->replaceLast('_id', '')->headline()->toString();
    }

    private static function namaAkun(mixed $id): ?string
    {
        static $cache = [];

        if (! is_numeric($id)) {
            return null;
        }

        try {
            return $cache[$id] ??= DB::table('users')->where('id', $id)->value('name');
        } catch (\Throwable) {
            return null;
        }
    }

    private static function tanggal(mixed $v): string
    {
        try {
            $s = (string) $v;

            return \Illuminate\Support\Carbon::parse($s)->format(strlen($s) > 10 ? 'd/m/Y H:i' : 'd/m/Y');
        } catch (\Throwable) {
            return (string) $v;
        }
    }

    private static function bersihkan(array $data): array
    {
        return collect($data)->map(function ($v) {
            if ($v instanceof \DateTimeInterface) {
                return $v->format('Y-m-d H:i:s');
            }
            if (is_array($v) || is_object($v)) {
                return Str::limit(json_encode($v), 300);
            }

            return is_string($v) ? Str::limit($v, 300) : $v;
        })->all();
    }

    /** Nilai yang ramah dibaca: id akun/relasi jadi nama, tanggal jadi d/m/Y, status jadi huruf kapital di awal. */
    private static function teks(mixed $v, ?string $kolom = null): string
    {
        if ($v === null || $v === '') {
            return '-';
        }

        if ($kolom) {
            if (in_array($kolom, self::KOLOM_AKUN, true)) {
                return self::namaAkun($v) ?? 'akun dihapus';
            }

            if (isset(self::KOLOM_RELASI[$kolom]) && is_numeric($v)) {
                [$tabel, $nama] = self::KOLOM_RELASI[$kolom];

                try {
                    return DB::table($tabel)->where('id', $v)->value($nama) ?? 'data dihapus';
                } catch (\Throwable) {
                    return (string) $v;
                }
            }

            if (in_array($kolom, self::KOLOM_BOOLEAN, true)) {
                return $v ? 'Ya' : 'Tidak';
            }

            if (in_array($kolom, ['status', 'jenis', 'role'], true) && is_string($v)) {
                return Str::headline($v);
            }
        }

        if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $v)) {
            return self::tanggal($v);
        }

        return Str::limit((string) $v, 40);
    }

    /** Warna badge Bootstrap untuk tiap jenis aksi. */
    public function badge(): string
    {
        return [
            'login'       => 'success',
            'logout'      => 'secondary',
            'login_gagal' => 'danger',
            'tambah'      => 'primary',
            'ubah'        => 'warning',
            'hapus'       => 'danger',
            'backup'      => 'info',
            'restore'     => 'dark',
            'unduh'       => 'info',
        ][$this->aksi] ?? 'light';
    }
}
