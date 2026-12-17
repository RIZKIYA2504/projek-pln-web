<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\AturanUnggah;
use App\Support\Berkas;
use Illuminate\Validation\Rule;

class PendaftaranController extends Controller
{
    /** Halaman peserta: status + formulir + upload berkas */
    public function index(Request $request)
    {
        $user = $request->user();
        $pendaftaran = $user->pendaftaran ?? new Pendaftaran(['user_id' => $user->id]);

        return view('magang.pendaftaran.index', [
            'pendaftaran' => $pendaftaran,
            'info'        => Periode::infoPendaftaran(),
            // Hanya yang belum ditandai "Mengerti" oleh pengguna ini
            'pengumumans' => Pengumuman::aktifUntuk('pendaftar')->belumDibaca(Auth::id())->take(10)->get(),
        ]);
    }

    /** Simpan draft atau ajukan pendaftaran */
    public function simpan(Request $request)
    {
        $user = $request->user();
        $p = $user->pendaftaran ?? new Pendaftaran(['user_id' => $user->id]);

        // Setelah diajukan / diterima, formulir terkunci
        abort_unless($p->bisaDiedit(), 403, 'Pendaftaran tidak dapat diubah.');

        $info   = Periode::infoPendaftaran();
        $ajukan = $request->input('aksi') === 'ajukan';

        // Periode tutup/penuh: pengajuan diblokir. Hanya pendaftar yang ditolak yang
        // masih boleh menyimpan perbaikan data (tanpa mengajukan ulang).
        if (! $info['boleh'] && ($ajukan || $p->status !== 'ditolak')) {
            return redirect()->route('pendaftaran.index')
                ->withInput()
                ->with('warning', Periode::pesanTutup($info));
        }

        // Rapikan spasi di awal/akhir supaya "123 " dan "123" dianggap NIM yang sama
        $request->merge(['nim' => trim((string) $request->input('nim'))]);

        $rules = [
            'nama_lengkap'    => 'required|string|max:100',
            'jenjang'         => ['required', Rule::in(array_keys(Pendaftaran::JENJANG))],
            // NIM tidak boleh dipakai pendaftaran lain yang masih berjalan (lihat Pendaftaran::nimDipakai)
            'nim'             => ['required', 'string', 'max:30', function ($atribut, $nilai, $gagal) use ($p) {
                if (Pendaftaran::nimDipakai(trim((string) $nilai), $p->id)) {
                    $gagal('NIM/NIS ini sedang dipakai pendaftaran lain yang masih berjalan. Hubungi admin jika itu memang NIM Anda.');
                }
            }],
            'institusi'       => 'required|string|max:150',
            'jurusan'         => 'required|string|max:100',
            'no_hp'           => ['required', 'regex:/^[0-9+\-\s]{8,20}$/', function ($atribut, $nilai, $gagal) use ($p) {
                if (Pendaftaran::hpDipakai((string) $nilai, $p->id)) {
                    $gagal('Nomor HP ini sedang dipakai pendaftaran lain yang masih berjalan. Gunakan nomor HP Anda sendiri, atau hubungi admin.');
                }
            }],
            'alamat'          => 'required|string|max:500',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after:tanggal_mulai',
        ];

        // Berkas: wajib hanya saat mengajukan dan belum pernah diunggah
        foreach (Pendaftaran::BERKAS as $key => $label) {
            $kolom = "berkas_$key";
            $rules[$kolom] = AturanUnggah::berkasPendaftaran($key, $ajukan && ! $p->$kolom);
        }

        $request->validate($rules, [
            'required'      => ':attribute wajib diisi.',
            'max.file'      => ':attribute maksimal 2 MB.',
            'max.string'    => ':attribute terlalu panjang.',
            'mimes'         => ':attribute harus berformat :values.',
            'after'         => 'Tanggal selesai harus setelah tanggal mulai.',
            'no_hp.regex'   => 'Nomor HP tidak valid.',
            'jenjang.in'    => 'Pilih jenjang pendidikan: SMK / SMA sederajat atau Mahasiswa.',
            'uploaded'      => ':attribute gagal diunggah (cek ukuran maksimal 2 MB).',
        ], $this->namaAtribut());

        $data = $request->only([
            'nama_lengkap', 'jenjang', 'nim', 'institusi', 'jurusan', 'no_hp', 'alamat',
            'tanggal_mulai', 'tanggal_selesai',
        ]);

        // Simpan file ke storage tunggal (privat, tidak bisa diakses lewat URL langsung)
        $berkasLama = [];
        foreach (array_keys(Pendaftaran::BERKAS) as $key) {
            $kolom = "berkas_$key";
            if ($request->hasFile($kolom)) {
                $path = Berkas::simpan($request->file($kolom), Berkas::folder($user->id, Berkas::PENDAFTARAN));

                if (! $path) {
                    return back()->withInput()->with('error', 'Berkas gagal disimpan ke server. Periksa izin tulis folder storage/app/private.');
                }

                if ($p->$kolom) {
                    $berkasLama[] = $p->$kolom;
                }
                $data[$kolom] = $path;
            }
        }

        $p->fill($data);

        if ($ajukan) {
            $p->status        = 'diajukan';
            $p->periode_id    = $info['periode']->id; // terikat ke periode saat diajukan
            $p->diajukan_at   = now();
            $p->catatan_admin = null; // bersihkan alasan penolakan sebelumnya
        } elseif ($p->status !== 'ditolak') {
            $p->status = 'draft';
        }

        $p->user_id = $user->id;
        $p->save();

        // Berkas lama dibuang setelah data baru tersimpan
        Berkas::hapus($berkasLama);

        return redirect()->route('pendaftaran.index')->with(
            'success',
            $ajukan
                ? 'Pendaftaran berhasil diajukan. Mohon tunggu verifikasi dari admin.'
                : 'Draft pendaftaran tersimpan.'
        );
    }

    /** Tampilkan berkas (pemilik, admin, atau K3 khusus pas foto) */
    public function berkas(Request $request, Pendaftaran $pendaftaran, string $jenis)
    {
        $user = $request->user();

        // Pemilik & admin boleh semua berkas; petugas K3 hanya pas foto (untuk mencetak kartu akses)
        abort_unless(
            $user->id === $pendaftaran->user_id
                || in_array($user->role, ['superadmin', 'admin'], true)
                || ($user->role === 'k3' && $jenis === 'foto'),
            403
        );
        abort_unless(array_key_exists($jenis, Pendaftaran::BERKAS), 404);

        $path = $pendaftaran->{"berkas_$jenis"};
        abort_unless($path && Berkas::ada($path), 404);

        return Berkas::kirim($path);
    }

    private function namaAtribut(): array
    {
        return [
            'nama_lengkap'           => 'Nama lengkap',
            'jenjang'                => 'Jenjang pendidikan',
            'nim'                    => 'NIM/NIS',
            'institusi'              => 'Nama sekolah/kampus',
            'jurusan'                => 'Jurusan/program studi',
            'no_hp'                  => 'Nomor HP',
            'alamat'                 => 'Alamat',
            'tanggal_mulai'          => 'Tanggal mulai',
            'tanggal_selesai'        => 'Tanggal selesai',
            'berkas_surat_pengantar' => 'Surat pengantar',
            'berkas_cv'              => 'CV',
            'berkas_transkrip'       => 'Transkrip nilai/rapor',
            'berkas_foto'            => 'Pas foto',
        ];
    }
}
