@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Tambah Logbook</h1>
        <p>Catat kegiatan magang Anda hari ini</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <form method="POST" action="{{ route('magang.logbook.store') }}" enctype="multipart/form-data">
          @csrf
          <div class="card-body">

            @php $hariIni = now('Asia/Jakarta')->toDateString(); @endphp
            <div class="form-group">
              <label for="tanggal">Tanggal kegiatan</label>
              <input type="date" name="tanggal" id="tanggal" value="{{ $hariIni }}" min="{{ $hariIni }}" max="{{ $hariIni }}"
                     readonly style="background:#f4f6f9; cursor:not-allowed;"
                     class="form-control @error('tanggal') is-invalid @enderror" required>
              <small class="text-muted"><i class="fas fa-lock mr-1"></i> Tanggal dikunci hari ini. Logbook tidak bisa diisi untuk tanggal sebelumnya.</small>
              @error('tanggal') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="jam_mulai">Jam mulai</label>
                  <input type="time" name="jam_mulai" id="jam_mulai" value="{{ old('jam_mulai') }}"
                         class="form-control @error('jam_mulai') is-invalid @enderror" required>
                  @error('jam_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label for="jam_selesai">Jam selesai</label>
                  <input type="time" name="jam_selesai" id="jam_selesai" value="{{ old('jam_selesai') }}"
                         class="form-control @error('jam_selesai') is-invalid @enderror" required>
                  @error('jam_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="nama_aktivitas">Nama aktivitas</label>
              <textarea name="nama_aktivitas" id="nama_aktivitas" rows="4" maxlength="5000"
                        class="form-control @error('nama_aktivitas') is-invalid @enderror"
                        placeholder="Jelaskan kegiatan yang dilakukan (minimal 5 karakter)" required>{{ old('nama_aktivitas') }}</textarea>
              @error('nama_aktivitas') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
              <label for="nama_pic">Nama PIC</label>
              <input type="text" name="nama_pic" id="nama_pic" value="{{ old('nama_pic') }}" maxlength="100"
                     class="form-control @error('nama_pic') is-invalid @enderror"
                     placeholder="Nama penanggung jawab / pembimbing kegiatan" required>
              @error('nama_pic') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
              <label for="foto">Foto kegiatan <span class="text-danger">*</span> <small class="text-muted">(wajib)</small></label>
              <input type="file" name="foto" id="foto" data-maks-mb="10" accept=".jpg,.jpeg,.png,.webp"
                     class="form-control-file @error('foto') is-invalid @enderror" required>
              <small class="text-muted">JPG, PNG, atau WEBP. Maksimal 10 MB.</small>
              @error('foto') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

          </div>
          <div class="card-footer d-flex justify-content-end">
            <a href="{{ route('magang.logbook') }}" class="btn btn-default mr-2">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Logbook</button>
          </div>
        </form>
      </div>

    </div>
  </section>
</div>
@endsection
