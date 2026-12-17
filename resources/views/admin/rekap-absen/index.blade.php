@extends('layout.master')

@section('content')
<style>
  .rekap-filter label { font-size: 12px; font-weight: 600; color: #6b7a90; margin-bottom: 3px; }
  .rekap-filter .form-group { margin-bottom: 12px; }
  .rekap-filter-bawah { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px 16px; padding-top: 10px; border-top: 1px solid #eef1f6; }
  .rekap-cepat { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; }
  .rekap-aksi { display: flex; flex-wrap: nowrap; gap: 8px; margin-left: auto; }
  .rekap-aksi .btn { white-space: nowrap; }
  @media (max-width: 575.98px) { .rekap-aksi { width: 100%; } .rekap-aksi .btn { flex: 1; } }
</style>
@php
  // Warna persentase kehadiran: >= 90 hijau, >= 75 kuning, di bawahnya merah
  $warnaPersen = fn ($p) => $p === null ? 'secondary' : ($p >= 90 ? 'success' : ($p >= 75 ? 'warning' : 'danger'));
  $bulanIni  = now()->startOfMonth();
  $bulanLalu = now()->subMonthNoOverflow()->startOfMonth();
  $q = ['cari' => $cari, 'bidang' => $bidangId ?: null, 'urut' => $urut === 'nama' ? null : $urut];
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Rekap Absen</h1>
        <p>Rekap kehadiran seluruh peserta magang pada rentang tanggal yang dipilih</p>
      </div>

      @include('layout._flash')

      @if ($catatan)
        <div class="alert alert-warning">{{ $catatan }}</div>
      @endif

      <div class="row">
        <div class="col-lg col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-user-graduate"></i></span>
            <div class="info-box-content"><span class="info-box-text">Peserta</span><span class="info-box-number">{{ $ringkasan['peserta'] }}</span></div>
          </div>
        </div>
        <div class="col-lg col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-percent"></i></span>
            <div class="info-box-content"><span class="info-box-text">Rata-rata Kehadiran</span><span class="info-box-number">{{ $ringkasan['rata'] !== null ? number_format($ringkasan['rata'], 1, ',', '.') . '%' : '-' }}</span></div>
          </div>
        </div>
        <div class="col-lg col-md-4 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-user-check"></i></span>
            <div class="info-box-content"><span class="info-box-text">Total Hadir</span><span class="info-box-number">{{ $ringkasan['hadir'] }}</span></div>
          </div>
        </div>
        <div class="col-lg col-md-6 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-secondary"><i class="fas fa-envelope-open-text"></i></span>
            <div class="info-box-content"><span class="info-box-text">Total Izin &amp; Sakit</span><span class="info-box-number">{{ $ringkasan['izin'] }}</span></div>
          </div>
        </div>
        <div class="col-lg col-md-6 col-sm-6">
          <div class="info-box">
            <span class="info-box-icon bg-danger"><i class="fas fa-user-times"></i></span>
            <div class="info-box-content"><span class="info-box-text">Total Alpa</span><span class="info-box-number">{{ $ringkasan['alpa'] }}</span></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header rekap-filter">
          <form method="GET" action="{{ route('admin.rekap-absen') }}">
            <div class="form-row">
              <div class="form-group col-6 col-lg-2">
                <label for="f-dari">Dari</label>
                <input type="date" id="f-dari" name="dari" value="{{ $dari->toDateString() }}" class="form-control form-control-sm">
              </div>
              <div class="form-group col-6 col-lg-2">
                <label for="f-sampai">Sampai</label>
                <input type="date" id="f-sampai" name="sampai" value="{{ $sampai->toDateString() }}" class="form-control form-control-sm">
              </div>
              <div class="form-group col-12 col-md-6 col-lg-3">
                <label for="f-cari">Pencarian</label>
                <input type="text" id="f-cari" name="cari" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Cari peserta...">
              </div>
              <div class="form-group col-6 col-md-3 col-lg-3">
                <label for="f-bidang">Bidang</label>
                <select id="f-bidang" name="bidang" class="form-control form-control-sm">
                  <option value="">Semua bidang</option>
                  @foreach ($bidangList as $b)
                    <option value="{{ $b->id }}" @selected($bidangId === $b->id)>{{ $b->nama_bidang }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group col-6 col-md-3 col-lg-2">
                <label for="f-urut">Urutan</label>
                <select id="f-urut" name="urut" class="form-control form-control-sm">
                  <option value="nama" @selected($urut === 'nama')>Nama</option>
                  <option value="kehadiran" @selected($urut === 'kehadiran')>Kehadiran terendah</option>
                  <option value="alpa" @selected($urut === 'alpa')>Alpa terbanyak</option>
                </select>
              </div>
            </div>

            <div class="rekap-filter-bawah">
              <div class="rekap-cepat small">
                <span class="text-muted">Cepat:</span>
                <a href="{{ route('admin.rekap-absen', $q + ['dari' => $bulanIni->toDateString(), 'sampai' => now()->toDateString()]) }}">Bulan ini</a>
                <a href="{{ route('admin.rekap-absen', $q + ['dari' => $bulanLalu->toDateString(), 'sampai' => $bulanLalu->copy()->endOfMonth()->toDateString()]) }}">Bulan lalu</a>
                <a href="{{ route('admin.rekap-absen', $q + ['dari' => now()->subDays(29)->toDateString(), 'sampai' => now()->toDateString()]) }}">30 hari terakhir</a>
              </div>
              <div class="rekap-aksi">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i> Tampilkan</button>
                @include('layout._tombol-unduh', ['url' => route('admin.rekap-absen.csv'), 'params' => ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]])
              </div>
            </div>
          </form>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover table-sm mb-0 tabel-pas">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>Bidang / Mentor</th>
                <th class="text-center">Hari Kerja</th>
                <th class="text-center">Hadir</th>
                <th class="text-center">Terlambat</th>
                <th class="text-center">Izin</th>
                <th class="text-center">Sakit</th>
                <th class="text-center">Alpa</th>
                <th class="text-center">Kehadiran</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                @php $k = $r->rekap; @endphp
                <tr>
                  <td><b>{{ $r->name }}</b><br><small class="text-muted">{{ $r->nim ?? '-' }} &middot; {{ $r->kampus ?? '-' }}</small></td>
                  <td>{{ $r->nama_bidang ?? '-' }}<br><small class="text-muted">{{ $r->nama_mentor ?? 'Belum dipasang' }}</small></td>
                  <td class="text-center">{{ $k['hari_kerja'] }}</td>
                  <td class="text-center">{{ $k['hadir'] }}</td>
                  <td class="text-center">{{ $k['terlambat'] }}</td>
                  <td class="text-center">{{ $k['izin'] }}</td>
                  <td class="text-center">{{ $k['sakit'] }}</td>
                  <td class="text-center">
                    @if ($k['alpa'] > 0) <b class="text-danger">{{ $k['alpa'] }}</b> @else {{ $k['alpa'] }} @endif
                  </td>
                  <td class="text-center">
                    @if ($k['persen'] === null)
                      <span class="text-muted">-</span>
                    @else
                      <span class="badge badge-{{ $warnaPersen($k['persen']) }}">{{ number_format($k['persen'], 1, ',', '.') }}%</span>
                    @endif
                  </td>
                  <td class="text-right aksi">
                    <a href="{{ route('admin.rekap-absen.show', ['peserta' => $r->user_id, 'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]) }}"
                       class="btn btn-sm btn-outline-primary"><i class="fas fa-list mr-1"></i> Rincian</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="10" class="text-center text-muted py-4">
                    Tidak ada peserta magang pada rentang {{ $dari->format('d/m/Y') }} &ndash; {{ $sampai->format('d/m/Y') }}
                    @if ($cari !== '' || $bidangId) yang cocok dengan pencarian atau filter @endif.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="card-footer small text-muted">
          Dihitung per <b>hari kerja (Senin&ndash;Jumat)</b> dalam masa magang peserta sampai hari ini. Satu hari dihitung satu status:
          hadir/terlambat &rarr; izin/sakit (yang masih menunggu persetujuan mentor tetap ditulis sesuai pengajuan) &rarr; alpa.
          Bila pengajuan ditolak mentor, harinya menjadi alpa, kecuali peserta sempat absen.
          Hari ini baru dihitung bila peserta sudah absen atau punya izin. Hari libur nasional belum dikecualikan.
          Kehadiran = (hadir + terlambat) &divide; hari kerja.
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
