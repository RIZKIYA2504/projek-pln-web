@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>{{ $nilai ? 'Ubah Nilai' : 'Beri Nilai' }}</h1>
        <p>{{ $peserta->name }}@if ($profil && $profil->nim) &middot; {{ $profil->nim }}@endif @if ($profil && $profil->kampus) &middot; {{ $profil->kampus }}@endif</p>
      </div>

      @include('layout._flash')

      @if (! empty($laporan))
        <div class="alert alert-success">
          <i class="fas fa-file-alt mr-1"></i> Laporan akhir sudah diunggah:
          <a href="{{ route('laporan-akhir.unduh', $laporan->id) }}" target="_blank" rel="noopener"><b>{{ $laporan->judul }}</b></a>
        </div>
      @endif

      <div class="alert alert-info">
        <i class="fas fa-info-circle mr-1"></i>
        Isi tiap aspek dengan nilai <b>0&ndash;100</b>. Nilai akhir dihitung otomatis dari rata-rata keenam aspek
        (A &ge; 85, B &ge; 70, C &ge; 55, selain itu D). Peserta dapat melihat nilai ini setelah disimpan.
      </div>

      <form method="POST" action="{{ route('mentor.penilaian.simpan', $peserta->id) }}">
        @csrf
        <div class="row">
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0">Aspek Penilaian</h3></div>
              <div class="card-body">
                <div class="row">
                  @foreach (\App\Models\NilaiAkhir::ASPEK as $kolom => $label)
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="{{ $kolom }}">{{ $label }}</label>
                        <input type="number" name="{{ $kolom }}" id="{{ $kolom }}" min="0" max="100" step="1"
                               value="{{ old($kolom, $nilai->{$kolom} ?? '') }}"
                               class="form-control input-aspek @error($kolom) is-invalid @enderror" required>
                        @error($kolom) <div class="invalid-feedback">{{ $message }}</div> @enderror
                      </div>
                    </div>
                  @endforeach
                </div>

                <div class="form-group mb-0">
                  <label for="catatan">Catatan untuk peserta <span class="text-muted">(opsional)</span></label>
                  <textarea name="catatan" id="catatan" rows="4" maxlength="1000"
                            class="form-control @error('catatan') is-invalid @enderror"
                            placeholder="Kelebihan, hal yang perlu ditingkatkan, atau pesan penutup">{{ old('catatan', $nilai->catatan ?? '') }}</textarea>
                  @error('catatan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>
              <div class="card-footer d-flex justify-content-end">
                <a href="{{ route('mentor.penilaian') }}" class="btn btn-default mr-2">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Nilai</button>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card text-center">
              <div class="card-body">
                <div class="text-muted">Pratinjau Nilai Akhir</div>
                <div id="pratinjau-nilai" class="angka-hero">-</div>
                <div class="mt-1">Predikat <b id="pratinjau-predikat">-</b></div>
              </div>
            </div>
          </div>
        </div>

      </form>

    </div>
  </section>
</div>
@endsection

@section('js')
<script>
  (function () {
    var inputs = document.querySelectorAll('.input-aspek');
    var elNilai = document.getElementById('pratinjau-nilai');
    var elPredikat = document.getElementById('pratinjau-predikat');

    function hitung() {
      var total = 0, terisi = 0;
      inputs.forEach(function (el) {
        var v = parseInt(el.value, 10);
        if (!isNaN(v)) { total += Math.min(100, Math.max(0, v)); terisi++; }
      });
      if (terisi < inputs.length) { elNilai.textContent = '-'; elPredikat.textContent = '-'; return; }
      var rata = total / inputs.length;
      elNilai.textContent = rata.toFixed(2).replace('.', ',');
      elPredikat.textContent = rata >= 85 ? 'A' : (rata >= 70 ? 'B' : (rata >= 55 ? 'C' : 'D'));
    }

    inputs.forEach(function (el) { el.addEventListener('input', hitung); });
    hitung();
  })();
</script>
@endsection
