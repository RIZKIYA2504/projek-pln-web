@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Detail Logbook Peserta</h1>
        <p>Bidang {{ $namaBidang ?? '-' }}</p>
      </div>

      @include('layout._flash')

      <a href="{{ route('mentor.logbook') }}" class="btn btn-default btn-sm mb-3">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Peserta
      </a>

      <div class="card">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
          <div>
            <h5 class="mb-1">{{ $peserta->nama }}</h5>
            <div class="text-muted">NIM/NIS {{ $peserta->nim ?? '-' }} &middot; {{ $peserta->kampus ?? '-' }}</div>
          </div>
          <div class="text-center">
            <div class="angka-stat">{{ $logbooks->count() }}</div>
            <small class="text-muted">Total Logbook</small>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Riwayat Aktivitas Logbook</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>No.</th>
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
                  <td>{{ $loop->iteration }}</td>
                  <td class="text-nowrap">{{ $log->tanggal ? \Carbon\Carbon::parse($log->tanggal)->translatedFormat('d F Y') : '-' }}</td>
                  <td class="text-nowrap">{{ $log->jam_mulai ?? '-' }} &ndash; {{ $log->jam_selesai ?? '-' }}</td>
                  <td>{{ $log->nama_aktivitas ?? '-' }}</td>
                  <td>{{ $log->nama_pic ?: '-' }}</td>
                  <td>
                    @if ($log->foto)
                      <a href="{{ route('logbook.foto', $log->id) }}" target="_blank" rel="noopener">
                        <i class="fas fa-image mr-1"></i>Lihat
                      </a>
                    @else
                      <span class="text-muted">Tidak ada</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Peserta belum mengisi logbook.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
