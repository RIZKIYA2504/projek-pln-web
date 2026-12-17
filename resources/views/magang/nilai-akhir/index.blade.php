@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Nilai Akhir</h1>
        <p>Nilai magang kamu yang diberikan oleh mentor pembimbing</p>
      </div>

      @include('layout._flash')

      @if (! $nilai)
        <div class="alert alert-info">
          <i class="fas fa-info-circle mr-1"></i>
          Nilai akhir kamu <b>belum diberikan</b> oleh mentor. Halaman ini akan terisi otomatis setelah mentor selesai menilai.
        </div>
      @else
        @php $warna = \App\Models\NilaiAkhir::warna($nilai->predikat); @endphp
        <div class="row">
          <div class="col-md-4">
            <div class="card text-center">
              <div class="card-body">
                <div class="text-muted">Nilai Akhir</div>
                <div class="angka-besar">
                  {{ \App\Models\NilaiAkhir::format($nilai->nilai_akhir) }}
                </div>
                <span class="badge badge-{{ $warna }} badge-besar mt-2">
                  Predikat {{ $nilai->predikat }} &ndash; {{ \App\Models\NilaiAkhir::labelPredikat($nilai->predikat) }}
                </span>
                <hr>
                <small class="text-muted d-block">
                  Dinilai oleh <b>{{ $nilai->penilai->name ?? 'Mentor' }}</b><br>
                  {{ $nilai->updated_at->format('d/m/Y H:i') }}
                </small>
              </div>
            </div>
          </div>

          <div class="col-md-8">
            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0">Rincian Penilaian</h3></div>
              <div class="card-body">
                @foreach (\App\Models\NilaiAkhir::ASPEK as $kolom => $label)
                  <div class="d-flex justify-content-between">
                    <span>{{ $label }}</span>
                    <b>{{ $nilai->{$kolom} }}</b>
                  </div>
                  <div class="progress progress-sm mb-3">
                    <div class="progress-bar bg-{{ $warna }}" role="progressbar"
                         style="width: {{ $nilai->{$kolom} }}%"
                         aria-valuenow="{{ $nilai->{$kolom} }}" aria-valuemin="0" aria-valuemax="100"></div>
                  </div>
                @endforeach
                <small class="text-muted">Nilai akhir adalah rata-rata dari keenam aspek di atas.</small>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0">Catatan Mentor</h3></div>
              <div class="card-body">
                {!! $nilai->catatan ? nl2br(e($nilai->catatan)) : '<span class="text-muted">Tidak ada catatan.</span>' !!}
              </div>
            </div>
          </div>
        </div>
      @endif

    </div>
  </section>
</div>
@endsection
