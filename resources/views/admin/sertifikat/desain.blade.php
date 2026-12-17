@extends('layout.master')

@section('content')
@php
  $v = fn ($kolom, $bawaan) => old($kolom, $template ? $template->{$kolom} : $bawaan);
  $hurufDipilih = $v('huruf_nama', 'serif');
@endphp
<style>
  /* Panggung pratinjau: rasio A4 landscape, sama seperti halaman PDF */
  #panggung { position: relative; width: 100%; aspect-ratio: 841.89 / 595.28; background: #e9edf3 center / 100% 100% no-repeat;
              border: 1px solid #d5dde8; border-radius: 8px; overflow: hidden; cursor: crosshair; }
  #panggung.kosong { cursor: default; display: flex; align-items: center; justify-content: center; color: #7b8798; }
  #namaPratinjau { position: absolute; width: 90.5%; text-align: center; font-weight: 700; line-height: 1.2; pointer-events: none; }
  .pratinjau-blok { position: absolute; left: 50%; transform: translateX(-50%); width: 90.5%; text-align: center; font-weight: 700; pointer-events: none; font-family: Helvetica, Arial, sans-serif; }
  .pratinjau-garis { position: absolute; border-top: 1px solid; height: 0; pointer-events: none; }
  #penandaX { position: absolute; top: 0; bottom: 0; width: 0; border-left: 1px dashed rgba(21,101,184,.45); pointer-events: none; }
</style>

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Sertifikat</h1>
        <p>
          Unggah desain kop sertifikat (logo, judul, &ldquo;Diberikan kepada&rdquo;). Sistem menuliskan sisanya otomatis:
          <b>nama peserta</b>, <b>tanggal mulai dan selesai magang</b>, <b>hasil</b>, <b>tanggal sertifikat diunduh</b>,
          serta <b>jabatan dan nama Senior Manajer</b> sesuai bidang peserta (nama Senior Manajer diisi di menu Bidang).
        </p>
      </div>

      @include('layout._flash')
      @include('admin.sertifikat._tab')

      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0 pl-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
      @endif

      <form method="POST" action="{{ route('admin.sertifikat.simpan') }}" enctype="multipart/form-data">
        @csrf
        <div class="row">

          {{-- ============ PENGATURAN ============ --}}
          <div class="col-lg-5">
            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0">1. Gambar Desain Sertifikat</h3></div>
              <div class="card-body">
                <div class="form-group">
                  <label for="nama_desain">Nama desain</label>
                  <input type="text" name="nama_desain" id="nama_desain" maxlength="100" value="{{ $v('nama_desain', 'Sertifikat Magang') }}" class="form-control" required>
                </div>

                <div class="form-group mb-0">
                  <label for="gambar">File gambar {{ $template ? '(kosongkan bila tidak diganti)' : '' }}</label>
                  <input type="file" name="gambar" id="gambar" accept=".jpg,.jpeg,.png" class="form-control-file" {{ $template ? '' : 'required' }}>
                  <small class="text-muted d-block mt-1">
                    Di Canva: <b>Bagikan &rarr; Unduh &rarr; PNG</b> (atau JPG), ukuran halaman A4 landscape. Maksimal 5 MB, 1000&times;700 sampai 5000&times;4000 px.
                    <b>Kosongkan bagian bawah judul</b> (jangan tulis nama atau tanda tangan contoh), karena sistem mencetak nama, isi, dan tanda tangan di area itu.
                  </small>
                  @if ($template)
                    <small class="d-block mt-2">
                      @if ($adaFile)
                        <i class="fas fa-check-circle text-success"></i> Saat ini: <b>{{ $template->nama_asli }}</b> ({{ $template->lebar_px }}&times;{{ $template->tinggi_px }} px)
                      @else
                        <i class="fas fa-exclamation-triangle text-danger"></i> File desain tidak ditemukan di server. Unggah ulang.
                      @endif
                    </small>
                  @endif
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0">2. Posisi dan Tampilan Teks</h3></div>
              <div class="card-body">
                <p class="text-muted small">Klik langsung di pratinjau untuk menaruh nama, atau isi angkanya. Semua teks rata tengah pada titik tengah yang dipilih.</p>

                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="pos_nama">Jarak dari atas (%)</label>
                    <input type="number" step="0.5" min="0" max="95" name="pos_nama" id="pos_nama" value="{{ $v('pos_nama', 42) }}" class="form-control" required>
                  </div>
                  <div class="form-group col-6">
                    <label for="pos_nama_x">Titik tengah dari kiri (%)</label>
                    <input type="number" step="0.5" min="0" max="100" name="pos_nama_x" id="pos_nama_x" value="{{ $v('pos_nama_x', 50) }}" class="form-control" required>
                    <small class="text-muted">50 = tepat di tengah</small>
                  </div>
                </div>
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="pos_isi">Isi sertifikat: jarak dari atas (%)</label>
                    <input type="number" step="0.5" min="0" max="95" name="pos_isi" id="pos_isi" value="{{ $v('pos_isi', 58) }}" class="form-control" required>
                    <small class="text-muted">&ldquo;Telah melaksanakan...&rdquo; sampai hasil</small>
                  </div>
                  <div class="form-group col-6">
                    <label for="pos_ttd">Tanda tangan: jarak dari atas (%)</label>
                    <input type="number" step="0.5" min="0" max="95" name="pos_ttd" id="pos_ttd" value="{{ $v('pos_ttd', 71) }}" class="form-control" required>
                    <small class="text-muted">Tanggal, jabatan, dan nama Senior Manajer</small>
                  </div>
                </div>
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="ukuran_nama">Ukuran huruf nama (pt)</label>
                    <input type="number" min="12" max="80" name="ukuran_nama" id="ukuran_nama" value="{{ $v('ukuran_nama', 36) }}" class="form-control" required>
                  </div>
                  <div class="form-group col-6">
                    <label for="ukuran_teks">Ukuran huruf isi (pt)</label>
                    <input type="number" min="8" max="24" name="ukuran_teks" id="ukuran_teks" value="{{ $v('ukuran_teks', 12) }}" class="form-control" required>
                  </div>
                </div>
                <div class="form-row">
                  <div class="form-group col-6">
                    <label for="warna">Warna huruf</label>
                    <input type="color" name="warna" id="warna" value="{{ $v('warna', '#1f2937') }}" class="form-control" style="height:38px;padding:2px;" required>
                  </div>
                </div>
                <div class="form-group">
                  <label for="huruf_nama">Jenis huruf</label>
                  <select name="huruf_nama" id="huruf_nama" class="form-control">
                    @foreach (\App\Models\SertifikatTemplate::HURUF as $kunci => $h)
                      <option value="{{ $kunci }}" data-css="{{ $h[2] }}" @selected($hurufDipilih === $kunci)>{{ $h[0] }}</option>
                    @endforeach
                  </select>
                  <small class="text-muted">Berlaku untuk nama peserta; teks lain memakai huruf Helvetica tebal. Nama panjang otomatis dikecilkan agar muat.</small>
                </div>
                <div class="form-group mb-0">
                  <label for="awalan_nomor">Awalan nomor sertifikat</label>
                  <input type="text" name="awalan_nomor" id="awalan_nomor" maxlength="30" value="{{ $v('awalan_nomor', 'SERT-PLN') }}" class="form-control" required>
                  <small class="text-muted">
                    Nomor (<code>awalan/tahun/urutan</code>, contoh <code>SERT-PLN/{{ now()->year }}/0001</code>) hanya untuk pencatatan di sistem dan <b>tidak dicetak</b> di sertifikat.
                  </small>
                </div>
              </div>
              <div class="card-footer d-flex justify-content-end align-items-center">
                @if ($template && $adaFile)
                  <a href="{{ route('admin.sertifikat.preview', ['v' => $template->updated_at->timestamp]) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary mr-2">
                    <i class="fas fa-file-pdf mr-1"></i> Buka PDF pratinjau
                  </a>
                @endif
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Desain</button>
              </div>
            </div>
          </div>

          {{-- ============ PRATINJAU LANGSUNG ============ --}}
          <div class="col-lg-7">
            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0">Pratinjau Langsung</h3></div>
              <div class="card-body">
                <div class="form-group">
                  <label for="namaContoh">Coba dengan nama</label>
                  <input type="text" id="namaContoh" class="form-control" value="Nama Lengkap Peserta Magang" maxlength="100">
                  <small class="text-muted">Isi dan tanda tangan di pratinjau memakai teks contoh. Hasil asli mengikuti data peserta dan bidangnya.</small>
                </div>

                <div id="panggung" class="{{ $template && $adaFile ? '' : 'kosong' }}"
                     @if ($template && $adaFile) style="background-image:url('{{ route('admin.sertifikat.gambar', ['v' => $template->updated_at->timestamp]) }}')" @endif>
                  <span id="teksKosong">{{ $template && $adaFile ? '' : 'Pilih gambar sertifikat untuk melihat pratinjau.' }}</span>
                  <div id="penandaX"></div>
                  <div id="namaPratinjau"></div>
                  <div class="pratinjau-garis" id="garisBawah"></div>
                  <div class="pratinjau-blok" id="isiPratinjau"></div>
                  <div class="pratinjau-blok" id="ttdPratinjau"></div>
                </div>
                <small class="text-muted d-block mt-2">
                  Pratinjau ini berubah langsung saat kamu mengubah pengaturan, tanpa perlu menyimpan. Hasil PDF akhir bisa dicek lewat tombol "Buka PDF pratinjau" setelah disimpan.
                  @if ($jumlahTerbit > 0)
                    <br><i class="fas fa-info-circle"></i> {{ $jumlahTerbit }} sertifikat sudah terbit; perubahan desain berlaku juga saat sertifikat itu dibuka lagi (nomor dan nama tetap).
                  @endif
                </small>
              </div>
            </div>
          </div>

        </div>
      </form>

    </div>
  </section>
</div>
@endsection

@section('js')
<script>
(function () {
  var LEBAR_PT = 841.89, TINGGI_PT = 595.28;
  var el = function (id) { return document.getElementById(id); };
  var panggung = el('panggung'), nama = el('namaPratinjau'), penanda = el('penandaX');
  var garisBawah = el('garisBawah'), isi = el('isiPratinjau'), ttd = el('ttdPratinjau');
  var inY = el('pos_nama'), inX = el('pos_nama_x'), inUkuran = el('ukuran_nama'), inWarna = el('warna');
  var inIsi = el('pos_isi'), inTtd = el('pos_ttd'), inTeks = el('ukuran_teks');
  var inHuruf = el('huruf_nama'), inContoh = el('namaContoh'), inFile = el('gambar');

  var TEKS_ISI = ['Telah Melaksanakan Praktek Kerja Lapangan pada PT PLN (Persero) Unit Induk Distribusi Riau dan Kepulauan Riau',
                  'Terhitung mulai tanggal 01 September 2026 sampai dengan 30 November 2026',
                  'Dengan hasil \u201CSangat Baik\u201D'];
  var TEKS_TTD = ['<div style="font-weight:400;margin-bottom:8pt">Pekanbaru, 30 November 2026</div>',
                  '<div>SENIOR MANAGER NAMA BIDANG</div>',
                  '<div>PT PLN (PERSERO) UNIT INDUK DISTRIBUSI RIAU DAN KEPULAUAN RIAU</div>',
                  '<div style="margin-top:62pt">NAMA SENIOR MANAJER</div>'];

  function gambarAda() { return !panggung.classList.contains('kosong'); }
  var angka = function (i, bawaan) { var n = parseFloat(i.value); return isFinite(n) ? n : bawaan; };

  function gambar() {
    var semua = [nama, penanda, garisBawah, isi, ttd];
    if (!gambarAda()) { semua.forEach(function (e) { e.style.display = 'none'; }); return; }
    semua.forEach(function (e) { e.style.display = ''; });

    var teks = (inContoh.value || ' ').toUpperCase();
    var panjang = teks.length;
    var faktor = panjang > 48 ? 0.55 : (panjang > 36 ? 0.7 : (panjang > 24 ? 0.85 : 1)); // sama seperti PDF
    var skala = panggung.clientWidth / LEBAR_PT;                                          // pt halaman -> px layar
    var x = angka(inX, 50), y = angka(inY, 42);
    var warna = inWarna.value;
    var ukNama = angka(inUkuran, 36) * faktor;
    var ukTeks = angka(inTeks, 12);

    nama.textContent = teks;
    nama.style.fontSize = (ukNama * skala) + 'px';
    nama.style.color = warna;
    nama.style.fontFamily = inHuruf.options[inHuruf.selectedIndex].dataset.css;
    nama.style.left = x + '%';
    nama.style.transform = 'translateX(-50%)';
    nama.style.top = y + '%';
    penanda.style.left = x + '%';

    // garis di bawah nama (jaraknya sama seperti di PDF)
    var topPx = y / 100 * panggung.clientHeight;
    garisBawah.style.width = '60%'; garisBawah.style.left = (x - 30) + '%'; garisBawah.style.borderColor = warna;
    garisBawah.style.top = (topPx + (ukNama * 1.2 + 6) * skala) + 'px';

    isi.style.left = x + '%';
    isi.style.top = angka(inIsi, 58) + '%';
    isi.style.fontSize = (ukTeks * skala) + 'px';
    isi.style.lineHeight = '1.6';
    isi.style.color = warna;
    isi.innerHTML = TEKS_ISI.join('<br>');

    ttd.style.left = x + '%';
    ttd.style.top = angka(inTtd, 71) + '%';
    ttd.style.fontSize = (ukTeks * skala) + 'px';
    ttd.style.lineHeight = '1.4';
    ttd.style.color = warna;
    ttd.innerHTML = TEKS_TTD.join('').replace(/(\d+(\.\d+)?)pt/g, function (_, n) { return (parseFloat(n) / ukTeks) + 'em'; });
  }

  // Klik di pratinjau = taruh nama di titik itu (titik tengah nama di klik, bagian atas disesuaikan)
  panggung.addEventListener('click', function (e) {
    if (!gambarAda()) return;
    var r = panggung.getBoundingClientRect();
    var xPersen = (e.clientX - r.left) / r.width * 100;
    var yPersen = (e.clientY - r.top - nama.offsetHeight / 2) / r.height * 100;
    var bulat = function (n, min, max) { return Math.min(max, Math.max(min, Math.round(n * 2) / 2)); };
    inX.value = bulat(xPersen, 0, 100);
    inY.value = bulat(yPersen, 0, 95);
    gambar();
  });

  // Gambar baru yang dipilih langsung dipratinjau (belum disimpan)
  inFile.addEventListener('change', function () {
    var f = inFile.files && inFile.files[0];
    if (!f) return;
    panggung.style.backgroundImage = "url('" + URL.createObjectURL(f) + "')";
    panggung.classList.remove('kosong');
    el('teksKosong').textContent = '';
    gambar();
  });

  ['input', 'change'].forEach(function (ev) {
    [inY, inX, inUkuran, inWarna, inHuruf, inContoh, inIsi, inTtd, inTeks].forEach(function (i) { i.addEventListener(ev, gambar); });
  });
  window.addEventListener('resize', gambar);
  gambar();
})();
</script>
@endsection
