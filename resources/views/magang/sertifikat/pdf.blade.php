<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sertifikat Magang</title>
    <style>
        @page { margin: 0; }
        html, body { margin: 0; padding: 0; }

        .latar { position: absolute; left: 0; top: 0; width: {{ $lebar }}pt; height: {{ $tinggi }}pt; }

        /* Semua blok rata tengah pada titik tengah nama (xTengah), lebar halaman dikurangi 40pt di tiap sisi */
        .blok {
            position: absolute;
            left: {{ $xNama }}pt;
            width: {{ $lebarKotak }}pt;
            text-align: center;
            color: {{ $warna }};
            font-family: 'Helvetica', sans-serif;
        }

        .nama {
            top: {{ $yNama }}pt;
            line-height: 1.2;
            font-weight: bold;
            font-family: {!! $hurufNama !!};
            font-size: {{ $ukuranNama }}pt;
        }

        .garis {
            position: absolute;
            left: {{ round($xTengah - $lebarGaris / 2, 2) }}pt;
            width: {{ $lebarGaris }}pt;
            border-top: 1pt solid {{ $warna }};
            height: 0;
        }

        .isi { top: {{ $yIsi }}pt; font-size: {{ $ukuranTeks }}pt; line-height: 1.6; font-weight: bold; }

        .ttd { top: {{ $yTtd }}pt; font-size: {{ $ukuranTeks }}pt; line-height: 1.4; font-weight: bold; }
        .ttd .tanggal { font-weight: normal; margin-bottom: 8pt; }
        .ttd .senior { margin-top: 62pt; }
    </style>
</head>
<body>
    {{-- Kop desain (logo, judul, "Diberikan kepada") ada di gambar. Sisanya dicetak sistem. --}}
    <img class="latar" src="{{ $latar }}" alt="">

    <div class="blok nama">{{ $data['nama'] }}</div>
    <div class="garis" style="top: {{ round($yNama + $ukuranNama * 1.2 + 6, 2) }}pt;"></div>

    <div class="blok isi">
        {{ $data['kegiatan'] }}<br>
        {{ $data['periode'] }}
        @if ($data['hasil'] !== '')<br>{{ $data['hasil'] }}@endif
    </div>

    <div class="blok ttd">
        <div class="tanggal">{{ $data['tanggal'] }}</div>
        <div>{{ $data['jabatan'] }}</div>
        <div>{{ $data['unit'] }}</div>
        <div class="senior">{{ $data['senior'] !== '' ? $data['senior'] : ' ' }}</div>
    </div>
</body>
</html>
