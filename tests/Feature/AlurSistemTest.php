<?php

namespace Tests\Feature;

use App\Mail\IzinBaruMail;
use App\Mail\IzinDiprosesMail;
use App\Mail\LaporanAkhirMasukMail;
use App\Mail\NilaiAkhirMail;
use App\Models\NilaiAkhir;
use App\Models\User;
use App\Support\Berkas;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Tes alur utama setelah refactor, memakai data dari dump SQL:
 * peserta 27 (mentor user 7), mentor lain 8, admin 2, k3 3, superadmin 1.
 */
class AlurSistemTest extends TestCase
{
    use DatabaseTransactions;

    private const PESERTA = 27;
    private const MENTOR  = 7;
    private array $berkasUji = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    protected function tearDown(): void
    {
        Berkas::hapus($this->berkasUji);
        Storage::disk('local')->deleteDirectory('uploads/' . self::PESERTA);
        parent::tearDown();
    }

    /** Buat berkas uji di storage tunggal dan catat untuk dibersihkan. */
    private function berkas(string $path, string $isi = 'uji'): string
    {
        Storage::disk('local')->put($path, $isi);
        $this->berkasUji[] = $path;

        return $path;
    }

    private function hariKerjaDepan(int $geser = 0): string
    {
        $d = Carbon::now()->addDays(3 + $geser);
        while ($d->isWeekend()) {
            $d->addDay();
        }

        return $d->toDateString();
    }

    /* ---------------- Izin + email ---------------- */

    public function test_alur_izin_peserta_ke_mentor_dengan_email(): void
    {
        Mail::fake();
        $tgl = $this->hariKerjaDepan();

        $this->actingAs(User::find(self::PESERTA))->post('/magang/izin', [
            'jenis' => 'izin', 'tanggal_mulai' => $tgl, 'keterangan' => 'Urusan keluarga',
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('magang.izin'));

        $izin = DB::table('pengajuan_izins')->where('user_id', self::PESERTA)->orderByDesc('id')->first();
        $this->assertSame('menunggu', $izin->status);
        $this->assertStringStartsWith('uploads/' . self::PESERTA . '/izin/', $izin->bukti);
        $this->assertTrue(Berkas::ada($izin->bukti));

        Mail::assertSent(IzinBaruMail::class, fn ($m) => $m->hasTo('mentor.niaga@example.com') && $m->jenis === 'izin');

        // Bukti bisa dibuka pemilik dan mentor pembimbing, tidak oleh mentor lain
        $this->actingAs(User::find(self::PESERTA))->get("/magang/izin/bukti/{$izin->id}")->assertOk();
        $this->actingAs(User::find(self::MENTOR))->get("/mentor/izin/{$izin->id}/bukti")->assertOk();
        $this->actingAs(User::find(8))->get("/mentor/izin/{$izin->id}/bukti")->assertStatus(404);

        // Mentor lain tidak boleh menyetujui
        $this->actingAs(User::find(8))->post("/mentor/izin/{$izin->id}/setujui")->assertStatus(404);
        $this->assertSame('menunggu', DB::table('pengajuan_izins')->where('id', $izin->id)->value('status'));

        // Mentor pembimbing menyetujui -> peserta dapat email
        $this->actingAs(User::find(self::MENTOR))->post("/mentor/izin/{$izin->id}/setujui")->assertSessionHas('success');
        $this->assertSame('disetujui', DB::table('pengajuan_izins')->where('id', $izin->id)->value('status'));
        Mail::assertSent(IzinDiprosesMail::class, fn ($m) => $m->hasTo('niaga.aktif1@example.com') && $m->disetujui === true);

        // Sudah diproses: tidak bisa diproses lagi
        $this->actingAs(User::find(self::MENTOR))->post("/mentor/izin/{$izin->id}/tolak", ['catatan_mentor' => 'x'])->assertSessionHas('error');
    }

    public function test_tolak_izin_wajib_alasan_dan_kirim_email(): void
    {
        Mail::fake();
        $tgl = $this->hariKerjaDepan(5);

        $this->actingAs(User::find(self::PESERTA))->post('/magang/izin', [
            'jenis' => 'izin', 'tanggal_mulai' => $tgl, 'keterangan' => 'Tes', 'bukti' => UploadedFile::fake()->image('b.png'),
        ])->assertSessionHasNoErrors();
        $id = DB::table('pengajuan_izins')->where('user_id', self::PESERTA)->orderByDesc('id')->value('id');

        $mentor = User::find(self::MENTOR);
        $this->actingAs($mentor)->post("/mentor/izin/{$id}/tolak", [])->assertSessionHasErrors('catatan_mentor');
        $this->actingAs($mentor)->post("/mentor/izin/{$id}/tolak", ['catatan_mentor' => 'Tanggal bentrok kegiatan'])->assertSessionHas('success');

        $this->assertSame('ditolak', DB::table('pengajuan_izins')->where('id', $id)->value('status'));
        Mail::assertSent(IzinDiprosesMail::class, fn ($m) => $m->disetujui === false && $m->catatan === 'Tanggal bentrok kegiatan');
    }

    public function test_izin_validasi_form_request(): void
    {
        $u = User::find(self::PESERTA);
        $this->actingAs($u)->post('/magang/izin', [])->assertSessionHasErrors(['jenis', 'tanggal_mulai', 'keterangan', 'bukti']);
        $this->actingAs($u)->post('/magang/izin', [
            'jenis' => 'sakit', 'tanggal_mulai' => $this->hariKerjaDepan(), 'keterangan' => 'x',
            'bukti' => UploadedFile::fake()->image('b.jpg'),
        ])->assertSessionHasErrors('tanggal_selesai'); // sakit wajib tanggal selesai
    }

    /* ---------------- Nilai + laporan akhir ---------------- */

    public function test_nilai_akhir_mengirim_email_ke_peserta(): void
    {
        Mail::fake();
        DB::table('laporan_akhirs')->insert(['user_id' => self::PESERTA, 'judul' => 'Laporan Uji', 'file_path' => $this->berkas('uploads/27/laporan-akhir/l.pdf'),
            'nama_asli' => 'l.pdf', 'ukuran' => 3, 'created_at' => now(), 'updated_at' => now()]);

        $nilai = ['catatan' => 'Bagus'];
        foreach (array_keys(NilaiAkhir::ASPEK) as $k) { $nilai[$k] = 85; }

        $mentor = User::find(self::MENTOR);
        $this->actingAs(User::find(8))->post('/mentor/penilaian/' . self::PESERTA, $nilai)->assertStatus(403); // bukan bimbingannya
        $this->actingAs($mentor)->post('/mentor/penilaian/' . self::PESERTA, $nilai)->assertSessionHas('success');

        Mail::assertSent(NilaiAkhirMail::class, fn ($m) => $m->hasTo('niaga.aktif1@example.com'));

        // Nilai tersimpan; perubahan berikutnya hanya memperbarui (email hanya untuk nilai pertama, lihat PenilaianController)
        $this->assertTrue(NilaiAkhir::where('user_id', self::PESERTA)->exists());
    }

    public function test_semua_email_dirender_dengan_benar(): void
    {
        $semua = [
            new IzinBaruMail('Pak Mentor', 'Budi', 'izin', '12/12/2026', 'Keperluan keluarga'),
            new IzinDiprosesMail('Budi', 'sakit', '12/12/2026 - 14/12/2026', false, 'Alasan penolakan'),
            new NilaiAkhirMail('Budi', '88,50', 'A', 'Catatan'),
            new LaporanAkhirMasukMail('Pak Mentor', 'Budi', 'Laporan Saya'),
        ];
        foreach ($semua as $m) {
            $html = $m->render();
            $this->assertStringContainsString('SIMMA PLN', $html);
            $this->assertStringContainsString('Budi', $html);
        }
    }

    /* ---------------- Berkas (fixture sendiri) ---------------- */

    public function test_akses_foto_logbook_dan_berkas(): void
    {
        $foto = $this->berkas('uploads/27/logbook/uji.jpg', 'jpg');
        $id = DB::table('logbooks')->insertGetId(['user_id' => self::PESERTA, 'tanggal' => now()->toDateString(), 'jam_mulai' => '08:00', 'jam_selesai' => '09:00',
            'nama_aktivitas' => 'Aktivitas uji', 'nama_pic' => 'PIC', 'foto' => $foto, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs(User::find(self::PESERTA))->get("/logbook/{$id}/foto")->assertOk();
        $this->actingAs(User::find(2))->get("/logbook/{$id}/foto")->assertOk();
        $this->actingAs(User::find(self::MENTOR))->get("/logbook/{$id}/foto")->assertOk();
        $this->actingAs(User::find(8))->get("/logbook/{$id}/foto")->assertForbidden();
        $this->actingAs(User::find(3))->get("/logbook/{$id}/foto")->assertForbidden();
        $this->actingAs(User::find(18))->get("/logbook/{$id}/foto")->assertForbidden();

        $this->actingAs(User::find(self::PESERTA))->get('/magang/logbook')->assertOk()->assertSee("/logbook/{$id}/foto", false);
        $this->actingAs(User::find(self::MENTOR))->get('/mentor/logbook/' . self::PESERTA)->assertOk()->assertSee("/logbook/{$id}/foto", false);
    }

    public function test_laporan_akhir_dan_berkas_pendaftaran_dapat_dibuka(): void
    {
        $lap = DB::table('laporan_akhirs')->insertGetId(['user_id' => self::PESERTA, 'judul' => 'L', 'file_path' => $this->berkas('uploads/27/laporan-akhir/l.pdf'),
            'nama_asli' => 'l.pdf', 'ukuran' => 3, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs(User::find(self::PESERTA))->get("/laporan-akhir/{$lap}/unduh")->assertOk();
        $this->actingAs(User::find(self::MENTOR))->get("/laporan-akhir/{$lap}/unduh")->assertOk();
        $this->actingAs(User::find(8))->get("/laporan-akhir/{$lap}/unduh")->assertForbidden();

        $p = DB::table('pendaftarans')->where('user_id', self::PESERTA)->first();
        DB::table('pendaftarans')->where('id', $p->id)->update(['berkas_cv' => $this->berkas('uploads/27/pendaftaran/cv.pdf')]);
        $this->actingAs(User::find(self::PESERTA))->get("/berkas/{$p->id}/cv")->assertOk();
        $this->actingAs(User::find(2))->get("/berkas/{$p->id}/cv")->assertOk();
        $this->actingAs(User::find(3))->get("/berkas/{$p->id}/cv")->assertForbidden();
    }

    public function test_foto_profil_peserta_memakai_pas_foto_pendaftaran(): void
    {
        $p = DB::table('pendaftarans')->where('user_id', self::PESERTA)->first();
        DB::table('pendaftarans')->where('id', $p->id)->update(['berkas_foto' => $this->berkas('uploads/27/pendaftaran/foto.jpg')]);
        $u = User::find(self::PESERTA);
        $this->assertSame('uploads/27/pendaftaran/foto.jpg', $u->fotoPath());
        $this->assertStringContainsString('profil/foto', $u->fotoUrl());
    }

    /* ---------------- Arsip akun (soft delete) ---------------- */

    public function test_hapus_akun_default_mengarsipkan_dan_hapus_permanen_butuh_arsip(): void
    {
        $u = User::create(['name' => 'Uji Arsip', 'email' => 'arsip@example.com', 'role' => 'k3', 'status' => 'active', 'password' => 'abcdefgh1']);
        $admin = User::find(1); // Kelola Data khusus superadmin
        $this->actingAs(User::find(2))->delete("/admin/kelola-data/akun/{$u->id}")->assertForbidden();

        // Langsung hapus permanen akun aktif: ditolak
        $this->actingAs($admin)->delete("/admin/kelola-data/akun/{$u->id}", ['permanen' => 1])->assertSessionHas('error');
        $this->assertNotNull(User::find($u->id));

        // Default: diarsipkan (nonaktif), data tetap ada
        $this->actingAs($admin)->delete("/admin/kelola-data/akun/{$u->id}")->assertSessionHas('success');
        $this->assertSame('nonaktif', User::find($u->id)->status);

        // Mengarsipkan lagi: ditolak
        $this->actingAs($admin)->delete("/admin/kelola-data/akun/{$u->id}")->assertSessionHas('error');

        // Setelah diarsipkan baru boleh dihapus permanen
        $this->actingAs($admin)->delete("/admin/kelola-data/akun/{$u->id}", ['permanen' => 1])->assertSessionHas('success');
        $this->assertNull(User::find($u->id));
    }

    public function test_akun_yang_dilindungi_tidak_bisa_diarsipkan(): void
    {
        $admin = User::find(1);
        $this->actingAs($admin)->delete('/admin/kelola-data/akun/1')->assertSessionHas('error');                 // superadmin
        $this->assertSame('active', User::find(1)->status);
        $this->actingAs($admin)->delete('/admin/kelola-data/akun/' . self::MENTOR)->assertSessionHas('error');   // mentor masih punya peserta
        $this->assertSame('active', User::find(self::MENTOR)->status);
    }

    /* ---------------- Dashboard, sidebar, role ---------------- */

    public function test_sidebar_composer_di_semua_role(): void
    {
        foreach ([1 => '/dashboard', 2 => '/dashboard', 3 => '/k3/dashboard', self::MENTOR => '/mentor', self::PESERTA => '/magang'] as $id => $url) {
            $this->actingAs(User::find($id))->get($url)->assertOk();
        }
        $this->actingAs(User::find(2))->get('/admin/peserta/' . self::PESERTA)->assertOk();
    }

    public function test_notifikasi_superadmin_tidak_mengarah_ke_mentor(): void
    {
        // Ada pengajuan izin menunggu milik peserta 27 -> notifikasi untuk MENTOR-nya
        DB::table('pengajuan_izins')->insert(['user_id' => self::PESERTA, 'jenis' => 'izin', 'tanggal_mulai' => $this->hariKerjaDepan(),
            'tanggal_selesai' => $this->hariKerjaDepan(), 'keterangan' => 'x', 'bukti' => null, 'status' => 'menunggu', 'created_at' => now(), 'updated_at' => now()]);

        $mentor = collect(\App\Support\Notifikasi::untuk(User::find(self::MENTOR)))->pluck('url')->implode(' ');
        $this->assertStringContainsString('/mentor/izin', $mentor, 'mentor mendapat notifikasi izin');

        // Superadmin TIDAK boleh ikut mendapat notifikasi / link ke halaman mentor
        foreach (\App\Support\Notifikasi::untuk(User::find(1)) as $item) {
            $this->assertStringNotContainsString('/mentor', $item['url']);
        }
    }

    public function test_peserta_tidak_bisa_membuka_halaman_role_lain(): void
    {
        $u = User::find(self::PESERTA);
        foreach (['/mentor', '/mentor/izin', '/k3/dashboard', '/admin/peserta', '/admin/kelola-data'] as $url) {
            $this->actingAs($u)->get($url)->assertForbidden();
        }
    }

    public function test_absen_masuk_tidak_error_server(): void
    {
        // Hasilnya bergantung hari/jam (akhir pekan, di luar masa magang, GPS); yang dijaga: tidak pernah 500
        $r = $this->actingAs(User::find(self::PESERTA))->post('/magang/absensi/masuk', ['latitude' => 0, 'longitude' => 0]);
        $this->assertContains($r->getStatusCode(), [200, 302, 422]);
    }

    /* ---------------- Backup otomatis ---------------- */

    public function test_backup_otomatis_retensi_dan_salinan_luar(): void
    {
        $salinan = sys_get_temp_dir() . '/salinan_uji_' . uniqid();
        config(['backup.salin_ke' => $salinan, 'backup.simpan_harian' => 2]);

        $folder = \App\Support\BackupData::folder();
        $manual = $folder . '/backup_manual_uji.sql';
        file_put_contents($manual, '-- uji');
        $dibuat = [];

        for ($i = 0; $i < 3; $i++) {
            $this->assertSame(0, Artisan::call('backup:otomatis', ['--jenis' => 'sql']));
            sleep(1); // nama berkas memakai detik
        }

        $otomatis = glob($folder . '/backup_*_otomatis.sql');
        $this->assertCount(2, $otomatis, 'retensi harus menyisakan 2');
        $this->assertFileExists($manual, 'backup manual tidak boleh terhapus');
        $this->assertCount(3, glob($salinan . '/*.sql'), 'semua disalin ke folder luar');

        foreach (array_merge($otomatis, [$manual], glob($salinan . '/*')) as $f) { @unlink($f); }
        @rmdir($salinan);
    }
}
