@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Riwayat Anak Magang</h1>
        <p>Peserta yang akunnya sudah nonaktif (magang selesai lebih dari {{ \App\Console\Commands\NonaktifkanAkunSelesai::HARI }} hari). Seluruh datanya tetap tersimpan.</p>
      </div>

      @include('layout._flash')

      <div class="row">
        <div class="col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-secondary"><i class="fas fa-archive"></i></span>
            <div class="info-box-content"><span class="info-box-text">Total Riwayat</span><span class="info-box-number">{{ $ringkasan['total'] }}</span></div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-school"></i></span>
            <div class="info-box-content"><span class="info-box-text">SMK / SMA</span><span class="info-box-number">{{ $ringkasan['smk'] }}</span></div>
          </div>
        </div>
        <div class="col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-user-graduate"></i></span>
            <div class="info-box-content"><span class="info-box-text">Mahasiswa</span><span class="info-box-number">{{ $ringkasan['kuliah'] }}</span></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title mb-0">Daftar Riwayat <span class="badge badge-primary ml-1">{{ $rows->total() }}</span></h3>
            <form method="GET" action="{{ route('admin.riwayat-magang') }}" class="form-inline mt-2 mt-md-0">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
              <select name="jenjang" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="">Semua jenjang</option>
                <option value="smk" @selected($jenjang === 'smk')>SMK / SMA</option>
                <option value="kuliah" @selected($jenjang === 'kuliah')>Mahasiswa</option>
              </select>
              <select name="bidang" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="">Semua bidang</option>
                @foreach ($bidangList as $b)
                  <option value="{{ $b->id }}" @selected($bidangId === $b->id)>{{ $b->nama_bidang }}</option>
                @endforeach
              </select>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '' || $jenjang !== '' || $bidangId)
                <a href="{{ route('admin.riwayat-magang') }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
              <span class="ml-2">@include('layout._tombol-unduh', ['url' => route('admin.riwayat-magang.csv')])</span>
            </form>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>NIM/NIS</th>
                <th>Jenjang</th>
                <th>Sekolah/Kampus</th>
                <th>Bidang / Mentor</th>
                <th>Masa Magang</th>
                <th class="text-center">Nilai</th>
                <th class="text-center">Laporan</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                @php $masa = \App\Models\ProfilMagang::statusMasa($r->tgl_mulai, $r->tgl_selesai, now()->toDateString()); @endphp
                <tr>
                  <td><b>{{ $r->name }}</b><br><small class="text-muted">{{ $r->email }}</small></td>
                  <td>{{ $r->nim ?? '-' }}</td>
                  <td><span class="badge badge-{{ \App\Models\Pendaftaran::jenjangWarna($r->jenjang) }}">{{ \App\Models\Pendaftaran::jenjangPendek($r->jenjang) }}</span></td>
                  <td>{{ $r->kampus ?? '-' }}<br><small class="text-muted">{{ $r->jurusan ?? '-' }}</small></td>
                  <td>{{ $r->nama_bidang ?? '-' }}<br><small class="text-muted">{{ $r->nama_mentor ?? 'Belum dipasang' }}</small></td>
                  <td class="text-nowrap">
                    @if ($r->tgl_mulai && $r->tgl_selesai)
                      {{ \Carbon\Carbon::parse($r->tgl_mulai)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($r->tgl_selesai)->format('d/m/Y') }}<br>
                    @endif
                    <span class="badge badge-{{ $masa['warna'] }}">{{ $masa['label'] }}</span>
                  </td>
                  <td class="text-center">
                    @if ($r->nilai_akhir !== null)
                      <b>{{ \App\Models\NilaiAkhir::format($r->nilai_akhir) }}</b>
                      <span class="badge badge-{{ \App\Models\NilaiAkhir::warna($r->predikat) }}">{{ $r->predikat }}</span>
                    @else
                      <span class="text-muted">-</span>
                    @endif
                  </td>
                  <td class="text-center">
                    @if ($r->laporan_id)
                      <i class="fas fa-check-circle text-success" title="Sudah mengunggah"></i>
                    @else
                      <i class="fas fa-minus-circle text-muted" title="Belum mengunggah"></i>
                    @endif
                  </td>
                  <td class="text-right">
                    <a href="{{ route('admin.riwayat-magang.show', $r->user_id) }}" class="btn btn-sm btn-outline-primary">
                      <i class="fas fa-eye mr-1"></i> Detail
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="text-center text-muted py-4">
                    @if ($cari !== '' || $jenjang !== '' || $bidangId)
                      Tidak ada riwayat yang cocok dengan pencarian atau filter.
                    @else
                      Belum ada riwayat anak magang. Peserta masuk ke sini otomatis saat akunnya menjadi nonaktif.
                    @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($rows->hasPages())
          <div class="card-footer">{{ $rows->links() }}</div>
        @endif
      </div>

    </div>
  </section>
</div>
@endsection
