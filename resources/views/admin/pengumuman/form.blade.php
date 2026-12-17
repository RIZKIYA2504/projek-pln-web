@extends('layout.master')

@section('content')
@php $edit = $pengumuman->exists; @endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>{{ $edit ? 'Ubah Pengumuman' : 'Tambah Pengumuman' }}</h1>
        <p>Pilih siapa yang akan melihat pengumuman ini. Pengumuman aktif tampil sebagai pop-up di layar mereka.</p>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
      @endif

      <div class="card">
        <form action="{{ $edit ? route('admin.pengumuman.update', $pengumuman) : route('admin.pengumuman.store') }}" method="post">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="card-body">
            <div class="row">
              <div class="col-12 form-group">
                <label>Ditujukan untuk</label>
                <div class="d-flex flex-wrap" style="gap:12px">
                  @foreach (\App\Models\Pengumuman::UNTUK as $k => $label)
                    <label class="border rounded px-3 py-2 mb-0" style="cursor:pointer;min-width:230px">
                      <input type="radio" name="untuk" value="{{ $k }}" class="mr-2 js-untuk"
                             {{ old('untuk', $pengumuman->untuk) === $k ? 'checked' : '' }}>
                      <i class="fas {{ $k === 'pendaftar' ? 'fa-user-plus' : 'fa-user-graduate' }} mr-1 text-primary"></i>
                      <b>{{ $label }}</b>
                      <div class="small text-muted ml-4">
                        {{ $k === 'pendaftar' ? 'Tampil di halaman pendaftaran' : 'Tampil di dashboard peserta yang sudah diterima' }}
                      </div>
                    </label>
                  @endforeach
                </div>
              </div>
              <div class="col-md-8 form-group">
                <label>Judul</label>
                <input type="text" name="judul" class="form-control" maxlength="150"
                       placeholder="Contoh: Kuota periode Januari sudah penuh" value="{{ old('judul', $pengumuman->judul) }}">
              </div>
              <div class="col-md-4 form-group">
                <label>Jenis</label>
                <select name="jenis" id="jenis" class="form-control">
                  @foreach (\App\Models\Pengumuman::JENIS as $k => $label)
                    <option value="{{ $k }}" {{ old('jenis', $pengumuman->jenis) === $k ? 'selected' : '' }}>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 form-group">
                <label>Isi pengumuman</label>
                <textarea name="isi" rows="5" class="form-control" maxlength="2000"
                          placeholder="Contoh: Pendaftaran periode berikutnya dibuka 1 Februari 2027 dengan kuota 40 peserta.">{{ old('isi', $pengumuman->isi) }}</textarea>
              </div>
              <div class="col-12">
                <input type="hidden" name="tampil" value="0">
                <div class="custom-control custom-switch">
                  <input type="checkbox" class="custom-control-input" id="tampil" name="tampil" value="1"
                         {{ old('tampil', $pengumuman->tampil) ? 'checked' : '' }}>
                  <label class="custom-control-label" for="tampil">Tampilkan (aktif) di layar penerima</label>
                </div>
              </div>
            </div>
          </div>

          <div class="card-footer d-flex justify-content-end">
            <a href="{{ route('admin.pengumuman.index') }}" class="btn btn-light mr-2">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="far fa-save mr-1"></i> Simpan</button>
          </div>
        </form>
      </div>

    </div>
  </section>
</div>
@endsection

@section('js')
<script>
  // Pengumuman untuk anak magang selalu berjenis "Informasi Umum"
  (function () {
    var jenis = document.getElementById('jenis');
    var radios = document.querySelectorAll('.js-untuk');
    function atur() {
      var magang = document.querySelector('.js-untuk:checked') && document.querySelector('.js-untuk:checked').value === 'magang';
      Array.prototype.forEach.call(jenis.options, function (o) { o.hidden = magang && o.value !== 'info'; });
      if (magang) jenis.value = 'info';
      jenis.disabled = false;
    }
    Array.prototype.forEach.call(radios, function (r) { r.addEventListener('change', atur); });
    atur();
  })();
</script>
@endsection
