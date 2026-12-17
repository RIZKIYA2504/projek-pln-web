@extends('layout.master')

@section('content')
@php
  $fmt = fn ($tgl) => $tgl ? \Carbon\Carbon::parse($tgl)->format('d/m/Y') : '-';
  // Kartu berlaku selama masa magang: bawaannya sampai akhir magang peserta
  $bolehTerbitkan = $jadwalAda && ! $magangSelesai
      && ! ($pengajuan->jenis === 'baru' && $kartuAktif);
@endphp
<style>
  .hasil-banner { display: flex; align-items: flex-start; gap: 16px; padding: 18px 20px; border-radius: 12px; margin-bottom: 20px; border: 1px solid; }
  .hasil-banner .hasil-ikon { flex: none; display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; border-radius: 50%; font-size: 22px; color: #fff; }
  .hasil-banner h4 { margin: 0 0 4px; font-size: 18px; font-weight: 700; }
  .hasil-banner p { margin: 0; line-height: 1.5; }
  .hasil-banner .meta { margin-top: 8px; font-size: 13px; opacity: .85; }
  .hasil-banner.sukses { background: #eaf7ef; border-color: #b9e2c8; color: #14532d; }
  .hasil-banner.sukses .hasil-ikon { background: #1e9e55; }
  .hasil-banner.gagal { background: #fdeceb; border-color: #f3c1be; color: #7f1d1d; }
  .hasil-banner.gagal .hasil-ikon { background: #d93a30; }
  .hasil-kartu { display: flex; flex-wrap: wrap; gap: 24px; margin-top: 12px; padding-top: 12px; border-top: 1px dashed rgba(0,0,0,.15); }
  .hasil-kartu .item small { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; opacity: .7; }
  .hasil-kartu .item b { font-size: 15px; }
</style>
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Pengajuan Kartu Akses</h1>
        <p>
          {{ $pengajuan->user->name ?? '-' }}
          <span class="badge badge-{{ \App\Models\KartuAksesPengajuan::warnaStatus($pengajuan->status) }} ml-1">{{ \App\Models\KartuAksesPengajuan::labelStatus($pengajuan->status) }}</span>
        </p>
      </div>

      @include('layout._flash')

      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0 pl-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
      @endif

      {{-- HASIL VERIFIKASI: tampil penuh di atas halaman setelah pengajuan diproses --}}
      @if ($pengajuan->status === 'disetujui')
        <div class="hasil-banner sukses" role="status">
          <span class="hasil-ikon"><i class="fas fa-check"></i></span>
          <div class="flex-grow-1">
            <h4>Pengajuan disetujui{{ $pengajuan->kartu ? ' dan kartu sudah diterbitkan' : '' }}</h4>
            <p>Pengajuan kartu akses {{ $pengajuan->user->name ?? 'peserta' }} sudah diverifikasi. Peserta dapat melihat kartunya di menu Kartu Akses.</p>
            @if ($pengajuan->kartu)
              <div class="hasil-kartu">
                <div class="item"><small>Nomor kartu</small><b>{{ $pengajuan->kartu->nomor_kartu }}</b></div>
                <div class="item"><small>Berlaku mulai</small><b>{{ $pengajuan->kartu->berlaku_mulai->format('d/m/Y') }}</b></div>
                <div class="item"><small>Berlaku sampai</small><b>{{ $pengajuan->kartu->berlaku_sampai->format('d/m/Y') }}</b></div>
              </div>
            @endif
            <div class="meta">Diverifikasi oleh {{ $pengajuan->verifikator->name ?? 'K3' }}{{ $pengajuan->diverifikasi_at ? ' pada '.$pengajuan->diverifikasi_at->format('d/m/Y H:i') : '' }}</div>
          </div>
        </div>
      @elseif ($pengajuan->status === 'ditolak')
        <div class="hasil-banner gagal" role="status">
          <span class="hasil-ikon"><i class="fas fa-times"></i></span>
          <div class="flex-grow-1">
            <h4>Pengajuan ditolak</h4>
            <p>{!! $pengajuan->catatan_k3 ? 'Alasan: '.nl2br(e($pengajuan->catatan_k3)) : 'Tidak ada alasan yang dicatat.' !!}</p>
            <div class="meta">Diverifikasi oleh {{ $pengajuan->verifikator->name ?? 'K3' }}{{ $pengajuan->diverifikasi_at ? ' pada '.$pengajuan->diverifikasi_at->format('d/m/Y H:i') : '' }}</div>
          </div>
        </div>
      @endif

      <div class="mb-3">
        <a href="{{ route('k3.pengajuan') }}" class="btn btn-default btn-sm"><i class="fas fa-arrow-left mr-1"></i> Kembali ke daftar</a>
      </div>

      <div class="row">
        {{-- ============ KIRI: DATA PESERTA & PENGAJUAN ============ --}}
        <div class="col-lg-6">
          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Data Peserta</h3></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Nama</dt><dd class="col-sm-8">{{ $pengajuan->user->name ?? '-' }}</dd>
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $pengajuan->user->email ?? '-' }}</dd>
                <dt class="col-sm-4">NIM / NIS</dt><dd class="col-sm-8">{{ $profil->nim ?? '-' }}</dd>
                <dt class="col-sm-4">Sekolah / Kampus</dt><dd class="col-sm-8">{{ $profil->kampus ?? '-' }}</dd>
                <dt class="col-sm-4">Bidang</dt><dd class="col-sm-8">{{ $profil->nama_bidang ?? '-' }}</dd>
                <dt class="col-sm-4">Masa magang</dt><dd class="col-sm-8">{{ $fmt($profil->tgl_mulai ?? null) }} &ndash; {{ $fmt($profil->tgl_selesai ?? null) }}</dd>
                <dt class="col-sm-4">Pas foto</dt>
                <dd class="col-sm-8">
                  @if ($pendaftaran && $pendaftaran->berkas_foto)
                    <a href="{{ route('berkas.lihat', [$pendaftaran->id, 'foto']) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-image mr-1"></i> Lihat pas foto</a>
                  @else
                    <span class="badge badge-warning">Belum ada</span>
                  @endif
                </dd>
              </dl>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Pengajuan</h3></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">Jenis</dt><dd class="col-sm-8">{{ \App\Models\KartuAksesPengajuan::labelJenis($pengajuan->jenis) }}</dd>
                <dt class="col-sm-4">Diajukan</dt><dd class="col-sm-8">{{ $pengajuan->created_at->format('d/m/Y H:i') }}</dd>
                <dt class="col-sm-4">Alasan</dt><dd class="col-sm-8">{!! $pengajuan->alasan ? nl2br(e($pengajuan->alasan)) : '-' !!}</dd>
              </dl>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Riwayat Kartu Peserta Ini</h3></div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm mb-0">
                <thead><tr><th>Nomor</th><th>Berlaku</th><th>Status</th></tr></thead>
                <tbody>
                  @forelse ($riwayatKartu as $k)
                    @php $st = $k->statusEfektif(); @endphp
                    <tr>
                      <td>{{ $k->nomor_kartu }}</td>
                      <td class="text-nowrap">{{ $k->berlaku_mulai->format('d/m/Y') }} &ndash; {{ $k->berlaku_sampai->format('d/m/Y') }}</td>
                      <td><span class="badge badge-{{ \App\Models\KartuAkses::warna($st) }}">{{ \App\Models\KartuAkses::label($st) }}</span></td>
                    </tr>
                  @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">Belum pernah punya kartu.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>

        {{-- ============ KANAN: KEPUTUSAN ============ --}}
        <div class="col-lg-6">
          @if ($pengajuan->status === 'diajukan')

            <div class="card card-success card-outline">
              <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-check mr-1"></i> Setujui &amp; Terbitkan Kartu</h3></div>
              <form method="POST" action="{{ route('k3.pengajuan.setujui', $pengajuan->id) }}">
                @csrf
                <div class="card-body">
                  @if (! $jadwalAda)
                    <div class="alert alert-danger py-2">
                      Peserta ini belum punya jadwal masa magang, jadi kartu belum dapat diterbitkan. Lengkapi data penempatannya atau tolak pengajuan ini.
                    </div>
                  @elseif ($magangSelesai)
                    <div class="alert alert-danger py-2">
                      Masa magang peserta ini sudah berakhir pada <b>{{ $fmt($akhirMagang) }}</b>, jadi kartu tidak dapat diterbitkan. Tolak pengajuan ini.
                    </div>
                  @else
                    <div class="alert alert-info py-2">
                      <i class="fas fa-info-circle mr-1"></i> Kartu dipakai peserta selama masa magang, berlaku
                      <b>{{ $fmt($mulaiKartu) }}</b> s.d. <b>{{ $fmt($akhirMagang) }}</b>.
                      Kartu wajib dikembalikan ke K3 setelah magang selesai.
                    </div>
                  @endif

                  @if ($pengajuan->jenis === 'pengganti' && $kartuAktif)
                    <div class="alert alert-warning py-2">
                      Kartu lama <b>{{ $kartuAktif->nomor_kartu }}</b> akan otomatis berstatus <b>Diganti</b>.
                    </div>
                  @elseif ($pengajuan->jenis === 'baru' && $kartuAktif)
                    <div class="alert alert-danger py-2">
                      Peserta ini masih punya kartu aktif (<b>{{ $kartuAktif->nomor_kartu }}</b>), jadi pengajuan <i>kartu baru</i> tidak dapat disetujui.
                      Tolak pengajuan ini, atau tandai kartu lama sebagai dikembalikan, atau ganti kartunya, di menu Data Pemakai Kartu.
                    </div>
                  @endif

                  <div class="form-group">
                    <label for="nomor_kartu">Nomor kartu</label>
                    <input type="text" name="nomor_kartu" id="nomor_kartu" maxlength="50" value="{{ old('nomor_kartu') }}"
                           class="form-control @error('nomor_kartu') is-invalid @enderror" placeholder="Nomor yang tercetak pada kartu" required>
                    @error('nomor_kartu') <div class="invalid-feedback">{{ $message }}</div> @enderror
                  </div>
                  <div class="form-group">
                    <label for="berlaku_sampai">Berlaku sampai</label>
                    <input type="date" name="berlaku_sampai" id="berlaku_sampai"
                           @if ($jadwalAda && ! $magangSelesai) min="{{ $mulaiKartu }}" max="{{ $akhirMagang }}" @endif
                           value="{{ old('berlaku_sampai', ($jadwalAda && ! $magangSelesai) ? $akhirMagang : '') }}"
                           class="form-control @error('berlaku_sampai') is-invalid @enderror" required @disabled(! $bolehTerbitkan)>
                    <small class="text-muted">Bawaan: akhir masa magang peserta. Boleh dipersingkat, tidak boleh lebih lama dari masa magang.</small>
                    @error('berlaku_sampai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                  </div>
                  <div class="form-group mb-0">
                    <label for="catatan">Catatan <span class="text-muted">(opsional)</span></label>
                    <textarea name="catatan" id="catatan" rows="2" maxlength="500" class="form-control">{{ old('catatan') }}</textarea>
                  </div>
                </div>
                <div class="card-footer">
                  <button type="submit" class="btn btn-success" @disabled(! $bolehTerbitkan)><i class="fas fa-check mr-1"></i> Setujui &amp; Terbitkan</button>
                </div>
              </form>
            </div>

            <div class="card card-danger card-outline">
              <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-times mr-1"></i> Tolak Pengajuan</h3></div>
              <form method="POST" action="{{ route('k3.pengajuan.tolak', $pengajuan->id) }}"
                    onsubmit="return confirm('Tolak pengajuan kartu akses ini?')">
                @csrf
                <div class="card-body">
                  <div class="form-group mb-0">
                    <label for="catatan_k3">Alasan penolakan</label>
                    <textarea name="catatan_k3" id="catatan_k3" rows="3" maxlength="500"
                              class="form-control @error('catatan_k3') is-invalid @enderror" required
                              placeholder="Contoh: pas foto tidak jelas, mohon unggah ulang">{{ old('catatan_k3') }}</textarea>
                    @error('catatan_k3') <div class="invalid-feedback">{{ $message }}</div> @enderror
                  </div>
                </div>
                <div class="card-footer">
                  <button type="submit" class="btn btn-outline-danger"><i class="fas fa-times mr-1"></i> Tolak</button>
                </div>
              </form>
            </div>

          @else
            <div class="card {{ $pengajuan->status === 'disetujui' ? 'card-success' : 'card-danger' }} card-outline">
              <div class="card-header">
                <h3 class="card-title mb-0"><i class="fas fa-clipboard-check mr-1"></i> Status Pengajuan</h3>
              </div>
              <div class="card-body">
                <p class="mb-2">
                  <span class="badge badge-{{ \App\Models\KartuAksesPengajuan::warnaStatus($pengajuan->status) }}">{{ \App\Models\KartuAksesPengajuan::labelStatus($pengajuan->status) }}</span>
                </p>
                <p class="text-muted mb-0">Pengajuan ini sudah diproses dan tidak dapat diubah lagi. Ringkasan hasilnya ada di bagian atas halaman.</p>
              </div>
            </div>
          @endif
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
