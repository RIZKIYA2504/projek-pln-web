<?php

namespace App\Http\Controllers\K3;

use App\Http\Controllers\Controller;
use App\Models\KartuAkses;
use App\Models\KartuAksesPengajuan;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Verifikasi pengajuan kartu akses oleh petugas K3: setujui (terbitkan kartu) atau tolak. */
class PengajuanKartuController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['diajukan', 'disetujui', 'ditolak', 'semua'], true)
            ? $request->query('status') : 'diajukan';
        $cari = trim((string) $request->query('cari', ''));

        $query = DB::table('kartu_akses_pengajuans as k')
            ->join('users as u', 'u.id', '=', 'k.user_id')
            ->leftJoin('profil_magang as p', 'p.user_id', '=', 'k.user_id')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->select(
                'k.id', 'k.jenis', 'k.alasan', 'k.status', 'k.created_at', 'k.diverifikasi_at',
                'u.name', 'u.email', 'p.nim', 'p.kampus', 'p.tgl_mulai', 'p.tgl_selesai', 'b.nama_bidang'
            );

        if ($status !== 'semua') {
            $query->where('k.status', $status);
        }

        if ($cari !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cari) . '%';
            $query->where(fn ($q) => $q->where('u.name', 'like', $like)
                ->orWhere('p.nim', 'like', $like)
                ->orWhere('p.kampus', 'like', $like));
        }

        // Yang menunggu: terlama dulu (antrian); lainnya: terbaru dulu
        $status === 'diajukan' ? $query->orderBy('k.id') : $query->orderByDesc('k.id');

        $jumlah = KartuAksesPengajuan::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        if (\App\Support\Ekspor::diminta($request)) {
            $data = $query->get()->map(fn ($r) => [
                $r->name, $r->nim, $r->kampus, $r->nama_bidang,
                $r->tgl_mulai ? \Illuminate\Support\Carbon::parse($r->tgl_mulai)->format('d/m/Y') : '',
                $r->tgl_selesai ? \Illuminate\Support\Carbon::parse($r->tgl_selesai)->format('d/m/Y') : '',
                ucfirst((string) $r->jenis),
                \Illuminate\Support\Carbon::parse($r->created_at)->format('d/m/Y H:i'),
                ucfirst((string) $r->status),
                $r->alasan,
            ])->all();

            return \App\Support\Ekspor::unduh($request, 'pengajuan-kartu-akses', 'Pengajuan Kartu Akses',
                ['Nama', 'NIM/NIS', 'Sekolah/Kampus', 'Bidang', 'Magang Mulai', 'Magang Selesai', 'Jenis', 'Diajukan', 'Status', 'Alasan'],
                $data,
                [
                    'info' => ['Status' => $status === 'semua' ? 'Semua' : ucfirst($status), 'Pencarian' => $cari],
                    'rata' => ['l', 'l', 'l', 'l', 'c', 'c', 'c', 'c', 'c', 'l'],
                ]);
        }

        return view('k3.pengajuan.index', [
            'rows'   => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'cari'   => $cari,
            'jumlah' => [
                'diajukan'  => (int) $jumlah->get('diajukan', 0),
                'disetujui' => (int) $jumlah->get('disetujui', 0),
                'ditolak'   => (int) $jumlah->get('ditolak', 0),
                'semua'     => (int) $jumlah->sum(),
            ],
        ]);
    }

    public function show(KartuAksesPengajuan $pengajuan)
    {
        $pengajuan->load(['user', 'verifikator', 'kartu']);

        $profil = DB::table('profil_magang as p')
            ->leftJoin('bidang as b', 'b.id', '=', 'p.bidang_id')
            ->where('p.user_id', $pengajuan->user_id)
            ->select('p.nim', 'p.kampus', 'p.jurusan', 'p.tgl_mulai', 'p.tgl_selesai', 'b.nama_bidang')
            ->first();

        $pendaftaran = Pendaftaran::where('user_id', $pengajuan->user_id)->first();

        // Kartu berlaku selama masa magang: mulai hari ini (atau tanggal mulai magang bila belum mulai) sampai akhir magang
        $hariIni      = today()->toDateString();
        $jadwalAda    = (bool) ($profil && $profil->tgl_mulai && $profil->tgl_selesai);
        $akhirMagang  = $jadwalAda ? \Illuminate\Support\Carbon::parse($profil->tgl_selesai)->toDateString() : null;
        $mulaiMagang  = $jadwalAda ? \Illuminate\Support\Carbon::parse($profil->tgl_mulai)->toDateString() : null;
        $mulaiKartu   = $mulaiMagang && $mulaiMagang > $hariIni ? $mulaiMagang : $hariIni;

        return view('k3.pengajuan.show', [
            'pengajuan'     => $pengajuan,
            'jadwalAda'     => $jadwalAda,
            'akhirMagang'   => $akhirMagang,
            'mulaiKartu'    => $mulaiKartu,
            'magangSelesai' => $akhirMagang !== null && $akhirMagang < $hariIni,
            'profil'      => $profil,
            'pendaftaran' => $pendaftaran,
            'kartuAktif'  => KartuAkses::where('user_id', $pengajuan->user_id)->where('status', 'aktif')->latest('id')->first(),
            'riwayatKartu' => KartuAkses::where('user_id', $pengajuan->user_id)->latest('id')->get(),
        ]);
    }

    public function setujui(Request $request, KartuAksesPengajuan $pengajuan)
    {
        $request->merge(['nomor_kartu' => trim((string) $request->input('nomor_kartu'))]);

        // Kartu akses dipakai peserta selama masa magang: hanya bisa diterbitkan untuk peserta yang punya jadwal
        // magang dan belum selesai, berlaku mulai hari ini (atau tanggal mulai magang bila belum mulai),
        // dan tidak boleh melewati akhir masa magang.
        $profil = \App\Models\ProfilMagang::where('user_id', $pengajuan->user_id)->first();

        if (! $profil || ! $profil->tgl_mulai || ! $profil->tgl_selesai) {
            return back()->with('error', 'Peserta ini belum punya jadwal masa magang, jadi kartu belum dapat diterbitkan. Lengkapi data penempatannya atau tolak pengajuan ini.');
        }

        $hariIni     = today()->toDateString();
        $akhirMagang = $profil->tgl_selesai->toDateString();
        $mulaiKartu  = $profil->tgl_mulai->toDateString() > $hariIni ? $profil->tgl_mulai->toDateString() : $hariIni;

        if ($akhirMagang < $hariIni) {
            return back()->with('error', 'Masa magang peserta ini sudah berakhir pada ' . $profil->tgl_selesai->format('d/m/Y') . ', jadi kartu tidak dapat diterbitkan. Tolak pengajuan ini.');
        }

        $aturanSampai = ['required', 'date', 'after_or_equal:' . $mulaiKartu, 'before_or_equal:' . $akhirMagang];

        $data = $request->validate([
            'nomor_kartu'    => ['required', 'string', 'max:50', \Illuminate\Validation\Rule::unique('kartu_akses', 'nomor_kartu')->where(fn ($q) => $q->where('status', '!=', 'dikembalikan'))],
            'berlaku_sampai' => $aturanSampai,
            'catatan'        => ['nullable', 'string', 'max:500'],
        ], [
            'nomor_kartu.required' => 'Nomor kartu wajib diisi.',
            'nomor_kartu.unique'   => 'Nomor kartu ini masih dipakai (aktif, hilang, atau sudah diganti). Nomor kartu baru bisa dipakai lagi setelah kartunya berstatus Dikembalikan.',
            'berlaku_sampai.required'        => 'Tanggal berlaku sampai wajib diisi.',
            'berlaku_sampai.after_or_equal'  => 'Tanggal berlaku tidak boleh sebelum ' . \Illuminate\Support\Carbon::parse($mulaiKartu)->format('d/m/Y') . '.',
            'berlaku_sampai.before_or_equal' => 'Masa berlaku kartu tidak boleh melewati akhir masa magang peserta (' . \Illuminate\Support\Carbon::parse($akhirMagang)->format('d/m/Y') . ').',
        ]);

        $k3 = $request->user();

        $hasil = DB::transaction(function () use ($pengajuan, $data, $k3, $mulaiKartu) {
            $p = KartuAksesPengajuan::lockForUpdate()->find($pengajuan->id);

            if (! $p || $p->status !== 'diajukan') {
                return 'Pengajuan ini sudah diproses sebelumnya.';
            }

            $aktifLama = KartuAkses::where('user_id', $p->user_id)->where('status', 'aktif')->lockForUpdate()->get();

            if ($p->jenis === 'baru' && $aktifLama->isNotEmpty()) {
                return 'Peserta ini sudah punya kartu aktif (' . $aktifLama->first()->nomor_kartu . '). Tolak pengajuan ini atau ubah status kartu lamanya dulu.';
            }

            // Penggantian: kartu lama otomatis berstatus "diganti"
            foreach ($aktifLama as $lama) {
                $lama->update(['status' => 'diganti']);
            }

            KartuAkses::create([
                'user_id'          => $p->user_id,
                'pengajuan_id'     => $p->id,
                'nomor_kartu'      => $data['nomor_kartu'],
                'berlaku_mulai'    => $mulaiKartu,
                'berlaku_sampai'   => $data['berlaku_sampai'],
                'status'           => 'aktif',
                'catatan'          => $data['catatan'] ?? null,
                'diterbitkan_oleh' => $k3->id,
            ]);

            $p->update([
                'status'            => 'disetujui',
                'catatan_k3'        => $data['catatan'] ?? null,
                'diverifikasi_oleh' => $k3->id,
                'diverifikasi_at'   => now(),
            ]);

            return true;
        });

        if ($hasil !== true) {
            return back()->withInput()->with('error', $hasil);
        }

        // Kembali ke halaman detail: hasilnya tampil penuh di bagian atas, bukan hanya pesan singkat di daftar
        return redirect()->route('k3.pengajuan.show', $pengajuan->id);
    }

    public function tolak(Request $request, KartuAksesPengajuan $pengajuan)
    {
        $data = $request->validate([
            'catatan_k3' => ['required', 'string', 'max:500'],
        ], [
            'catatan_k3.required' => 'Tuliskan alasan penolakan agar peserta tahu apa yang perlu diperbaiki.',
        ]);

        $k3 = $request->user();

        $hasil = DB::transaction(function () use ($pengajuan, $data, $k3) {
            $p = KartuAksesPengajuan::lockForUpdate()->find($pengajuan->id);

            if (! $p || $p->status !== 'diajukan') {
                return 'Pengajuan ini sudah diproses sebelumnya.';
            }

            $p->update([
                'status'            => 'ditolak',
                'catatan_k3'        => $data['catatan_k3'],
                'diverifikasi_oleh' => $k3->id,
                'diverifikasi_at'   => now(),
            ]);

            return true;
        });

        if ($hasil !== true) {
            return back()->with('error', $hasil);
        }

        return redirect()->route('k3.pengajuan.show', $pengajuan->id);
    }
}
