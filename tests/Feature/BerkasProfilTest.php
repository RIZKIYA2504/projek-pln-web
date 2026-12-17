<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AkunLayanan;
use App\Support\Berkas;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BerkasProfilTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function foto(string $nama = 'a.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($nama, 200, 200);
    }

    public function test_halaman_biodata_dan_keamanan_terpisah(): void
    {
        foreach ([2, 3, 4] as $id) {
            $u = User::find($id);

            $r = $this->actingAs($u)->get('/profil');
            $r->assertOk()->assertSee('Biodata')->assertSee('Keamanan Akun')->assertSee('Foto Profil');
            $r->assertDontSee('Ubah Password');
            $r->assertDontSee('Konfirmasi Password Baru');

            $r = $this->actingAs($u)->get('/profil/keamanan');
            $r->assertOk()->assertSee('Ganti Password')->assertSee('Konfirmasi Password Baru');
            $r->assertDontSee('Foto Profil');
        }
    }

    public function test_peserta_melihat_berkas_pendaftaran_di_biodata(): void
    {
        $u = User::find(10);
        $r = $this->actingAs($u)->get('/profil');
        $r->assertOk()->assertSee('Berkas Pendaftaran')->assertSee('Surat Pengantar');
    }

    public function test_unggah_foto_semua_role_ke_storage_tunggal(): void
    {
        foreach ([1, 2, 3, 4, 10] as $id) {
            $u = User::find($id);

            $this->actingAs($u)->patch('/profil', [
                'name' => $u->name, 'email' => $u->email,
                'no_hp' => '081234567890', 'alamat' => 'Jl. Contoh No. 1',
                'foto' => $this->foto(),
            ])->assertSessionHasNoErrors()->assertRedirect('/profil');

            $u->refresh();
            $this->assertStringStartsWith("uploads/{$id}/profil/", $u->foto_profil, "role {$u->role}");
            $this->assertTrue(Storage::disk('local')->exists($u->foto_profil));
            $this->assertSame($u->foto_profil, $u->fotoPath());

            $this->actingAs($u)->get('/profil/foto')->assertOk();

            // Ganti foto: yang lama harus terhapus
            $lama = $u->foto_profil;
            $this->actingAs($u)->patch('/profil', [
                'name' => $u->name, 'email' => $u->email,
                'no_hp' => '081234567890', 'alamat' => 'Jl. Contoh No. 1',
                'foto' => $this->foto('b.jpg'),
            ])->assertSessionHasNoErrors();
            $u->refresh();
            $this->assertNotSame($lama, $u->foto_profil);
            $this->assertFalse(Storage::disk('local')->exists($lama), 'foto lama harus terhapus');

            // Hapus foto
            $this->actingAs($u)->patch('/profil', [
                'name' => $u->name, 'email' => $u->email, 'hapus_foto' => '1',
                'no_hp' => '081234567890', 'alamat' => 'Jl. Contoh No. 1',
            ])->assertSessionHasNoErrors();
            $u->refresh();
            $this->assertNull($u->foto_profil);
        }
        Storage::disk('local')->deleteDirectory('uploads/1/profil');
    }

    public function test_foto_bukan_gambar_ditolak(): void
    {
        $u = User::find(2);
        $this->actingAs($u)->patch('/profil', [
            'name' => $u->name, 'email' => $u->email,
            'foto' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('foto');
    }

    public function test_ubah_email_wajib_password_saat_ini(): void
    {
        $u = User::find(2);
        $u->password = 'rahasia123';
        $u->save();

        $this->actingAs($u)->patch('/profil', ['name' => $u->name, 'email' => 'baru@example.com'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($u)->patch('/profil', ['name' => $u->name, 'email' => 'baru@example.com', 'current_password' => 'salah'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($u)->patch('/profil', ['name' => 'Admin Baru', 'email' => 'baru@example.com', 'current_password' => 'rahasia123'])
            ->assertSessionHasNoErrors();
        $this->assertSame('baru@example.com', $u->fresh()->email);
        $this->assertSame('Admin Baru', $u->fresh()->name);

        // Nama saja berubah: tidak perlu password
        $this->actingAs($u->fresh())->patch('/profil', ['name' => 'Admin Lagi', 'email' => 'baru@example.com'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Admin Lagi', $u->fresh()->name);
    }

    public function test_ganti_password(): void
    {
        $u = User::find(3);
        $u->password = 'lamaLama1';
        $u->save();

        $this->actingAs($u)->put('/profil/keamanan', ['current_password' => 'salah', 'password' => 'baruBaru1', 'password_confirmation' => 'baruBaru1'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($u)->put('/profil/keamanan', ['current_password' => 'lamaLama1', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');

        $this->actingAs($u)->put('/profil/keamanan', ['current_password' => 'lamaLama1', 'password' => 'baruBaru1', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors('password');

        $this->actingAs($u)->put('/profil/keamanan', ['current_password' => 'lamaLama1', 'password' => 'lamaLama1', 'password_confirmation' => 'lamaLama1'])
            ->assertSessionHasErrors('password');

        $this->actingAs($u)->put('/profil/keamanan', ['current_password' => 'lamaLama1', 'password' => 'baruBaru1', 'password_confirmation' => 'baruBaru1'])
            ->assertSessionHasNoErrors()->assertRedirect('/profil/keamanan');

        $this->assertTrue(Hash::check('baruBaru1', $u->fresh()->password));
    }

    public function test_hapus_akun_membersihkan_semua_berkas(): void
    {
        $u = User::create(['name' => 'Uji Hapus', 'email' => 'ujihapus@example.com', 'role' => 'k3', 'status' => 'active', 'password' => 'abcdefgh1']);
        $this->actingAs($u)->patch('/profil', ['name' => $u->name, 'email' => $u->email, 'foto' => $this->foto()])->assertSessionHasNoErrors();
        $path = $u->fresh()->foto_profil;
        $this->assertTrue(Storage::disk('local')->exists($path));

        $id = $u->id;
        $this->assertNull(AkunLayanan::arsipkan($u->fresh()));      // arsip dulu (data & berkas tetap ada)
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertNull(AkunLayanan::hapus($u->fresh()));         // lalu hapus permanen
        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertFalse(Storage::disk('local')->exists("uploads/{$id}"));
    }

    public function test_berkas_helper_masih_membaca_lokasi_lama(): void
    {
        Storage::disk('public')->put('logbook/lama-uji.jpg', 'x');
        $this->assertTrue(Berkas::ada('logbook/lama-uji.jpg'));
        Berkas::hapus('logbook/lama-uji.jpg');
        $this->assertFalse(Berkas::ada('logbook/lama-uji.jpg'));
    }

    public function test_notifikasi_superadmin_tidak_mengarah_ke_mentor(): void
    {
        DB::table('pengajuan_izins')->limit(1)->update(['status' => 'menunggu']);
        $urls = collect(\App\Support\Notifikasi::untuk(User::find(1)))->pluck('url');
        foreach ($urls as $u) {
            $this->assertStringNotContainsString('/mentor', $u);
        }
        $this->actingAs(User::find(1))->get('/dashboard')->assertOk();
    }

    public function test_penilaian_wajib_laporan_akhir(): void
    {
        $nilai = ['catatan' => 'ok'];
        foreach (array_keys(\App\Models\NilaiAkhir::ASPEK) as $k) { $nilai[$k] = 80; }
        $mentor = User::find(4);

        DB::table('laporan_akhirs')->where('user_id', 10)->delete();
        DB::table('nilai_akhirs')->where('user_id', 10)->delete();

        $this->actingAs($mentor)->get('/mentor/penilaian')->assertOk()->assertSee('Menunggu laporan akhir');
        $this->actingAs($mentor)->get('/mentor/penilaian/10')->assertRedirect('/mentor/penilaian')->assertSessionHas('error');
        $this->actingAs($mentor)->post('/mentor/penilaian/10', $nilai)->assertRedirect('/mentor/penilaian')->assertSessionHas('error');
        $this->assertFalse(DB::table('nilai_akhirs')->where('user_id', 10)->exists());

        DB::table('laporan_akhirs')->insert(['user_id' => 10, 'judul' => 'Laporan Uji', 'file_path' => 'uploads/10/laporan-akhir/x.pdf', 'nama_asli' => 'x.pdf', 'ukuran' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($mentor)->get('/mentor/penilaian/10')->assertOk()->assertSee('Laporan Uji');
        $this->actingAs($mentor)->post('/mentor/penilaian/10', $nilai)->assertSessionHas('success');
        $this->assertTrue(DB::table('nilai_akhirs')->where('user_id', 10)->exists());
    }
}
