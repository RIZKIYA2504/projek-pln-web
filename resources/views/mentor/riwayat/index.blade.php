@extends('layout.master')

@section('content')
@php
  $hariIni = \Carbon\Carbon::today();

  $statusPeserta = function ($mulai, $selesai) use ($hariIni) {
    if (! $mulai || ! $selesai) {
      return ['-', 'badge-secondary'];
    }

    $mulai = \Carbon\Carbon::parse($mulai);
    $selesai = \Carbon\Carbon::parse($selesai);

    if ($hariIni->lt($mulai)) return ['Belum mulai', 'badge-warning'];
    if ($hariIni->gt($selesai)) return ['Selesai', 'badge-secondary'];

    return ['Aktif', 'badge-success'];
  };
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Riwayat Peserta</h1>
        <p>
          Peserta {{ $isSuperAdmin ? '' : 'bimbingan Anda ' }}yang akunnya sudah nonaktif (magang selesai lebih dari {{ \App\Console\Commands\NonaktifkanAkunSelesai::HARI }} hari).
          Laporan akhir dan hasil nilai peserta yang sudah selesai dilihat lewat tombol Detail.
        </p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0">Daftar Riwayat <span class="badge badge-primary ml-1">{{ $rows->total() }}</span></h3>
            <form method="GET" action="{{ route('mentor.riwayat.index') }}" class="form-inline mt-2 mt-md-0">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '')
                <a href="{{ route('mentor.riwayat.index') }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
              <span class="ml-2">@include('layout._tombol-unduh', ['url' => route('mentor.riwayat.unduh')])</span>
            </form>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          {{-- Kolom sama dengan menu Data Peserta --}}
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Nama</th>
                <th>NIM / NIS</th>
                <th>Sekolah/Kampus · Jurusan</th>
                <th class="text-center">Masa Magang</th>
                @if ($isSuperAdmin) <th>Pembimbing</th> @endif
                <th class="text-center">Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $p)
                @php [$label, $kelas] = $statusPeserta($p->tgl_mulai, $p->tgl_selesai); @endphp
                <tr>
                  <td><b>{{ $p->name }}</b><br><small class="text-muted">{{ $p->email }}</small></td>
                  <td>{{ $p->nim ?? '-' }}</td>
                  <td>{{ $p->kampus ?? '-' }}<br><small class="text-muted">{{ $p->jurusan ?? '-' }}</small></td>
                  <td class="text-nowrap text-center">
                    @if ($p->tgl_mulai && $p->tgl_selesai)
                      {{ \Carbon\Carbon::parse($p->tgl_mulai)->format('d/m/Y') }} &ndash;
                      {{ \Carbon\Carbon::parse($p->tgl_selesai)->format('d/m/Y') }}
                    @else
                      -
                    @endif
                  </td>
                  @if ($isSuperAdmin)
                    <td>{{ $p->nama_pembimbing ?? 'Belum dipasang' }}</td>
                  @endif
                  <td class="text-center"><span class="badge {{ $kelas }}">{{ $label }}</span></td>
                  <td class="text-right text-nowrap">
                    <a href="{{ route('mentor.riwayat.show', $p->user_id) }}" class="btn btn-sm btn-outline-primary">
                      <i class="fas fa-eye mr-1"></i> Detail
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $isSuperAdmin ? 7 : 6 }}" class="text-center text-muted py-4">
                    @if ($cari !== '')
                      Tidak ada riwayat yang cocok dengan pencarian.
                    @else
                      Belum ada riwayat peserta. Peserta masuk ke sini otomatis saat akunnya menjadi nonaktif.
                    @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($rows->hasPages())
          <div class="card-footer">{{ $rows->links() }}</div>
        @endif
      </div>

    </div>
  </section>
</div>
@endsection
