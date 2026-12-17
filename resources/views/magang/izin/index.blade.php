@extends('layout.master')

@section('content')
@php
  $kelasStatus = fn ($s) => match (strtolower((string) $s)) {
    'disetujui' => 'badge-success',
    'ditolak' => 'badge-danger',
    default => 'badge-warning',
  };

  $adaMenunggu = collect($pengajuanIzin ?? [])
      ->contains(fn ($z) => strtolower((string) ($z->status ?? 'menunggu')) === 'menunggu');
@endphp

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Pengajuan Izin / Sakit</h1>
        <p>Ajukan izin atau sakit dan pantau status persetujuannya</p>
      </div>

      @include('layout._flash')

      @if ($adaMenunggu)
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle mr-1"></i>
          Kamu punya pengajuan yang <b>menunggu persetujuan</b>. Jangan lupa <b>lapor langsung ke mentor</b> agar segera diproses.
        </div>
      @endif

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
          <h3 class="card-title mb-0">Status Pengajuan</h3>
          {{-- Ajukan dan Unduh di pojok kanan atas kartu; Unduh paling ujung --}}
          <div class="d-flex align-items-center" style="gap:8px">
            <a href="{{ route('magang.izin.form') }}" class="btn btn-primary btn-sm">
              <i class="fas fa-plus mr-1"></i> Ajukan Izin / Sakit
            </a>
            @include('layout._tombol-unduh', ['url' => route('magang.izin.unduh')])
          </div>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Tanggal Mulai</th>
                <th>Tanggal Selesai</th>
                <th>Jenis</th>
                <th>Keterangan</th>
                <th>Bukti</th>
                <th>Status</th>
                <th>Alasan Penolakan</th>
              </tr>
            </thead>
            <tbody>
              @forelse (($pengajuanIzin ?? collect()) as $izin)
                <tr>
                  <td>{{ $izin->tanggal_mulai ? \Carbon\Carbon::parse($izin->tanggal_mulai)->format('d/m/Y') : '-' }}</td>
                  <td>{{ $izin->tanggal_selesai ? \Carbon\Carbon::parse($izin->tanggal_selesai)->format('d/m/Y') : '-' }}</td>
                  <td>{{ ucfirst($izin->jenis ?? '-') }}</td>
                  <td>{{ $izin->keterangan ?? '-' }}</td>
                  <td>
                    @if (! empty($izin->bukti))
                      <a href="{{ route('magang.izin.bukti', $izin->id) }}" target="_blank" rel="noopener">
                        <i class="fas fa-paperclip mr-1"></i>Lihat bukti
                      </a>
                    @else
                      <span class="text-muted">Tidak ada bukti</span>
                    @endif
                  </td>
                  <td><span class="badge {{ $kelasStatus($izin->status) }}">{{ ucfirst($izin->status ?? 'Menunggu') }}</span></td>
                  <td>
                    @if (strtolower($izin->status ?? '') === 'ditolak')
                      {{ $izin->catatan_mentor ?: 'Alasan belum diberikan.' }}
                    @else
                      -
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan izin atau sakit.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>
@endsection