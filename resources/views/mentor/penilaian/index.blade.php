@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Penilaian Peserta</h1>
        <p>Beri nilai akhir untuk peserta bimbingan Anda</p>
      </div>

      @include('layout._flash')

      <div class="row">
        <div class="col-md-3 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-user-graduate"></i></span>
            <div class="info-box-content"><span class="info-box-text">Peserta Bimbingan</span><span class="info-box-number">{{ $total }}</span></div>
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
          <h3 class="card-title mb-0">Daftar Peserta <span class="badge badge-primary ml-1">{{ $rows->count() }}</span></h3>
          <form method="GET" action="{{ $aksi }}" class="form-inline mt-2 mt-md-0">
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
            <span class="ml-2">@include('layout._tombol-unduh', ['url' => $aksi])</span>
          </form>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>NIM/NIS · Sekolah/Kampus</th>
                <th>Bidang</th>
                <th>Nilai Akhir</th>
                <th>Dinilai</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                <tr>
                  <td><b>{{ $r->name }}</b><br><small class="text-muted">{{ $r->email }}</small></td>
                  <td>{{ $r->nim ?? '-' }}<br><small class="text-muted">{{ $r->kampus ?? '-' }}</small></td>
                  <td>{{ $r->nama_bidang ?? '-' }}</td>
                  <td>
                    @if ($r->nilai_id)
                      <b>{{ \App\Models\NilaiAkhir::format($r->nilai_akhir) }}</b>
                      <span class="badge badge-{{ \App\Models\NilaiAkhir::warna($r->predikat) }} ml-1">{{ $r->predikat }}</span>
                    @else
                      <span class="badge badge-warning">Belum dinilai</span>
                    @endif
                  </td>
                  <td class="text-nowrap">{{ $r->dinilai_at ? \Carbon\Carbon::parse($r->dinilai_at)->format('d/m/Y H:i') : '-' }}</td>
                  <td class="text-right">
                    @if ($r->sudah_laporan)
                      <a href="{{ route('mentor.penilaian.form', $r->user_id) }}" class="btn btn-sm {{ $r->nilai_id ? 'btn-outline-primary' : 'btn-primary' }}">
                        <i class="fas fa-pen mr-1"></i> {{ $r->nilai_id ? 'Ubah Nilai' : 'Beri Nilai' }}
                      </a>
                    @else
                      <span class="badge badge-secondary" title="Peserta wajib mengunggah laporan akhir dulu">
                        <i class="fas fa-lock mr-1"></i> Menunggu laporan akhir
                      </span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted py-4">
                    @if ($cari !== '' || $status !== '')
                      Tidak ada data yang cocok dengan pencarian atau filter.
                    @else
                      Belum ada peserta bimbingan. Admin memasangkan peserta ke mentor lewat menu Penempatan &amp; Mentor.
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
