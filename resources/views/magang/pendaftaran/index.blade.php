@extends('layout.master')

@section('tanpa_sidebar', 'ya')

@section('content')
@php
  $p        = $pendaftaran;
  $info     = $info ?? ['periode' => null, 'status' => 'dibuka', 'boleh' => true, 'berikutnya' => null];
  $editable = $p->bisaDiedit() && ($info['boleh'] || $p->status === 'ditolak');
  $status   = $p->status;

  $fieldData = ['nama_lengkap', 'jenjang', 'nim', 'institusi', 'jurusan', 'no_hp', 'alamat', 'tanggal_mulai', 'tanggal_selesai'];
  $jmlData   = 0;
  foreach ($fieldData as $f) { if (! blank($p->$f)) $jmlData++; }
  $jmlBerkas = 0;
  foreach (\App\Models\Pendaftaran::BERKAS as $k => $l) { if (! blank($p->{'berkas_'.$k})) $jmlBerkas++; }
  $totalData   = count($fieldData);
  $totalBerkas = count(\App\Models\Pendaftaran::BERKAS);
  $persen      = (int) round((($jmlData + $jmlBerkas) / max(1, $totalData + $totalBerkas)) * 100);

  $dataLengkap   = $jmlData >= $totalData;
  $berkasLengkap = $jmlBerkas >= $totalBerkas;

  $state = [1 => '', 2 => '', 3 => '', 4 => ''];
  if ($status === 'diterima') {
    $state = [1 => 'done', 2 => 'done', 3 => 'done', 4 => 'done'];
  } elseif ($status === 'ditolak') {
    $state = [1 => 'done', 2 => 'done', 3 => 'done', 4 => 'reject'];
  } elseif ($status === 'diajukan') {
    $state = [1 => 'done', 2 => 'done', 3 => 'active', 4 => ''];
  } else {
    $aktif = ! $dataLengkap ? 1 : (! $berkasLengkap ? 2 : 3);
    for ($i = 1; $i <= 4; $i++) {
      if ($i < $aktif) $state[$i] = 'done';
      elseif ($i === $aktif) $state[$i] = 'active';
    }
  }
  $labelStep = [1 => 'Isi Formulir', 2 => 'Upload Berkas', 3 => 'Verifikasi Admin', 4 => 'Hasil'];
  if ($status === 'diterima') $labelStep[4] = 'Diterima';
  if ($status === 'ditolak')  $labelStep[4] = 'Ditolak';
@endphp

<style>
  :root { --pd-blue:#1565b8; --pd-blue-dark:#0d4a8a; --pd-line:#e3e8ef; --pd-muted:#6b7a8d; --pd-green:#1f9d55; --pd-red:#b3261e; --pd-amber:#e0a100; }

  /* ===== Stepper ===== */
  .pd-stepper { display:flex; margin:6px 0 24px; padding:20px 12px 14px; background:#fff; border:1px solid var(--pd-line); border-radius:14px; box-shadow:0 2px 10px rgba(21,101,184,.05); }
  .pd-step { flex:1; text-align:center; position:relative; }
  .pd-step:not(:last-child)::after { content:''; position:absolute; top:19px; left:calc(50% + 24px); right:calc(-50% + 24px); height:3px; border-radius:3px; background:var(--pd-line); }
  .pd-step.done:not(:last-child)::after { background:var(--pd-blue); }
  .pd-dot { width:40px; height:40px; margin:0 auto 8px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:15px; background:#f1f4f8; color:#8a97a8; border:2px solid var(--pd-line); position:relative; z-index:1; }
  .pd-step.done .pd-dot   { background:var(--pd-blue); color:#fff; border-color:var(--pd-blue); }
  .pd-step.active .pd-dot { background:#fff; color:var(--pd-blue); border-color:var(--pd-blue); box-shadow:0 0 0 5px rgba(21,101,184,.15); }
  .pd-step.reject .pd-dot { background:var(--pd-red); color:#fff; border-color:var(--pd-red); }
  .pd-step span.lbl { font-size:12px; font-weight:600; color:#8a97a8; }
  .pd-step.done .lbl, .pd-step.active .lbl { color:#243447; }
  .pd-step.reject .lbl { color:var(--pd-red); }

  /* ===== Kartu status ===== */
  .pd-status { background:#fff; border:1px solid var(--pd-line); border-left:5px solid var(--pd-muted); border-radius:14px; padding:20px 22px; margin-bottom:20px; box-shadow:0 2px 10px rgba(21,101,184,.05); }
  .pd-status.s-diajukan { border-left-color:var(--pd-amber); }
  .pd-status.s-diterima { border-left-color:var(--pd-green); }
  .pd-status.s-ditolak  { border-left-color:var(--pd-red); }
  .pd-status.s-draft    { border-left-color:var(--pd-blue); }
  .pd-status h5 { font-size:15px; font-weight:700; margin:0 0 8px; }
  .pd-status p { margin:0; color:var(--pd-muted); font-size:13px; }
  .pd-progress-wrap { margin-top:16px; }
  .pd-progress-top { display:flex; justify-content:space-between; font-size:12px; color:var(--pd-muted); margin-bottom:6px; font-weight:600; }
  .pd-progress { height:10px; background:#eaf0f7; border-radius:10px; overflow:hidden; }
  .pd-progress > div { height:100%; background:linear-gradient(90deg,var(--pd-blue),#2f8be0); border-radius:10px; transition:width .4s; }

  /* ===== Section card ===== */
  .pd-card { background:#fff; border:1px solid var(--pd-line); border-radius:14px; margin-bottom:20px; overflow:hidden; box-shadow:0 2px 10px rgba(21,101,184,.05); }
  .pd-card-head { display:flex; align-items:center; gap:12px; padding:16px 22px; border-bottom:1px solid var(--pd-line); background:linear-gradient(180deg,#fafcff,#f4f8fd); }
  .pd-ico { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:rgba(21,101,184,.1); color:var(--pd-blue); font-size:15px; }
  .pd-card-head h3 { font-size:15px; font-weight:700; margin:0; color:#243447; }
  .pd-card-head small { display:block; color:var(--pd-muted); font-size:12px; margin-top:1px; }
  .pd-count { margin-left:auto; font-size:12px; font-weight:700; padding:4px 10px; border-radius:20px; background:#eef3fa; color:var(--pd-blue); white-space:nowrap; }
  .pd-count.ok { background:#e3f6ea; color:var(--pd-green); }
  .pd-card-body { padding:22px; }

  .pd-card .form-group label { font-size:13px; font-weight:600; color:#35465a; margin-bottom:5px; }
  .pd-card .form-control { border-radius:9px; border:1px solid #d5dde8; height:42px; font-size:13px; }
  .pd-card .form-control:focus { border-color:var(--pd-blue); box-shadow:0 0 0 3px rgba(21,101,184,.13); }
  .pd-card .form-control:disabled { background:#f4f6f9; color:#6b7a8d; }

  /* ===== Upload ===== */
  .pd-file { border:2px dashed #cbd6e4; border-radius:12px; padding:14px 16px; background:#fafcff; height:100%; transition:.2s; }
  .pd-file:hover { border-color:var(--pd-blue); background:#f3f8ff; }
  .pd-file.has { border-style:solid; border-color:#bfe5cc; background:#f6fdf8; }
  .pd-file-title { font-size:13px; font-weight:700; color:#243447; margin-bottom:8px; display:flex; align-items:center; gap:8px; }
  .pd-file-title i { color:var(--pd-blue); }
  .pd-file input[type=file] { width:100%; font-size:12px; }
  .pd-file input[type=file]::file-selector-button { border:0; background:var(--pd-blue); color:#fff; padding:6px 14px; border-radius:7px; margin-right:10px; font-weight:600; cursor:pointer; }
  .pd-file input[type=file]::file-selector-button:hover { background:var(--pd-blue-dark); }
  .pd-file-state { font-size:12px; margin-top:8px; }
  .pd-hint { display:flex; gap:8px; align-items:flex-start; background:#eef5fd; border:1px solid #d3e4f7; color:#2a5a8f; border-radius:10px; padding:10px 14px; font-size:13px; margin-bottom:18px; }

  /* ===== Aksi ===== */
  .pd-actions { position:static; display:flex; gap:10px; justify-content:flex-end; align-items:center; flex-wrap:wrap; padding:14px 20px; margin-bottom:20px; background:#fff; border:1px solid var(--pd-line); border-radius:14px; box-shadow:0 2px 10px rgba(21,101,184,.05); }
  .pd-actions .info { margin-right:auto; font-size:13px; color:var(--pd-muted); }
  .pd-actions .btn { border-radius:10px; padding:9px 20px; font-weight:600; transform:none !important; transition:none !important; }
  .pd-actions .btn:hover, .pd-actions .btn:focus, .pd-actions .btn:active { transform:none !important; }

  @media (max-width: 576px) {
    .pd-stepper { padding:14px 4px 10px; }
    .pd-step span.lbl { font-size:11px; }
    .pd-dot { width:34px; height:34px; font-size:13px; }
    .pd-step:not(:last-child)::after { top:16px; left:calc(50% + 20px); right:calc(-50% + 20px); }
    .pd-card-body { padding:16px; }
    .pd-actions .info { width:100%; }
  }
</style>

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container">

      <div class="welcome">
        <h1>Pendaftaran Magang</h1>
        <p>Lengkapi formulir dan unggah berkas persyaratan untuk mengikuti magang di PLN UID RKR</p>
      </div>

      @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif
      @if (session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
      @endif

      {{-- Status periode & kuota + pengumuman dari admin --}}
      @include('magang.pendaftaran._info_periode')
      @include('layout._pengumuman_popup', ['daftar' => $pengumumans ?? [], 'kunciPopup' => 'pendaftar'])

      {{-- Tahapan --}}
      <div class="pd-stepper">
        @foreach ($labelStep as $no => $teks)
          <div class="pd-step {{ $state[$no] }}">
            <div class="pd-dot">
              @if ($state[$no] === 'done')
                <i class="fas fa-check"></i>
              @elseif ($state[$no] === 'reject')
                <i class="fas fa-times"></i>
              @else
                {{ $no }}
              @endif
            </div>
            <span class="lbl">{{ $teks }}</span>
          </div>
        @endforeach
      </div>

      {{-- Status --}}
      <div class="pd-status s-{{ $status }}">
        <h5>
          Status Pendaftaran:
          <span class="badge badge-{{ $p->statusBadge() }}">{{ $p->statusLabel() }}</span>
        </h5>

        @if ($status === 'draft')
          <p>Lengkapi formulir dan berkas di bawah, lalu klik <b>Ajukan Pendaftaran</b>.</p>
        @elseif ($status === 'diajukan')
          <p>
            Pendaftaran diajukan pada {{ $p->diajukan_at?->translatedFormat('d F Y H:i') }}.
            Mohon tunggu verifikasi dari admin. Hasilnya akan dikirim ke email Anda.
          </p>
        @elseif ($status === 'diterima')
          <p class="text-success mb-2" style="font-weight:600">Selamat, pendaftaran Anda diterima! 🎉</p>
          @if ($p->catatan_admin)
            <p class="mb-3"><b>Catatan admin:</b> {{ $p->catatan_admin }}</p>
          @endif
          <a href="/dashboard" class="btn btn-primary mt-1" style="border-radius:10px">Masuk ke Dashboard Magang</a>
        @elseif ($status === 'ditolak')
          <div class="alert alert-danger mb-2">
            <b>Alasan penolakan:</b> {{ $p->catatan_admin }}
          </div>
          <p>Perbaiki data/berkas yang diminta, lalu ajukan ulang.</p>
        @endif

        @if ($editable)
          <div class="pd-progress-wrap">
            <div class="pd-progress-top">
              <span>Kelengkapan pendaftaran</span>
              <span>{{ $persen }}%</span>
            </div>
            <div class="pd-progress"><div style="width: {{ $persen }}%"></div></div>
          </div>
        @endif
      </div>

      {{-- Formulir --}}
      <form action="{{ route('pendaftaran.simpan') }}" method="post" enctype="multipart/form-data">
        @csrf

        @if ($errors->any())
          <div class="alert alert-danger">
            <b>Periksa kembali isian Anda:</b>
            <ul class="mb-0 pl-3">
              @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
          </div>
        @endif

        {{-- Data diri --}}
        <div class="pd-card">
          <div class="pd-card-head">
            <div class="pd-ico"><i class="fas fa-id-card"></i></div>
            <div>
              <h3>Data Diri &amp; Magang</h3>
              <small>Isi sesuai identitas dan rencana periode magang Anda</small>
            </div>
            <span class="pd-count {{ $dataLengkap ? 'ok' : '' }}">{{ $jmlData }}/{{ $totalData }} terisi</span>
          </div>
          <div class="pd-card-body">
            <div class="row">
              <div class="col-md-6 form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" id="f_nama" class="form-control" placeholder="Nama sesuai KTP / kartu pelajar / KTM"
                       value="{{ old('nama_lengkap', $p->nama_lengkap ?? auth()->user()->name) }}" @disabled(! $editable)>
              </div>
              <div class="col-md-6 form-group">
                <label>Jenjang Pendidikan</label>
                <select name="jenjang" id="f_jenjang" class="form-control" @disabled(! $editable)>
                  <option value="">-- Pilih jenjang --</option>
                  @foreach (\App\Models\Pendaftaran::JENJANG as $kunci => $teks)
                    <option value="{{ $kunci }}" @selected(old('jenjang', $p->jenjang) === $kunci)>{{ $teks }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 form-group">
                <label id="l_nim">NIM / NIS</label>
                <input type="text" name="nim" id="f_nim" class="form-control" placeholder="Nomor induk"
                       value="{{ old('nim', $p->nim) }}" @disabled(! $editable)>
              </div>
              <div class="col-md-6 form-group">
                <label id="l_institusi">Nama Sekolah / Kampus</label>
                <input type="text" name="institusi" id="f_institusi" class="form-control" placeholder="Nama sekolah / kampus"
                       value="{{ old('institusi', $p->institusi) }}" @disabled(! $editable)>
              </div>
              <div class="col-md-6 form-group">
                <label id="l_jurusan">Jurusan / Program Studi</label>
                <input type="text" name="jurusan" id="f_jurusan" class="form-control" placeholder="Jurusan / kompetensi keahlian / program studi"
                       value="{{ old('jurusan', $p->jurusan) }}" @disabled(! $editable)>
              </div>
              <div class="col-md-6 form-group">
                <label>Nomor HP</label>
                <input type="text" name="no_hp" class="form-control" placeholder="Nomor saat ini"
                       value="{{ old('no_hp', $p->no_hp) }}" @disabled(! $editable)>
              </div>
              <div class="col-md-6 form-group">
                <label>Alamat</label>
                <input type="text" name="alamat" class="form-control" placeholder="Alamat tinggal saat ini"
                       value="{{ old('alamat', $p->alamat) }}" @disabled(! $editable)>
              </div>
              <div class="col-md-6 form-group">
                <label>Tanggal Mulai Magang</label>
                <input type="date" name="tanggal_mulai" class="form-control"
                       value="{{ old('tanggal_mulai', $p->tanggal_mulai?->format('Y-m-d')) }}" @disabled(! $editable)>
              </div>
              <div class="col-md-6 form-group">
                <label>Tanggal Selesai Magang</label>
                <input type="date" name="tanggal_selesai" class="form-control"
                       value="{{ old('tanggal_selesai', $p->tanggal_selesai?->format('Y-m-d')) }}" @disabled(! $editable)>
              </div>
            </div>
          </div>
        </div>

        {{-- Berkas --}}
        <div class="pd-card">
          <div class="pd-card-head">
            <div class="pd-ico"><i class="fas fa-file-upload"></i></div>
            <div>
              <h3>Upload Berkas</h3>
              <small>Unggah semua berkas persyaratan</small>
            </div>
            <span class="pd-count {{ $berkasLengkap ? 'ok' : '' }}">{{ $jmlBerkas }}/{{ $totalBerkas }} terunggah</span>
          </div>
          <div class="pd-card-body">
            <div class="pd-hint">
              <i class="fas fa-info-circle mt-1"></i>
              <div>Format <b>PDF</b> (pas foto: <b>JPG/PNG</b>), maksimal <b>2 MB</b> per berkas.</div>
            </div>
            <div class="row">
              @foreach (\App\Models\Pendaftaran::BERKAS as $key => $label)
                @php $kolom = "berkas_$key"; @endphp
                <div class="col-md-6 mb-3">
                  <div class="pd-file {{ $p->$kolom ? 'has' : '' }}">
                    <div class="pd-file-title">
                      <i class="{{ $key === 'foto' ? 'far fa-image' : 'far fa-file-pdf' }}"></i>
                      <span data-lbl-berkas="{{ $key }}">{{ $label }}</span>
                    </div>

                    @if ($editable)
                      <input type="file" name="{{ $kolom }}" class="js-file"
                             accept="{{ $key === 'foto' ? '.jpg,.jpeg,.png' : '.pdf' }}">
                    @endif

                    @if ($p->$kolom)
                      <div class="pd-file-state">
                        <i class="fas fa-check-circle text-success"></i>
                        <span class="text-success" style="font-weight:600">Sudah diunggah</span> —
                        <a href="{{ route('berkas.lihat', [$p->id, $key]) }}" target="_blank">Lihat</a>
                        @if ($editable) <span class="text-muted">(pilih file baru untuk mengganti)</span> @endif
                      </div>
                    @else
                      <div class="pd-file-state text-muted">Belum ada berkas</div>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>

        @if ($editable)
          <div class="pd-actions">
            <div class="info">
              @if ($info['boleh'])
                <i class="far fa-clock mr-1"></i> Simpan sebagai draft dulu kalau belum lengkap.
              @else
                <i class="fas fa-info-circle mr-1"></i>
                Anda tetap bisa memperbaiki data dan berkas sekarang. Tombol ajukan ulang muncul saat periode pendaftaran dibuka.
              @endif
            </div>

            <button type="submit" name="aksi" value="draft" class="btn btn-outline-primary">
              <i class="far fa-save mr-1"></i> {{ $status === 'ditolak' ? 'Simpan Perubahan' : 'Simpan Draft' }}
            </button>

            @if ($info['boleh'])
              <button type="submit" name="aksi" value="ajukan" class="btn btn-primary"
                      onclick="return confirm('Ajukan pendaftaran sekarang? Setelah diajukan, data tidak bisa diubah sampai ada hasil verifikasi.')">
                <i class="far fa-paper-plane mr-1"></i> Ajukan Pendaftaran
              </button>
            @endif
          </div>
        @endif
      </form>

    </div>
  </section>
</div>
@endsection

@section('js')
<script>
  document.querySelectorAll('.js-file').forEach(function (input) {
    input.addEventListener('change', function () {
      var kotak = input.closest('.pd-file');
      var info  = kotak.querySelector('.pd-file-state');
      if (input.files.length) {
        var kb = Math.round(input.files[0].size / 1024);
        info.innerHTML = '<i class="fas fa-paperclip text-primary"></i> ' +
          input.files[0].name + ' <span class="text-muted">(' + kb + ' KB) belum disimpan</span>';
        if (input.files[0].size > 2 * 1024 * 1024) {
          info.innerHTML += '<div class="text-danger mt-1">Ukuran melebihi 2 MB.</div>';
        }
      }
    });
  });

  // ---- Label formulir menyesuaikan jenjang (SMK / SMA sederajat atau Mahasiswa) ----
  (function () {
    var pilih = document.getElementById('f_jenjang');
    if (!pilih) return;
    var teks = {
      smk: {
        nim: 'NIS / NISN', nimPh: 'Nomor induk siswa',
        inst: 'Nama Sekolah', instPh: 'Contoh: SMK Negeri 1 Pekanbaru',
        jur: 'Jurusan / Kompetensi Keahlian', jurPh: 'Contoh: Teknik Instalasi Tenaga Listrik',
        berkas: { transkrip: 'Rapor (semester terakhir)', surat_pengantar: 'Surat Pengantar dari Sekolah' }
      },
      kuliah: {
        nim: 'NIM', nimPh: 'Nomor induk mahasiswa',
        inst: 'Nama Kampus / Universitas', instPh: 'Contoh: Universitas Riau',
        jur: 'Program Studi / Jurusan', jurPh: 'Contoh: Teknik Elektro',
        berkas: { transkrip: 'Transkrip Nilai', surat_pengantar: 'Surat Pengantar dari Kampus' }
      },
      '': {
        nim: 'NIM / NIS', nimPh: 'Nomor induk',
        inst: 'Nama Sekolah / Kampus', instPh: 'Nama sekolah / kampus',
        jur: 'Jurusan / Program Studi', jurPh: 'Jurusan / kompetensi keahlian / program studi',
        berkas: null
      }
    };
    var asli = {};
    document.querySelectorAll('[data-lbl-berkas]').forEach(function (el) { asli[el.dataset.lblBerkas] = el.textContent; });

    function terapkan() {
      var t = teks[pilih.value] || teks[''];
      document.getElementById('l_nim').textContent = t.nim;
      document.getElementById('f_nim').placeholder = t.nimPh;
      document.getElementById('l_institusi').textContent = t.inst;
      document.getElementById('f_institusi').placeholder = t.instPh;
      document.getElementById('l_jurusan').textContent = t.jur;
      document.getElementById('f_jurusan').placeholder = t.jurPh;
      document.querySelectorAll('[data-lbl-berkas]').forEach(function (el) {
        var k = el.dataset.lblBerkas;
        el.textContent = (t.berkas && t.berkas[k]) ? t.berkas[k] : asli[k];
      });
    }
    pilih.addEventListener('change', terapkan);
    terapkan();
  })();
</script>
@endsection