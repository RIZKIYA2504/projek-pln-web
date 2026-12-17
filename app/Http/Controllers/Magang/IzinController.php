<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanIzinRequest;
use App\Mail\IzinBaruMail;
use App\Support\Berkas;
use App\Support\EmailNotifikasi;
use App\Support\Ekspor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Pengajuan izin / sakit oleh peserta magang. */
class IzinController extends Controller
{
    /** Unduh Excel / PDF riwayat pengajuan izin & sakit milik sendiri. */
    public function unduhIzin(Request $request)
    {
        $baris = DB::table('pengajuan_izins')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($z) => [
                ucfirst((string) $z->jenis),
                Carbon::parse($z->tanggal_mulai)->format('d/m/Y'),
                Carbon::parse($z->tanggal_selesai)->format('d/m/Y'),
                \App\Models\PengajuanIzin::hariKerja($z->tanggal_mulai, $z->tanggal_selesai),
                (string) $z->keterangan,
                ucfirst(strtolower(trim((string) $z->status))),
                (string) ($z->catatan_mentor ?? ''),
                Carbon::parse($z->created_at)->format('d/m/Y H:i'),
            ])->all();

        return Ekspor::unduh($request, 'pengajuan-izin-sakit-saya', 'Riwayat Pengajuan Izin dan Sakit',
            ['Jenis', 'Mulai', 'Selesai', 'Lama (hari kerja)', 'Keterangan', 'Status', 'Catatan Mentor', 'Diajukan'],
            $baris,
            [
                'info' => ['Nama' => Auth::user()->name],
                'rata' => ['c', 'c', 'c', 'c', 'l', 'c', 'l', 'c'],
            ]);
    }

    /**
     * DAFTAR PENGAJUAN IZIN
     */
    public function indexIzin(): View
    {
        $pengajuanIzin = DB::table('pengajuan_izins')
            ->where('user_id', Auth::id())
            ->select(
                'id',
                'user_id',
                'jenis',
                'tanggal_mulai',
                'tanggal_selesai',
                'keterangan',
                'bukti',
                'status',
                'catatan_mentor',
                'created_at',
                'updated_at'
            )
            ->orderByDesc('created_at')
            ->get();

        return view('magang.izin.index', compact('pengajuanIzin'));
    }

    /**
     * FORM PENGAJUAN IZIN
     */
    public function formIzin(): View
    {
        return view('magang.izin.form');
    }

    /**
     * SIMPAN PENGAJUAN IZIN
     */
public function storeIzin(SimpanIzinRequest $request)
{
    $data = $request->validated();

    if ($data['jenis'] === 'izin') {
        $data['tanggal_selesai'] = $data['tanggal_mulai'];
    }

    // Izin / sakit hanya bisa diajukan selama masa magang
    if ($pesan = \App\Models\ProfilMagang::pesanDiLuarMasa(Auth::id())) {
        return back()->withInput()->with('error', $pesan);
    }

    // Izin hanya satu hari; sakit maksimal 7 hari kerja
    $hariKerja = \App\Models\PengajuanIzin::hariKerja($data['tanggal_mulai'], $data['tanggal_selesai']);
    $maksHari  = \App\Models\PengajuanIzin::MAKS_HARI[$data['jenis']];

    if ($hariKerja < 1) {
        return back()->withInput()->with('error', 'Tanggal yang kamu pilih hanya berisi akhir pekan, jadi tidak perlu mengajukan ' . $data['jenis'] . '.');
    }

    if ($hariKerja > $maksHari) {
        return back()->withInput()->with(
            'error',
            'Sakit maksimal ' . $maksHari . ' hari kerja. Pengajuanmu ' . $hariKerja
            . ' hari kerja, jadi tidak bisa dikirim. Perpendek rentang tanggalnya.'
        );
    }

    // Tolak bila bertumpuk dengan pengajuan lain yang masih menunggu / sudah disetujui
    $bentrok = DB::table('pengajuan_izins')
        ->where('user_id', Auth::id())
        ->whereRaw('LOWER(TRIM(status)) IN (?, ?)', ['menunggu', 'disetujui'])
        ->whereDate('tanggal_mulai', '<=', $data['tanggal_selesai'])
        ->whereDate('tanggal_selesai', '>=', $data['tanggal_mulai'])
        ->first();

    if ($bentrok) {
        return back()->withInput()->with(
            'error',
            'Tanggal yang kamu pilih bertumpuk dengan pengajuan ' . ucfirst($bentrok->jenis) . ' lain ('
            . Carbon::parse($bentrok->tanggal_mulai)->format('d/m/Y') . ' - '
            . Carbon::parse($bentrok->tanggal_selesai)->format('d/m/Y')
            . ') yang masih menunggu atau sudah disetujui.'
        );
    }

    // Tidak bisa mengajukan izin / sakit pada tanggal yang sudah diabsen masuk
    $tanggalSudahAbsen = DB::table('absensis')
        ->where('user_id', Auth::id())
        ->whereDate('tanggal', '>=', $data['tanggal_mulai'])
        ->whereDate('tanggal', '<=', $data['tanggal_selesai'])
        ->whereNotNull('jam_masuk')
        ->orderBy('tanggal')
        ->value('tanggal');

    if ($tanggalSudahAbsen) {
        return back()->withInput()->with(
            'error',
            'Kamu sudah absen masuk pada ' . Carbon::parse($tanggalSudahAbsen)->format('d/m/Y')
            . ', jadi tanggal itu tidak bisa diajukan sebagai izin/sakit.'
        );
    }

    // Bukti disimpan di storage tunggal (privat), dibuka lewat route berotorisasi
    $pathBukti = Berkas::simpan($request->file('bukti'), Berkas::folder(Auth::id(), Berkas::IZIN));

    if (! $pathBukti) {
        return back()->withInput()->with('error', 'File bukti gagal disimpan.');
    }

    // 1. Simpan pengajuan.
    try {
        DB::table('pengajuan_izins')->insert([
            'user_id' => Auth::id(),
            'jenis' => $data['jenis'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'keterangan' => $data['keterangan'],
            'bukti' => $pathBukti,
            'status' => 'menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    } catch (\Throwable $e) {
        Berkas::hapus($pathBukti);
        report($e);

        return back()
            ->withInput()
            ->with('error', 'Pengajuan gagal disimpan. Periksa log Laravel.');
    }

    // Mentor melihat pengajuan baru lewat badge "menunggu" di menu Izin & Sakit, dan juga dikabari lewat email.
    if ($mentor = EmailNotifikasi::mentorDari((int) Auth::id())) {
        EmailNotifikasi::kirim($mentor->email, new IzinBaruMail(
            $mentor->name,
            Auth::user()->name,
            $data['jenis'],
            EmailNotifikasi::rentang($data['tanggal_mulai'], $data['tanggal_selesai']),
            $data['keterangan']
        ));
    }

    $pesan = 'Pengajuan berhasil dikirim. Segera lapor langsung ke mentor kamu agar pengajuan ini disetujui.';

    return redirect()
        ->route('magang.izin')
        ->with('success', $pesan);
}

    /**
     * LIHAT BUKTI PENGAJUAN IZIN
     */
    public function lihatBukti(int $id)
    {
        $izin = DB::table('pengajuan_izins')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->first();

        abort_unless($izin && $izin->bukti, 404, 'Data bukti tidak ditemukan.');

        abort_unless(Berkas::ada($izin->bukti), 404, 'File bukti tidak ditemukan.');

        return Berkas::kirim($izin->bukti, [
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
