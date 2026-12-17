@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Periode &amp; Kuota</h1>
        <p>Atur periode pendaftaran magang beserta kuotanya</p>
      </div>

      @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
      @if (session('warning')) <div class="alert alert-warning">{{ session('warning') }}</div> @endif

      <div class="alert alert-light border">
        <i class="fas fa-info-circle text-primary mr-1"></i>
        Kuota berkurang hanya saat admin <b>menerima</b> pendaftar. Peserta boleh mendaftar melebihi kuota
        selama kuota belum penuh. Setelah penuh, pendaftaran baru ditutup otomatis.
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Daftar Periode</h3>
          <a href="{{ route('admin.periode.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus mr-1"></i> Tambah Periode
          </a>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Periode</th>
                <th>Pendaftaran</th>
                <th style="min-width:190px">Kuota terisi</th>
                <th class="text-center">Menunggu</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftar as $per)
                @php
                  $diterima = $per->jumlahDiterima();
                  $persen   = $per->kuota > 0 ? min(100, (int) round($diterima / $per->kuota * 100)) : 0;
                @endphp
                <tr>
                  <td>
                    <b>{{ $per->nama }}</b>
                    @unless ($per->aktif) <small class="text-muted">(nonaktif)</small> @endunless
                    @if ($per->catatan) <br><small class="text-muted">{{ \Illuminate\Support\Str::limit($per->catatan, 60) }}</small> @endif
                  </td>
                  <td>{{ $per->tanggal_buka->format('d/m/Y') }} – {{ $per->tanggal_tutup->format('d/m/Y') }}</td>
                  <td>
                    <div class="d-flex justify-content-between small">
                      <span>{{ $diterima }} / {{ $per->kuota }}</span>
                      <span class="text-muted">sisa {{ $per->sisaKuota() }}</span>
                    </div>
                    <div class="progress" style="height:8px">
                      <div class="progress-bar {{ $persen >= 100 ? 'bg-danger' : 'bg-primary' }}" style="width: {{ $persen }}%"></div>
                    </div>
                  </td>
                  <td class="text-center">{{ $per->diajukan_count }}</td>
                  <td><span class="badge badge-{{ $per->statusBadge() }}">{{ $per->statusLabel() }}</span></td>
                  <td class="text-right text-nowrap">
                    <a href="{{ route('admin.periode.edit', $per) }}" class="btn btn-warning btn-sm" title="Ubah">
                      <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('admin.periode.destroy', $per) }}" method="post" class="d-inline"
                          onsubmit="return confirm('Hapus periode ini?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash-alt"></i></button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-4">
                  Belum ada periode. Peserta baru bisa mendaftar setelah ada periode yang dibuka.
                </td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
