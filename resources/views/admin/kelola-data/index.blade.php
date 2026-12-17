@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Kelola Data</h1>
        <p>Ubah atau hapus data langsung dari aplikasi, tanpa membuka database</p>
      </div>

      @include('layout._flash')

      <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        Perubahan di sini <b>langsung mengubah database</b> dan melewati alur biasa (misalnya status pendaftaran atau kuota
        tidak dicek ulang). Semua perubahan dan penghapusan dicatat di <a href="{{ route('admin.log') }}" class="alert-link">Log Aktivitas</a>.
        Buat <a href="{{ route('admin.backup') }}" class="alert-link">backup</a> dulu sebelum mengubah banyak data.
      </div>

      <div class="row">
        @foreach ($kartu as $k)
          <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.data.tabel', $k['slug']) }}" class="text-dark">
              <div class="card card-outline card-primary">
                <div class="card-body d-flex align-items-center">
                  <i class="fas {{ $k['ikon'] }} fa-2x text-primary mr-3" style="width:36px;text-align:center"></i>
                  <div class="flex-grow-1">
                    <b>{{ $k['label'] }}</b><br>
                    <small class="text-muted">{{ $k['jumlah'] === null ? 'tabel belum ada' : number_format($k['jumlah']).' data' }}</small>
                  </div>
                  <i class="fas fa-chevron-right text-muted"></i>
                </div>
              </div>
            </a>
          </div>
        @endforeach

      </div>

    </div>
  </section>
</div>
@endsection
