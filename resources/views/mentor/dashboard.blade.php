@extends('layout.master')

@section('content')
@php
  // Data default, supaya halaman tidak error bila ada yang kosong
  $hitung = array_merge([
    'semua' => 0, 'hadir' => 0, 'tepat_waktu' => 0, 'terlambat' => 0,
    'izin' => 0, 'sakit' => 0, 'izin_sakit' => 0, 'belum' => 0, 'libur' => 0,
  ], $hitung ?? []);

  $pembimbing     = $pembimbing ?? null;
  $namaBidang     = $namaBidang ?? '-';
  $kelompokStatus = $kelompokStatus ?? collect();

  // Kartu ringkasan: label, nilai, warna, ikon, keterangan
  $kartu = [
    ['Total Peserta Bimbingan', $hitung['semua'],      'primary', 'fas fa-users',               'Orang'],
    ['Hadir Hari Ini',          $hitung['hadir'],      'success', 'fas fa-user-check',          $hitung['terlambat'] . ' terlambat'],
    ['Izin dan Sakit',          $hitung['izin_sakit'], 'info',    'fas fa-envelope-open-text',  'Orang'],
    ['Belum Absen',             $hitung['belum'],      $hitung['belum'] > 0 ? 'danger' : 'success', 'fas fa-user-clock', 'Orang'],
  ];

  // Kelompok status untuk rincian kehadiran
  $daftarStatus = [
    'hadir'     => ['Hadir Tepat Waktu', 'fas fa-check-circle',       'text-success',   'badge-success'],
    'terlambat' => ['Terlambat',         'fas fa-clock',              'text-warning',   'badge-warning'],
    'izin'      => ['Izin',              'fas fa-envelope',           'text-info',      'badge-info'],
    'sakit'     => ['Sakit',             'fas fa-heartbeat',          'text-purple',    'badge-secondary'],
    'belum'     => ['Belum Absen',       'fas fa-exclamation-circle', 'text-danger',    'badge-danger'],
  ];
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      @include('layout._sapaan', ['sapaanCatatan' => 'Dashboard Pembimbing · Bidang ' . $namaBidang])

      @include('layout._flash')

      {{-- PERINGATAN AKUN PEMBIMBING --}}
      @if (! $pembimbing && auth()->user()->role !== 'superadmin')

        <div class="alert alert-warning">
          <h5><i class="icon fas fa-exclamation-circle"></i> Akun belum terhubung ke data pembimbing</h5>
          Hubungi Super Admin. Email akun login ({{ auth()->user()->email }}) harus sama dengan
          email pembimbing yang terdaftar pada menu Admin Pembimbing.
        </div>

      @else

        {{-- KARTU RINGKASAN --}}
        <div class="row">
          @foreach ($kartu as [$label, $nilai, $warna, $ikon, $keterangan])
            <div class="col-lg-3 col-sm-6">
              <div class="info-box">
                <span class="info-box-icon bg-{{ $warna }}"><i class="{{ $ikon }}"></i></span>
                <div class="info-box-content">
                  <span class="info-box-text">{{ $label }}</span>
                  <span class="info-box-number">{{ $nilai }} <small class="text-muted font-weight-normal">{{ $keterangan }}</small></span>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        {{-- REKAP NAMA PESERTA BERDASARKAN STATUS --}}
        <div id="peserta" class="mb-3">
          <h5 class="mb-0">Rincian Kehadiran Peserta</h5>
          <small class="text-muted">Daftar nama peserta berdasarkan status absensi hari ini.</small>
        </div>

        <div class="row">
          @foreach ($daftarStatus as $kode => [$judul, $ikon, $warnaIkon, $warnaBadge])
            @php $daftarPeserta = $kelompokStatus[$kode] ?? collect(); @endphp
            <div class="col-xl-4 col-md-6">
              <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h3 class="card-title mb-0"><i class="{{ $ikon }} {{ $warnaIkon }} mr-1"></i> {{ $judul }}</h3>
                  <span class="badge {{ $warnaBadge }}">{{ $daftarPeserta->count() }} orang</span>
                </div>
                <div class="card-body table-responsive p-0" style="max-height: 280px;">
                  <table class="table table-sm mb-0">
                    <tbody>
                      @forelse ($daftarPeserta as $p)
                        <tr>
                          <td>
                            <b>{{ $p->nama ?? '-' }}</b><br>
                            <small class="text-muted">NIM/NIS: {{ $p->nim ?? '-' }}</small>
                          </td>
                          <td class="text-right text-nowrap">
                            @if (! empty($p->jam))
                              <span class="badge badge-light">{{ $p->jam }}</span>
                            @endif
                          </td>
                        </tr>
                      @empty
                        <tr><td class="text-center text-muted py-3">Tidak ada peserta.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          @endforeach
        </div>

      @endif

    </div>
  </section>
</div>
@endsection
