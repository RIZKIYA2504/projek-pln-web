<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>{{ $judul }}</title>
  <style>
    @page { margin: 26px 28px 34px 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: {{ $ukuran }}px; color: #1f2d3d; }
    .judul-dokumen { text-align: center; font-size: 13px; font-weight: bold; color: #1565B8; margin-bottom: 6px; text-transform: uppercase; letter-spacing: .3px; }
    table.info { border-collapse: collapse; margin-bottom: 4px; }
    table.info td { padding: 1px 8px 1px 0; font-size: 8px; color: #44505e; vertical-align: top; }
    table.info td.label { color: #7a8594; width: 70px; }
    table.data { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 6px; }
    table.data thead { display: table-header-group; }
    table.data tr { page-break-inside: avoid; }
    table.data th { background: #1565B8; color: #fff; padding: 5px 3px; border: 1px solid #1565B8; text-align: center; font-size: {{ max($ukuran - .5, 6) }}px; }
    table.data td { padding: 4px 3px; border: 1px solid #d0d7e2; vertical-align: top; word-wrap: break-word; }
    table.data tr.selang td { background: #f2f6fb; }
    td.l { text-align: left; } td.c { text-align: center; } td.r { text-align: right; }
    table.data td.g-hadir { background: #dcfce7; color: #15803d; font-weight: bold; }
    table.data td.g-telat { background: #ffedd5; color: #c2410c; font-weight: bold; }
    table.data td.g-izin  { background: #dbeafe; color: #1d4ed8; font-weight: bold; }
    table.data td.g-sakit { background: #fef08a; color: #854d0e; font-weight: bold; }
    table.data td.g-alpa  { background: #fee2e2; color: #b91c1c; font-weight: bold; }
    .kosong { text-align: center; color: #7a8594; padding: 14px; }
    .kaki { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 7.5px; color: #7a8594; text-align: center; }
  </style>
</head>
<body>
  @include('layout._kop-pln')
  <div class="judul-dokumen">{{ $judul }}</div>

  <table class="info">
    @foreach ($info as $label => $nilai)
      <tr><td class="label">{{ $label }}</td><td>: {{ $nilai }}</td></tr>
    @endforeach
  </table>

  <table class="data">
    <colgroup>
      @foreach ($persen as $p) <col style="width: {{ $p }}%"> @endforeach
    </colgroup>
    <thead>
      <tr>@foreach ($kepala as $k) <th>{{ $k }}</th> @endforeach</tr>
    </thead>
    <tbody>
      @forelse ($baris as $n => $b)
        <tr class="{{ $n % 2 === 1 ? 'selang' : '' }}">
          @foreach ($kepala as $i => $_)
            <td class="{{ $rata[$i] }} {{ $kelas[$n][$i] ?? '' }}">{{ $b[$i] ?? '' }}</td>
          @endforeach
        </tr>
      @empty
        <tr><td class="kosong" colspan="{{ count($kepala) }}">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="kaki">{{ $judul }} &middot; dokumen dibuat otomatis oleh sistem</div>
</body>
</html>
