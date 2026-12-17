<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Mail\LaporanAkhirMasukMail;
use App\Models\LaporanAkhir;
use App\Models\PembimbingMagang;
use App\Models\ProfilMagang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Support\Berkas;
use App\Support\EmailNotifikasi;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Laporan akhir - sisi peserta magang: unggah / ganti laporan miliknya sendiri.
 * Method unduh() dipakai juga oleh mentor & admin (otorisasi dicek di boleh()).
 */
class LaporanAkhirController extends Controller
{

    public function index(Request $request)
    {
        $user = $request->user();

        $profil = ProfilMagang::where('user_id', $user->id)->first();

        return view('magang.laporan-akhir.index', [
            'laporan' => LaporanAkhir::where('user_id', $user->id)->first(),
            'profil'  => $profil,
            'status'  => LaporanAkhir::statusUnggah($profil),
        ]);
    }

    public function simpan(Request $request)
    {
        $user = $request->user();
        $ada  = LaporanAkhir::where('user_id', $user->id)->first();

        // Unggah baru dibuka mendekati akhir masa magang (lihat LaporanAkhir::statusUnggah)
        $status = LaporanAkhir::statusUnggah(ProfilMagang::where('user_id', $user->id)->first());
        if (! $status['boleh']) {
            return redirect()->route('magang.laporan-akhir')->with('error',
                'Unggah laporan akhir baru dibuka mulai '.$status['buka']->format('d/m/Y').
                ' ('.LaporanAkhir::HARI_BUKA_SEBELUM_SELESAI.' hari sebelum masa magang berakhir).');
        }

        $validatorLaporan = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'judul'   => 'required|string|max:150',
            // Saat sudah punya laporan, file boleh dikosongkan (hanya mengubah judul)
            'file'    => [
                'bail',
                $ada ? 'nullable' : 'required',
                'file',
                'max:10240',
                // Cek ekstensi + isi file. (Aturan "mimes:docx" bawaan kadang menolak DOCX yang
                // terdeteksi sebagai zip di sebagian server, jadi dicek manual di sini.)
                function (string $namaField, $nilai, \Closure $gagal) {
                    $ekstensi = strtolower($nilai->getClientOriginalExtension());
                    $mime     = $nilai->getMimeType();
                    $bolehMime = [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/zip',
                        'application/x-zip-compressed',
                        'application/x-cfb',
                        'application/CDFV2',
                    ];

                    if (! in_array($ekstensi, ['pdf', 'doc', 'docx'], true) || ! in_array($mime, $bolehMime, true)) {
                        $gagal('File harus berformat PDF, DOC, atau DOCX.');
                    }
                },
            ],
        ], [
            'judul.required' => 'Judul laporan wajib diisi.',
            'file.required'  => 'Pilih file laporan akhir yang akan diunggah.',
            'file.max'       => 'Ukuran file maksimal 10 MB.',
            'file.uploaded'  => 'File gagal diunggah. Periksa ukuran file (maksimal 10 MB).',
        ]);
        \App\Support\AturanUnggah::periksaUnggahan($validatorLaporan, 'file');
        $data = $validatorLaporan->validate();

        $atribut  = [
            'judul'   => $data['judul'],
        ];
        $pathBaru = null;

        if ($request->hasFile('file')) {
            $file   = $request->file('file');
            $ukuran = $file->getSize();
            $nama   = mb_substr($file->getClientOriginalName(), 0, 255);

            // Storage tunggal (privat), tidak bisa dibuka langsung lewat URL
            $pathBaru = Berkas::simpan($file, Berkas::folder($user->id, Berkas::LAPORAN));

            if (! $pathBaru) {
                Log::error('Laporan akhir: file gagal disimpan ke storage (cek izin tulis folder storage/app/private).', ['user_id' => $user->id]);

                return back()->withInput()->with('error', 'File gagal disimpan ke server. Periksa izin tulis folder storage/app/private.');
            }

            $atribut += [
                'file_path' => $pathBaru,
                'nama_asli' => $nama,
                'ukuran'    => $ukuran,
            ];
        }

        try {
            $laporanBaru = LaporanAkhir::updateOrCreate(['user_id' => $user->id], $atribut);
        } catch (\Throwable $e) {
            if ($pathBaru) {
                Berkas::hapus($pathBaru);
            }
            report($e);

            // Saat APP_DEBUG=true, tampilkan penyebab aslinya supaya mudah ditelusuri
            $pesan = 'Laporan gagal disimpan. Silakan coba lagi.';
            if (config('app.debug')) {
                $pesan .= ' [Detail: ' . class_basename($e) . ': ' . Str::limit($e->getMessage(), 300) . ']';
            }

            return back()->withInput()->with('error', $pesan);
        }

        // File lama dihapus setelah file baru berhasil tersimpan
        if ($pathBaru && $ada && $ada->file_path && $ada->file_path !== $pathBaru) {
            Berkas::hapus($ada->file_path);
        }

        // Laporan pertama kali masuk: kabari mentor pembimbing (siap dinilai)
        if (! $ada && ($mentor = EmailNotifikasi::mentorDari((int) $user->id))) {
            EmailNotifikasi::kirim($mentor->email, new LaporanAkhirMasukMail($mentor->name, $user->name, $laporanBaru->judul));
        }

        return redirect()->route('magang.laporan-akhir')
            ->with('success', $ada ? 'Laporan akhir berhasil diperbarui.' : 'Laporan akhir berhasil diunggah.');
    }

    /* =====================================================================
     |  LIHAT / UNDUH BERKAS (peserta, mentor pembimbing, admin)
     | ===================================================================== */

    public function unduh(Request $request, LaporanAkhir $laporan)
    {
        abort_unless($this->boleh($request->user(), $laporan), 403, 'Kamu tidak berhak membuka laporan ini.');

        $lokasi = Berkas::lokasi($laporan->file_path);
        abort_unless($lokasi, 404, 'File laporan tidak ditemukan.');

        $nama     = $laporan->nama_asli ?: basename($laporan->file_path);
        $ekstensi = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        $cadangan = trim(preg_replace('/[^A-Za-z0-9._-]/', '_', Str::ascii($nama)), '_.');

        // Nama cadangan (ASCII) wajib ada untuk header unduhan; pakai nama generik bila nama asli tak terbaca
        if ($cadangan === '' || ! str_contains($cadangan, '.')) {
            $cadangan = 'laporan-akhir' . ($ekstensi !== '' ? '.' . $ekstensi : '');
        }

        // PDF dibuka langsung di browser; DOC/DOCX diunduh
        if ($ekstensi === 'pdf') {
            return response()->file($lokasi, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $nama, $cadangan),
                'Cache-Control'       => 'private, max-age=0, must-revalidate',
            ]);
        }

        return response()->download($lokasi, $cadangan);
    }

    /** Pemilik laporan, admin/superadmin, atau mentor yang membimbing pemiliknya. */
    private function boleh(User $user, LaporanAkhir $laporan): bool
    {
        if (in_array($user->role, ['superadmin', 'admin'], true) || $user->id === $laporan->user_id) {
            return true;
        }

        if ($user->role === 'mentor') {
            $pembimbing = PembimbingMagang::cari($user);

            return $pembimbing !== null
                && ProfilMagang::where('user_id', $laporan->user_id)
                    ->where('mentor_pembimbing_id', $pembimbing->id)
                    ->exists();
        }

        return false;
    }
}
