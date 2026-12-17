<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PendaftaranDitolakMail;
use App\Mail\PendaftaranDiterimaMail;
use App\Models\Pendaftaran;
use App\Models\PembimbingMagang;
use App\Models\User;
use Illuminate\Validation\Rule;
use App\Models\Periode;
use App\Models\ProfilMagang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PendaftarController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'diajukan');

        $query = Pendaftaran::with('user', 'periode')->where('status', '!=', 'draft');
        if (in_array($status, ['diajukan', 'diterima', 'ditolak'], true)) {
            $query->where('status', $status);
        }

        if (\App\Support\Ekspor::diminta($request)) {
            return $this->unduh($request, (clone $query)->oldest('diajukan_at')->orderBy('id')->get(), $status);
        }

        return view('admin.pendaftar.index', [
            'daftar' => $query->oldest('diajukan_at')->orderBy('id')->paginate(15)->withQueryString(),
            'status'       => $status,
            'periodeAktif' => Periode::terkini(),
            'jumlah'  => [
                'diajukan' => Pendaftaran::where('status', 'diajukan')->count(),
                'diterima' => Pendaftaran::where('status', 'diterima')->count(),
                'ditolak'  => Pendaftaran::where('status', 'ditolak')->count(),
            ],
        ]);
    }

    /** Unduh Excel / PDF daftar pendaftar sesuai tab status yang sedang dipakai. */
    private function unduh(Request $request, $daftar, string $status)
    {
        $data = $daftar->map(fn ($p) => [
            $p->nama_lengkap, $p->user?->email, $p->nim, Pendaftaran::jenjangPendek($p->jenjang), $p->institusi, $p->jurusan,
            $p->periode?->nama ?? '-',
            $p->tanggal_mulai->format('d/m/Y') . ' - ' . $p->tanggal_selesai->format('d/m/Y'),
            $p->diajukan_at?->format('d/m/Y H:i'),
            $p->statusLabel(),
        ])->all();

        return \App\Support\Ekspor::unduh($request, 'data-pendaftar', 'Data Pendaftar Magang',
            ['Nama', 'Email', 'NIM/NIS', 'Jenjang', 'Sekolah/Kampus', 'Jurusan', 'Periode', 'Rencana Magang', 'Diajukan', 'Status'],
            $data,
            [
                'info' => ['Status' => ['diajukan' => 'Menunggu verifikasi', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'][$status] ?? 'Semua'],
                'rata' => ['l', 'l', 'l', 'c', 'l', 'l', 'l', 'c', 'c', 'c'],
            ]);
    }

    public function show(Pendaftaran $pendaftaran)
    {
        abort_if($pendaftaran->status === 'draft', 404);

        $pendaftaran->load('user', 'verifikator', 'periode');
        $profil = $pendaftaran->user->profilMagang;

        return view('admin.pendaftar.show', [
            'p'            => $pendaftaran,
            'mirip'        => Pendaftaran::mirip($pendaftaran),
            'mentors'      => User::where('role', 'mentor')->orderBy('name')->get(),
            'mentorSaatIni' => $profil?->mentor_pembimbing_id
                ? PembimbingMagang::find($profil->mentor_pembimbing_id)?->user_id
                : null,
        ]);
    }

    public function terima(Request $request, Pendaftaran $pendaftaran)
    {
        abort_unless($pendaftaran->status === 'diajukan', 422, 'Pendaftaran sudah diverifikasi.');

        $request->validate([
            'catatan_admin' => 'nullable|string|max:500',
            'mentor_id'     => ['nullable', Rule::exists('users', 'id')->where('role', 'mentor')],
        ]);

        // Status dan kuota dicek ulang di dalam transaksi dengan baris dikunci, supaya dua admin
        // yang menerima bersamaan tidak bisa memproses pendaftar yang sama dua kali atau
        // melewati batas kuota.
        $hasil = DB::transaction(function () use ($request, $pendaftaran) {
            $terkunci = Pendaftaran::lockForUpdate()->find($pendaftaran->id);

            if (! $terkunci || $terkunci->status !== 'diajukan') {
                return 'sudah_diverifikasi';
            }

            if ($terkunci->periode_id) {
                $periode = Periode::lockForUpdate()->find($terkunci->periode_id);

                if ($periode && $periode->penuh()) {
                    return $periode;
                }
            }

            // NIM yang sama tidak boleh dipakai dua peserta yang masa magangnya masih berjalan
            if (Pendaftaran::nimDipakai($terkunci->nim, $terkunci->id, true)) {
                return 'nim_bentrok';
            }

            $terkunci->update([
                'status'            => 'diterima',
                'catatan_admin'     => $request->catatan_admin,
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_at'   => now(),
            ]);

            // Diterima -> siapkan profil magang (sumber data tunggal untuk absensi, izin, logbook, dst.)
            ProfilMagang::dariPendaftaran($terkunci);

            $this->pasangPembimbing($terkunci->user_id, $request->mentor_id);

            return null;
        });

        if ($hasil === 'sudah_diverifikasi') {
            return back()->withErrors(['kuota' => 'Pendaftaran ini sudah diverifikasi oleh admin lain.']);
        }

        if ($hasil === 'nim_bentrok') {
            return back()->withErrors([
                'kuota' => 'NIM/NIS pendaftar ini sudah dipakai peserta lain yang masa magangnya masih berjalan. '
                    . 'Periksa data pendaftar, atau tolak pendaftaran ini.',
            ]);
        }

        if ($hasil instanceof Periode) {
            return back()->withErrors([
                'kuota' => "Kuota {$hasil->nama} sudah penuh ({$hasil->kuota} dari {$hasil->kuota}). "
                    . 'Pendaftar ini tidak dapat diterima. Naikkan kuota di menu Periode & Kuota, atau tolak pendaftaran ini.',
            ]);
        }

        $pendaftaran->refresh();

        return $this->kirimEmail($pendaftaran, new PendaftaranDiterimaMail($pendaftaran), 'diterima');
    }

    public function tolak(Request $request, Pendaftaran $pendaftaran)
    {
        abort_unless($pendaftaran->status === 'diajukan', 422, 'Pendaftaran sudah diverifikasi.');

        $karenaKuota = $request->boolean('karena_kuota');

        if ($karenaKuota) {
            $periode = $pendaftaran->periode;

            if (! $periode || ! $periode->penuh()) {
                return back()->withErrors(['kuota' => 'Kuota periode ini belum penuh, jadi tidak bisa ditolak dengan alasan kuota.']);
            }

            $catatan = "Kuota {$periode->nama} sudah penuh ({$periode->kuota} dari {$periode->kuota} peserta).";
        } else {
            $request->validate(
                ['catatan_admin' => 'required|string|min:5|max:500'],
                [
                    'catatan_admin.required' => 'Alasan penolakan wajib diisi.',
                    'catatan_admin.min'      => 'Alasan penolakan minimal 5 karakter.',
                ]
            );
            $catatan = $request->catatan_admin;
        }

        $pendaftaran->update([
            'status'            => 'ditolak',
            'catatan_admin'     => $catatan,
            'diverifikasi_oleh' => $request->user()->id,
            'diverifikasi_at'   => now(),
        ]);

        return $this->kirimEmail($pendaftaran, new PendaftaranDitolakMail($pendaftaran, $karenaKuota), 'ditolak');
    }

    /** Pasang / ganti mentor pembimbing untuk peserta yang sudah diterima. */
    public function setPembimbing(Request $request, Pendaftaran $pendaftaran)
    {
        abort_unless($pendaftaran->status === 'diterima', 422, 'Pendaftar belum diterima.');

        $request->validate([
            'mentor_id' => ['required', Rule::exists('users', 'id')->where('role', 'mentor')],
        ], ['mentor_id.required' => 'Pilih mentor pembimbing.']);

        ProfilMagang::dariPendaftaran($pendaftaran, false);

        $this->pasangPembimbing($pendaftaran->user_id, $request->mentor_id);

        return back()->with('success', 'Mentor pembimbing untuk '.$pendaftaran->nama_lengkap.' disimpan.');
    }

    private function pasangPembimbing(int $pesertaId, $mentorId): void
    {
        if (! $mentorId) {
            return;
        }

        $mentor = User::where('role', 'mentor')->find($mentorId);

        if (! $mentor) {
            return;
        }

        $pb = PembimbingMagang::untukUser($mentor);

        ProfilMagang::where('user_id', $pesertaId)->update([
            'mentor_pembimbing_id' => $pb->id,
            'bidang_id'            => $pb->bidang_id,
        ]);
    }

    /** Status tetap tersimpan walau email gagal terkirim */
    private function kirimEmail(Pendaftaran $p, $mailable, string $hasil)
    {
        try {
            Mail::to($p->user->email)->send($mailable);
            $pesan = "Pendaftaran {$p->nama_lengkap} {$hasil}. Email notifikasi sudah dikirim.";
            $tipe  = 'success';
        } catch (\Throwable $e) {
            report($e);
            $pesan = "Pendaftaran {$p->nama_lengkap} {$hasil}, tetapi email notifikasi GAGAL dikirim. Cek pengaturan MAIL di .env.";
            $tipe  = 'warning';
        }

        return redirect()->route('admin.pendaftar.index', ['status' => $p->status])->with($tipe, $pesan);
    }
}
