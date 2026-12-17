@extends('layout.master')

@section('content')
@php
  $namaBulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
  $filter = request()->only(['tanggal', 'bulan', 'tahun']);
@endphp

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Riwayat Logbook</h1>
        <p>Kegiatan harian yang kamu isi saat absen keluar</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-body">
          <form method="GET" action="{{ route('magang.logbook') }}" class="form-inline w-100">
            <label class="mr-2">Tanggal</label>
            <select name="tanggal" class="form-control form-control-sm mr-3">
              <option value="">Semua</option>
              @foreach (range(1, 31) as $tgl)
                <option value="{{ $tgl }}" @selected(request('tanggal') == $tgl)>{{ $tgl }}</option>
              @endforeach
            </select>

            <label class="mr-2">Bulan</label>
            <select name="bulan" class="form-control form-control-sm mr-3">
              <option value="">Semua</option>
              @foreach ($namaBulan as $no => $nama)
                <option value="{{ $no }}" @selected(request('bulan') == $no)>{{ $nama }}</option>
              @endforeach
            </select>

            <label class="mr-2">Tahun</label>
            <select name="tahun" class="form-control form-control-sm mr-3">
              <option value="">Semua</option>
              @foreach ($tahunTersedia as $thn)
                <option value="{{ $thn }}" @selected(request('tahun') == $thn)>{{ $thn }}</option>
              @endforeach
            </select>

            <button type="submit" class="btn btn-primary btn-sm" title="Tampilkan"><i class="fas fa-search"></i></button>
            <a href="{{ route('magang.logbook.pdf', $filter) }}" class="btn btn-success btn-sm ml-auto">
              <i class="fas fa-download mr-1"></i> Unduh PDF
            </a>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Riwayat Kegiatan</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Aktivitas</th>
                <th>Nama PIC</th>
                <th>Foto</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($logbooks as $log)
                <tr>
                  <td class="text-nowrap">{{ $log->tanggal->locale('id')->translatedFormat('d M Y') }}</td>
                  <td class="text-nowrap">
                    {{ \Carbon\Carbon::parse($log->jam_mulai)->format('H:i') }} &ndash;
                    {{ \Carbon\Carbon::parse($log->jam_selesai)->format('H:i') }}
                  </td>
                  <td>{{ $log->nama_aktivitas }}</td>
                  <td>{{ $log->nama_pic ?: '-' }}</td>
                  <td>
                    @if ($log->foto)
                      <a href="{{ route('logbook.foto', $log->id) }}" target="_blank" rel="noopener">
                        <i class="fas fa-image mr-1"></i>Lihat
                      </a>
                    @else
                      &mdash;
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">
                    Belum ada logbook. Logbook diisi saat kamu absen keluar.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($logbooks->hasPages())
          <div class="card-footer">{{ $logbooks->links() }}</div>
        @endif
      </div>

    </div>
  </section>
</div>
@endsection
