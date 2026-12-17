@extends('layout.master')

@section('content')
@php
  $warnaPersen = fn ($p) => $p === null ? 'secondary' : ($p >= 90 ? 'success' : ($p >= 75 ? 'warning' : 'danger'));
  $label = [
    'hadir' => ['Hadir', 'success'], 'terlambat' => ['Terlambat', 'warning'],
    'izin' => ['Izin', 'info'], 'sakit' => ['Sakit', 'primary'],
    'menunggu' => ['Menunggu persetujuan', 'secondary'], 'alpa' => ['Alpa', 'danger'],
    'berjalan' => ['Hari berjalan', 'light'],
  ];
  $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Rekap Absen &ndash; {{ $peserta->name }}</h1>
        <p>{{ $profil->nim ?? '-' }} &middot; {{ $profil->kampus ?? '-' }} &middot; {{ $profil->nama_bidang ?? 'Belum ada bidang' }}</p>
      </div>

      @include('layout._flash')

      @if ($catatan)
        <div class="alert alert-warning">{{ $catatan }}</div>
      @endif

      <div class="mb-3 d-flex flex-wrap align-items-center">
        <a href="{{ route('admin.rekap-absen', ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]) }}" class="btn btn-default btn-sm mr-2 mb-1">
          <i class="fas fa-arrow-left mr-1"></i> Kembali ke rekap
        </a>
        <a href="{{ route('admin.peserta.show', $peserta->id) }}" class="btn btn-outline-secondary btn-sm mr-3 mb-1">
          <i class="fas fa-user mr-1"></i> Data peserta
        </a>
        <form method="GET" action="{{ route('admin.rekap-absen.show', $peserta->id) }}" class="form-inline mb-1">
          <label class="mr-1 small text-muted">Dari</label>
          <input type="date" name="dari" value="{{ $dari->toDateString() }}" class="form-control form-control-sm mr-2">
          <label class="mr-1 small text-muted">Sampai</label>
          <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="form-control form-control-sm mr-2">
          <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
        </form>
      </div>

      <div class="row">
        @foreach ([['Hari Kerja', $rekap['hari_kerja'], 'secondary'], ['Hadir', $rekap['hadir'], 'success'], ['Terlambat', $rekap['terlambat'], 'warning'], ['Izin', $rekap['izin'], 'info'], ['Sakit', $rekap['sakit'], 'primary'], ['Alpa', $rekap['alpa'], 'danger']] as [$judul, $angka, $warna])
          <div class="col-lg-2 col-md-4 col-6">
            <div class="card text-center">
              <div class="card-body py-3">
                <div class="angka-stat">{{ $angka }}</div>
                <span class="badge badge-{{ $warna }}">{{ $judul }}</span>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="alert alert-light border d-flex justify-content-between align-items-center">
        <span>
          Rentang <b>{{ $dari->format('d/m/Y') }}</b> &ndash; <b>{{ $sampai->format('d/m/Y') }}</b>
          @if ($rekap['menunggu'] > 0) &middot; <span class="text-muted">{{ $rekap['menunggu'] }} hari izin/sakit masih menunggu persetujuan</span> @endif
        </span>
        <span>
          Kehadiran
          @if ($rekap['persen'] === null)
            <b>-</b>
          @else
            <span class="badge badge-{{ $warnaPersen($rekap['persen']) }}">{{ number_format($rekap['persen'], 1, ',', '.') }}%</span>
          @endif
        </span>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Rincian Harian <span class="badge badge-primary ml-1">{{ count($harian) }}</span></h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover table-sm mb-0">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Jam Masuk</th>
                <th>Jam Pulang</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($harian as $h)
                @php [$teks, $warna] = $label[$h['status']] ?? [$h['status'], 'secondary']; @endphp
                <tr>
                  <td class="text-nowrap">{{ $hari[$h['tanggal']->dayOfWeek] }}, {{ $h['tanggal']->format('d/m/Y') }}</td>
                  <td><span class="badge badge-{{ $warna }}">{{ $teks }}</span></td>
                  <td>{{ $h['jam_masuk'] ?? '-' }}</td>
                  <td>{{ $h['jam_pulang'] ?? '-' }}</td>
                  <td>{{ $h['keterangan'] ?: '-' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">
                    Tidak ada hari kerja yang dihitung pada rentang ini (di luar masa magang peserta atau belum dimulai).
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-footer small text-muted">
          Hanya hari kerja (Senin&ndash;Jumat) dalam masa magang peserta sampai hari ini. Hari libur nasional belum dikecualikan.
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
