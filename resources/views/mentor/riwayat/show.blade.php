@extends('layout.master')

@section('content')
@php
  $fmt = fn ($tgl) => $tgl ? \Carbon\Carbon::parse($tgl)->format('d/m/Y') : '-';
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>{{ $peserta->name }}</h1>
        <p>
          {{ $peserta->email }}
          @if ($peserta->status === 'nonaktif') <span class="badge badge-secondary ml-1">Nonaktif</span>
          @elseif ($peserta->status !== 'active') <span class="badge badge-danger ml-1">Akun {{ $peserta->status }}</span> @endif
        </p>
      </div>

      @include('layout._flash')

      <div class="mb-3">
        <a href="{{ $kembali ?? route('mentor.riwayat.index') }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left mr-1"></i> {{ $labelKembali ?? 'Kembali ke Riwayat Peserta' }}</a>
      </div>

      <div class="row">
        <div class="col-lg-6">

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Biodata</h3></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Nama lengkap</dt><dd class="col-sm-8">{{ $pendaftaran->nama_lengkap ?? $peserta->name }}</dd>
                <dt class="col-sm-4">NIM / NIS</dt><dd class="col-sm-8">{{ $profil->nim ?? '-' }}</dd>
                <dt class="col-sm-4">Sekolah / Kampus</dt><dd class="col-sm-8">{{ $profil->kampus ?? '-' }}</dd>
                <dt class="col-sm-4">Jurusan</dt><dd class="col-sm-8">{{ $profil->jurusan ?? '-' }}</dd>
                <dt class="col-sm-4">No. HP</dt><dd class="col-sm-8">{{ $pendaftaran->no_hp ?? '-' }}</dd>
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $peserta->email }}</dd>
              </dl>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Penempatan &amp; Masa Magang</h3></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Bidang</dt><dd class="col-sm-8">{{ $profil->nama_bidang ?? '-' }}</dd>
                <dt class="col-sm-4">Mentor</dt><dd class="col-sm-8">{{ $profil->nama_mentor ?? 'Belum dipasang' }}</dd>
                <dt class="col-sm-4">Masa magang</dt><dd class="col-sm-8">{{ $fmt($profil->tgl_mulai) }} &ndash; {{ $fmt($profil->tgl_selesai) }}</dd>
              </dl>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Ringkasan Aktivitas</h3></div>
            <div class="card-body">
              <div class="row text-center">
                <div class="col-4"><div class="angka-stat">{{ $hadir }}</div><small class="text-muted">Hadir</small></div>
                <div class="col-4"><div class="angka-stat">{{ $terlambat }}</div><small class="text-muted">Terlambat</small></div>
                <div class="col-4"><div class="angka-stat">{{ $jumlahLogbook }}</div><small class="text-muted">Entri Logbook</small></div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Kartu Akses</h3></div>
            <div class="card-body">
              @if (! $kartu)
                <span class="badge badge-secondary">Belum punya kartu</span>
              @else
                @php $stKartu = $kartu->statusEfektif(); @endphp
                <b>{{ $kartu->nomor_kartu }}</b>
                <span class="badge badge-{{ \App\Models\KartuAkses::warna($stKartu) }} ml-1">{{ \App\Models\KartuAkses::label($stKartu) }}</span>
              @endif
            </div>
          </div>
        </div>

        <div class="col-lg-6">

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Nilai Akhir</h3></div>
            <div class="card-body">
              @if (! $nilai)
                <span class="text-muted">Peserta ini belum dinilai oleh mentor.</span>
              @else
                @php $warna = \App\Models\NilaiAkhir::warna($nilai->predikat); @endphp
                <div class="d-flex align-items-center mb-3">
                  <div class="angka-hero">{{ \App\Models\NilaiAkhir::format($nilai->nilai_akhir) }}</div>
                  <div class="ml-3">
                    <span class="badge badge-{{ $warna }}">{{ $nilai->predikat }} &ndash; {{ \App\Models\NilaiAkhir::labelPredikat($nilai->predikat) }}</span><br>
                    <small class="text-muted">Dinilai {{ $nilai->penilai->name ?? 'mentor' }}, {{ $nilai->updated_at->format('d/m/Y') }}</small>
                  </div>
                </div>
                @foreach (\App\Models\NilaiAkhir::ASPEK as $kolom => $label)
                  <div class="d-flex justify-content-between"><span>{{ $label }}</span><b>{{ $nilai->{$kolom} }}</b></div>
                  <div class="progress mb-2" style="height:8px;">
                    <div class="progress-bar bg-{{ $warna }}" style="width: {{ $nilai->{$kolom} }}%"></div>
                  </div>
                @endforeach
                @if ($nilai->catatan)
                  <hr><small class="text-muted d-block">Catatan mentor</small>
                  {!! nl2br(e($nilai->catatan)) !!}
                @endif
              @endif
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Laporan Akhir</h3></div>
            <div class="card-body">
              @if (! $laporan)
                <span class="badge badge-warning">Belum mengunggah</span>
              @else
                <b>{{ $laporan->judul }}</b><br>
                <small class="text-muted">
                  {{ $laporan->nama_asli }} ({{ \App\Models\LaporanAkhir::formatUkuran($laporan->ukuran) }}),
                  diperbarui {{ $laporan->updated_at->format('d/m/Y H:i') }}
                </small>
                <div class="mt-2">
                  <a href="{{ route('laporan-akhir.unduh', $laporan) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-eye mr-1"></i> Lihat / Unduh
                  </a>
                </div>
              @endif
            </div>
          </div>

        </div>
      </div>

    </div>
  </section>
</div>
@endsection
