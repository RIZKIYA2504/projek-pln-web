<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\BackupData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Backup & restore data (khusus superadmin, lihat routes/web.php). */
class BackupController extends Controller
{
    public function index()
    {
        return view('admin.backup.index', [
            'daftar'      => BackupData::daftar(),
            'zipTersedia' => BackupData::zipTersedia(),
            'dbNama'      => DB::getDatabaseName(),
        ]);
    }

    public function buat(Request $request)
    {
        $data = $request->validate(['jenis' => 'required|in:sql,zip']);

        try {
            $hasil = BackupData::buat($data['jenis'] === 'zip');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Backup gagal: '.$e->getMessage());
        }

        $ukuran = BackupData::ukuranTeks($hasil['ukuran']);

        ActivityLog::catat('backup', "Membuat backup {$hasil['nama']} ({$hasil['tabel']} tabel, {$hasil['baris']} baris, {$hasil['berkas']} berkas, {$ukuran})", 'Backup & Restore');

        return redirect()->route('admin.backup')
            ->with('success', "Backup {$hasil['nama']} berhasil dibuat ({$ukuran}).");
    }

    public function unduh(string $berkas)
    {
        $path = BackupData::path($berkas);

        ActivityLog::catat('unduh', "Mengunduh backup {$berkas}", 'Backup & Restore');

        return response()->download($path, $berkas);
    }

    public function hapus(string $berkas)
    {
        $path = BackupData::path($berkas);
        @unlink($path);

        ActivityLog::catat('hapus', "Menghapus berkas backup {$berkas}", 'Backup & Restore');

        return redirect()->route('admin.backup')->with('success', "Backup {$berkas} dihapus.");
    }

    /** Pulihkan dari backup yang sudah ada di server. */
    public function pulihkan(Request $request, string $berkas)
    {
        $this->validasiKonfirmasi($request);

        return $this->proses(BackupData::path($berkas), $berkas);
    }

    /** Pulihkan dari berkas .sql / .zip yang diunggah. */
    public function unggah(Request $request)
    {
        $this->validasiKonfirmasi($request);
        $request->validate(['berkas' => ['required', 'file']], [
            'berkas.required' => 'Pilih berkas backup (.sql atau .zip).',
            'berkas.file'     => 'Berkas gagal diunggah (cek batas upload_max_filesize / post_max_size di php.ini).',
        ]);

        $file = $request->file('berkas');
        $ext  = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, ['sql', 'zip'], true)) {
            return back()->with('error', 'Format harus .sql atau .zip hasil backup aplikasi ini.');
        }

        $nama = 'unggahan_'.now()->format('Ymd_His').'.'.$ext;
        $file->move(BackupData::folder(), $nama);

        return $this->proses(BackupData::path($nama), $nama);
    }

    private function validasiKonfirmasi(Request $request): void
    {
        $request->validate([
            'password'   => ['required', 'current_password'],
            'konfirmasi' => ['required', 'in:PULIHKAN'],
        ], [
            'password.required'         => 'Masukkan password Anda untuk melanjutkan.',
            'password.current_password' => 'Password salah.',
            'konfirmasi.in'             => 'Ketik PULIHKAN (huruf besar semua) untuk melanjutkan.',
            'konfirmasi.required'       => 'Ketik PULIHKAN (huruf besar semua) untuk melanjutkan.',
        ]);
    }

    private function proses(string $path, string $nama)
    {
        try {
            $hasil = BackupData::pulihkan($path);
        } catch (\Throwable $e) {
            report($e);
            ActivityLog::catat('restore', "GAGAL memulihkan dari {$nama}: ".$e->getMessage(), 'Backup & Restore');

            return redirect()->route('admin.backup')->with('error',
                'Pemulihan gagal: '.$e->getMessage().' — Bila data terlihat berubah/rusak, pulihkan dari berkas backup berawalan "_prarestore" di daftar ini.'
            );
        }

        // Dicatat SETELAH restore: tabel log ikut dipulihkan, jadi catatan sebelumnya tidak akan bertahan.
        ActivityLog::catat('restore', "Memulihkan data dari {$nama} ({$hasil['berkas']} berkas dikembalikan; cadangan sebelum restore: {$hasil['pra']})", 'Backup & Restore');

        return redirect()->route('admin.backup')->with('success',
            "Data berhasil dipulihkan dari {$nama}. Cadangan kondisi sebelumnya tersimpan sebagai {$hasil['pra']}."
        );
    }
}
