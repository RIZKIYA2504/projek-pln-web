@extends('layout.master')

@section('content')
@php
  $lengkap    = $syarat['lengkap'];
  $persen     = (int) round(($syarat['terpenuhi'] / max(1, $syarat['total'])) * 100);
  $profil     = $syarat['profil'];
  $desainSiap = $syarat['desain_siap'];
  $periode    = $profil && $profil->tgl_mulai && $profil->tgl_selesai
      ? $profil->tgl_mulai->format('d/m/Y') . ' – ' . $profil->tgl_selesai->format('d/m/Y')
      : '-';
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Sertifikat</h1>
        <p>Sertifikat magang atas nama {{ $namaResmi }}</p>
      </div>

      @include('layout._flash')

      @if ($sertifikat)
        {{-- ============ SERTIFIKAT SUDAH TERBIT ============ --}}
        <div class="row">
          <div class="col-lg-4">
            <div class="card">
              <div class="sertif-hero">
                <span class="panel-ikon tone-success"><i class="fas fa-certificate"></i></span>
                <div class="text-muted small mt-2">Nomor sertifikat</div>
                <div class="sertif-nomor">{{ $sertifikat->nomor }}</div>
                <span class="badge badge-success mt-1"><i class="fas fa-check mr-1"></i> Sudah terbit</span>
              </div>
              <div class="card-body">
                <div class="data-grid satu-kolom mb-3">
                  <div><small>Nama</small><b>{{ $sertifikat->nama }}</b></div>
                  <div><small>Bidang</small><b>{{ $sertifikat->bidang }}</b></div>
                  <div><small>Periode magang</small><b>{{ $periode }}</b></div>
                  <div><small>Diterbitkan</small><b>{{ $sertifikat->diterbitkan_at ? $sertifikat->diterbitkan_at->format('d/m/Y H:i') : '-' }}</b></div>
                </div>

                @if ($desainSiap)
                  <a href="{{ route('magang.sertifikat.pdf', ['unduh' => 1]) }}" class="btn btn-success btn-block"><i class="fas fa-download mr-1"></i> Unduh PDF</a>
                  <a href="{{ route('magang.sertifikat.pdf') }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-block"><i class="fas fa-external-link-alt mr-1"></i> Buka di tab baru</a>
                @else
                  <div class="alert alert-warning mb-0">Sertifikat sudah terbit, tetapi file PDF-nya belum bisa dibuat karena desain sertifikat belum tersedia. Silakan hubungi admin.</div>
                @endif
              </div>
            </div>
          </div>

          <div class="col-lg-8">
            @if ($desainSiap)
              <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-eye mr-1 text-primary"></i> Pratinjau</h3></div>
                <div class="card-body p-0">
                  <iframe src="{{ route('magang.sertifikat.pdf') }}" title="Pratinjau sertifikat" class="sertif-pratinjau"></iframe>
                </div>
                <div class="card-footer small text-muted">Bila pratinjau tidak tampil di perangkatmu, gunakan tombol Unduh PDF.</div>
              </div>
            @endif
          </div>
        </div>

      @elseif ($lengkap)
        {{-- ============ SIAP DITERBITKAN (syarat sudah terpenuhi, kartu syarat disembunyikan) ============ --}}
        <div class="row justify-content-center">
          <div class="col-xl-6 col-lg-8">
            <div class="card">
              <div class="sertif-hero">
                <span class="panel-ikon tone-primary"><i class="fas fa-award"></i></span>
                <h4 class="mt-2 mb-1">Sertifikat siap diterbitkan</h4>
                <p class="text-muted mb-0">Selamat, semua syarat sudah terpenuhi.</p>
              </div>
              <div class="card-body">
                <div class="data-grid mb-3">
                  <div><small>Nama</small><b>{{ $namaResmi }}</b></div>
                  <div><small>Bidang</small><b>{{ $profil->bidang->nama_bidang ?? '-' }}</b></div>
                  <div class="penuh"><small>Periode magang</small><b>{{ $periode }}</b></div>
                </div>
                <div class="chip-info mb-3">
                  <i class="fas fa-info-circle"></i>
                  Nomor sertifikat dibuat saat diterbitkan dan nama di sertifikat dikunci pada saat itu. Pastikan datanya sudah benar.
                </div>
                <form method="POST" action="{{ route('magang.sertifikat.terbitkan') }}">
                  @csrf
                  <button type="submit" class="btn btn-primary btn-lg btn-block"><i class="fas fa-certificate mr-1"></i> Terbitkan Sertifikat</button>
                </form>
              </div>
            </div>
          </div>
        </div>

      @else
        {{-- ============ SYARAT BELUM TERPENUHI ============ --}}
        <div class="row justify-content-center">
          <div class="col-xl-6 col-lg-8">
            <div class="card">
              <div class="sertif-hero">
                <span class="panel-ikon tone-secondary"><i class="fas fa-lock"></i></span>
                <h4 class="mt-2 mb-1">Sertifikat belum dapat diterbitkan</h4>
                <p class="text-muted mb-0">Penuhi syarat di bawah ini terlebih dahulu.</p>
              </div>
              <div class="card-body">
                <div class="d-flex justify-content-between small mb-1">
                  <b>Kelengkapan syarat</b><span class="text-muted">{{ $syarat['terpenuhi'] }} dari {{ $syarat['total'] }}</span>
                </div>
                <div class="progress progress-sm mb-3">
                  <div class="progress-bar bg-warning" style="width: {{ $persen }}%"></div>
                </div>

                @foreach ($syarat['daftar'] as $s)
                  <div class="syarat-item {{ $s['ok'] ? 'ok' : '' }}">
                    <span class="panel-ikon kecil {{ $s['ok'] ? 'tone-success' : 'tone-danger' }}">
                      <i class="fas {{ $s['ok'] ? 'fa-check' : 'fa-times' }}"></i>
                    </span>
                    <div>
                      <b>{{ $s['label'] }}</b>
                      @unless ($s['ok'])
                        <div class="text-muted small">{{ $s['info'] }}</div>
                      @endunless
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          </div>
        </div>
      @endif

    </div>
  </section>
</div>
@endsection
