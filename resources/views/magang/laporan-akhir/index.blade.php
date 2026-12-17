@extends('layout.master')

@section('content')
<style>
  .berkas-laporan { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border: 1px solid #e3e8ef; border-radius: 10px; background: #f8fafc; max-width: 560px; }
  .berkas-laporan .berkas-ikon { flex: none; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; background: #e3f1fb; color: #1565a8; font-size: 18px; }
  .berkas-laporan .berkas-info { flex: 1; min-width: 0; line-height: 1.3; }
  .berkas-laporan .berkas-nama { display: block; font-weight: 600; color: #14325c; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .berkas-laporan .berkas-aksi { flex: none; white-space: nowrap; }
  @media (max-width: 480px) { .berkas-laporan { flex-wrap: wrap; } .berkas-laporan .berkas-aksi { width: 100%; } }
</style>
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Laporan Akhir</h1>
        <p>Unggah laporan akhir magang kamu. Laporan ini bisa dilihat oleh mentor pembimbing dan admin.</p>
      </div>

      @include('layout._flash')

      @if ($laporan)
        <div class="card">
          <div class="card-header">
            <h3 class="card-title mb-0">
              Laporan yang sudah diunggah
              <span class="badge badge-success ml-1">Sudah diunggah</span>
            </h3>
          </div>
          <div class="card-body">
            <dl class="row mb-0">
              <dt class="col-sm-3">Judul</dt>
              <dd class="col-sm-9">{{ $laporan->judul }}</dd>

              <dt class="col-sm-3">File</dt>
              <dd class="col-sm-9">
                <div class="berkas-laporan">
                  <span class="berkas-ikon"><i class="fas fa-file-alt"></i></span>
                  <div class="berkas-info">
                    <span class="berkas-nama" title="{{ $laporan->nama_asli }}">{{ $laporan->nama_asli }}</span>
                    <small class="text-muted">{{ strtoupper(pathinfo($laporan->nama_asli, PATHINFO_EXTENSION)) }} &middot; {{ \App\Models\LaporanAkhir::formatUkuran($laporan->ukuran) }}</small>
                  </div>
                  <a href="{{ route('laporan-akhir.unduh', $laporan) }}" target="_blank" class="btn btn-sm btn-primary berkas-aksi">
                    <i class="fas fa-eye mr-1"></i> Lihat
                  </a>
                </div>
              </dd>

              <dt class="col-sm-3">Terakhir diperbarui</dt>
              <dd class="col-sm-9">{{ $laporan->updated_at->format('d/m/Y H:i') }}</dd>
            </dl>
          </div>
        </div>
      @elseif ($status['boleh'])
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle mr-1"></i>
          Kamu belum mengunggah laporan akhir.
          @if ($profil && $profil->tgl_selesai)
            Masa magang kamu berakhir pada <b>{{ $profil->tgl_selesai->format('d/m/Y') }}</b>.
          @endif
        </div>
      @endif

      @unless ($status['boleh'])
        <div class="card">
          <div class="card-body text-center py-5">
            <div class="mb-3 ikon-besar" style="color:#8a97ab"><i class="fas fa-lock"></i></div>
            <h4 class="mb-2" style="color:#14325c">Unggah laporan akhir belum dibuka</h4>
            <p class="text-muted mb-1">
              Laporan akhir diunggah menjelang masa magang berakhir, yaitu mulai
              <b>{{ $status['buka']->format('d/m/Y') }}</b>
              ({{ \App\Models\LaporanAkhir::HARI_BUKA_SEBELUM_SELESAI }} hari sebelum selesai).
            </p>
            <p class="text-muted mb-0">
              Masa magang kamu berakhir pada <b>{{ $status['selesai']->format('d/m/Y') }}</b>.
              Tombol unggah terbuka <b>{{ $status['sisa_hari'] }} hari lagi</b>. Sementara itu, fokus lengkapi absensi dan logbook.
            </p>
          </div>
        </div>
      @endunless

      @if ($status['boleh'])
      <div class="card">
        <div class="card-header">
          <h3 class="card-title mb-0">{{ $laporan ? 'Ganti / Perbarui Laporan' : 'Unggah Laporan Akhir' }}</h3>
        </div>
        <form method="POST" action="{{ route('magang.laporan-akhir.simpan') }}" enctype="multipart/form-data">
          @csrf
          <div class="card-body">

            <div class="form-group">
              <label for="judul">Judul laporan</label>
              <input type="text" name="judul" id="judul" maxlength="150"
                     value="{{ old('judul', $laporan->judul ?? '') }}"
                     class="form-control @error('judul') is-invalid @enderror"
                     placeholder="Contoh: Laporan Akhir Magang di Bidang Umum" required>
              @error('judul') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
              <label for="file">File laporan {{ $laporan ? '(kosongkan bila tidak ingin mengganti file)' : '' }}</label>
              <input type="file" name="file" id="file" data-maks-mb="10" accept=".pdf,.doc,.docx"
                     class="form-control-file @error('file') is-invalid @enderror"
                     {{ $laporan ? '' : 'required' }}>
              <small class="text-muted">Format PDF, DOC, atau DOCX. Maksimal 10 MB.</small>
              @error('file') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

          </div>
          <div class="card-footer text-right">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-upload mr-1"></i> {{ $laporan ? 'Simpan Perubahan' : 'Unggah Laporan' }}
            </button>
          </div>
        </form>
      </div>
      @endif

    </div>
  </section>
</div>
@endsection
