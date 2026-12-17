@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Verifikasi Pendaftar</h1>
        <p>Periksa data dan berkas calon peserta magang, lalu terima atau tolak</p>
      </div>

      @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
      @if (session('warning')) <div class="alert alert-warning">{{ session('warning') }}</div> @endif

      {{-- Ringkasan kuota periode yang sedang berlaku --}}
      @if ($periodeAktif)
        <div class="alert alert-{{ $periodeAktif->status() === 'penuh' ? 'danger' : 'info' }}">
          <b>{{ $periodeAktif->nama }}</b> &mdash; {{ $periodeAktif->statusLabel() }}.
          Diterima {{ $periodeAktif->jumlahDiterima() }} dari {{ $periodeAktif->kuota }} kuota
          (sisa {{ $periodeAktif->sisaKuota() }}).
          <a href="{{ route('admin.periode.index') }}" class="alert-link">Kelola periode</a>
        </div>
      @else
        <div class="alert alert-secondary">
          Belum ada periode pendaftaran yang aktif, sehingga peserta belum bisa mengajukan pendaftaran.
          <a href="{{ route('admin.periode.create') }}" class="alert-link">Buat periode</a>
        </div>
      @endif

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
          <ul class="nav nav-pills">
            @foreach (['diajukan' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $label)
              <li class="nav-item">
                <a class="nav-link {{ $status === $k ? 'active' : '' }}" href="{{ route('admin.pendaftar.index', ['status' => $k]) }}">
                  {{ $label }} <span class="badge badge-light">{{ $jumlah[$k] }}</span>
                </a>
              </li>
            @endforeach
          </ul>
          @include('layout._tombol-unduh', ['url' => route('admin.pendaftar.index')])
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Nama</th><th>Jenjang</th><th>Sekolah / Kampus</th><th>Periode</th><th>Rencana Magang</th><th>Diajukan</th><th>Status</th><th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftar as $p)
                <tr>
                  <td>{{ $p->nama_lengkap }}<br><small class="text-muted">{{ $p->user->email }}</small></td>
                  <td>
                    @if ($p->jenjang === 'kuliah')
                      <span class="badge badge-info">Mahasiswa</span>
                    @elseif ($p->jenjang === 'smk')
                      <span class="badge badge-success">SMA / SMK</span>
                    @else
                      <span class="text-muted">-</span>
                    @endif
                  </td>
                  <td>{{ $p->institusi }}<br><small class="text-muted">{{ $p->jurusan }}</small></td>
                  <td>{{ $p->periode?->nama ?? '-' }}</td>
                  <td>{{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai->format('d/m/Y') }}</td>
                  <td>{{ $p->diajukan_at?->format('d/m/Y H:i') }}</td>
                  <td><span class="badge badge-{{ $p->statusBadge() }}">{{ $p->statusLabel() }}</span></td>
                  <td class="text-right">
                    <a href="{{ route('admin.pendaftar.show', $p) }}" class="btn btn-sm btn-primary">
                      {{ $p->status === 'diajukan' ? 'Periksa' : 'Detail' }}
                    </a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($daftar->hasPages())
          <div class="card-footer">{{ $daftar->links() }}</div>
        @endif
      </div>

    </div>
  </section>
</div>
@endsection
