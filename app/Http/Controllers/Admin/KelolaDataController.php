<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Bidang;
use App\Models\KartuAkses;
use App\Models\KartuAksesPengajuan;
use App\Models\KonfigurasiAbsensi;
use App\Models\LaporanAkhir;
use App\Models\Logbook;
use App\Models\NilaiAkhir;
use App\Models\PembimbingMagang;
use App\Models\PengajuanIzin;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Periode;
use App\Models\ProfilMagang;
use App\Models\Sertifikat;
use App\Models\SertifikatTemplate;
use App\Models\User;
use App\Support\AkunLayanan;
use App\Support\Berkas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

/**
 * Kelola Data (khusus superadmin): ubah dan hapus baris data langsung dari menu, tanpa membuka database.
 *
 * Hanya tabel yang terdaftar di TABEL yang bisa dikelola (whitelist). Akun pengguna juga ada di sini, dan
 * di sinilah satu-satunya tempat menghapus akun (Kelola Akun hanya untuk tambah/ubah). Penghapusan akun
 * memakai AkunLayanan sehingga data mentor dan semua data/berkas terkait ikut dibersihkan.
 * Form dibuat otomatis dari struktur kolom tabel, dan semua perubahan lewat model Eloquent sehingga
 * tercatat di Log Aktivitas (termasuk data lama yang dihapus).
 *
 * Kolom 'berkas' = kolom berisi path berkas di storage: tampil read-only, dan berkasnya ikut dihapus
 * dari storage saat barisnya dihapus.
 */
class KelolaDataController extends Controller
{
    private const TABEL = [
        'akun' => [
            'label' => 'Akun Pengguna', 'ikon' => 'fa-users', 'model' => User::class,
            'readonly' => ['email_verified_at'],
            'berkas' => [['foto_profil', 'local']],
            'peringatanHapus' => ' Akun beserta SEMUA data miliknya (absensi, logbook, laporan, kartu, dsb) dan berkasnya ikut terhapus.',
        ],
        'pendaftaran' => [
            'label'  => 'Pendaftaran', 'ikon' => 'fa-user-check', 'model' => Pendaftaran::class,
            'berkas' => [['berkas_surat_pengantar', 'local'], ['berkas_cv', 'local'], ['berkas_transkrip', 'local'], ['berkas_foto', 'local']],
        ],
        'periode'         => ['label' => 'Periode & Kuota', 'ikon' => 'fa-calendar-check', 'model' => Periode::class],
        'pengumuman'      => ['label' => 'Pengumuman', 'ikon' => 'fa-bullhorn', 'model' => Pengumuman::class],
        'bidang'          => ['label' => 'Bidang', 'ikon' => 'fa-sitemap', 'model' => Bidang::class],
        'mentor'          => ['label' => 'Mentor Pembimbing', 'ikon' => 'fa-user-tie', 'model' => PembimbingMagang::class],
        'profil-magang'   => ['label' => 'Profil Peserta Magang', 'ikon' => 'fa-user-graduate', 'model' => ProfilMagang::class],
        'absensi'         => ['label' => 'Absensi', 'ikon' => 'fa-calendar-alt', 'model' => Absensi::class],
        'izin'            => [
            'label' => 'Pengajuan Izin / Sakit', 'ikon' => 'fa-envelope-open-text', 'model' => PengajuanIzin::class,
            'berkas' => [['bukti', 'local']],
        ],
        'logbook'         => [
            'label' => 'Logbook', 'ikon' => 'fa-book', 'model' => Logbook::class,
            'berkas' => [['foto', 'local']],
        ],
        'laporan-akhir'   => [
            'label' => 'Laporan Akhir', 'ikon' => 'fa-file-alt', 'model' => LaporanAkhir::class,
            'berkas' => [['file_path', 'local']], 'readonly' => ['nama_asli', 'ukuran'],
        ],
        'nilai-akhir'     => ['label' => 'Nilai Akhir', 'ikon' => 'fa-star', 'model' => NilaiAkhir::class],
        'sertifikat'      => ['label' => 'Sertifikat Terbit', 'ikon' => 'fa-certificate', 'model' => Sertifikat::class],
        'kartu-akses'     => ['label' => 'Kartu Akses', 'ikon' => 'fa-id-badge', 'model' => KartuAkses::class],
        'pengajuan-kartu' => ['label' => 'Pengajuan Kartu Akses', 'ikon' => 'fa-address-card', 'model' => KartuAksesPengajuan::class],
        'konfigurasi-absen' => [
            'label' => 'Pengaturan Absensi', 'ikon' => 'fa-map-marker-alt', 'model' => KonfigurasiAbsensi::class,
            'peringatanHapus' => ' Pengaturan jam dan lokasi kantor kembali ke nilai bawaan sampai Anda mengisinya lagi di menu Pengaturan Absen.',
        ],
        'desain-sertifikat' => [
            'label' => 'Desain Sertifikat', 'ikon' => 'fa-palette', 'model' => SertifikatTemplate::class,
            'berkas' => [['file_path', 'local']], 'readonly' => ['nama_asli', 'lebar_px', 'tinggi_px', 'diunggah_oleh'],
            'peringatanHapus' => ' Gambar desain ikut terhapus, dan peserta tidak bisa menerbitkan sertifikat sampai admin mengunggah desain baru.',
        ],
    ];

    /* ---------------- Halaman ---------------- */

    public function index()
    {
        $kartu = [];

        foreach (self::TABEL as $slug => $cfg) {
            $tabel = (new $cfg['model'])->getTable();

            $kartu[] = $cfg + [
                'slug'   => $slug,
                'jumlah' => Schema::hasTable($tabel) ? $cfg['model']::count() : null,
            ];
        }

        return view('admin.kelola-data.index', ['kartu' => $kartu]);
    }

    public function tabel(Request $request, string $slug)
    {
        $cfg    = $this->cfg($slug);
        $kolom  = $this->kolom($slug);
        $tampil = $this->kolomTampil($slug, $kolom);
        $kunci  = (new $cfg['model'])->getKeyName();

        $q = $cfg['model']::query()->orderByDesc($kunci);

        if ($cari = trim((string) $request->query('q'))) {
            $kolomTeks = collect($kolom)
                ->filter(fn ($k) => in_array($k['tipe'], ['text', 'textarea'], true) && ! in_array($k['nama'], $this->kolomBerkas($slug), true))
                ->keys()->take(8)->all();

            $idUser = isset($kolom['user_id'])
                ? User::where('name', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%")->pluck('id')
                : collect();

            $q->where(function ($w) use ($kolomTeks, $cari, $idUser, $kolom, $kunci) {
                foreach ($kolomTeks as $c) {
                    $w->orWhere($c, 'like', "%{$cari}%");
                }
                if (isset($kolom['user_id']) && $idUser->isNotEmpty()) {
                    $w->orWhereIn('user_id', $idUser);
                }
                if (ctype_digit($cari)) {
                    $w->orWhere($kunci, (int) $cari);
                }
            });
        }

        $daftar = $q->paginate(15)->withQueryString();

        $namaUser = isset($kolom['user_id'])
            ? User::whereIn('id', $daftar->getCollection()->pluck('user_id')->filter()->unique())->pluck('name', 'id')
            : collect();

        return view('admin.kelola-data.tabel', [
            'slug'     => $slug,
            'cfg'      => $cfg,
            'kolom'    => $kolom,
            'tampil'   => $tampil,
            'daftar'   => $daftar,
            'namaUser' => $namaUser,
            'kunci'    => $kunci,
        ]);
    }

    public function edit(string $slug, int $id)
    {
        $cfg   = $this->cfg($slug);
        $model = $cfg['model']::findOrFail($id);

        return view('admin.kelola-data.edit', [
            'slug'  => $slug,
            'cfg'   => $cfg,
            'kolom' => $this->kolom($slug),
            'model' => $model,
        ]);
    }

    /* ---------------- Aksi ---------------- */

    public function update(Request $request, string $slug, int $id)
    {
        $cfg   = $this->cfg($slug);
        $model = $cfg['model']::findOrFail($id);

        $bisaDiubah = collect($this->kolom($slug))->where('editable', true);

        $aturan = [];
        foreach ($bisaDiubah as $nama => $k) {
            $aturan[$nama] = $this->aturan($k);
        }

        $data = $request->validate($aturan, [], $bisaDiubah->mapWithKeys(fn ($k, $n) => [$n => $k['label']])->all());

        foreach ($bisaDiubah as $nama => $k) {
            if ($k['tipe'] === 'checkbox') {
                $data[$nama] = $request->boolean($nama) ? 1 : 0;
            } elseif ($k['tipe'] === 'datetime-local' && filled($data[$nama] ?? null)) {
                $v = str_replace('T', ' ', $data[$nama]);
                $data[$nama] = strlen($v) === 16 ? $v.':00' : $v;
            }
        }

        if ($model instanceof User) {
            if ($galat = $this->galatAkun($model, $data)) {
                return back()->withInput()->with('error', $galat);
            }
        }

        try {
            $model->forceFill($data)->save();

            // Akun: data mentor di pembimbing_magangs ikut disamakan (role/nama/email)
            if ($model instanceof User) {
                AkunLayanan::sinkronMentor($model->fresh());
            }
        } catch (QueryException $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan: '.$this->pesanDb($e));
        }

        $pesan = $model->wasChanged() ? 'Data berhasil diperbarui.' : 'Tidak ada perubahan yang disimpan.';

        return redirect()->route('admin.data.tabel', $slug)->with('success', $pesan);
    }

    public function destroy(Request $request, string $slug, int $id)
    {
        $cfg   = $this->cfg($slug);
        $model = $cfg['model']::findOrFail($id);

        // Akun: DEFAULT-nya diarsipkan (nonaktif, data tetap ada). Hapus permanen hanya untuk akun yang sudah
        // diarsipkan dan harus diminta eksplisit; AkunLayanan membersihkan data mentor, data turunan, dan berkasnya.
        if ($model instanceof User) {
            if (! $request->boolean('permanen')) {
                if ($galat = AkunLayanan::arsipkan($model)) {
                    return back()->with('error', $galat);
                }

                return redirect()->route('admin.data.tabel', $slug)
                    ->with('success', 'Akun diarsipkan (nonaktif). Semua data dan berkasnya tetap tersimpan; hapus permanen hanya bila memang perlu.');
            }

            if ($galat = AkunLayanan::hapus($model)) {
                return back()->with('error', $galat);
            }

            return redirect()->route('admin.data.tabel', $slug)
                ->with('success', 'Akun dihapus permanen beserta data dan berkas miliknya. Salinan datanya tersimpan di Log Aktivitas.');
        }

        // Catat path berkas sebelum barisnya hilang
        $berkas = [];
        foreach ($cfg['berkas'] ?? [] as [$kolom, $disk]) {
            if (filled($model->getAttribute($kolom))) {
                $berkas[$disk][] = $model->getAttribute($kolom);
            }
        }

        try {
            $model->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'Gagal menghapus: '.$this->pesanDb($e));
        }

        // Semua unggahan ada di storage tunggal (lokasi lama ikut dibersihkan)
        foreach ($berkas as $daftar) {
            Berkas::hapus($daftar);
        }

        return redirect()->route('admin.data.tabel', $slug)
            ->with('success', 'Data dihapus. Salinan datanya tersimpan di Log Aktivitas.');
    }

    /* ---------------- Pembantu ---------------- */

    /** Aturan tambahan khusus saat mengubah akun: superadmin dikunci, mentor yang punya peserta tidak boleh diubah rolenya. */
    private function galatAkun(User $akun, array $data): ?string
    {
        $roleBaru = $data['role'] ?? $akun->role;

        if ($akun->role === 'superadmin' && (($data['role'] ?? 'superadmin') !== 'superadmin' || ($data['status'] ?? 'active') !== 'active')) {
            return 'Role dan status akun superadmin tidak dapat diubah.';
        }

        if ($roleBaru === 'superadmin' && $akun->role !== 'superadmin') {
            return 'Akun tidak boleh dijadikan superadmin lewat menu ini.';
        }

        if ($akun->role === 'mentor' && $roleBaru !== 'mentor') {
            return AkunLayanan::halanganMentor($akun);
        }

        return null;
    }

    private function cfg(string $slug): array
    {
        abort_unless(isset(self::TABEL[$slug]), 404);

        $cfg = self::TABEL[$slug];
        abort_unless(Schema::hasTable((new $cfg['model'])->getTable()), 404, 'Tabel belum ada (migrasi belum dijalankan).');

        return $cfg;
    }

    private function kolomBerkas(string $slug): array
    {
        return array_column(self::TABEL[$slug]['berkas'] ?? [], 0);
    }

    /**
     * Definisi semua kolom tabel (dibaca dari database): tipe input, wajib/tidak, panjang maks, opsi enum,
     * dan apakah boleh diubah.
     *
     * @return array<string, array<string, mixed>>
     */
    private function kolom(string $slug): array
    {
        $cfg   = self::TABEL[$slug];
        $tabel = (new $cfg['model'])->getTable();

        $bacaSaja = array_merge(
            ['id', 'created_at', 'updated_at', 'deleted_at', 'user_id'],
            $this->kolomBerkas($slug),
            $cfg['readonly'] ?? []
        );

        $hasil = [];

        foreach (Schema::getColumns($tabel) as $c) {
            $nama = $c['name'];

            if (in_array($nama, ['password', 'remember_token'], true)) {
                continue;
            }

            $tn   = strtolower($c['type_name']);
            $tipe = strtolower($c['type']);

            $def = [
                'nama'     => $nama,
                'label'    => Str::headline($nama),
                'tipe'     => 'text',
                'maks'     => null,
                'opsi'     => [],
                'desimal'  => false,
                'unsigned' => str_contains($tipe, 'unsigned'),
                'wajib'    => ! $c['nullable'],
                'editable' => ! in_array($nama, $bacaSaja, true) && empty($c['auto_increment']),
            ];

            if ($tn === 'tinyint' && str_starts_with($tipe, 'tinyint(1)')) {
                $def['tipe']  = 'checkbox';
                $def['wajib'] = false;
            } elseif (in_array($tn, ['int', 'integer', 'bigint', 'smallint', 'mediumint', 'tinyint'], true)) {
                $def['tipe'] = 'number';
            } elseif (in_array($tn, ['decimal', 'float', 'double'], true)) {
                $def['tipe']    = 'number';
                $def['desimal'] = true;
            } elseif ($tn === 'date') {
                $def['tipe'] = 'date';
            } elseif (in_array($tn, ['datetime', 'timestamp'], true)) {
                $def['tipe'] = 'datetime-local';
            } elseif ($tn === 'time') {
                $def['tipe'] = 'time';
            } elseif ($tn === 'enum') {
                $def['tipe'] = 'select';
                preg_match_all("/'((?:[^']|'')*)'/", $c['type'], $m);
                $def['opsi'] = array_map(fn ($v) => str_replace("''", "'", $v), $m[1]);
            } elseif (in_array($tn, ['text', 'mediumtext', 'longtext', 'tinytext'], true)) {
                $def['tipe'] = 'textarea';
            } elseif (preg_match('/\((\d+)\)/', $tipe, $m)) {
                $def['maks'] = (int) $m[1];
            }

            $hasil[$nama] = $def;
        }

        return $hasil;
    }

    /** Kolom yang ditampilkan di tabel daftar: maksimal 6, tanpa teks panjang, path berkas, dan timestamp. */
    private function kolomTampil(string $slug, array $kolom): array
    {
        return collect($kolom)
            ->reject(fn ($k) => in_array($k['nama'], array_merge(['id', 'created_at', 'updated_at'], $this->kolomBerkas($slug)), true)
                || $k['tipe'] === 'textarea')
            ->keys()->take(6)->values()->all();
    }

    private function aturan(array $k): array
    {
        if ($k['tipe'] === 'checkbox') {
            return ['nullable'];
        }

        $r = [$k['wajib'] ? 'required' : 'nullable'];

        switch ($k['tipe']) {
            case 'number':
                $r[] = $k['desimal'] ? 'numeric' : 'integer';
                if ($k['unsigned']) {
                    $r[] = 'min:0';
                }
                break;
            case 'date':
            case 'datetime-local':
                $r[] = 'date';
                break;
            case 'time':
                $r[] = 'date_format:H:i,H:i:s';
                break;
            case 'select':
                $r[] = Rule::in($k['opsi']);
                break;
            default:
                $r[] = 'string';
                if ($k['maks']) {
                    $r[] = 'max:'.$k['maks'];
                }
        }

        return $r;
    }

    private function pesanDb(QueryException $e): string
    {
        return match ($e->errorInfo[1] ?? null) {
            1062             => 'Nilai bentrok dengan data lain yang harus unik (duplikat).',
            1451             => 'Data masih dipakai oleh data lain, jadi tidak bisa dihapus. Hapus/lepaskan data yang memakainya dulu.',
            1452             => 'Ada kolom relasi (…_id) yang mengacu ke data yang tidak ada.',
            1265, 1292, 1366 => 'Format nilai tidak sesuai dengan tipe kolom.',
            default          => 'Kesalahan database (kode '.($e->errorInfo[1] ?? '?').').',
        };
    }
}
