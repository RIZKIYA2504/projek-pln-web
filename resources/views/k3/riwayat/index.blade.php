@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Riwayat Pemakai</h1>
        <p>Kartu akses yang sudah tidak dipakai lagi: dikembalikan, hilang, atau diganti dengan kartu baru</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-header">
          <div class="d-flex flex-column flex-lg-row align-items-lg-center">
            <ul class="nav nav-pills nav-ringkas flex-wrap mr-lg-3">
              @foreach (['semua' => 'Semua', 'dikembalikan' => 'Dikembalikan', 'hilang' => 'Hilang', 'diganti' => 'Diganti'] as $kunci => $label)
                <li class="nav-item">
                  <a class="nav-link py-1 px-2 {{ $status === $kunci ? 'active' : '' }}" href="{{ route('k3.riwayat-pemakai', ['status' => $kunci, 'cari' => $cari ?: null]) }}">
                    {{ $label }} <span class="badge badge-light ml-1">{{ $jumlah[$kunci] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
            <form method="GET" action="{{ route('k3.riwayat-pemakai') }}" class="form-inline form-cari flex-nowrap flex-shrink-0 ml-auto mt-2 mt-lg-0">
              <input type="hidden" name="status" value="{{ $status }}">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm input-cari mr-2" placeholder="Cari pemakai kartu...">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '')
                <a href="{{ route('k3.riwayat-pemakai', ['status' => $status]) }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
              <span class="ml-2">@include('layout._tombol-unduh', ['url' => route('k3.riwayat-pemakai')])</span>
            </form>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Nomor Kartu</th>
                <th>Pemakai</th>
                <th>Bidang</th>
                <th>Masa Berlaku</th>
                <th>Status</th>
                <th>Berakhir Pada</th>
                <th>Keterangan</th>
                <th>Diterbitkan Oleh</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                <tr>
                  <td><b>{{ $r->nomor_kartu }}</b></td>
                  <td>
                    {{ $r->name }}<br><small class="text-muted">{{ $r->nim ?? '-' }} &middot; {{ $r->kampus ?? '-' }}</small>
                  </td>
                  <td>{{ $r->nama_bidang ?? '-' }}</td>
                  <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->berlaku_mulai)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($r->berlaku_sampai)->format('d/m/Y') }}</td>
                  <td><span class="badge badge-{{ \App\Models\KartuAkses::warna($r->status) }}">{{ \App\Models\KartuAkses::label($r->status) }}</span></td>
                  <td class="text-nowrap">{{ $r->updated_at ? \Carbon\Carbon::parse($r->updated_at)->format('d/m/Y') : '-' }}</td>
                  <td>
                    @if (in_array($r->status, ['diganti', 'hilang'], true) && $r->kartu_pengganti)
                      Diganti dengan kartu <b>{{ $r->kartu_pengganti }}</b>
                    @else
                      {{ $r->catatan ?: '-' }}
                    @endif
                  </td>
                  <td>{{ $r->penerbit ?? '-' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">
                    @if ($cari !== '') Tidak ada riwayat yang cocok dengan pencarian. @else Belum ada riwayat pemakai kartu. @endif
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
