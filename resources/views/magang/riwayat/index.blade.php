@extends('layout.master')

@section('content')
@php
  // Nilai cadangan kalau controller tidak mengirim data
  $laporanBulanan = $laporanBulanan ?? [
    'bulan' => now()->month, 'tahun' => now()->year, 'nama_bulan' => '',
    'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0,
  ];

  // Absensi pada periode terpilih (sudah difilter di controller, terbaru di atas)
  $riwayatAbsensi = $riwayatAbsensi ?? collect();

  $semuaBulan = (int) $laporanBulanan['bulan'] === 0;

  $kelasStatus = fn ($status) => match (strtolower((string) $status)) {
    'hadir' => 'badge-success',
    'terlambat' => 'badge-warning',
    'izin', 'sakit' => 'badge-info',
    'alpha', 'alpa', 'tidak hadir' => 'badge-danger',
    default => 'badge-secondary',
  };

  $statistik = [
    ['Hadir',     $laporanBulanan['hadir'],     'bg-success', 'fa-check',              'Hari tepat waktu'],
    ['Terlambat', $laporanBulanan['terlambat'], 'bg-warning', 'fa-hourglass-half',     'Hari terlambat'],
    ['Izin',      $laporanBulanan['izin'],      'bg-info',    'fa-envelope-open-text', 'Hari disetujui'],
    ['Sakit',     $laporanBulanan['sakit'],     'bg-primary', 'fa-briefcase-medical',  'Hari disetujui'],
    ['Alpha',     $laporanBulanan['alpha'],     'bg-danger',  'fa-times',              'Hari tercatat alpha'],
  ];
@endphp

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Rekap &amp; Riwayat Absensi</h1>
        <p>Laporan kehadiran pribadi per bulan</p>
      </div>

      @include('layout._flash')

      {{-- FILTER PERIODE --}}
      <div class="card">
        <div class="card-body">
          <form method="GET" action="{{ route('magang.riwayat') }}" class="form-inline w-100">
            <label for="bulan" class="mr-2">Bulan</label>
            <select name="bulan" id="bulan" class="form-control form-control-sm mr-3">
              <option value="0" @selected($semuaBulan)>Semua Bulan</option>
              @foreach (range(1, 12) as $bln)
                <option value="{{ $bln }}" @selected($laporanBulanan['bulan'] == $bln)>
                  {{ \Carbon\Carbon::create()->month($bln)->locale('id')->translatedFormat('F') }}
                </option>
              @endforeach
            </select>

            <label for="tahun" class="mr-2">Tahun</label>
            <select name="tahun" id="tahun" class="form-control form-control-sm mr-3">
              @foreach (range(now()->year - 2, now()->year + 1) as $thn)
                <option value="{{ $thn }}" @selected($laporanBulanan['tahun'] == $thn)>{{ $thn }}</option>
              @endforeach
            </select>

            <button type="submit" class="btn btn-primary btn-sm" title="Tampilkan">
              <i class="fas fa-search"></i>
            </button>

            {{-- PDF hanya tersedia per bulan --}}
            @unless ($semuaBulan)
              <a href="{{ route('magang.riwayat.pdf', ['bulan' => $laporanBulanan['bulan'], 'tahun' => $laporanBulanan['tahun']]) }}"
                 target="_blank" rel="noopener" class="btn btn-success btn-sm ml-auto">
                <i class="fas fa-download mr-1"></i> Unduh PDF
              </a>
            @endunless

          </form>

          <div class="text-muted mt-2">
            Laporan periode: <b>{{ $laporanBulanan['nama_bulan'] }} {{ $laporanBulanan['tahun'] }}</b>
          </div>
        </div>
      </div>

      {{-- STATISTIK --}}
      <div class="row">
        @foreach ($statistik as [$label, $nilai, $warna, $ikon, $ket])
          <div class="col-6 col-md">
            <div class="info-box">
              <span class="info-box-icon {{ $warna }}"><i class="fas {{ $ikon }}"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">{{ $label }}</span>
                <span class="info-box-number">{{ $nilai }}</span>
                <small class="text-muted">{{ $ket }}</small>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      {{-- RIWAYAT --}}
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Riwayat Absensi</h3>
          <span class="badge badge-primary">{{ $riwayatAbsensi->count() }} data</span>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>No.</th>
                <th>Tanggal</th>
                <th>Jam Masuk</th>
                <th>Status</th>
                <th>Jam Keluar</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($riwayatAbsensi as $item)
                @php
                  $jamKeluar = $item->jam_keluar ?? $item->jam_pulang ?? null;
                @endphp
                <tr>
                  <td>{{ $loop->iteration }}</td>
                  <td class="text-nowrap">
                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->locale('id')->translatedFormat('d M Y') : '-' }}
                  </td>
                  <td>{{ $item->jam_masuk ? \Carbon\Carbon::parse($item->jam_masuk)->format('H:i') : '-' }}</td>
                  <td>
                    <span class="badge {{ $kelasStatus($item->status) }}">
                      {{ ucfirst($item->status ?? 'Belum ada status') }}
                    </span>
                  </td>
                  <td>
                    @if ($jamKeluar)
                      {{ \Carbon\Carbon::parse($jamKeluar)->format('H:i') }}
                    @else
                      <span class="badge badge-secondary">Belum absen keluar</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">
                    <i class="fas fa-inbox d-block mb-2 ikon-kosong"></i>
                    Belum ada riwayat absensi pada periode ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- RIWAYAT IZIN, SAKIT & ALPA (periode terpilih) --}}
      @php
        $riwayatIzinSakitAlpa = $riwayatIzinSakitAlpa ?? collect();
        $kelasPengajuan = fn ($status) => match (strtolower((string) $status)) {
          'disetujui' => 'badge-success',
          'menunggu' => 'badge-warning',
          'ditolak', 'tidak hadir' => 'badge-danger',
          default => 'badge-secondary',
        };
      @endphp
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Riwayat Izin, Sakit &amp; Alpa</h3>
          <span class="badge badge-primary">{{ $riwayatIzinSakitAlpa->count() }} data</span>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>No.</th>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th>Status</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($riwayatIzinSakitAlpa as $item)
                @php
                  $mulai   = \Carbon\Carbon::parse($item->tanggal_mulai)->locale('id');
                  $selesai = \Carbon\Carbon::parse($item->tanggal_selesai)->locale('id');
                  $alpa    = in_array(strtolower((string) $item->jenis), ['alpa', 'alpha'], true);
                @endphp
                <tr>
                  <td>{{ $loop->iteration }}</td>
                  <td class="text-nowrap">
                    {{ $mulai->translatedFormat('d M Y') }}
                    @if ($mulai->toDateString() !== $selesai->toDateString())
                      &ndash; {{ $selesai->translatedFormat('d M Y') }}
                    @endif
                  </td>
                  <td>
                    <span class="badge {{ $alpa ? 'badge-danger' : 'badge-info' }}">{{ $alpa ? 'Alpa' : ucfirst($item->jenis) }}</span>
                  </td>
                  <td><span class="badge {{ $kelasPengajuan($item->status) }}">{{ ucfirst((string) $item->status) }}</span></td>
                  <td>{{ $item->keterangan ?: '-' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">
                    <i class="fas fa-inbox d-block mb-2 ikon-kosong"></i>
                    Tidak ada izin, sakit, atau alpa pada periode ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>
@endsection