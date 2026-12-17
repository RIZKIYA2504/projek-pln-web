@extends('layout.master')

@section('content')
@php $edit = $periode->exists; @endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>{{ $edit ? 'Ubah Periode' : 'Tambah Periode' }}</h1>
        <p>Tentukan nama periode, kuota, dan tanggal pendaftaran dibuka sampai ditutup</p>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
      @endif

      <div class="card">
        <form action="{{ $edit ? route('admin.periode.update', $periode) : route('admin.periode.store') }}" method="post">
          @csrf
          @if ($edit) @method('PUT') @endif

          <div class="card-body">
            <div class="row">
              <div class="col-md-8 form-group">
                <label>Nama Periode</label>
                <input type="text" name="nama" class="form-control" maxlength="100"
                       placeholder="Contoh: Periode Januari – Maret 2027" value="{{ old('nama', $periode->nama) }}">
              </div>
              <div class="col-md-4 form-group">
                <label>Kuota (jumlah peserta diterima)</label>
                <input type="number" name="kuota" class="form-control" min="1" max="1000"
                       value="{{ old('kuota', $periode->kuota) }}">
                @if ($edit)
                  <small class="text-muted">Sudah diterima: {{ $periode->jumlahDiterima() }}</small>
                @endif
              </div>
              <div class="col-md-6 form-group">
                <label>Pendaftaran dibuka</label>
                <input type="date" name="tanggal_buka" class="form-control"
                       value="{{ old('tanggal_buka', $periode->tanggal_buka?->format('Y-m-d')) }}">
              </div>
              <div class="col-md-6 form-group">
                <label>Pendaftaran ditutup (hari terakhir)</label>
                <input type="date" name="tanggal_tutup" class="form-control"
                       value="{{ old('tanggal_tutup', $periode->tanggal_tutup?->format('Y-m-d')) }}">
              </div>
              <div class="col-12 form-group">
                <label>Catatan untuk peserta</label>
                <textarea name="catatan" rows="3" class="form-control" maxlength="500"
                          placeholder="Contoh: Berkas wajib dilengkapi sebelum tanggal penutupan.">{{ old('catatan', $periode->catatan) }}</textarea>
                <small class="text-muted">Tampil di banner status pendaftaran peserta.</small>
              </div>
              <div class="col-12">
                <input type="hidden" name="aktif" value="0">
                <div class="custom-control custom-switch">
                  <input type="checkbox" class="custom-control-input" id="aktif" name="aktif" value="1"
                         {{ old('aktif', $periode->aktif) ? 'checked' : '' }}>
                  <label class="custom-control-label" for="aktif">Aktif (periode dipakai untuk pendaftaran)</label>
                </div>
              </div>
            </div>
          </div>

          <div class="card-footer d-flex justify-content-end">
            <a href="{{ route('admin.periode.index') }}" class="btn btn-light mr-2">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="far fa-save mr-1"></i> Simpan</button>
          </div>
        </form>
      </div>

    </div>
  </section>
</div>
@endsection
