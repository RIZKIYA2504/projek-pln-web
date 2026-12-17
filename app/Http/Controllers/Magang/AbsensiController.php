<?php

namespace App\Http\Controllers\Magang;

use App\Http\Controllers\Controller;
use App\Support\Berkas;
use App\Support\LayananMagang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Absensi harian peserta magang: halaman absensi, absen masuk, dan absen keluar. */
class AbsensiController extends Controller
{
    public function __construct(private LayananMagang $layanan)
    {
    }

    /** Halaman Absensi: jam, pemeriksaan GPS, tombol absen masuk dan keluar. */
    public function absensi(): View
    {
        return view('magang.absensi.index', $this->layanan->dataAbsensiHariIni(Auth::user()));
    }

    /**
     * ABSEN MASUK
     * Jika melewati jam masuk konfigurasi, status menjadi terlambat.
     */
    public function absenMasuk(Request $request)
    {
        $konfigurasi = $this->layanan->ambilKonfigurasi();
        $waktu = $this->layanan->waktuSekarang($konfigurasi);
        $userId = Auth::id();

        // Izin / sakit yang sudah disetujui
        $pengajuan = $this->layanan->pengajuanDisetujuiHariIni($userId, $waktu->toDateString());

        if ($pengajuan) {
            $jenis = ucfirst(strtolower($pengajuan->jenis));

            return $this->kembaliKeAbsensi(
                'error',
                "Absensi masuk tidak dapat dilakukan karena pengajuan {$jenis} kamu sudah disetujui untuk tanggal ini."
            );
        }

        // Hanya Senin - Jumat
        if ($waktu->dayOfWeekIso > 5) {
            return back()->with('error', 'Tidak ada jadwal absensi pada akhir pekan.');
        }

        // Absensi hanya dalam masa magang (tgl_mulai s.d. tgl_selesai)
        if ($pesan = \App\Models\ProfilMagang::pesanDiLuarMasa($userId, $waktu->toDateString())) {
            return back()->with('error', $pesan);
        }

        // Validasi GPS di backend
        $this->validasiLokasi($request, $konfigurasi);

        $batasMasuk = substr($konfigurasi->jam_masuk, 0, 5);
        $jamSekarang = $waktu->format('H:i');

        // Jam masuk = batas tepat waktu. Absen sebelum atau tepat pukul itu = hadir; lewat dari itu = terlambat.
        $status = $jamSekarang > $batasMasuk ? 'terlambat' : 'hadir';

        try {
            DB::transaction(function () use ($userId, $waktu, $status) {
                $absensi = DB::table('absensis')
                    ->where('user_id', $userId)
                    ->whereDate('tanggal', $waktu->toDateString())
                    ->lockForUpdate()
                    ->first();

                if ($absensi && $absensi->jam_masuk) {
                    throw new \RuntimeException('Kamu sudah absen masuk hari ini.');
                }

                $dataAbsensi = [
                    'jam_masuk' => $waktu->format('H:i:s'),
                    'status' => $status,
                    'updated_at' => $waktu,
                ];

                if ($absensi) {
                    DB::table('absensis')
                        ->where('id', $absensi->id)
                        ->update($dataAbsensi);
                } else {
                    DB::table('absensis')->insert(array_merge($dataAbsensi, [
                        'user_id' => $userId,
                        'tanggal' => $waktu->toDateString(),
                        'jam_pulang' => null,
                        'keterangan' => null,
                        'created_at' => $waktu,
                    ]));
                }
            });
        } catch (\RuntimeException $e) {
            return $this->kembaliKeAbsensi('error', $e->getMessage());
        }

        return $this->kembaliKeAbsensi(
            'success',
            $status === 'terlambat'
                ? 'Absensi masuk berhasil. Status kehadiran kamu tercatat terlambat.'
                : 'Absensi masuk berhasil. Kamu hadir tepat waktu.'
        );
    }

    /**
     * ABSEN KELUAR
     */
    public function absenKeluar(Request $request)
    {
        $konfigurasi = $this->layanan->ambilKonfigurasi();
        $waktu = $this->layanan->waktuSekarang($konfigurasi);

        $hari = $waktu->dayOfWeekIso;
        $userId = Auth::id();
        $tanggal = $waktu->toDateString();

        // Hanya Senin - Jumat
        if ($hari > 5) {
            return back()->with('error', 'Tidak ada jadwal absensi pada akhir pekan.');
        }

        // Absensi hanya dalam masa magang (tgl_mulai s.d. tgl_selesai)
        if ($pesan = \App\Models\ProfilMagang::pesanDiLuarMasa($userId, $tanggal)) {
            return back()->with('error', $pesan);
        }

        // Izin / sakit yang sudah disetujui
        $pengajuan = $this->layanan->pengajuanDisetujuiHariIni($userId, $tanggal);

        if ($pengajuan) {
            $jenis = ucfirst(strtolower($pengajuan->jenis));

            return $this->kembaliKeAbsensi(
                'error',
                "Absensi keluar tidak dapat dilakukan karena pengajuan {$jenis} kamu sudah disetujui untuk tanggal ini."
            );
        }

        // Logbook kegiatan diisi bersamaan dengan absen keluar (foto kegiatan wajib).
        // Bila logbook hari ini sudah diisi lewat menu Logbook (satu logbook per hari), absen keluar langsung dicatat.
        $perluLogbook = ! $this->layanan->sudahIsiLogbookHariIni($userId, $tanggal);
        if ($perluLogbook) {
            $validatorLogbook = \Illuminate\Support\Facades\Validator::make(
                $request->all(), \App\Support\LogbookLayanan::aturan(), \App\Support\LogbookLayanan::pesan()
            );
            \App\Support\AturanUnggah::periksaUnggahan($validatorLogbook, 'foto');
            $logbook = $validatorLogbook->validate();
        } else {
            $logbook = [];
        }

        // Validasi GPS di backend
        $this->validasiLokasi($request, $konfigurasi);

        // Jam keluar berbeda untuk hari Jumat
        $batasKeluar = $hari === 5
            ? substr($konfigurasi->jam_keluar_jumat, 0, 5)
            : substr($konfigurasi->jam_keluar, 0, 5);

        if ($waktu->format('H:i') < $batasKeluar) {
            return back()->with('error', "Absen keluar baru dibuka pukul {$batasKeluar} WIB.");
        }

        $fotoPath = null;

        try {
            DB::transaction(function () use ($userId, $waktu, $tanggal, $logbook, $request, $perluLogbook, &$fotoPath) {

                // Periksa ulang di dalam transaksi
                if ($this->layanan->pengajuanDisetujuiHariIni($userId, $tanggal)) {
                    throw new \RuntimeException(
                        'Absen keluar tidak dapat dilakukan karena pengajuan izin atau sakit kamu sudah disetujui.'
                    );
                }

                $absensi = DB::table('absensis')
                    ->where('user_id', $userId)
                    ->whereDate('tanggal', $tanggal)
                    ->lockForUpdate()
                    ->first();

                if (!$absensi || !$absensi->jam_masuk) {
                    throw new \RuntimeException('Kamu harus absen masuk terlebih dahulu.');
                }

                if ($absensi->jam_pulang) {
                    throw new \RuntimeException('Kamu sudah absen keluar hari ini.');
                }

                // 1. Simpan logbook hari ini (foto kegiatan wajib), kecuali sudah diisi dari menu Logbook
                if ($perluLogbook) {
                    $fotoPath = Berkas::simpan($request->file('foto'), Berkas::folder($userId, Berkas::LOGBOOK));

                    if (!$fotoPath) {
                        throw new \RuntimeException('Foto kegiatan gagal disimpan ke penyimpanan.');
                    }

                    \App\Models\Logbook::create([
                        'user_id'        => $userId,
                        'tanggal'        => $tanggal,
                        'nama_aktivitas' => $logbook['nama_aktivitas'],
                        'nama_pic'       => $logbook['nama_pic'],
                        'jam_mulai'      => $logbook['jam_mulai'],
                        'jam_selesai'    => $logbook['jam_selesai'],
                        'foto'           => $fotoPath,
                    ]);
                }

                // 2. Catat jam pulang: absen keluar baru berhasil setelah logbook tersimpan
                DB::table('absensis')
                    ->where('id', $absensi->id)
                    ->update([
                        'jam_pulang' => $waktu->format('H:i:s'),
                        'updated_at' => $waktu,
                    ]);
            });
        } catch (\RuntimeException $e) {
            if ($fotoPath) {
                Berkas::hapus($fotoPath);
            }

            return $this->kembaliKeAbsensi('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($fotoPath) {
                Berkas::hapus($fotoPath);
            }

            report($e);

            return $this->kembaliKeAbsensi('error', 'Absen keluar gagal diproses. Silakan coba lagi.');
        }

        return $this->kembaliKeAbsensi('success', $perluLogbook
            ? 'Absen keluar berhasil dan logbook hari ini sudah tersimpan.'
            : 'Absen keluar berhasil.');
    }

    /**
     * VALIDASI LOKASI GPS DI BACKEND (RUMUS HAVERSINE)
     */
    private function validasiLokasi(Request $request, object $konfigurasi): array
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required' => 'Lokasi GPS belum dikirim. Silakan periksa lokasi terlebih dahulu.',
            'longitude.required' => 'Lokasi GPS belum dikirim. Silakan periksa lokasi terlebih dahulu.',
            'latitude.numeric' => 'Koordinat latitude tidak valid.',
            'longitude.numeric' => 'Koordinat longitude tidak valid.',
        ]);

        $latitudePengguna = (float) $data['latitude'];
        $longitudePengguna = (float) $data['longitude'];

        $lat1 = deg2rad((float) $konfigurasi->latitude);
        $lng1 = deg2rad((float) $konfigurasi->longitude);
        $lat2 = deg2rad($latitudePengguna);
        $lng2 = deg2rad($longitudePengguna);

        $dLat = $lat2 - $lat1;
        $dLng = $lng2 - $lng1;

        $a = sin($dLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;

        $a = min(1, max(0, $a));

        $jarak = 6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
        $radius = (int) $konfigurasi->radius_meter;

        if ($jarak > $radius) {
            abort(
                422,
                'Absensi ditolak. Lokasi kamu berada di luar radius '
                . $radius . ' meter dari '
                . $konfigurasi->nama_lokasi
                . '. Jarak perangkat saat ini sekitar '
                . round($jarak)
                . ' meter.'
            );
        }

        return [
            'latitude' => $latitudePengguna,
            'longitude' => $longitudePengguna,
            'jarak' => round($jarak, 2),
        ];
    }

    private function kembaliKeAbsensi(string $tipe, string $pesan)
    {
        return redirect()->route('magang.absensi')->with($tipe, $pesan);
    }

    private function pesanLogbookBelumDiisi(): string
    {
        return 'Absen keluar belum dapat dilakukan. Silakan isi logbook kegiatan hari ini terlebih dahulu.';
    }
}
