@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Pengajuan Izin Peserta</h1>
        <p>Bidang {{ $namaBidang ?? '-' }} &middot; riwayat pengajuan izin dan sakit peserta bimbingan</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Daftar Pengajuan Izin</h3>
          <div class="d-flex align-items-center" style="gap:8px">
            <span class="badge badge-primary">{{ $izin->count() }} pengajuan</span>
            @include('layout._tombol-unduh', ['url' => route('mentor.izin.unduh')])
          </div>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>Jenis &amp; Tanggal</th>
                <th>Keterangan</th>
                <th>Bukti</th>
                <th class="text-center">Status</th>
                <th style="min-width:280px">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($izin as $z)
                @php
                  $status = strtolower($z->status ?? 'menunggu');
                  $kelas = $status === 'disetujui' ? 'badge-success' : ($status === 'ditolak' ? 'badge-danger' : 'badge-warning');
                @endphp
                <tr>
                  <td><b>{{ $z->nama_peserta ?? 'Nama peserta' }}</b></td>
                  <td>
                    {{ ucfirst(data_get($z, 'jenis', 'Izin')) }}<br>
                    <small class="text-muted">
                      {{ \Carbon\Carbon::parse($z->tanggal_mulai)->translatedFormat('d M Y') }}
                      &ndash;
                      {{ \Carbon\Carbon::parse($z->tanggal_selesai)->translatedFormat('d M Y') }}
                    </small>
                  </td>
                  <td>{{ data_get($z, 'keterangan') ?: '-' }}</td>
                  <td>
                    @if (! empty($z->bukti))
                      <a href="{{ route('mentor.izin.bukti', $z->id) }}" target="_blank" rel="noopener">
                        <i class="fas fa-paperclip mr-1"></i>Lihat
                      </a>
                    @else
                      <span class="text-muted">-</span>
                    @endif
                  </td>
                  <td class="text-center">
                    <span class="badge {{ $kelas }}">{{ ucfirst($z->status ?? 'Menunggu') }}</span>
                    @if (! empty($z->catatan_mentor))
                      <small class="d-block text-muted mt-1">Catatan: {{ $z->catatan_mentor }}</small>
                    @endif
                  </td>
                  <td>
                    @if ($status === 'menunggu')
                      <form action="{{ route('mentor.izin.setujui', $z->id) }}" method="POST" class="mb-2"
                            onsubmit="return confirm('Apakah kamu yakin ingin menyetujui pengajuan ini?')">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check mr-1"></i> Setujui</button>
                      </form>
                      <form action="{{ route('mentor.izin.tolak', $z->id) }}" method="POST">
                        @csrf
                        <div class="input-group input-group-sm">
                          <input type="text" name="catatan_mentor" class="form-control" required maxlength="1000"
                                 placeholder="Alasan penolakan...">
                          <div class="input-group-append">
                            <button type="submit" class="btn btn-danger"
                                    onclick="return confirm('Apakah kamu yakin ingin menolak pengajuan ini?')">
                              <i class="fas fa-times mr-1"></i> Tolak
                            </button>
                          </div>
                        </div>
                      </form>
                    @else
                      <span class="text-muted">Sudah diproses</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan izin.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>
@endsection