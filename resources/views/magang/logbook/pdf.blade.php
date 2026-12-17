<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Logbook Kegiatan</title>

    {{-- CSS dimasukkan langsung karena DomPDF tidak andal membaca CSS lewat URL --}}
    <style>
        {!! file_get_contents(public_path('css/logbook-pdf.css')) !!}
    </style>
</head>

<body>

    {{-- KOP SURAT PLN --}}
    @include('layout._kop-pln')

    <div class="header">
        <h2>LAPORAN KEGIATAN HARIAN MAGANG</h2>
    </div>

    {{-- IDENTITAS ANAK MAGANG --}}
    <table class="identity">
        <tr>
            <td class="label">Nama</td>
            <td>: {{ $user->name }}</td>
        </tr>
        <tr>
            <td class="label">Email</td>
            <td>: {{ $user->email }}</td>
        </tr>
        <tr>
            <td class="label">NIM / NIS</td>
            <td>: {{ $profilMagang->nim ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Sekolah / Kampus</td>
            <td>: {{ $profilMagang->kampus ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jurusan</td>
            <td>: {{ $profilMagang->jurusan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Penempatan Bidang</td>
            <td>: {{ $namaBidang ?? '-' }}</td>
        </tr>
    </table>

    <div class="report-title">DAFTAR KEGIATAN</div>

    {{-- TABEL KEGIATAN --}}
    <table class="activity-table">
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th width="12%">Tanggal</th>
                <th width="33%">Nama Aktivitas</th>
                <th width="13%">Waktu</th>
                <th width="17%">Nama PIC</th>
                <th width="20%">Foto</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($logbooks as $index => $item)
@php
    $fotoSrc = null;

    if ($item->foto) {
        $sumber = \App\Support\Berkas::lokasi($item->foto);

        if ($sumber && is_file($sumber) && function_exists('imagecreatefromstring')) {

            // Folder cache untuk foto hasil resize
            $folder = storage_path('app/pdf-cache');
            if (!is_dir($folder)) {
                mkdir($folder, 0775, true);
            }

            // Nama file unik per foto, supaya tidak diproses ulang
            $hasil = $folder . DIRECTORY_SEPARATOR . md5($sumber . filemtime($sumber)) . '.jpg';

            if (!is_file($hasil)) {
                $asli = @imagecreatefromstring(file_get_contents($sumber));

                if ($asli) {
                    $lebarAsli  = imagesx($asli);
                    $tinggiAsli = imagesy($asli);

                    // Perkecil: maksimal lebar 300 px
                    $lebarBaru  = min($lebarAsli, 300);
                    $tinggiBaru = (int) round($tinggiAsli * ($lebarBaru / $lebarAsli));

                    $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);
                    imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
                    imagecopyresampled($kanvas, $asli, 0, 0, 0, 0,
                        $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli);

                    // Simpan langsung ke file .jpg
                    imagejpeg($kanvas, $hasil, 75);

                    imagedestroy($asli);
                    imagedestroy($kanvas);
                }
            }

            if (is_file($hasil) && filesize($hasil) > 0) {
                // Pakai garis miring biasa (/) agar aman di Windows
                $fotoSrc = str_replace('\\', '/', $hasil);
            }
        }
    }
@endphp

                <tr>
                    <td align="center">{{ $index + 1 }}</td>

                    <td align="center">{{ $item->tanggal->format('d/m/Y') }}</td>

                    <td>{{ $item->nama_aktivitas }}</td>

                    <td align="center">
                        {{ \Carbon\Carbon::parse($item->jam_mulai)->format('H:i') }}
                        -
                        {{ \Carbon\Carbon::parse($item->jam_selesai)->format('H:i') }}
                    </td>

<td align="center">{{ $item->nama_pic ?: '-' }}</td>

<td align="center">
    @if ($fotoSrc)
        <img src="{{ $fotoSrc }}" class="activity-photo" alt="Foto kegiatan">
    @else
        -
    @endif
</td>

                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">
                        Belum ada kegiatan logbook pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- TANDA TANGAN PEMBIMBING --}}
    <table class="signature">
        <tr>
            <td class="signature-spacer"></td>
            <td class="signature-box">
                <div class="signature-title">Mengetahui,</div>
                <div class="signature-position">Pembimbing</div>
                <div class="signature-space"></div>
                <div class="signature-name">........................................</div>
            </td>
        </tr>
    </table>

</body>
</html>