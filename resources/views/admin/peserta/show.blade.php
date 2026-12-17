@extends('layout.master')

@section('content')
@php
  $masa = \App\Models\ProfilMagang::statusMasa($profil->tgl_mulai, $profil->tgl_selesai);
  $fmt  = fn ($tgl) => $tgl ? \Carbon\Carbon::parse($tgl)->format('d/m/Y') : '-';
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>{{ $peserta->name }}</h1>
        <p>
          {{ $peserta->email }}
          <span class="badge badge-{{ $masa['warna'] }} ml-1">{{ $masa['label'] }}</span>
          @if ($peserta->status === 'nonaktif') <span class="badge badge-secondary">Nonaktif</span>
          @elseif ($peserta->status !== 'active') <span class="badge badge-danger">Akun {{ $peserta->status }}</span> @endif
        </p>
      </div>

      @include('layout._flash')

      <div class="mb-3">
        <a href="{{ $peserta->status === 'nonaktif' ? route('admin.riwayat-magang') : route('admin.peserta') }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left mr-1"></i> Kembali ke daftar</a>
      </div>

      <div class="row">
        {{-- ============ KOLOM KIRI ============ --}}
        <div class="col-lg-6">

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Biodata</h3></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Nama lengkap</dt><dd class="col-sm-8">{{ $pendaftaran->nama_lengkap ?? $peserta->name }}</dd>
                <dt class="col-sm-4">NIM / NIS</dt><dd class="col-sm-8">{{ $profil->nim ?? '-' }}</dd>
                <dt class="col-sm-4">Sekolah / Kampus</dt><dd class="col-sm-8">{{ $profil->kampus ?? '-' }}</dd>
                <dt class="col-sm-4">Jurusan</dt><dd class="col-sm-8">{{ $profil->jurusan ?? '-' }}</dd>
                <dt class="col-sm-4">No. HP</dt><dd class="col-sm-8">{{ $pendaftaran->no_hp ?? '-' }}</dd>
                <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $pendaftaran->alamat ?? '-' }}</dd>
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $peserta->email }}</dd>
              </dl>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Penempatan &amp; Masa Magang</h3></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Bidang</dt><dd class="col-sm-8">{{ $profil->nama_bidang ?? '-' }}</dd>
                <dt class="col-sm-4">Mentor</dt><dd class="col-sm-8">{{ $profil->nama_mentor ?? 'Belum dipasang' }}</dd>
                <dt class="col-sm-4">Masa magang</dt><dd class="col-sm-8">{{ $fmt($profil->tgl_mulai) }} &ndash; {{ $fmt($profil->tgl_selesai) }}</dd>
                <dt class="col-sm-4">Periode</dt><dd class="col-sm-8">{{ $pendaftaran?->periode?->nama ?? '-' }}</dd>
                <dt class="col-sm-4">Diterima pada</dt><dd class="col-sm-8">{{ $pendaftaran?->diverifikasi_at ? $pendaftaran->diverifikasi_at->format('d/m/Y H:i') : '-' }}</dd>
              </dl>
              @php
                $bukaPercepat = $errors->has('tanggal_selesai') || $errors->has('alasan');
                $bukaPerlambat = $errors->has('perlambat_tanggal') || $errors->has('perlambat_alasan');
              @endphp
              @if (! $sudahSertifikat && $profil->tgl_mulai && $profil->tgl_selesai)
                {{-- Percepat di kiri, perlambat di kanan --}}
                <div class="d-flex justify-content-between align-items-center mt-3">
                  <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="collapse" data-target="#formPercepat">
                    <i class="fas fa-angle-double-left mr-1"></i> Percepat tanggal selesai
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="collapse" data-target="#formPerlambat">
                    Perlambat tanggal selesai <i class="fas fa-angle-double-right ml-1"></i>
                  </button>
                </div>

                <div class="collapse {{ $bukaPercepat ? 'show' : '' }}" id="formPercepat">
                  <form action="{{ route('admin.peserta.percepat', $peserta) }}" method="post" class="mt-3 p-3 border rounded">
                    @csrf
                    @if ($bukaPercepat)
                      <div class="alert alert-danger py-2">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
                    @endif
                    <div class="form-group">
                      <label>Tanggal selesai baru (dipercepat)</label>
                      <input type="date" name="tanggal_selesai" class="form-control" required
                             min="{{ \Carbon\Carbon::parse($profil->tgl_mulai)->toDateString() }}"
                             max="{{ \Carbon\Carbon::parse($profil->tgl_selesai)->subDay()->toDateString() }}"
                             value="{{ old('tanggal_selesai') }}">
                      <small class="text-muted">Saat ini {{ $fmt($profil->tgl_selesai) }}. Hanya bisa dimajukan.</small>
                    </div>
                    <div class="form-group">
                      <label>Alasan (wajib diisi)</label>
                      <textarea name="alasan" rows="2" class="form-control" required minlength="5" maxlength="500"
                                placeholder="Contoh: Permintaan sekolah/kampus, peserta harus kembali belajar.">{{ old('alasan') }}</textarea>
                    </div>
                    <div class="alert alert-warning py-2 small mb-3">
                      Setelah tanggal baru, peserta tidak bisa absen, mengisi logbook, atau mengajukan izin. Data lama tidak dihapus.
                    </div>
                    <div class="text-right">
                      <button type="submit" class="btn btn-danger btn-sm"
                              onclick="return confirm('Percepat tanggal selesai magang peserta ini?')">
                        <i class="fas fa-save mr-1"></i> Simpan
                      </button>
                    </div>
                  </form>
                </div>

                <div class="collapse {{ $bukaPerlambat ? 'show' : '' }}" id="formPerlambat">
                  <form action="{{ route('admin.peserta.perlambat', $peserta) }}" method="post" class="mt-3 p-3 border rounded">
                    @csrf
                    @if ($bukaPerlambat)
                      <div class="alert alert-danger py-2">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
                    @endif
                    <div class="form-group">
                      <label>Tanggal selesai baru (diperlambat)</label>
                      <input type="date" name="perlambat_tanggal" class="form-control" required
                             min="{{ \Carbon\Carbon::parse($profil->tgl_selesai)->addDay()->toDateString() }}"
                             max="{{ \Carbon\Carbon::parse($profil->tgl_selesai)->addYear()->toDateString() }}"
                             value="{{ old('perlambat_tanggal') }}">
                      <small class="text-muted">Saat ini {{ $fmt($profil->tgl_selesai) }}. Hanya bisa dimundurkan, maksimal 1 tahun.</small>
                    </div>
                    <div class="form-group">
                      <label>Alasan (wajib diisi)</label>
                      <textarea name="perlambat_alasan" rows="2" class="form-control" required minlength="5" maxlength="500"
                                placeholder="Contoh: Perpanjangan masa magang atas permintaan peserta dan sekolah/kampus.">{{ old('perlambat_alasan') }}</textarea>
                    </div>
                    <div class="alert alert-info py-2 small mb-3">
                      Peserta bisa absen, mengisi logbook, dan mengajukan izin sampai tanggal baru. Kartu akses yang masih berlaku sampai tanggal lama ikut diperpanjang.
                    </div>
                    <div class="text-right">
                      <button type="submit" class="btn btn-primary btn-sm"
                              onclick="return confirm('Perlambat tanggal selesai magang peserta ini?')">
                        <i class="fas fa-save mr-1"></i> Simpan
                      </button>
                    </div>
                  </form>
                </div>
              @elseif ($sudahSertifikat)
                <small class="d-block text-muted mt-3">Sertifikat sudah terbit, masa magang tidak bisa diubah lagi.</small>
              @endif
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Berkas Pendaftaran</h3></div>
            <div class="card-body">
              @if (! $pendaftaran)
                <span class="text-muted">Tidak ada data pendaftaran.</span>
              @else
                @foreach (\App\Models\Pendaftaran::BERKAS as $kunci => $label)
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span><i class="fas fa-file mr-2 text-muted"></i>{{ $label }}</span>
                    @if ($pendaftaran->{"berkas_$kunci"})
                      <a href="{{ route('berkas.lihat', [$pendaftaran->id, $kunci]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-eye mr-1"></i> Lihat
                      </a>
                    @else
                      <span class="badge badge-secondary">Tidak ada</span>
                    @endif
                  </div>
                @endforeach
              @endif
            </div>
          </div>
        </div>

        {{-- ============ KOLOM KANAN ============ --}}
        <div class="col-lg-6">

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Ringkasan Aktivitas</h3></div>
            <div class="card-body">
              <div class="row text-center">
                <div class="col-4 mb-3"><div class="angka-stat">{{ $hadir }}</div><small class="text-muted">Hadir</small></div>
                <div class="col-4 mb-3"><div class="angka-stat">{{ $terlambat }}</div><small class="text-muted">Terlambat</small></div>
                <div class="col-4 mb-3"><div class="angka-stat">{{ $jumlahLogbook }}</div><small class="text-muted">Entri Logbook</small></div>
                <div class="col-6"><div class="angka-stat">{{ $hariIzin['izin'] ?? 0 }}</div><small class="text-muted">Hari Izin (disetujui)</small></div>
                <div class="col-6"><div class="angka-stat">{{ $hariIzin['sakit'] ?? 0 }}</div><small class="text-muted">Hari Sakit (disetujui)</small></div>
              </div>
              <a href="{{ route('admin.rekap-absen.show', $peserta->id) }}" class="btn btn-sm btn-outline-secondary mt-3">
                <i class="fas fa-calendar-alt mr-1"></i> Lihat rekap absen lengkap
              </a>
            </div>
          </div>

          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">Nilai Akhir</h3>
            </div>
            <div class="card-body">
              @if (! $nilai)
                <span class="text-muted">Belum dinilai oleh mentor.</span>
              @else
                @php $warna = \App\Models\NilaiAkhir::warna($nilai->predikat); @endphp
                <div class="d-flex align-items-center mb-3">
                  <div class="angka-hero">{{ \App\Models\NilaiAkhir::format($nilai->nilai_akhir) }}</div>
                  <div class="ml-3">
                    <span class="badge badge-{{ $warna }}">{{ $nilai->predikat }} &ndash; {{ \App\Models\NilaiAkhir::labelPredikat($nilai->predikat) }}</span><br>
                    <small class="text-muted">Dinilai {{ $nilai->penilai->name ?? 'mentor' }}, {{ $nilai->updated_at->format('d/m/Y') }}</small>
                  </div>
                </div>
                @foreach (\App\Models\NilaiAkhir::ASPEK as $kolom => $label)
                  <div class="d-flex justify-content-between"><span>{{ $label }}</span><b>{{ $nilai->{$kolom} }}</b></div>
                  <div class="progress mb-2" style="height:8px;">
                    <div class="progress-bar bg-{{ $warna }}" style="width: {{ $nilai->{$kolom} }}%"></div>
                  </div>
                @endforeach
                @if ($nilai->catatan)
                  <hr><small class="text-muted d-block">Catatan mentor</small>
                  {!! nl2br(e($nilai->catatan)) !!}
                @endif
              @endif
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Kartu Akses</h3></div>
            <div class="card-body">
              @if (! $kartu)
                <span class="badge badge-secondary">Belum punya kartu</span>
              @else
                @php $stKartu = $kartu->statusEfektif(); @endphp
                <b>{{ $kartu->nomor_kartu }}</b>
                <span class="badge badge-{{ \App\Models\KartuAkses::warna($stKartu) }} ml-1">{{ \App\Models\KartuAkses::label($stKartu) }}</span><br>
                <small class="text-muted">Berlaku {{ $kartu->berlaku_mulai->format('d/m/Y') }} &ndash; {{ $kartu->berlaku_sampai->format('d/m/Y') }}</small>
              @endif
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Laporan Akhir</h3></div>
            <div class="card-body">
              @if (! $laporan)
                <span class="badge badge-warning">Belum mengunggah</span>
              @else
                <b>{{ $laporan->judul }}</b><br>
                <small class="text-muted">
                  {{ $laporan->nama_asli }} ({{ \App\Models\LaporanAkhir::formatUkuran($laporan->ukuran) }}),
                  diperbarui {{ $laporan->updated_at->format('d/m/Y H:i') }}
                </small>
                <div class="mt-2">
                  <a href="{{ route('laporan-akhir.unduh', $laporan) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-eye mr-1"></i> Lihat / Unduh
                  </a>
                </div>
              @endif
            </div>
          </div>

        </div>
      </div>

    </div>
  </section>
</div>
@endsection
