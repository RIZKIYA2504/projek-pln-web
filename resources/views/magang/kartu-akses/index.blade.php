@extends('layout.master')

@section('content')
@php
  $ditolak    = $terakhir && $terakhir->status === 'ditolak' && ! $kartuTerakhir;
  $punyaKartu = (bool) $kartuTerakhir;
  $kartu      = $aktif ?? $kartuTerakhir;
  $statusKartu = $kartu ? ($aktif ? $aktif->statusEfektif() : $kartu->status) : null;

  // Posisi proses: 1 = belum mengajukan, 2 = menunggu verifikasi K3 (atau ditolak), 4 = kartu sudah terbit
  $posisi  = $punyaKartu ? 4 : (($menunggu || $ditolak) ? 2 : 1);
  $langkah = ['Ajukan', 'Verifikasi K3', 'Kartu terbit'];
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Kartu Akses</h1>
        <p>Kartu untuk masuk area PLN selama magang. Pengajuan hanya bisa dilakukan satu kali dan diverifikasi petugas K3.</p>
      </div>

      @include('layout._flash')

      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0 pl-3">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
          </ul>
        </div>
      @endif

      <div class="row justify-content-center">
        <div class="col-xl-8 col-lg-10">

          {{-- ============ LANGKAH ============ --}}
          <div class="card">
            <div class="card-body py-3">
              <div class="kartu-langkah">
                @foreach ($langkah as $i => $nama)
                  @php
                    $n = $i + 1;
                    $kelas = $n < $posisi ? 'selesai' : ($n === $posisi ? ($ditolak ? 'gagal' : 'aktif') : '');
                  @endphp
                  @if ($i > 0) <span class="garis {{ $n <= $posisi ? 'terisi' : '' }}"></span> @endif
                  <div class="langkah {{ $kelas }}">
                    <span class="bulat">
                      @if ($kelas === 'selesai') <i class="fas fa-check"></i>
                      @elseif ($kelas === 'gagal') <i class="fas fa-times"></i>
                      @else {{ $n }} @endif
                    </span>
                    <span class="nama">{{ $nama }}</span>
                  </div>
                @endforeach
              </div>
            </div>
          </div>

          {{-- ============ STATUS SAAT INI ============ --}}
          @if ($kartu)
            <div class="id-kartu {{ $statusKartu !== 'aktif' ? 'tidak-aktif' : '' }}">
              <div class="id-atas">
                <span class="id-logo"><img src="{{ asset('dist/img/logo-pln.png') }}" alt="PLN"></span>
                <span class="id-judul">KARTU AKSES MAGANG</span>
                <span class="id-status">{{ \App\Models\KartuAkses::label($statusKartu) }}</span>
              </div>
              <div class="id-nomor">{{ $kartu->nomor_kartu }}</div>
              <div class="id-info">
                <div><small>Nama</small><b>{{ $user->name }}</b></div>
                <div><small>Berlaku</small><b>{{ $kartu->berlaku_mulai->format('d/m/Y') }} &ndash; {{ $kartu->berlaku_sampai->format('d/m/Y') }}</b></div>
              </div>
            </div>
            <p class="id-catatan">
              @if ($statusKartu === 'aktif')
                <i class="fas fa-info-circle mr-1"></i> Gunakan kartu ini selama magang dan kembalikan ke petugas K3 setelah magang selesai{{ $profil && $profil->tgl_selesai ? ' ('.$profil->tgl_selesai->format('d/m/Y').')' : '' }}.
              @elseif ($statusKartu === 'kedaluwarsa')
                <i class="fas fa-exclamation-triangle mr-1 text-danger"></i> Masa berlaku kartu sudah habis. Segera kembalikan kartu ke petugas K3.
              @else
                <i class="fas fa-info-circle mr-1"></i> Kartu ini sudah tidak aktif.
              @endif
            </p>

          @elseif ($menunggu)
            <div class="card kartu-panel">
              <div class="card-body text-center">
                <span class="panel-ikon tone-warning"><i class="fas fa-hourglass-half"></i></span>
                <h5>Pengajuan sedang diverifikasi</h5>
                <p class="text-muted mb-3">Petugas K3 akan memeriksa pengajuanmu lalu menerbitkan kartu. Status di halaman ini berubah otomatis.</p>
                <div class="data-grid text-left mb-3">
                  <div><small>Diajukan</small><b>{{ $menunggu->created_at->format('d/m/Y H:i') }}</b></div>
                  <div><small>Keperluan</small><b>{{ $menunggu->alasan ?: '-' }}</b></div>
                </div>
                <form method="POST" action="{{ route('magang.kartu-akses.batal', $menunggu->id) }}"
                      onsubmit="return confirm('Batalkan pengajuan kartu akses ini?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-times mr-1"></i> Batalkan Pengajuan</button>
                </form>
              </div>
            </div>

          @elseif ($ditolak)
            <div class="card kartu-panel">
              <div class="card-body text-center">
                <span class="panel-ikon tone-danger"><i class="fas fa-ban"></i></span>
                <h5>Pengajuan ditolak</h5>
                @if ($terakhir->catatan_k3)
                  <div class="alasan-tolak">{{ $terakhir->catatan_k3 }}</div>
                @endif
                <p class="text-muted mb-0">Pengajuan kartu akses hanya bisa dilakukan satu kali. Silakan hubungi petugas K3 langsung untuk tindak lanjutnya.</p>
              </div>
            </div>

          @elseif ($masaBerakhir)
            <div class="card kartu-panel">
              <div class="card-body text-center">
                <span class="panel-ikon tone-secondary"><i class="fas fa-flag-checkered"></i></span>
                <h5>Masa magang sudah berakhir</h5>
                <p class="text-muted mb-0">Masa magang kamu berakhir{{ $profil && $profil->tgl_selesai ? ' pada ' . $profil->tgl_selesai->format('d/m/Y') : '' }}, jadi kartu akses baru tidak dapat diajukan.</p>
              </div>
            </div>

          @else
            <div class="card kartu-panel">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-id-badge mr-1 text-primary"></i> Ajukan Kartu Akses</h3>
              </div>
              <form method="POST" action="{{ route('magang.kartu-akses.ajukan') }}">
                @csrf
                <input type="hidden" name="jenis" value="baru">
                <div class="card-body">
                  @if ($profil && $profil->tgl_mulai && $profil->tgl_selesai)
                    <div class="chip-info mb-3">
                      <i class="fas fa-calendar-check"></i>
                      Kartu berlaku selama masa magangmu: <b>{{ $profil->tgl_mulai->format('d/m/Y') }}</b> s.d. <b>{{ $profil->tgl_selesai->format('d/m/Y') }}</b>
                    </div>
                  @endif
                  @unless ($punyaFoto)
                    <div class="alert alert-warning">
                      <i class="fas fa-exclamation-triangle mr-1"></i> Pas foto belum ditemukan di berkas pendaftaran. Petugas K3 membutuhkannya untuk mencetak kartu.
                    </div>
                  @endunless
                  <div class="form-group mb-0">
                    <label for="alasan-baru">Keperluan / catatan <span class="text-muted font-weight-normal">(opsional)</span></label>
                    <textarea name="alasan" id="alasan-baru" rows="3" maxlength="500"
                              class="form-control @error('alasan') is-invalid @enderror"
                              placeholder="Contoh: akses ke gedung utama dan area kerja bidang Umum">{{ old('alasan') }}</textarea>
                  </div>
                </div>
                <div class="card-footer text-right">
                  <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Kirim Pengajuan</button>
                </div>
              </form>
            </div>
          @endif

          {{-- ============ KARTU HILANG / RUSAK ============ --}}
          @if ($kartu)
            <div class="card info-k3">
              <div class="card-body d-flex align-items-start">
                <span class="panel-ikon tone-primary mr-3"><i class="fas fa-headset"></i></span>
                <div>
                  <b>Kartu hilang, rusak, atau ingin diganti?</b>
                  <p class="mb-0 text-muted">
                    Konfirmasi langsung ke petugas K3 (bawa kartu lama bila masih ada). Penggantian kartu diproses oleh petugas K3,
                    tidak bisa diajukan lewat aplikasi ini.
                  </p>
                </div>
              </div>
            </div>
          @endif

        </div>
      </div>

    </div>
  </section>
</div>
@endsection
