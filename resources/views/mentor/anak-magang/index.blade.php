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
        <h1>Data Anak Magang</h1>
        <p>
          @if ($isSuperAdmin)
            Seluruh peserta magang yang sudah diterima
          @else
            Peserta bimbingan Anda &middot; Bidang {{ $pembimbing->nama_bidang ?? '-' }}
          @endif
        </p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
          <h3 class="card-title mb-0">
            Daftar Peserta <span class="badge badge-primary ml-1">{{ $peserta->count() }}</span>
          </h3>
          <form method="GET" action="{{ route('mentor.anakmagang') }}" class="form-inline mt-2 mt-md-0">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
            <span class="ml-2">@include('layout._tombol-unduh', ['url' => route('mentor.anakmagang.unduh')])</span>
          </form>
        </div>

        <div class="card-body table-responsive p-0">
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
              @forelse ($peserta as $p)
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
                    <a href="{{ route('mentor.anakmagang.detail', $p->id) }}" class="btn btn-sm btn-outline-primary">
                      <i class="fas fa-eye mr-1"></i> Detail
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $isSuperAdmin ? 7 : 6 }}" class="text-center text-muted py-4">
                    @if ($cari !== '')
                      Tidak ada peserta yang cocok dengan pencarian.
                    @else
                      Belum ada peserta bimbingan.
                      @unless ($isSuperAdmin)
                        Admin memasangkan peserta ke mentor lewat menu Verifikasi Pendaftar.
                      @endunless
                    @endif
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
