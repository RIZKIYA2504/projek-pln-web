@extends('layout.master')

@section('content')
@php
  // Warna kode kehadiran: hijau = hadir, oranye = terlambat, biru = izin, kuning = sakit, merah = alpa
  $kelasKode = function ($kode) {
    if (in_array($kode, ['H', 'H/H', 'H/T'], true)) return 'k-h';
    if (in_array($kode, ['T', 'T/H', 'T/T'], true)) return 'k-t';
    if ($kode === 'I') return 'k-i';
    if ($kode === 'S') return 'k-s';
    if ($kode === 'A') return 'k-a';
    return 'k-kosong';
  };
  // Hari Sabtu / Minggu pada bulan yang ditampilkan
  $akhirPekan = [];
  for ($i = 1; $i <= $jumlahHari; $i++) {
    $akhirPekan[$i] = \Carbon\Carbon::create((int) $tahun, (int) $bulan, $i)->isWeekend();
  }
@endphp

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Laporan Bulanan</h1>
        <p>Bidang {{ $namaBidang ?? '-' }} &middot; rekap kehadiran peserta per bulan</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-body">
          <div class="lap-filter">
            <form action="{{ route('mentor.laporan.index') }}" method="GET" class="form-inline">
              <label for="bulan">Bulan</label>
              <select name="bulan" id="bulan" class="form-control form-control-sm">
                @for ($i = 1; $i <= 12; $i++)
                  <option value="{{ $i }}" @selected((int) $bulan === $i)>
                    {{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}
                  </option>
                @endfor
              </select>

              <label for="tahun" class="ml-2">Tahun</label>
              <select name="tahun" id="tahun" class="form-control form-control-sm">
                @for ($i = now()->year - 2; $i <= now()->year + 1; $i++)
                  <option value="{{ $i }}" @selected((int) $tahun === $i)>{{ $i }}</option>
                @endfor
              </select>

              <button type="submit" class="btn btn-primary btn-sm ml-2" title="Tampilkan"><i class="fas fa-search"></i></button>
            </form>

            <div class="ml-auto">
              @include('layout._tombol-unduh', ['url' => route('mentor.laporan.unduh'), 'params' => ['bulan' => (int) $bulan, 'tahun' => (int) $tahun]])
            </div>
          </div>

          <div class="rekap-legenda">
            <span class="item"><span class="kode k-h">H</span> Hadir tepat waktu</span>
            <span class="item"><span class="kode k-t">T</span> Terlambat <small class="text-muted">(T/H: sudah absen pulang)</small></span>
            <span class="item"><span class="kode k-i">I</span> Izin</span>
            <span class="item"><span class="kode k-s">S</span> Sakit</span>
            <span class="item"><span class="kode k-a">A</span> Alpa</span>
            <span class="item"><span class="kode k-i k-menunggu">I</span> Garis putus-putus: izin/sakit menunggu persetujuan</span>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title">Rekap {{ $namaBulan }} {{ $tahun }}</h3>
          <span class="badge badge-primary">{{ $peserta->count() }} peserta</span>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="tabel-rekap">
            <thead>
              <tr>
                <th class="kol-no">No</th>
                <th class="kol-nama">Nama</th>
                <th class="kol-nim">NIM / NIS</th>
                @for ($i = 1; $i <= $jumlahHari; $i++)
                  <th class="{{ $akhirPekan[$i] ? 'akhir-pekan' : '' }}">{{ $i }}</th>
                @endfor
                <th class="kol-rekap h-h">Hadir</th>
                <th class="kol-rekap h-t">Telat</th>
                <th class="kol-rekap h-i">Izin</th>
                <th class="kol-rekap h-s">Sakit</th>
                <th class="kol-rekap h-a">Alpa</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($peserta as $index => $p)
                <tr>
                  <td class="no">{{ $index + 1 }}</td>
                  <td class="nama" title="{{ $p->nama }}">{{ $p->nama }}</td>
                  <td class="nim">{{ $p->nim ?? '-' }}</td>
                  @for ($tanggal = 1; $tanggal <= $jumlahHari; $tanggal++)
                    @php
                      $kode = $p->kehadiran[$tanggal] ?? '—';
                      $menunggu = ! empty($p->menunggu[$tanggal]);
                      $kelas = trim($kelasKode($kode)
                        . ($menunggu ? ' k-menunggu' : '')
                        . ($akhirPekan[$tanggal] && $kode === '—' ? ' akhir-pekan' : '')
                        . (mb_strlen($kode) > 1 ? ' kode-lg' : ''));
                    @endphp
                    <td class="{{ $kelas }}" @if ($menunggu) title="Menunggu persetujuan mentor" @endif>{{ $kode }}</td>
                  @endfor
                  <td class="h-h"><b>{{ $p->rekap['hadir'] ?? 0 }}</b></td>
                  <td class="h-t"><b>{{ $p->rekap['telat'] ?? 0 }}</b></td>
                  <td class="h-i"><b>{{ $p->rekap['izin'] ?? 0 }}</b></td>
                  <td class="h-s"><b>{{ $p->rekap['sakit'] ?? 0 }}</b></td>
                  <td class="h-a"><b>{{ $p->rekap['alpha'] ?? 0 }}</b></td>
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $jumlahHari + 8 }}" class="text-center text-muted py-4">
                    Belum ada peserta bimbingan pada periode ini.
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
