<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\LaporanAkhir;
use App\Mail\NilaiAkhirMail;
use App\Models\NilaiAkhir;
use App\Support\EmailNotifikasi;
use App\Models\PembimbingMagang;
use App\Models\ProfilMagang;
use App\Models\User;
use App\Support\DaftarNilaiAkhir;
use Illuminate\Http\Request;

/** Nilai akhir - sisi mentor: memberi / mengubah nilai peserta bimbingannya. */
class PenilaianController extends Controller
{
    use DaftarNilaiAkhir;

    public function index(Request $request)
    {
        $pembimbing = PembimbingMagang::cari($request->user());

        // Hanya peserta yang dipasangkan ke mentor ini
        $query = $this->kueriPeserta()->where('p.mentor_pembimbing_id', $pembimbing?->id ?? 0);

        if (\App\Support\Ekspor::diminta($request)) {
            return $this->unduhNilai($request, $query, 'nilai-akhir-peserta-bimbingan', 'Nilai Akhir Peserta Bimbingan');
        }

        return view('mentor.penilaian.index', $this->dataDaftar($request, $query));
    }

    public function form(Request $request, User $peserta)
    {
        abort_unless($this->bimbingan($request->user(), $peserta), 403, 'Peserta ini bukan bimbingan Anda.');

        if ($tolak = $this->tolakTanpaLaporan($peserta)) {
            return $tolak;
        }

        return view('mentor.penilaian.form', [
            'peserta' => $peserta,
            'profil'  => ProfilMagang::where('user_id', $peserta->id)->first(),
            'nilai'   => NilaiAkhir::where('user_id', $peserta->id)->first(),
            'laporan' => LaporanAkhir::where('user_id', $peserta->id)->first(),
        ]);
    }

    public function simpan(Request $request, User $peserta)
    {
        $mentor = $request->user();
        abort_unless($this->bimbingan($mentor, $peserta), 403, 'Peserta ini bukan bimbingan Anda.');

        if ($tolak = $this->tolakTanpaLaporan($peserta)) {
            return $tolak;
        }

        $aturan = ['catatan' => 'nullable|string|max:1000'];
        foreach (array_keys(NilaiAkhir::ASPEK) as $kolom) {
            $aturan[$kolom] = 'required|integer|between:0,100';
        }

        $data = $request->validate($aturan, [
            'required' => 'Nilai :attribute wajib diisi.',
            'integer'  => 'Nilai :attribute harus berupa angka bulat.',
            'between'  => 'Nilai :attribute harus antara 0 sampai 100.',
        ], NilaiAkhir::ASPEK);

        $skor  = collect($data)->only(array_keys(NilaiAkhir::ASPEK))->map(fn ($v) => (int) $v)->all();
        $nilai = NilaiAkhir::hitung($skor);

        $ada = NilaiAkhir::where('user_id', $peserta->id)->exists();

        NilaiAkhir::updateOrCreate(
            ['user_id' => $peserta->id],
            $skor + [
                'nilai_akhir'  => $nilai,
                'predikat'     => NilaiAkhir::predikat($nilai),
                'catatan'      => $data['catatan'] ?? null,
                'dinilai_oleh' => $mentor->id,
            ]
        );

        // Peserta dikabari lewat email saat nilai pertama kali keluar
        if (! $ada) {
            EmailNotifikasi::kirim($peserta->email, new NilaiAkhirMail(
                $peserta->name,
                NilaiAkhir::format($nilai),
                NilaiAkhir::predikat($nilai),
                $data['catatan'] ?? null
            ));
        }

        return redirect()->route('mentor.penilaian')->with(
            'success',
            'Nilai ' . $peserta->name . ($ada ? ' berhasil diperbarui' : ' berhasil disimpan')
            . ' (' . NilaiAkhir::format($nilai) . ', predikat ' . NilaiAkhir::predikat($nilai) . ').'
        );
    }

    /** Peserta wajib sudah mengunggah laporan akhir sebelum boleh dinilai. */
    private function tolakTanpaLaporan(User $peserta)
    {
        if (LaporanAkhir::where('user_id', $peserta->id)->exists()) {
            return null;
        }

        return redirect()->route('mentor.penilaian')->with(
            'error',
            $peserta->name . ' belum mengunggah laporan akhir, jadi belum bisa dinilai. Minta peserta mengunggahnya di menu Laporan Akhir.'
        );
    }

    /** Peserta (role magang) yang dibimbing mentor ini. */
    private function bimbingan(User $mentor, User $peserta): bool
    {
        if ($peserta->role !== 'magang') {
            return false;
        }

        $pembimbing = PembimbingMagang::cari($mentor);

        return $pembimbing !== null
            && ProfilMagang::where('user_id', $peserta->id)
                ->where('mentor_pembimbing_id', $pembimbing->id)
                ->exists();
    }
}
