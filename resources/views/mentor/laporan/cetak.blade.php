<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Kehadiran Peserta Magang</title>

    <style>
        {!! file_get_contents(public_path('css/laporan-print.css')) !!}
    </style>
</head>

<body>

@php
    $peserta        = $peserta ?? collect();
    $jumlahHari     = (int) ($jumlahHari ?? 0);
    $namaPembimbing = data_get($pembimbing, 'name') ?? data_get($pembimbing, 'nama') ?? '-';
    $namaBulan      = $namaBulan ?? \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F');
@endphp

<div class="print-container">

    {{-- HEADER --}}
    <div class="header">
        <table class="header-table">
            <tr>
                <td class="header-content">
                    @include('layout._kop-pln')

                    <div class="report-title">
                        <h3>REKAPITULASI KEHADIRAN ANAK MAGANG</h3>
                        <p>Periode {{ $namaBulan }} {{ $tahun }}</p>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- GARIS PEMBATAS HEADER --}}
    <div class="header-divider" style="margin-top:0;"></div>
    {{-- INFORMASI LAPORAN --}}
    <table class="report-info">
        <tr>
            <td width="110">Nama Pembimbing</td>
            <td width="10">:</td>
            <td>{{ $namaPembimbing }}</td>
        </tr>
        <tr>
            <td>Jumlah Peserta</td>
            <td>:</td>
            <td>{{ $peserta->count() }} orang</td>
        </tr>
    </table>

    {{-- TABEL KEHADIRAN --}}
    <table class="print-table">
        <thead>
            <tr>
                <th rowspan="2" width="30">No.</th>
                <th rowspan="2" class="nama">Nama Peserta / NIM-NIS</th>
                <th colspan="{{ $jumlahHari }}">Tanggal</th>
                <th colspan="5">Rekap Bulanan</th>
            </tr>
            <tr>
                @for ($i = 1; $i <= $jumlahHari; $i++)
                    <th class="tanggal">{{ $i }}</th>
                @endfor

                <th class="rekap">Hadir</th>
                <th class="rekap">Telat</th>
                <th class="rekap">Izin</th>
                <th class="rekap">Sakit</th>
                <th class="rekap">Alpa</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($peserta as $index => $p)
                @php
                    $nama      = data_get($p, 'nama') ?? data_get($p, 'name') ?? '-';
                    $nim       = data_get($p, 'nim') ?? '-';
                    $kehadiran = data_get($p, 'kehadiran', []);
                    $rekap     = data_get($p, 'rekap', []);
                @endphp

                <tr>
                    <td>{{ $index + 1 }}</td>

                    <td class="nama">
                        <strong>{{ $nama }}</strong>
                        <span class="nim">{{ $nim }}</span>
                    </td>

                    {{-- Kehadiran harian --}}
                    @for ($tanggal = 1; $tanggal <= $jumlahHari; $tanggal++)
                        @php
                            $kode = data_get($kehadiran, $tanggal, '—');

                            $kelasKode = match ($kode) {
                                'A'       => 'kode-alpha',
                                'I'       => 'kode-izin',
                                'S'       => 'kode-sakit',
                                'T', 'T/H' => 'kode-telat',
                                'H'       => 'kode-hadir',
                                default   => 'kode-empty',
                            };
                        @endphp

                        <td class="{{ $kelasKode }} {{ ! empty(data_get($p, 'menunggu.' . $tanggal)) ? 'kode-menunggu' : '' }}">{{ $kode }}</td>
                    @endfor

                    {{-- Rekap bulanan --}}
                    <td class="rekap">{{ (int) data_get($rekap, 'hadir', 0) }}</td>
                    <td class="rekap">{{ (int) data_get($rekap, 'telat', 0) }}</td>
                    <td class="rekap">{{ (int) data_get($rekap, 'izin', 0) }}</td>
                    <td class="rekap">{{ (int) data_get($rekap, 'sakit', 0) }}</td>
                    <td class="rekap">{{ (int) data_get($rekap, 'alpha', 0) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $jumlahHari + 7 }}" class="data-kosong">
                        Belum ada peserta magang untuk periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- KETERANGAN KODE (berwarna) --}}
    <div class="legend-kode">
        <strong>Keterangan:</strong>
        <span class="chip kode-hadir">H</span> Hadir tepat waktu
        <span class="chip kode-telat">T</span> Terlambat (T/H: sudah absen pulang)
        <span class="chip kode-izin">I</span> Izin
        <span class="chip kode-sakit">S</span> Sakit
        <span class="chip kode-alpha">A</span> Alpa
        <span class="chip kode-izin" style="border:1px dashed #64748b;">I/S</span> Garis putus-putus: menunggu persetujuan
    </div>

    {{-- <div class="print-legend">
        <strong>Keterangan Kode Kehadiran:</strong>

        <p>
            <span class="kode-hadir">H/H</span> = Tepat waktu masuk dan memenuhi batas pulang;
            <span class="kode-hadir">T/H</span> = Terlambat masuk dan memenuhi batas pulang;
            <span class="kode-hadir">H/T</span> = Tepat waktu masuk tetapi belum memenuhi batas pulang;
            <span class="kode-hadir">T/T</span> = Terlambat masuk dan belum memenuhi batas pulang;
            <span class="kode-izin">I</span> = Izin disetujui;
            <span class="kode-sakit">S</span> = Sakit disetujui;
            <span class="kode-alpha">A</span> = Alpa;
        </p>
    </div> --}}

    {{-- TANDA TANGAN PEMBIMBING --}}
    <div class="signature">
        <table>
            <tr>
                <td class="signature-cell">
                    <p>Pekanbaru, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                    <p>Mengetahui,</p>
                    <p><strong>Pembimbing</strong></p>

                    <div class="signature-space"></div>

                    <p class="signature-name">{{ $namaPembimbing }}</p>
                </td>
            </tr>
        </table>
    </div>



</div>

</body>
</html>