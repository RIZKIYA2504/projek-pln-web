@extends('layout.master')

@section('content')
@php
  $tglId = fn ($v) => \Carbon\Carbon::parse($v)->format('d/m/Y');

  // Sapaan sesuai jam (WIB), sama seperti dashboard peserta magang
  $namaDepan = \Illuminate\Support\Str::before(auth()->user()?->name ?? 'Petugas K3', ' ');
  $jam = now('Asia/Jakarta')->hour;
  $sapaan = $jam < 11
      ? 'Selamat pagi'
      : ($jam < 15
          ? 'Selamat siang'
          : ($jam < 18
              ? 'Selamat sore'
              : 'Selamat malam'));

@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      @include('layout._sapaan', ['sapaanCatatan' => 'Peserta magang memakai kartu akses selama masa magang. Pantau siapa yang perlu kartu dan kartu mana yang harus dikembalikan.'])

      @include('layout._flash')

      <div class="row">
        @foreach ([
          ['Peserta Magang Aktif', $stat['magang_aktif'], 'primary', 'fas fa-users', '#tanpa-kartu'],
          ['Aktif Tanpa Kartu Berlaku', $stat['tanpa_kartu'], $stat['tanpa_kartu'] > 0 ? 'danger' : 'success', 'fas fa-user-slash', '#tanpa-kartu'],
          ['Kartu Aktif', $stat['aktif'], 'info', 'fas fa-id-badge', route('k3.pemakai')],
          ['Menunggu Verifikasi', $stat['menunggu'], 'warning', 'fas fa-hourglass-half', route('k3.pengajuan')],
          ['Disetujui Bulan Ini', $stat['disetujui_bulan'], 'success', 'fas fa-check', route('k3.pengajuan', ['status' => 'disetujui'])],
          ['Berakhir ≤ 14 Hari', $stat['segera_berakhir'], 'primary', 'fas fa-clock', route('k3.pemakai')],
          ['Magang Selesai, Kartu Belum Kembali', $stat['kedaluwarsa'], 'secondary', 'fas fa-exclamation-circle', route('k3.pemakai', ['status' => 'kedaluwarsa'])],
          ['Kartu Hilang', $stat['hilang'], 'danger', 'fas fa-ban', route('k3.pemakai', ['status' => 'hilang'])],
        ] as [$label, $nilai, $warna, $ikon, $url])
          <div class="col-lg-3 col-sm-6">
            <a href="{{ $url }}" class="text-dark">
              <div class="info-box">
                <span class="info-box-icon bg-{{ $warna }}"><i class="{{ $ikon }}"></i></span>
                <div class="info-box-content"><span class="info-box-text">{{ $label }}</span><span class="info-box-number">{{ $nilai }}</span></div>
              </div>
            </a>
          </div>
        @endforeach
      </div>

      <div class="row">

        {{-- KIRI: pengajuan, lalu peserta yang belum punya kartu --}}
        <div class="col-lg-6">

          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">Pengajuan Menunggu</h3>
              <a href="{{ route('k3.pengajuan') }}" class="btn btn-xs btn-outline-primary">Lihat semua</a>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm mb-0">
                <tbody>
                  @forelse ($menunggu as $p)
                    <tr>
                      <td><b>{{ $p->user->name ?? '-' }}</b><br><small class="text-muted">{{ \App\Models\KartuAksesPengajuan::labelJenis($p->jenis) }} &middot; {{ $p->created_at->format('d/m/Y H:i') }}</small></td>
                      <td class="text-right"><a href="{{ route('k3.pengajuan.show', $p->id) }}" class="btn btn-sm btn-primary">Periksa</a></td>
                    </tr>
                  @empty
                    <tr><td class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <div class="card" id="tanpa-kartu">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">Peserta Magang Aktif Belum Punya Kartu</h3>
              <span class="badge badge-{{ $stat['tanpa_kartu'] > 0 ? 'danger' : 'success' }}">{{ $stat['tanpa_kartu'] }} peserta</span>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm mb-0">
                <tbody>
                  @forelse ($tanpaKartu as $t)
                    <tr>
                      <td><b>{{ $t->name }}</b><br><small class="text-muted">{{ $t->nim ?? '-' }} &middot; {{ $t->nama_bidang ?? '-' }}</small></td>
                      <td class="text-right text-nowrap">
                        @if ($t->menunggu > 0)
                          <span class="badge badge-info">Sudah mengajukan</span>
                        @else
                          <span class="badge badge-secondary">Belum mengajukan</span>
                        @endif
                        <br><small class="text-muted">Magang s.d. {{ $tglId($t->tgl_selesai) }}</small>
                      </td>
                    </tr>
                  @empty
                    <tr><td class="text-center text-muted py-4">Semua peserta yang sedang magang sudah punya kartu berlaku.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            @if ($stat['tanpa_kartu'] > $tanpaKartu->count())
              <div class="card-footer text-muted small">Menampilkan {{ $tanpaKartu->count() }} dari {{ $stat['tanpa_kartu'] }} peserta.</div>
            @endif
          </div>

        </div>

        {{-- KANAN: kartu yang segera berakhir, lalu kartu yang belum kembali --}}
        <div class="col-lg-6">

          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">Kartu Segera Berakhir (14 hari)</h3>
              <a href="{{ route('k3.pemakai') }}" class="btn btn-xs btn-outline-primary">Data pemakai</a>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm mb-0">
                <tbody>
                  @forelse ($segera as $k)
                    <tr>
                      <td><b>{{ $k->user->name ?? '-' }}</b><br><small class="text-muted">Kartu {{ $k->nomor_kartu }}</small></td>
                      <td class="text-right text-nowrap">Berakhir<br><b>{{ $k->berlaku_sampai->format('d/m/Y') }}</b></td>
                    </tr>
                  @empty
                    <tr><td class="text-center text-muted py-4">Tidak ada kartu yang segera berakhir.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">Magang Selesai, Kartu Belum Kembali</h3>
              <a href="{{ route('k3.pemakai', ['status' => 'kedaluwarsa']) }}" class="btn btn-xs btn-outline-primary">Lihat semua</a>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm mb-0">
                <tbody>
                  @forelse ($belumKembali as $k)
                    <tr>
                      <td><b>{{ $k->user->name ?? '-' }}</b><br><small class="text-muted">Kartu {{ $k->nomor_kartu }}</small></td>
                      <td class="text-right text-nowrap">Berakhir<br><b>{{ $k->berlaku_sampai->format('d/m/Y') }}</b></td>
                    </tr>
                  @empty
                    <tr><td class="text-center text-muted py-4">Tidak ada kartu yang menunggu dikembalikan.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </div>

    </div>
  </section>
</div>
@endsection
