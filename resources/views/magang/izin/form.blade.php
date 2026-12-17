@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Ajukan Izin / Sakit</h1>
        <p>Lengkapi data dan unggah bukti pendukung</p>
      </div>

      @include('layout._flash')

      <div class="alert alert-info">
        <i class="fas fa-info-circle mr-1"></i>
        Setelah mengirim pengajuan, <b>kamu wajib melapor langsung ke mentor</b> supaya pengajuan ini bisa disetujui.
      </div>

      <div class="card">
        <form method="POST" action="{{ route('magang.izin.store') }}" enctype="multipart/form-data">
          @csrf
          <div class="card-body">

            <div class="form-group">
              <label for="jenis">Jenis pengajuan</label>
              <select name="jenis" id="jenis" class="form-control @error('jenis') is-invalid @enderror" required>
                <option value="">-- Pilih jenis --</option>
                <option value="izin" @selected(old('jenis') === 'izin')>Izin</option>
                <option value="sakit" @selected(old('jenis') === 'sakit')>Sakit</option>
              </select>
              @error('jenis') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label for="tanggal_mulai" id="labelMulai">Tanggal mulai</label>
                  <input type="date" name="tanggal_mulai" id="tanggal_mulai"
                         value="{{ old('tanggal_mulai', now()->toDateString()) }}"
                         class="form-control @error('tanggal_mulai') is-invalid @enderror" required>
                  @error('tanggal_mulai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>
              <div class="col-md-6" id="kolSelesai">
                <div class="form-group">
                  <label for="tanggal_selesai">Tanggal selesai</label>
                  <input type="date" name="tanggal_selesai" id="tanggal_selesai"
                         value="{{ old('tanggal_selesai', now()->toDateString()) }}"
                         class="form-control @error('tanggal_selesai') is-invalid @enderror" required>
                  @error('tanggal_selesai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="keterangan">Keterangan</label>
              <textarea name="keterangan" id="keterangan" rows="4" maxlength="1000"
                        class="form-control @error('keterangan') is-invalid @enderror"
                        placeholder="Jelaskan alasan izin atau sakit" required>{{ old('keterangan') }}</textarea>
              @error('keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
              <label for="bukti">Bukti pendukung</label>
              <input type="file" name="bukti" id="bukti" data-maks-mb="10" accept=".jpg,.jpeg,.png,.pdf"
                     class="form-control-file @error('bukti') is-invalid @enderror" required>
              <small class="text-muted">Format JPG, PNG, atau PDF. Maksimal 10 MB.</small>
              @error('bukti') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

          </div>
          <div class="card-footer">
            <small class="text-muted d-block mb-2">
              Pengajuan baru disetujui setelah kamu melapor ke mentor dan mentor memprosesnya.
            </small>
            <div class="d-flex justify-content-end">
              <a href="{{ route('magang.izin') }}" class="btn btn-default mr-2">Batal</a>
              <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Kirim Pengajuan</button>
            </div>
          </div>
        </form>
      </div>

    </div>
  </section>
</div>
@endsection

@section('js')
<script>
  (function () {
    var jenis = document.getElementById('jenis');
    var mulai = document.getElementById('tanggal_mulai');
    var selesai = document.getElementById('tanggal_selesai');
    var kolSelesai = document.getElementById('kolSelesai');
    var labelMulai = document.getElementById('labelMulai');

    // Izin hanya satu hari: kolom tanggal selesai hilang. Sakit boleh lebih dari satu hari.
    function atur() {
      var izin = jenis.value === 'izin';
      kolSelesai.style.display = izin ? 'none' : '';
      selesai.disabled = izin;
      selesai.required = !izin;
      labelMulai.textContent = izin ? 'Tanggal izin' : 'Tanggal mulai';
      selesai.min = mulai.value;
      if (!izin && selesai.value < mulai.value) selesai.value = mulai.value;
    }

    jenis.addEventListener('change', atur);
    mulai.addEventListener('change', atur);
    atur();
  })();
</script>
@endsection
