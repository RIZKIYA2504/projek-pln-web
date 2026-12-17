@extends('layout.master')

@section('content')
@php
  $p = $p ?? $pendaftaran ?? $pendaftar ?? $data ?? null;
  abort_if(! $p, 404);

  $tampil = [
    ['Nama Lengkap', $p->nama_lengkap,                      'fas fa-user'],
    ['Email Akun',   $p->user?->email,                      'far fa-envelope'],
    ['Jenjang',      $p->jenjangLabel(),                    'fas fa-user-graduate'],
    ['NIM / NIS',    $p->nim,                               'fas fa-id-badge'],
    ['Sekolah / Kampus', $p->institusi,                     'fas fa-university'],
    ['Jurusan / Prodi', $p->jurusan,                           'fas fa-graduation-cap'],
    ['Nomor HP',     $p->no_hp,                             'fas fa-phone'],
    ['Alamat',       $p->alamat,                            'fas fa-map-marker-alt'],
    ['Periode Pendaftaran', $p->periode
                        ? $p->periode->nama.' (terisi '.$p->periode->jumlahDiterima().' dari '.$p->periode->kuota.')'
                        : '-',                              'fas fa-flag'],
    ['Rencana Magang', ($p->tanggal_mulai && $p->tanggal_selesai)
                        ? $p->tanggal_mulai->format('d-m-Y').' s/d '.$p->tanggal_selesai->format('d-m-Y') : null,
                                                            'far fa-calendar-alt'],
    ['Diajukan',     $p->diajukan_at?->format('d-m-Y H:i'), 'far fa-clock'],
  ];
  $warna = ['draft' => '#6b7a8d', 'diajukan' => '#e0a100', 'diterima' => '#1f9d55', 'ditolak' => '#b3261e'][$p->status] ?? '#6b7a8d';
@endphp

<style>
  :root { --pd-blue:#1565b8; --pd-blue-dark:#0d4a8a; --pd-line:#e3e8ef; --pd-muted:#6b7a8d; --pd-green:#1f9d55; --pd-red:#b3261e; }

  .pd-card { background:#fff; border:1px solid var(--pd-line); border-radius:14px; margin-bottom:20px; overflow:hidden; box-shadow:0 2px 10px rgba(21,101,184,.05); }
  .pd-card-head { display:flex; align-items:center; gap:12px; padding:16px 22px; border-bottom:1px solid var(--pd-line); background:linear-gradient(180deg,#fafcff,#f4f8fd); }
  .pd-ico { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:rgba(21,101,184,.1); color:var(--pd-blue); font-size:15px; flex-shrink:0; }
  .pd-card-head h3 { font-size:15px; font-weight:700; margin:0; color:#243447; }
  .pd-card-head small { display:block; color:var(--pd-muted); font-size:12px; margin-top:1px; }
  .pd-card-body { padding:22px; }

  /* Banner nama */
  .pd-hero { display:flex; align-items:center; gap:16px; padding:20px 22px; background:#fff; border:1px solid var(--pd-line); border-left:5px solid {{ $warna }}; border-radius:14px; margin-bottom:20px; box-shadow:0 2px 10px rgba(21,101,184,.05); }
  .pd-avatar { width:54px; height:54px; border-radius:50%; background:linear-gradient(135deg,#1565b8,#2f8be0); color:#fff; display:flex; align-items:center; justify-content:center; font-size:22px; font-weight:700; flex-shrink:0; }
  .pd-hero h4 { margin:0; font-size:18px; font-weight:700; color:#243447; }
  .pd-hero small { color:var(--pd-muted); }

  /* Baris data */
  .pd-row { display:flex; gap:14px; padding:11px 0; border-bottom:1px dashed var(--pd-line); }
  .pd-row:last-child { border-bottom:0; }
  .pd-row .ic { width:34px; height:34px; border-radius:9px; background:#f1f5fa; color:var(--pd-blue); display:flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0; }
  .pd-row .k { font-size:12px; font-weight:600; color:var(--pd-muted); text-transform:uppercase; letter-spacing:.3px; }
  .pd-row .v { font-size:15px; font-weight:600; color:#243447; word-break:break-word; }
  .pd-row .v.kosong { color:var(--pd-red); font-weight:500; font-style:italic; }

  .pd-note { margin-top:16px; background:#f6f9fd; border:1px solid #d9e6f5; border-radius:10px; padding:12px 14px; font-size:13px; color:#35465a; }

  /* Berkas */
  .pd-berkas { display:flex; align-items:center; gap:12px; padding:11px 14px; border:1px solid var(--pd-line); border-radius:11px; margin-bottom:10px; background:#fafcff; }
  .pd-berkas.has  { background:#f6fdf8; border-color:#bfe5cc; }
  .pd-berkas.none { background:#fff8f7; border-color:#f0c4c0; }
  .pd-berkas .ic { font-size:18px; color:var(--pd-blue); width:22px; text-align:center; }
  .pd-berkas .nm { flex:1; font-size:13px; font-weight:600; color:#243447; }
  .pd-berkas .nm small { display:block; font-weight:500; }
  .pd-lihat { display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:20px; font-size:12px; font-weight:700; color:var(--pd-blue); background:#fff; border:1.5px solid var(--pd-blue); text-decoration:none !important; }
  .pd-lihat:hover { background:var(--pd-blue); color:#fff; }

  /* Form keputusan */
  .pd-card textarea.form-control { border-radius:9px; border:1px solid #d5dde8; font-size:13px; }
  .pd-card textarea.form-control:focus { border-color:var(--pd-blue); box-shadow:0 0 0 3px rgba(21,101,184,.13); }
  .pd-card label { font-size:13px; font-weight:600; color:#35465a; }
  .pd-sep { display:flex; align-items:center; gap:10px; color:#a3afbf; font-size:12px; margin:18px 0; }
  .pd-sep::before, .pd-sep::after { content:''; flex:1; height:1px; background:var(--pd-line); }

  .pd-btn { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:11px 18px; border:0; border-radius:8px; font-size:15px; font-weight:700; color:#fff; cursor:pointer; }
  .pd-btn-ok { background:var(--pd-green); }
  .pd-btn-ok:hover { background:#17814a; }
  .pd-btn-no { background:var(--pd-red); }
  .pd-btn-no:hover { background:#92201a; }

  @media (max-width: 576px) {
    .pd-card-body { padding:16px; }
    .pd-hero { flex-direction:column; text-align:center; }
  }
</style>

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Detail Pendaftar</h1>
        <p>Periksa data dan berkas peserta, lalu ambil keputusan</p>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
      @endif

      {{-- Peringatan kemungkinan data ganda --}}
      @if (isset($mirip) && $mirip->isNotEmpty())
        <div class="alert alert-warning">
          <strong><i class="fas fa-exclamation-triangle"></i> Kemungkinan data ganda</strong>
          <div class="small mb-1">Periksa dulu sebelum menerima, supaya kuota tidak terpakai dua kali untuk orang yang sama.</div>
          <ul class="mb-0 pl-3">
            @foreach ($mirip as $m)
              <li>
                <a href="{{ route('admin.pendaftar.show', $m['p']) }}">{{ $m['p']->nama_lengkap }}</a>
                (NIM/NIS {{ $m['p']->nim }}, {{ $m['p']->statusLabel() }})
                &mdash; {{ implode(', ', $m['alasan']) }}
              </li>
            @endforeach
          </ul>
        </div>
      @endif

      {{-- Banner nama --}}
      <div class="pd-hero">
        <div class="pd-avatar">{{ strtoupper(mb_substr($p->nama_lengkap ?? '?', 0, 1)) }}</div>
        <div>
          <h4>{{ $p->nama_lengkap }}</h4>
          <small>{{ $p->institusi }}{{ $p->jurusan ? ' · '.$p->jurusan : '' }}</small>
        </div>
        <span class="badge badge-{{ $p->statusBadge() }} ml-auto" style="padding:.4rem .8rem;">
          {{ $p->statusLabel() }}
        </span>
      </div>

      <div class="row">
        {{-- Kiri: data --}}
        <div class="col-lg-7">
          <div class="pd-card">
            <div class="pd-card-head">
              <div class="pd-ico"><i class="fas fa-id-card"></i></div>
              <div>
                <h3>Data Pendaftar</h3>
                <small>Data yang diisi peserta</small>
              </div>
            </div>
            <div class="pd-card-body">
              @foreach ($tampil as [$label, $nilai, $ikon])
                <div class="pd-row">
                  <div class="ic"><i class="{{ $ikon }}"></i></div>
                  <div>
                    <div class="k">{{ $label }}</div>
                    @if (blank($nilai))
                      <div class="v kosong">Belum diisi</div>
                    @else
                      <div class="v">{{ $nilai }}</div>
                    @endif
                  </div>
                </div>
              @endforeach

              @if ($p->diverifikasi_at)
                <div class="pd-note">
                  <div><i class="fas fa-user-check mr-1 text-primary"></i>
                    <b>Diverifikasi</b> {{ $p->diverifikasi_at->format('d-m-Y H:i') }} oleh {{ $p->verifikator?->name ?? '-' }}
                  </div>
                  <div class="mt-1"><b>Catatan:</b> {{ $p->catatan_admin ?: '-' }}</div>
                </div>
              @endif
            </div>
          </div>
        </div>

        {{-- Kanan: berkas + keputusan --}}
        <div class="col-lg-5">
          <div class="pd-card">
            <div class="pd-card-head">
              <div class="pd-ico"><i class="fas fa-paperclip"></i></div>
              <div>
                <h3>Berkas</h3>
                <small>Klik Lihat untuk memeriksa</small>
              </div>
            </div>
            <div class="pd-card-body">
              @foreach (\App\Models\Pendaftaran::BERKAS as $key => $label)
                @php $kolom = "berkas_$key"; @endphp
                <div class="pd-berkas {{ $p->$kolom ? 'has' : 'none' }}">
                  <i class="ic {{ $key === 'foto' ? 'far fa-image' : 'far fa-file-pdf' }}"></i>
                  <div class="nm">
                    {{ $label }}
                    @if ($p->$kolom)
                      <small class="text-success">Sudah diunggah</small>
                    @else
                      <small class="text-danger">Belum ada</small>
                    @endif
                  </div>
                  @if ($p->$kolom)
                    <a href="{{ route('berkas.lihat', [$p->id, $key]) }}" target="_blank" class="pd-lihat">
                      <i class="fas fa-eye"></i> Lihat
                    </a>
                  @endif
                </div>
              @endforeach
            </div>
          </div>

          @if ($p->status === 'diajukan')
            <div class="pd-card">
              <div class="pd-card-head">
                <div class="pd-ico"><i class="fas fa-gavel"></i></div>
                <div>
                  <h3>Keputusan</h3>
                  <small>Terima atau tolak pendaftaran ini</small>
                </div>
              </div>
              <div class="pd-card-body">
                @if ($p->periode && $p->periode->penuh())
                  <div class="alert alert-danger mb-3">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Kuota <b>{{ $p->periode->nama }}</b> sudah penuh ({{ $p->periode->kuota }} dari {{ $p->periode->kuota }}),
                    jadi pendaftar ini tidak bisa diterima. Naikkan kuota di menu Periode &amp; Kuota atau tolak pendaftaran ini.
                  </div>
                @else
                <form action="{{ route('admin.pendaftar.terima', $p) }}" method="post">
                  @csrf
                  <div class="form-group">
                    <label>Mentor pembimbing (opsional, bisa diatur nanti)</label>
                    <select name="mentor_id" class="form-control">
                      <option value="">-- Belum dipilih --</option>
                      @foreach ($mentors as $m)
                        <option value="{{ $m->id }}">{{ $m->name }} ({{ $m->email }})</option>
                      @endforeach
                    </select>
                    @if ($mentors->isEmpty())
                      <small class="text-muted">Belum ada akun mentor. Buat di menu Kelola Akun (role: mentor).</small>
                    @endif
                  </div>
                  <div class="form-group">
                    <label>Catatan untuk peserta (opsional)</label>
                    <textarea name="catatan_admin" rows="2" class="form-control" placeholder="Contoh: Harap datang ke kantor pada hari pertama pukul 08.00"></textarea>
                  </div>
                  <button type="submit" class="pd-btn pd-btn-ok"
                          onclick="return confirm('Terima pendaftar ini? Email pemberitahuan akan dikirim.')">
                    <i class="fas fa-check"></i> Terima
                  </button>
                </form>

                <div class="pd-sep">atau</div>
                @endif

                @if ($p->periode && $p->periode->penuh())
                  {{-- Kuota periode penuh: hanya tombol tolak karena kuota --}}
                  <form action="{{ route('admin.pendaftar.tolak', $p) }}" method="post" class="mb-3">
                    @csrf
                    <input type="hidden" name="karena_kuota" value="1">
                    <button type="submit" class="pd-btn pd-btn-no"
                            onclick="return confirm('Tolak karena kuota penuh? Email akan dikirim dan pendaftar diminta mendaftar di periode berikutnya.')">
                      <i class="fas fa-times"></i> Tolak: Kuota Penuh
                    </button>
                  </form>
                @else
                  {{-- Masih ada sisa kuota: tolak dengan alasan (data / berkas kurang lengkap) --}}
                  <form action="{{ route('admin.pendaftar.tolak', $p) }}" method="post" class="mb-3">
                    @csrf
                    <div class="form-group">
                      <label>Alasan penolakan (wajib diisi)</label>
                      <textarea name="catatan_admin" rows="3" class="form-control" required minlength="5" maxlength="500"
                                placeholder="Contoh: Surat pengantar belum ditandatangani dan transkrip nilai tidak terbaca.">{{ old('catatan_admin') }}</textarea>
                    </div>
                    <button type="submit" class="pd-btn pd-btn-no"
                            onclick="return confirm('Tolak pendaftaran ini? Email berisi alasan akan dikirim ke pendaftar.')">
                      <i class="fas fa-times"></i> Tolak
                    </button>
                  </form>
                @endif
              </div>
            </div>
          @endif

          @if ($p->status === 'diterima')
            <div class="pd-card">
              <div class="pd-card-head">
                <div>
                  <h3>Mentor Pembimbing</h3>
                  <small>Mentor yang memantau absensi, logbook, dan izin peserta ini</small>
                </div>
              </div>
              <div class="pd-card-body">
                <form action="{{ route('admin.pendaftar.pembimbing', $p) }}" method="post">
                  @csrf
                  <div class="form-group">
                    <select name="mentor_id" class="form-control" required>
                      <option value="">-- Pilih mentor --</option>
                      @foreach ($mentors as $m)
                        <option value="{{ $m->id }}" @selected($mentorSaatIni == $m->id)>{{ $m->name }} ({{ $m->email }})</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="text-right">
                    <button type="submit" class="pd-btn pd-btn-ok"><i class="fas fa-save"></i> Simpan Mentor</button>
                  </div>
                </form>
              </div>
            </div>
          @endif
        </div>
      </div>

    </div>
  </section>
</div>
@endsection