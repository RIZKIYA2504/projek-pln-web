@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Rekap Penilaian</h1>
        <p>Nilai akhir seluruh peserta magang yang sudah diterima</p>
      </div>

      @include('layout._flash')

      <div class="row">
        <div class="col-md-3 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-user-graduate"></i></span>
            <div class="info-box-content"><span class="info-box-text">Total Peserta</span><span class="info-box-number">{{ $total }}</span></div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
            <div class="info-box-content"><span class="info-box-text">Sudah Dinilai</span><span class="info-box-number">{{ $sudah }}</span></div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-hourglass-half"></i></span>
            <div class="info-box-content"><span class="info-box-text">Belum Dinilai</span><span class="info-box-number">{{ $belum }}</span></div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-star"></i></span>
            <div class="info-box-content"><span class="info-box-text">Rata-rata Nilai</span><span class="info-box-number">{{ \App\Models\NilaiAkhir::format($rata) }}</span></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
          <h3 class="card-title mb-0">Daftar Nilai <span class="badge badge-primary ml-1">{{ $rows->count() }}</span></h3>
          <div class="d-flex align-items-center flex-wrap mt-2 mt-md-0">
            <form method="GET" action="{{ $aksi }}" class="form-inline">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
              <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="" @selected($status === '')>Semua status</option>
                <option value="sudah" @selected($status === 'sudah')>Sudah dinilai</option>
                <option value="belum" @selected($status === 'belum')>Belum dinilai</option>
              </select>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '' || $status !== '')
                <a href="{{ $aksi }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
            </form>
            <span class="ml-2">@include('layout._tombol-unduh', ['url' => route('admin.rekap-penilaian.csv')])</span>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover table-sm mb-0 tabel-pas">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>Bidang / Mentor</th>
                <th class="text-center" title="Kedisiplinan">Disiplin</th>
                <th class="text-center" title="Kualitas Pekerjaan">Kualitas</th>
                <th class="text-center" title="Inisiatif & Kreativitas">Inisiatif</th>
                <th class="text-center" title="Kerja Sama">Kerja Sama</th>
                <th class="text-center" title="Komunikasi">Komunikasi</th>
                <th class="text-center" title="Tanggung Jawab">T. Jawab</th>
                <th class="text-center">Nilai Akhir</th>
                <th class="text-center">Predikat</th>
                <th>Dinilai Oleh</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                <tr>
                  <td><b>{{ $r->name }}</b><br><small class="text-muted">{{ $r->nim ?? '-' }} &middot; {{ $r->kampus ?? '-' }}</small></td>
                  <td>{{ $r->nama_bidang ?? '-' }}<br><small class="text-muted">{{ $r->nama_mentor ?? 'Belum dipasang' }}</small></td>
                  @if ($r->nilai_id)
                    @foreach (array_keys(\App\Models\NilaiAkhir::ASPEK) as $kolom)
                      <td class="text-center">{{ $r->{$kolom} }}</td>
                    @endforeach
                    <td class="text-center"><b>{{ \App\Models\NilaiAkhir::format($r->nilai_akhir) }}</b></td>
                    <td class="text-center">
                      <span class="badge badge-{{ \App\Models\NilaiAkhir::warna($r->predikat) }}">{{ $r->predikat }}</span>
                    </td>
                    <td>
                      {{ $r->nama_penilai ?? '-' }}<br>
                      <small class="text-muted">{{ $r->dinilai_at ? \Carbon\Carbon::parse($r->dinilai_at)->format('d/m/Y H:i') : '' }}</small>
                    </td>
                  @else
                    <td colspan="8" class="text-center"><span class="badge badge-warning">Belum dinilai</span></td>
                  @endif
                </tr>
              @empty
                <tr>
                  <td colspan="11" class="text-center text-muted py-4">
                    @if ($cari !== '' || $status !== '')
                      Tidak ada data yang cocok dengan pencarian atau filter.
                    @else
                      Belum ada peserta magang yang diterima.
                    @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
