@php
  $isAdmin = $mode === 'admin';
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Laporan Akhir</h1>
        <p>
          @if ($isAdmin)
            Laporan akhir seluruh peserta magang yang sudah diterima
          @else
            Laporan akhir peserta bimbingan Anda
          @endif
        </p>
      </div>

      @include('layout._flash')

      <div class="row">
        <div class="col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-user-graduate"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total Peserta</span>
              <span class="info-box-number">{{ $total }}</span>
            </div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Sudah Mengunggah</span>
              <span class="info-box-number">{{ $sudah }}</span>
            </div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-hourglass-half"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Belum Mengunggah</span>
              <span class="info-box-number">{{ $belum }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
          <h3 class="card-title mb-0">
            Daftar Laporan <span class="badge badge-primary ml-1">{{ $rows->count() }}</span>
          </h3>
          <form method="GET" action="{{ $aksi }}" class="form-inline mt-2 mt-md-0">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
            <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
              <option value="" @selected($status === '')>Semua status</option>
              <option value="sudah" @selected($status === 'sudah')>Sudah mengunggah</option>
              <option value="belum" @selected($status === 'belum')>Belum mengunggah</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
            @if ($cari !== '' || $status !== '')
              <a href="{{ $aksi }}" class="btn btn-default btn-sm ml-2">Reset</a>
            @endif
            <span class="ml-2">@include('layout._tombol-unduh', ['url' => $aksi])</span>
          </form>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0 tabel-pas">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>NIM/NIS</th>
                <th>Jenjang</th>
                <th>Sekolah/Kampus</th>
                <th>Bidang{{ $isAdmin ? ' / Mentor' : '' }}</th>
                <th>Laporan Akhir</th>
                <th>Diunggah</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                <tr>
                  <td><b>{{ $r->name }}</b><br><small class="text-muted">{{ $r->email }}</small></td>
                  <td>{{ $r->nim ?? '-' }}</td>
                  <td><span class="badge badge-{{ \App\Models\Pendaftaran::jenjangWarna($r->jenjang ?? null) }}">{{ \App\Models\Pendaftaran::jenjangPendek($r->jenjang ?? null) }}</span></td>
                  <td>{{ $r->kampus ?? '-' }}</td>
                  <td>
                    {{ $r->nama_bidang ?? '-' }}
                    @if ($isAdmin)
                      <br><small class="text-muted">{{ $r->nama_mentor ?? 'Belum dipasang' }}</small>
                    @endif
                  </td>
                  <td>
                    @if ($r->laporan_id)
                      <b>{{ $r->judul }}</b><br>
                      <small class="text-muted">
                        {{ $r->nama_asli }} ({{ \App\Models\LaporanAkhir::formatUkuran($r->ukuran) }})
                      </small>
                    @else
                      <span class="text-muted">-</span>
                    @endif
                  </td>
                  <td>
                    {{ $r->diunggah_at ? \Carbon\Carbon::parse($r->diunggah_at)->format('d/m/Y H:i') : '-' }}
                  </td>
                  <td>
                    @if ($r->laporan_id)
                      <span class="badge badge-success">Sudah mengunggah</span>
                    @else
                      <span class="badge badge-warning">Belum mengunggah</span>
                    @endif
                  </td>
                  <td class="text-right aksi">
                    @if ($r->laporan_id)
                      <a href="{{ route('laporan-akhir.unduh', $r->laporan_id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-eye mr-1"></i> Lihat
                      </a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="text-center text-muted py-4">
                    @if ($cari !== '' || $status !== '')
                      Tidak ada data yang cocok dengan pencarian atau filter.
                    @elseif ($isAdmin)
                      Belum ada peserta magang yang diterima.
                    @else
                      Belum ada peserta bimbingan.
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
