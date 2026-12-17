<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use ZipArchive;

/**
 * Unduhan data tabel untuk semua role: Excel (.xlsx), PDF, dan CSV.
 *
 * Satu pintu supaya tampilan semua unduhan seragam:
 *   return Ekspor::unduh($request, 'data-peserta', 'Data Peserta Magang', $kepala, $baris, [
 *       'info' => ['Bidang' => 'Semua'],     // keterangan filter di bawah judul
 *       'rata' => ['c', 'l', 'r'],           // rata kolom: l = kiri, c = tengah, r = kanan (tanpa kolom No)
 *   ]);
 *
 * Nilai sel: int / float diperlakukan angka di Excel; selain itu teks (NIM, tanggal, dan sebagainya tetap teks).
 * Kolom "No" ditambahkan otomatis di kolom pertama.
 */
final class Ekspor
{
    public const FORMAT = ['xlsx', 'pdf', 'csv'];

    /** Gaya sel berwarna (indeks di styles.xml). */
    private const GAYA_WARNA = ['hadir' => 11, 'telat' => 12, 'izin' => 13, 'sakit' => 14, 'alpa' => 15];

    /** Format yang diminta secara eksplisit di URL (?format=), atau null bila tidak ada. */
    public static function diminta(Request $request): ?string
    {
        $format = strtolower((string) $request->query('format', ''));

        return in_array($format, self::FORMAT, true) ? $format : null;
    }

    public static function format(Request $request): string
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));

        return in_array($format, self::FORMAT, true) ? $format : 'xlsx';
    }

    /**
     * @param  array<int,string>            $kepala  judul kolom (tanpa "No")
     * @param  array<int,array<int,mixed>>  $baris   isi baris (tanpa "No"), urut sama dengan $kepala
     * @param  array<string,mixed>          $opsi    info, rata, lebar, kertas, nomor
     */
    public static function unduh(Request $request, string $nama, string $judul, array $kepala, array $baris, array $opsi = [])
    {
        $nomor = $opsi['nomor'] ?? true;
        $baris = array_values($baris);

        // Kolom No di depan
        $rata = array_values($opsi['rata'] ?? []);
        if ($nomor) {
            array_unshift($kepala, 'No');
            array_unshift($rata, 'c');

            foreach ($baris as $i => $b) {
                array_unshift($b, $i + 1);
                $baris[$i] = array_values($b);
            }
        }

        // Rata kolom yang tidak disebut = kiri
        foreach (array_keys($kepala) as $i) {
            $r = $rata[$i] ?? 'l';
            $rata[$i] = in_array($r, ['l', 'c', 'r'], true) ? $r : 'l';
        }

        $info = array_filter($opsi['info'] ?? [], fn ($v) => $v !== null && $v !== '');
        $info['Diunduh'] = now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
            . (auth()->check() ? ' oleh ' . auth()->user()->name : '');
        $info['Jumlah data'] = count($baris) . ' baris';

        $opsi['_geser'] = $nomor ? 1 : 0; // jumlah kolom di depan data (kolom No)

        $berkas = $nama . '-' . now('Asia/Jakarta')->format('Ymd');
        $format = self::format($request);

        return match ($format) {
            'pdf'   => self::pdf($berkas, $judul, $kepala, $baris, $rata, $info, $opsi),
            'csv'   => self::csv($berkas, $kepala, $baris),
            default => self::xlsx($berkas, $judul, $kepala, $baris, $rata, $info, $opsi),
        };
    }

    /* =====================================================================
     |  PDF
     | ===================================================================== */

    private static function pdf(string $berkas, string $judul, array $kepala, array $baris, array $rata, array $info, array $opsi)
    {
        $jumlahKolom = count($kepala);
        $bobot       = self::bobot($kepala, $baris);
        $jumlahBobot = array_sum($bobot) ?: 1;
        $persen      = array_map(fn ($b) => round($b / $jumlahBobot * 100, 2), $bobot);

        $kertas = $opsi['kertas'] ?? ($jumlahKolom > 14 ? 'a3' : 'a4');
        $arah   = $opsi['arah'] ?? ($jumlahKolom > 6 ? 'landscape' : 'portrait');
        $ukuran = $jumlahKolom > 18 ? 6.5 : ($jumlahKolom > 12 ? 7.5 : ($jumlahKolom > 8 ? 8 : 9));

        // Warna sel (opsional): kelas g-hadir / g-telat / g-izin / g-sakit / g-alpa
        $kelas = [];
        if (is_callable($opsi['gayaSel'] ?? null)) {
            $geser = $opsi['_geser'] ?? 0;

            foreach ($baris as $n => $b) {
                foreach ($kepala as $i => $_) {
                    $k = $i >= $geser ? ($opsi['gayaSel'])($i - $geser, $b[$i] ?? '') : null;
                    $kelas[$n][$i] = isset(self::GAYA_WARNA[$k]) ? 'g-' . $k : '';
                }
            }
        }

        return Pdf::loadView('layout.ekspor-pdf', [
            'judul'  => $judul,
            'kepala' => $kepala,
            'baris'  => $baris,
            'rata'   => $rata,
            'kelas'  => $kelas,
            'info'   => $info,
            'persen' => $persen,
            'ukuran' => $ukuran,
        ])->setPaper($kertas, $arah)->download($berkas . '.pdf');
    }

    /** Bobot lebar kolom dari panjang isi terpanjang (dibatasi). */
    private static function bobot(array $kepala, array $baris): array
    {
        $hasil = [];

        foreach ($kepala as $i => $judul) {
            $maks = mb_strlen((string) $judul);

            foreach (array_slice($baris, 0, 200) as $b) {
                $maks = max($maks, min(40, mb_strlen((string) ($b[$i] ?? ''))));
            }

            $hasil[$i] = $i === 0 && $judul === 'No' ? 3 : max(5, min(32, $maks));
        }

        return $hasil;
    }

    /* =====================================================================
     |  CSV
     | ===================================================================== */

    private static function csv(string $berkas, array $kepala, array $baris)
    {
        return response()->streamDownload(function () use ($kepala, $baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, $kepala, ';');

            foreach ($baris as $b) {
                fputcsv($out, array_map(function ($v) {
                    $v = $v ?? '';

                    // Cegah sel dibaca sebagai rumus
                    return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'" . $v : $v;
                }, $b), ';');
            }

            fclose($out);
        }, $berkas . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* =====================================================================
     |  EXCEL (.xlsx) — ditulis langsung (tanpa paket tambahan), butuh ekstensi zip PHP
     | ===================================================================== */

    private static function xlsx(string $berkas, string $judul, array $kepala, array $baris, array $rata, array $info, array $opsi)
    {
        if (! class_exists(ZipArchive::class)) {
            abort(500, 'Ekstensi zip PHP belum aktif, jadi file Excel tidak bisa dibuat. Gunakan unduhan PDF atau aktifkan ekstensi zip.');
        }

        $jumlahKolom = count($kepala);
        $terakhir    = self::kol($jumlahKolom - 1);

        $baruKe = 1;      // nomor baris berjalan
        $xmlBaris = '';
        $gabung = [];

        // Kop surat PLN: logo di kiri (gambar), nama unit dan alamat di tengah, garis pemisah di bawah
        $kop = config('kop');
        $barisKop = [
            [(string) ($kop['nama'] ?? 'PT PLN (Persero)'), 16, 20],
            [(string) ($kop['unit'] ?? ''), 17, 18],
            [(string) ($kop['alamat'] ?? ''), 18, 15],
        ];

        if (! empty($kop['kontak'])) {
            $barisKop[] = [(string) $kop['kontak'], 18, 15];
        }

        $tinggiKop = 0;
        foreach ($barisKop as [$teksKop, $gayaKop, $tinggiBaris]) {
            $xmlBaris .= '<row r="' . $baruKe . '" ht="' . $tinggiBaris . '" customHeight="1">' . self::sel('A' . $baruKe, $teksKop, $gayaKop) . '</row>';
            $gabung[] = 'A' . $baruKe . ':' . $terakhir . $baruKe;
            $tinggiKop += $tinggiBaris;
            $baruKe++;
        }

        $xmlBaris .= '<row r="' . $baruKe . '" ht="6" customHeight="1">';
        foreach ($kepala as $i => $_) {
            $xmlBaris .= self::sel(self::kol($i) . $baruKe, '', 19);
        }
        $xmlBaris .= '</row>';
        $baruKe++;

        // Judul dokumen
        $xmlBaris .= '<row r="' . $baruKe . '" ht="26" customHeight="1">' . self::sel('A' . $baruKe, $judul, 1) . '</row>';
        $gabung[] = 'A' . $baruKe . ':' . $terakhir . $baruKe;
        $baruKe++;

        // Keterangan / filter
        foreach ($info as $label => $nilai) {
            $xmlBaris .= '<row r="' . $baruKe . '">' . self::sel('A' . $baruKe, $label . ': ' . $nilai, 2) . '</row>';
            $baruKe++;
        }

        $baruKe++; // baris kosong pemisah

        // Judul kolom
        $barisKepala = $baruKe;
        $xmlBaris .= '<row r="' . $baruKe . '" ht="30" customHeight="1">';
        foreach ($kepala as $i => $teks) {
            $xmlBaris .= self::sel(self::kol($i) . $baruKe, (string) $teks, 3);
        }
        $xmlBaris .= '</row>';
        $baruKe++;

        // Isi
        foreach ($baris as $n => $b) {
            $selang = $n % 2 === 1;
            $xmlBaris .= '<row r="' . $baruKe . '">';

            foreach ($kepala as $i => $_) {
                $gaya = ['l' => 4, 'c' => 5, 'r' => 6][$rata[$i]] + ($selang ? 3 : 0);

                // Warna sel (opsional), mis. kode kehadiran
                if (is_callable($opsi['gayaSel'] ?? null) && $i >= ($opsi['_geser'] ?? 0)) {
                    $k = ($opsi['gayaSel'])($i - ($opsi['_geser'] ?? 0), $b[$i] ?? '');
                    $gaya = self::GAYA_WARNA[$k] ?? $gaya;
                }

                $xmlBaris .= self::sel(self::kol($i) . $baruKe, $b[$i] ?? '', $gaya);
            }

            $xmlBaris .= '</row>';
            $baruKe++;
        }

        $barisAkhir = max($barisKepala, $baruKe - 1);

        // Lebar kolom: dari isi terpanjang
        $lebar   = '';
        $lebarPx = [];
        foreach ($kepala as $i => $teks) {
            $maks = mb_strlen((string) $teks);
            foreach (array_slice($baris, 0, 300) as $b) {
                $maks = max($maks, mb_strlen((string) ($b[$i] ?? '')));
            }
            $w = $i === 0 && $teks === 'No' ? 6 : max(5, min(45, $maks + 3));
            $lebar .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            $lebarPx[$i] = (int) round($w * 7 + 5);
        }

        // Logo kop: kiri = Danantara Indonesia, kanan = PLN (berkas diatur di config/kop.php)
        $logos = self::logoKop();

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<dimension ref="A1:' . $terakhir . $barisAkhir . '"/>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            . '<pane ySplit="' . $barisKepala . '" topLeftCell="A' . ($barisKepala + 1) . '" activePane="bottomLeft" state="frozen"/>'
            . '<selection pane="bottomLeft" activeCell="A' . ($barisKepala + 1) . '" sqref="A' . ($barisKepala + 1) . '"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<cols>' . $lebar . '</cols>'
            . '<sheetData>' . $xmlBaris . '</sheetData>'
            . '<autoFilter ref="A' . $barisKepala . ':' . $terakhir . $barisAkhir . '"/>'
            . '<mergeCells count="' . count($gabung) . '">'
            . implode('', array_map(fn ($g) => '<mergeCell ref="' . $g . '"/>', $gabung))
            . '</mergeCells>'
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="' . ($jumlahKolom > 6 ? 'landscape' : 'portrait') . '" fitToWidth="1" fitToHeight="0"/>'
            . ($logos ? '<drawing r:id="rId1"/>' : '')
            . '</worksheet>';

        $namaSheet = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $judul) ?? 'Data';
        $namaSheet = trim(mb_substr($namaSheet, 0, 31)) ?: 'Data';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::xml($namaSheet) . '" sheetId="1" r:id="rId1"/></sheets></workbook>';

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip  = new ZipArchive();

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            abort(500, 'File Excel gagal dibuat.');
        }

        $tipe = self::TIPE_KONTEN;
        if ($logos) {
            $ext = '';
            foreach (array_unique(array_column($logos, 'ext')) as $e) {
                $ext .= '<Default Extension="' . $e . '" ContentType="' . ($e === 'png' ? 'image/png' : 'image/jpeg') . '"/>';
            }
            $tipe = str_replace('</Types>', $ext . '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/></Types>', $tipe);
        }

        $zip->addFromString('[Content_Types].xml', $tipe);
        $zip->addFromString('_rels/.rels', self::REL_UTAMA);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::REL_WORKBOOK);
        $zip->addFromString('xl/styles.xml', self::GAYA);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);

        if ($logos) {
            $tinggiPx = 46;
            $cy       = $tinggiPx * 9525;
            $geserY   = (int) min(20 * 9525, max(0, round((($tinggiKop * 96 / 72) - $tinggiPx) / 2 * 9525)));
            $totalPx  = array_sum($lebarPx);
            $gambar   = '';
            $relGambar = '';

            foreach (array_values($logos) as $n => $lg) {
                $cx   = (int) round($cy * $lg['lebar'] / max(1, $lg['tinggi']));
                $cxPx = (int) round($cx / 9525);

                if ($lg['sisi'] === 'kiri') {
                    $kolom = 0;
                    $geserX = 76200;
                } else {
                    // Rata kanan: cari kolom tempat tepi kiri logo jatuh
                    $x = max(0, $totalPx - $cxPx - 8);
                    $kolom = 0;
                    foreach ($lebarPx as $i => $px) {
                        if ($x < $px) { $kolom = $i; break; }
                        $x -= $px;
                        $kolom = $i;
                    }
                    $geserX = $x * 9525;
                }

                $gambar    .= self::gambar($n + 2, $lg['nama'], $kolom, $geserX, $geserY, $cx, $cy);
                $relGambar .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo-' . $lg['sisi'] . '.' . $lg['ext'] . '"/>';
                $zip->addFile($lg['path'], 'xl/media/logo-' . $lg['sisi'] . '.' . $lg['ext']);
            }

            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', self::REL_SHEET);
            $zip->addFromString('xl/drawings/drawing1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
                . $gambar . '</xdr:wsDr>');
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $relGambar . '</Relationships>');
        }

        $zip->close();

        return response()->download($path, $berkas . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** Nama kolom Excel dari indeks (0 = A, 25 = Z, 26 = AA). */
    private static function kol(int $i): string
    {
        $huruf = '';
        $i++;

        while ($i > 0) {
            $sisa  = ($i - 1) % 26;
            $huruf = chr(65 + $sisa) . $huruf;
            $i     = intdiv($i - 1, 26);
        }

        return $huruf;
    }

    private static function sel(string $ref, mixed $nilai, int $gaya): string
    {
        if (is_int($nilai) || (is_float($nilai) && is_finite($nilai))) {
            return '<c r="' . $ref . '" s="' . $gaya . '"><v>' . $nilai . '</v></c>';
        }

        $teks = self::xml((string) ($nilai ?? ''));

        if ($teks === '') {
            return '<c r="' . $ref . '" s="' . $gaya . '"/>';
        }

        return '<c r="' . $ref . '" s="' . $gaya . '" t="inlineStr"><is><t xml:space="preserve">' . $teks . '</t></is></c>';
    }

    private static function xml(string $teks): string
    {
        // Buang karakter yang tidak boleh ada di XML
        $teks = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $teks) ?? '';

        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private const TIPE_KONTEN = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    private const REL_SHEET = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>'
        . '</Relationships>';

    /**
     * Logo kop surat yang berkasnya ada: kiri (Danantara Indonesia) dan kanan (PLN), diatur di config/kop.php.
     * Hanya PNG / JPG. Mengembalikan daftar [sisi, path, ext, lebar, tinggi, nama].
     *
     * @return array<int,array<string,mixed>>
     */
    public static function logoKop(): array
    {
        $hasil = [];

        foreach (['kiri' => 'logo_kiri', 'kanan' => 'logo_kanan'] as $sisi => $kunci) {
            $rel  = config('kop.' . $kunci);
            $path = $rel ? public_path($rel) : null;

            if (! $path || ! is_file($path)) {
                continue;
            }

            $ukuran = @getimagesize($path);
            $ext    = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $ext    = $ext === 'jpeg' ? 'jpg' : $ext;

            if (! $ukuran || ! in_array($ext, ['png', 'jpg'], true)) {
                continue;
            }

            $hasil[] = [
                'sisi' => $sisi, 'path' => $path, 'ext' => $ext,
                'lebar' => $ukuran[0], 'tinggi' => $ukuran[1],
                'nama' => $sisi === 'kiri' ? 'Logo Danantara Indonesia' : 'Logo PLN',
            ];
        }

        return $hasil;
    }

    /** Satu gambar logo (anchor di sel kolom ke-$kolom, baris pertama), ukuran dalam EMU. */
    private static function gambar(int $id, string $nama, int $kolom, int $geserX, int $geserY, int $cx, int $cy): string
    {
        $rid = $id - 1;

        return '<xdr:oneCellAnchor>'
            . '<xdr:from><xdr:col>' . $kolom . '</xdr:col><xdr:colOff>' . $geserX . '</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>' . $geserY . '</xdr:rowOff></xdr:from>'
            . '<xdr:ext cx="' . $cx . '" cy="' . $cy . '"/>'
            . '<xdr:pic>'
            . '<xdr:nvPicPr><xdr:cNvPr id="' . $id . '" name="' . self::xml($nama) . '"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
            . '<xdr:blipFill><a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId' . $rid . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
            . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
            . '</xdr:pic>'
            . '<xdr:clientData/>'
            . '</xdr:oneCellAnchor>';
    }

    private const REL_UTAMA = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    private const REL_WORKBOOK = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    /**
     * Gaya sel: 0 biasa, 1 judul, 2 keterangan, 3 judul kolom, 4-6 isi (kiri/tengah/kanan),
     * 7-9 isi baris selang-seling (kiri/tengah/kanan), 10 sub-judul, 11-15 sel berwarna
     * (hadir, terlambat, izin, sakit, alpa), 16-18 kop surat (nama, unit, alamat), 19 garis pemisah kop.
     */
    private const GAYA = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="13">'
        . '<font><sz val="10"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="15"/><color rgb="FF1565B8"/><name val="Calibri"/></font>'
        . '<font><sz val="10"/><color rgb="FF5F6B7A"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FF1F2D3D"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FF15803D"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFC2410C"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FF1D4ED8"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FF854D0E"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="13"/><color rgb="FF1565B8"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF1F2D3D"/><name val="Calibri"/></font>'
        . '<font><sz val="9"/><color rgb="FF5F6B7A"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="9">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF1565B8"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF2F6FB"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFEDD5"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF08A"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="3">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFD0D7E2"/></left><right style="thin"><color rgb="FFD0D7E2"/></right>'
        . '<top style="thin"><color rgb="FFD0D7E2"/></top><bottom style="thin"><color rgb="FFD0D7E2"/></bottom><diagonal/></border>'
        . '<border><left/><right/><top/><bottom style="medium"><color rgb="FF1565B8"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="20">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="0" fontId="5" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="6" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="8" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="9" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="10" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="11" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="12" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1"/>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';
}
