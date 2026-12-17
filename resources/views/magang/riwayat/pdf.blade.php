<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi Bulanan</title>
    @push('styles')
{{-- view cetak rekap (browser) --}}
<link rel="stylesheet" href="{{ asset('css/laporan-print.css') }}">
@endpush
{{-- view PDF rekap (DomPDF) --}}
<style>
    {!! file_get_contents(public_path('css/laporan-print.css')) !!}
</style>
</head>

<body>

@include('layout._kop-pln')

@php
    $bulan = (int) $laporanBulanan['bulan'];
    $tahun = (int) $laporanBulanan['tahun'];

    $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);

    $awalBulan = \Carbon\Carbon::create($tahun, $bulan, 1)->startOfDay();
    $akhirBulan = $awalBulan->copy()->endOfMonth();

    $hariIni = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();

    $mulaiMagang = $profilMagang?->tgl_mulai
        ? \Carbon\Carbon::parse($profilMagang->tgl_mulai)->startOfDay()
        : $awalBulan->copy();

    $selesaiMagang = $profilMagang?->tgl_selesai
        ? \Carbon\Carbon::parse($profilMagang->tgl_selesai)->startOfDay()
        : $akhirBulan->copy();

    $tanggalMulai = $mulaiMagang->greaterThan($awalBulan)
        ? $mulaiMagang->copy()
        : $awalBulan->copy();

    $tanggalSelesai = $selesaiMagang->lessThan($akhirBulan)
        ? $selesaiMagang->copy()
        : $akhirBulan->copy();

    $absensiPerTanggal = $absensiBulanan->keyBy(function ($item) {
        return \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d');
    });

    $pengajuanPerTanggal = [];

    foreach ($pengajuanBulanan as $pengajuan) {
        if (strtolower(trim($pengajuan->status ?? '')) !== 'disetujui') {
            continue;
        }

        $jenis = strtolower(trim($pengajuan->jenis ?? ''));

        if (!in_array($jenis, ['izin', 'sakit'], true)) {
            continue;
        }

        $mulai = \Carbon\Carbon::parse($pengajuan->tanggal_mulai)->startOfDay();
        $selesai = \Carbon\Carbon::parse($pengajuan->tanggal_selesai)->startOfDay();

        if ($mulai->lessThan($awalBulan)) {
            $mulai = $awalBulan->copy();
        }

        if ($selesai->greaterThan($akhirBulan)) {
            $selesai = $akhirBulan->copy();
        }

        for ($tanggal = $mulai->copy(); $tanggal->lessThanOrEqualTo($selesai); $tanggal->addDay()) {
            if (!$tanggal->isWeekend()) {
                $pengajuanPerTanggal[$tanggal->format('Y-m-d')] = strtoupper($jenis) === 'IZIN'
                    ? 'I'
                    : 'S';
            }
        }
    }

    $rekapHarian = [];
    $total = [
        'H' => 0,
        'T' => 0,
        'I' => 0,
        'S' => 0,
        'A' => 0,
    ];

    for ($hari = 1; $hari <= $jumlahHari; $hari++) {
        $tanggal = \Carbon\Carbon::create($tahun, $bulan, $hari)->startOfDay();
        $key = $tanggal->format('Y-m-d');

        $kode = '—';

        $dalamPeriodeMagang = $tanggal->between(
            $tanggalMulai,
            $tanggalSelesai,
            true
        );

        if (!$tanggal->isWeekend() && $dalamPeriodeMagang) {
            if (isset($pengajuanPerTanggal[$key])) {
                $kode = $pengajuanPerTanggal[$key];
            } else {
                $absensi = $absensiPerTanggal->get($key);

                if ($absensi) {
                    $status = strtolower(trim($absensi->status ?? ''));

                    if ($status === 'terlambat') {
                        $kode = 'T';
                    } elseif ($status === 'hadir') {
                        $kode = 'H';
                    } elseif (in_array($status, ['izin'], true)) {
                        $kode = 'I';
                    } elseif (in_array($status, ['sakit'], true)) {
                        $kode = 'S';
                    } elseif (in_array($status, ['alpa', 'alpha', 'tidak hadir'], true)) {
                        $kode = 'A';
                    }
                } elseif ($tanggal->lessThan($hariIni)) {
                    $kode = 'A';
                }
            }
        }

        $rekapHarian[$hari] = $kode;

        if (isset($total[$kode])) {
            $total[$kode]++;
        }
    }

    $totalKehadiran = $total['H'] + $total['T'];
@endphp

    {{-- JUDUL --}}
    <div class="judul">
        <h3>LAPORAN ABSENSI BULANAN</h3>
        <strong>
            {{ \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y') }}
        </strong>
    </div>

    {{-- IDENTITAS --}}
    <div class="section-title">IDENTITAS PESERTA MAGANG</div>

    <table class="identitas">
        <tr>
            <td>Nama</td>
            <td>: {{ $user->name }}</td>
        </tr>
        <tr>
            <td>Email</td>
            <td>: {{ $user->email }}</td>
        </tr>
        <tr>
            <td>NIM / NIS</td>
            <td>: {{ $profilMagang->nim ?? '-' }}</td>
        </tr>
        <tr>
            <td>Sekolah / Kampus</td>
            <td>: {{ $profilMagang->kampus ?? '-' }}</td>
        </tr>
        <tr>
            <td>Jurusan</td>
            <td>: {{ $profilMagang->jurusan ?? '-' }}</td>
        </tr>
        <tr>
            <td>Periode Magang</td>
            <td>:
                @if ($profilMagang?->tgl_mulai && $profilMagang?->tgl_selesai)
                    {{ \Carbon\Carbon::parse($profilMagang->tgl_mulai)->locale('id')->translatedFormat('d F Y') }}
                    -
                    {{ \Carbon\Carbon::parse($profilMagang->tgl_selesai)->locale('id')->translatedFormat('d F Y') }}
                @else
                    -
                @endif
            </td>
        </tr>
    </table>

    {{-- REKAP MATRKS --}}
    <div class="section-title">REKAPITULASI KEHADIRAN HARIAN</div>

    <table class="rekap">
        <thead>
            <tr>
                <th rowspan="2" class="nama-col">Nama Peserta / NIM-NIS</th>
                <th colspan="{{ $jumlahHari }}">Tanggal</th>
                <th colspan="5">Total Kehadiran</th>
            </tr>
            <tr>
                @for ($hari = 1; $hari <= $jumlahHari; $hari++)
                    <th class="tanggal-col">{{ $hari }}</th>
                @endfor

                <th class="total-col">Hadir</th>
                <th class="total-col">Telat</th>
                <th class="total-col">Izin</th>
                <th class="total-col">Sakit</th>
                <th class="total-col">Alpa</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td class="nama-col">
                    <strong>{{ $user->name }}</strong><br>
                    {{ $profilMagang->nim ?? '-' }}
                </td>

                @for ($hari = 1; $hari <= $jumlahHari; $hari++)
                    @php
                        $kode = $rekapHarian[$hari] ?? '—';
                        $kelas = match ($kode) {
                            'H' => 'kode-h',
                            'T' => 'kode-t',
                            'I' => 'kode-i',
                            'S' => 'kode-s',
                            'A' => 'kode-a',
                            default => '',
                        };
                    @endphp

                    <td class="{{ $kelas }}">{{ $kode }}</td>
                @endfor

                <td class="total-h">{{ $totalKehadiran }}</td>
                <td class="total-t">{{ $total['T'] }}</td>
                <td class="total-i">{{ $total['I'] }}</td>
                <td class="total-s">{{ $total['S'] }}</td>
                <td class="total-a">{{ $total['A'] }}</td>
            </tr>
        </tbody>
    </table>

    {{-- KETERANGAN --}}
    <div class="legend">
        <strong>Keterangan kode:</strong>
        <span><strong class="kode-h">H</strong> = Hadir tepat waktu</span>
        <span><strong class="kode-t">T</strong> = Terlambat</span>
        <span><strong class="kode-i">I</strong> = Izin disetujui</span>
        <span><strong class="kode-s">S</strong> = Sakit disetujui</span>
        <span><strong class="kode-a">A</strong> = Alpa</span>
        <span>— = Hari libur / di luar periode / belum waktunya</span>
    </div>

    {{-- RIWAYAT IZIN, SAKIT, ALPA --}}
    {{-- <div class="section-title">RIWAYAT PENGAJUAN IZIN, SAKIT, DAN ALPA</div>

    <table class="tabel-riwayat">
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th width="15%">Jenis</th>
                <th width="20%">Tanggal Mulai</th>
                <th width="20%">Tanggal Selesai</th>
                <th width="15%">Status</th>
                <th width="25%">Keterangan</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($riwayatIzinSakitAlpa as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ ucfirst($item->jenis ?? '-') }}</td>
                    <td class="text-center">
                        {{ $item->tanggal_mulai
                            ? \Carbon\Carbon::parse($item->tanggal_mulai)->locale('id')->translatedFormat('d F Y')
                            : '-' }}
                    </td>
                    <td class="text-center">
                        {{ $item->tanggal_selesai
                            ? \Carbon\Carbon::parse($item->tanggal_selesai)->locale('id')->translatedFormat('d F Y')
                            : '-' }}
                    </td>
                    <td class="text-center">
                        @if (in_array(strtolower($item->jenis ?? ''), ['alpa', 'alpha']))
                            <span class="kode-a">Tidak hadir</span>
                        @else
                            {{ ucfirst($item->status ?? '-') }}
                        @endif
                    </td>
                    <td>{{ $item->keterangan ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="kosong">
                        Tidak ada riwayat izin, sakit, atau alpa pada bulan ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table> --}}

    {{-- TANGGAL CETAK --}}
    <div class="footer">
        Dicetak pada:
        {{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}
        WIB
    </div>

</body>
</html>