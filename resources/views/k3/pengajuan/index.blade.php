@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Verifikasi Pengajuan Kartu</h1>
        <p>Periksa pengajuan kartu akses dari peserta magang, lalu setujui (terbitkan kartu) atau tolak</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap">
            <ul class="nav nav-pills">
              @foreach (['diajukan' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $kunci => $label)
                <li class="nav-item">
                  <a class="nav-link py-1 {{ $status === $kunci ? 'active' : '' }}" href="{{ route('k3.pengajuan', ['status' => $kunci, 'cari' => $cari ?: null]) }}">
                    {{ $label }} <span class="badge badge-light ml-1">{{ $jumlah[$kunci] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
            <form method="GET" action="{{ route('k3.pengajuan') }}" class="form-inline mt-2 mt-md-0">
              <input type="hidden" name="status" value="{{ $status }}">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '')
                <a href="{{ route('k3.pengajuan', ['status' => $status]) }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
              <span class="ml-2">@include('layout._tombol-unduh', ['url' => route('k3.pengajuan')])</span>
            </form>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>NIM/NIS · Sekolah/Kampus</th>
                <th>Jenis</th>
                <th>Diajukan</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                @php $magangSelesai = $r->tgl_selesai && \Carbon\Carbon::parse($r->tgl_selesai)->lt(today()); @endphp
                <tr>
                  <td>
                    <b>{{ $r->name }}</b><br><small class="text-muted">{{ $r->nama_bidang ?? '-' }}</small><br>
                    <small class="text-muted">Magang {{ $r->tgl_mulai ? \Carbon\Carbon::parse($r->tgl_mulai)->format('d/m/Y') : '-' }} &ndash; {{ $r->tgl_selesai ? \Carbon\Carbon::parse($r->tgl_selesai)->format('d/m/Y') : '-' }}</small>
                    @if ($magangSelesai && $r->status === 'diajukan') <span class="badge badge-secondary">Magang selesai</span> @endif
                  </td>
                  <td>{{ $r->nim ?? '-' }}<br><small class="text-muted">{{ $r->kampus ?? '-' }}</small></td>
                  <td>{{ \App\Models\KartuAksesPengajuan::labelJenis($r->jenis) }}</td>
                  <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->created_at)->format('d/m/Y H:i') }}</td>
                  <td><span class="badge badge-{{ \App\Models\KartuAksesPengajuan::warnaStatus($r->status) }}">{{ \App\Models\KartuAksesPengajuan::labelStatus($r->status) }}</span></td>
                  <td class="text-right">
                    <a href="{{ route('k3.pengajuan.show', $r->id) }}" class="btn btn-sm {{ $r->status === 'diajukan' ? 'btn-primary' : 'btn-outline-primary' }}">
                      <i class="fas fa-search mr-1"></i> {{ $r->status === 'diajukan' ? 'Periksa' : 'Lihat' }}
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted py-4">
                    @if ($cari !== '') Tidak ada pengajuan yang cocok dengan pencarian.
                    @elseif ($status === 'diajukan') Tidak ada pengajuan yang menunggu verifikasi.
                    @else Belum ada data. @endif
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
