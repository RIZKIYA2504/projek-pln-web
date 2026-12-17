<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Mail\IzinDiprosesMail;
use App\Support\Berkas;
use App\Support\EmailNotifikasi;
use App\Support\Ekspor;
use App\Support\LayananMentor;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Pengajuan izin / sakit peserta bimbingan: daftar, setujui, tolak, bukti, dan unduh. */
class IzinController extends Controller
{
    public function __construct(private LayananMentor $layanan)
    {
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR PENGAJUAN IZIN PESERTA
    |--------------------------------------------------------------------------
    */

    public function izinIndex(Request $request): View
    {
        $user = $request->user();

        $izin = collect();
        $namaBidang = '-';

        if (
            !Schema::hasTable('pembimbing_magangs') ||
            !Schema::hasColumn('pembimbing_magangs', 'email') ||
            !Schema::hasTable('profil_magang') ||
            !Schema::hasColumn('profil_magang', 'mentor_pembimbing_id') ||
            !Schema::hasColumn('profil_magang', 'user_id') ||
            !Schema::hasTable('users') ||
            !Schema::hasColumn('users', 'name')
        ) {
            return view('mentor.izin.index', compact('izin', 'namaBidang'));
        }

        $pembimbing = $this->layanan->ambilDataPembimbing($user->email);
        $namaBidang = $pembimbing->nama_bidang ?? '-';

        $tabelIzin = $this->layanan->namaTabelIzin();

        if (
            $pembimbing &&
            $tabelIzin &&
            Schema::hasColumn($tabelIzin, 'user_id') &&
            Schema::hasColumn($tabelIzin, 'id')
        ) {
            $pesertaIds = DB::table('profil_magang')
                ->where('mentor_pembimbing_id', $pembimbing->id)
                ->pluck('user_id');

            if ($pesertaIds->isNotEmpty()) {
                $izin = DB::table($tabelIzin . ' as z')
                    ->join('users as u', 'u.id', '=', 'z.user_id')
                    ->whereIn('z.user_id', $pesertaIds)
                    ->select('z.*', 'u.name as nama_peserta')
                    ->orderByDesc('z.id')
                    ->get();
            }
        }

        return view('mentor.izin.index', compact('izin', 'namaBidang'));
    }

    /*
    |--------------------------------------------------------------------------
    | AMBIL PENGAJUAN IZIN MILIK PEMBIMBING
    |--------------------------------------------------------------------------
    */

    private function ambilPengajuanMilikPembimbing(
        Request $request,
        int $id
    ): object {
        $user = $request->user();

        $tabelIzin = $this->layanan->namaTabelIzin();

        abort_unless(
            $tabelIzin &&
            Schema::hasColumn($tabelIzin, 'id') &&
            Schema::hasColumn($tabelIzin, 'user_id'),
            404,
            'Tabel pengajuan izin tidak ditemukan.'
        );

        $query = DB::table($tabelIzin . ' as z')
            ->where('z.id', $id);

        // Superadmin dapat mengakses seluruh pengajuan.
        if ($user->role === 'superadmin') {
            $izin = $query->first();

            abort_unless(
                $izin,
                404,
                'Pengajuan izin tidak ditemukan.'
            );

            return $izin;
        }

        // Mentor hanya dapat mengakses peserta bimbingannya.
        $pembimbing = $this->layanan->ambilDataPembimbing($user->email);

        abort_unless(
            $pembimbing,
            403,
            'Data pembimbing tidak ditemukan.'
        );

        $izin = $query
            ->whereExists(function ($subQuery) use ($pembimbing) {
                $subQuery->select(DB::raw(1))
                    ->from('profil_magang as p')
                    ->whereColumn('p.user_id', 'z.user_id')
                    ->where(
                        'p.mentor_pembimbing_id',
                        $pembimbing->id
                    );
            })
            ->first();

        abort_unless(
            $izin,
            404,
            'Pengajuan izin tidak ditemukan.'
        );

        return $izin;
    }

    /*
    |--------------------------------------------------------------------------
    | SETUJUI PENGAJUAN IZIN
    |--------------------------------------------------------------------------
    */

    public function setujuiIzin(
        Request $request,
        int $id
    ): RedirectResponse {
        $izin = $this->ambilPengajuanMilikPembimbing(
            $request,
            $id
        );

        if (strtolower((string) ($izin->status ?? '')) !== 'menunggu') {
            return back()->with(
                'error',
                'Pengajuan ini sudah diproses sebelumnya.'
            );
        }

        $tabelIzin = $this->layanan->namaTabelIzin();

        // Jangan setujui bila peserta sudah absen masuk pada tanggal yang diajukan
        $tanggalSudahAbsen = DB::table('absensis')
            ->where('user_id', $izin->user_id)
            ->whereDate('tanggal', '>=', $izin->tanggal_mulai)
            ->whereDate('tanggal', '<=', $izin->tanggal_selesai)
            ->whereNotNull('jam_masuk')
            ->orderBy('tanggal')
            ->value('tanggal');

        if ($tanggalSudahAbsen) {
            return back()->with(
                'error',
                'Pengajuan tidak dapat disetujui: peserta sudah absen masuk pada '
                . \Illuminate\Support\Carbon::parse($tanggalSudahAbsen)->format('d/m/Y')
                . '. Tolak pengajuan ini, atau minta peserta mengajukan ulang untuk tanggal lain.'
            );
        }

        // Jangan setujui bila bertumpuk dengan izin / sakit lain yang sudah disetujui
        $bentrokIzin = DB::table($tabelIzin)
            ->where('user_id', $izin->user_id)
            ->where('id', '!=', $izin->id)
            ->whereRaw('LOWER(TRIM(status)) = ?', ['disetujui'])
            ->whereDate('tanggal_mulai', '<=', $izin->tanggal_selesai)
            ->whereDate('tanggal_selesai', '>=', $izin->tanggal_mulai)
            ->exists();

        if ($bentrokIzin) {
            return back()->with(
                'error',
                'Pengajuan tidak dapat disetujui: tanggalnya bertumpuk dengan izin/sakit lain yang sudah disetujui.'
            );
        }

        $dataUpdate = [
            'status' => 'disetujui',
        ];

        if (Schema::hasColumn($tabelIzin, 'updated_at')) {
            $dataUpdate['updated_at'] = now();
        }

        if (Schema::hasColumn($tabelIzin, 'catatan_mentor')) {
            $dataUpdate['catatan_mentor'] = null;
        }

        DB::table($tabelIzin)
            ->where('id', $id)
            ->update($dataUpdate);

        $this->kabariPeserta($izin, true, null);

        return back()->with(
            'success',
            'Pengajuan izin berhasil disetujui.'
        );
    }

    /** Email ke peserta bahwa pengajuannya sudah disetujui / ditolak (gagal kirim tidak mengganggu proses). */
    private function kabariPeserta(object $izin, bool $disetujui, ?string $catatan): void
    {
        $peserta = \App\Models\User::find($izin->user_id);

        if (! $peserta) {
            return;
        }

        EmailNotifikasi::kirim($peserta->email, new IzinDiprosesMail(
            $peserta->name,
            (string) $izin->jenis,
            EmailNotifikasi::rentang($izin->tanggal_mulai, $izin->tanggal_selesai),
            $disetujui,
            $catatan
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | TOLAK PENGAJUAN IZIN
    |--------------------------------------------------------------------------
    */

    public function tolakIzin(
        Request $request,
        int $id
    ): RedirectResponse {
        $izin = $this->ambilPengajuanMilikPembimbing(
            $request,
            $id
        );

        if (strtolower((string) ($izin->status ?? '')) !== 'menunggu') {
            return back()->with(
                'error',
                'Pengajuan ini sudah diproses sebelumnya.'
            );
        }

        $tabelIzin = $this->layanan->namaTabelIzin();

        if (!Schema::hasColumn($tabelIzin, 'catatan_mentor')) {
            return back()->with(
                'error',
                'Kolom catatan_mentor belum tersedia pada tabel pengajuan izin.'
            );
        }

        $validated = $request->validate([
            'catatan_mentor' => [
                'required',
                'string',
                'max:1000',
            ],
        ], [
            'catatan_mentor.required' => 'Alasan penolakan wajib diisi.',
            'catatan_mentor.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $dataUpdate = [
            'status' => 'ditolak',
            'catatan_mentor' => $validated['catatan_mentor'],
        ];

        if (Schema::hasColumn($tabelIzin, 'updated_at')) {
            $dataUpdate['updated_at'] = now();
        }

        DB::table($tabelIzin)
            ->where('id', $id)
            ->update($dataUpdate);

        $this->kabariPeserta($izin, false, $validated['catatan_mentor']);

        return back()->with(
            'success',
            'Pengajuan izin berhasil ditolak.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LIHAT BUKTI PENGAJUAN IZIN
    |--------------------------------------------------------------------------
    */

public function lihatBuktiIzin(Request $request, int $id)
{
    $izin = $this->ambilPengajuanMilikPembimbing($request, $id);

    if (empty($izin->bukti)) {
        abort(404, 'Bukti pengajuan tidak tersedia.');
    }

    abort_unless(Berkas::ada($izin->bukti), 404, 'File bukti tidak ditemukan.');

    return Berkas::kirim($izin->bukti);
}

    /** Riwayat pengajuan izin / sakit peserta bimbingan. */
    public function unduhIzin(Request $request)
    {
        $data = $this->izinIndex($request)->getData();

        $baris = collect($data['izin'])->map(fn ($z) => [
            $z->nama_peserta,
            ucfirst((string) $z->jenis),
            Carbon::parse($z->tanggal_mulai)->format('d/m/Y'),
            Carbon::parse($z->tanggal_selesai)->format('d/m/Y'),
            \App\Models\PengajuanIzin::hariKerja($z->tanggal_mulai, $z->tanggal_selesai),
            $z->keterangan,
            ucfirst(strtolower(trim((string) $z->status))),
            $z->catatan_mentor ?? '',
        ])->all();

        return Ekspor::unduh($request, 'pengajuan-izin-sakit', 'Pengajuan Izin dan Sakit Peserta',
            ['Peserta', 'Jenis', 'Mulai', 'Selesai', 'Lama (hari kerja)', 'Keterangan', 'Status', 'Catatan Mentor'],
            $baris,
            [
                'info' => ['Bidang' => $data['namaBidang'] ?? null],
                'rata' => ['l', 'c', 'c', 'c', 'c', 'l', 'c', 'l'],
            ]);
    }
}
