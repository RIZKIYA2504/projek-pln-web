@extends('layout.master')

@section('content')
@php
    $profilMagang = $profilMagang ?? null;
    $absensiHariIni = $absensiHariIni ?? null;
    $pengajuanHariIni = $pengajuanHariIni ?? null;
    $sudahIsiLogbook = $sudahIsiLogbook ?? false;

    $dibatasiIzinSakit = !empty($pengajuanHariIni);

    // IDENTITAS PESERTA
    $nama = auth()->user()?->name ?? 'Peserta Magang';
    $namaDepan = \Illuminate\Support\Str::before($nama, ' ');

    $tanggalMulai = $profilMagang?->tgl_mulai;
    $tanggalSelesai = $profilMagang?->tgl_selesai;

    // WAKTU DAN ZONA WAKTU
    $zonaWaktu = $konfigurasi->zona_waktu ?? 'Asia/Jakarta';
    $waktu = now($zonaWaktu);

    $jam = $waktu->hour;
    $jamSekarang = $waktu->format('H:i');
    $hari = $waktu->dayOfWeekIso;

    // JADWAL KERJA SENIN - JUMAT
    $hariKerja = $hari >= 1 && $hari <= 5;

    // DI LUAR MASA MAGANG (belum mulai / sudah selesai): absen ditutup. Server juga menolaknya.
    // $pesanMasa dihitung di LayananMagang::dataAbsensiHariIni()
    $pesanMasa = $pesanMasa ?? null;
    $diLuarMasa = $pesanMasa !== null;
    // $profilMagang di sini baris DB::table (stdClass), bukan model, jadi dibandingkan lewat tanggalnya langsung
    $sudahBerakhir = $diLuarMasa
        && $tanggalSelesai
        && $waktu->toDateString() > \Carbon\Carbon::parse($tanggalSelesai)->toDateString();

    // JAM MASUK
    $batasMasuk = substr($konfigurasi->jam_masuk, 0, 5);

    // JAM KELUAR (Jumat berbeda)
    $jamKeluarKonfigurasi = $hari === 5
        ? $konfigurasi->jam_keluar_jumat
        : $konfigurasi->jam_keluar;

    $batasKeluar = substr($jamKeluarKonfigurasi, 0, 5);

    // STATUS ABSENSI
    $jamKeluarAktual = $absensiHariIni?->jam_keluar;

    $sudahMasuk = !empty($absensiHariIni?->jam_masuk);
    $sudahKeluar = !empty($jamKeluarAktual);

    // ABSEN MASUK: boleh kapan saja pada hari kerja. Sampai tepat jam masuk = hadir, lewat dari itu = terlambat.
    $bolehMasuk = $hariKerja
        && ! $diLuarMasa
        && !$sudahMasuk
        && !$dibatasiIzinSakit;

    // STATUS TERLAMBAT
    $terlambat = $hariKerja
        && ! $diLuarMasa
        && !$sudahMasuk
        && $jamSekarang > $batasMasuk
        && !$dibatasiIzinSakit;

    // ABSEN KELUAR
    $bolehKeluar = $hariKerja
        && ! $diLuarMasa
        && $jamSekarang >= $batasKeluar
        && $sudahMasuk
        && !$sudahKeluar
        && !$dibatasiIzinSakit;

    // SAPAAN
    $sapaan = $jam < 11
        ? 'Selamat pagi'
        : ($jam < 15
            ? 'Selamat siang'
            : ($jam < 18
                ? 'Selamat sore'
                : 'Selamat malam'));

    // PESAN DASHBOARD
    if ($diLuarMasa) {
        $pesan = $sudahBerakhir
            ? 'Masa magang kamu sudah berakhir, jadi absensi sudah ditutup. Terima kasih atas kerja samamu!'
            : $pesanMasa . ' Absensi dibuka saat masa magang dimulai.';
    } elseif (!$hariKerja) {
        $pesan = 'Tidak ada jadwal absensi pada akhir pekan. Selamat beristirahat!';
    } elseif ($dibatasiIzinSakit) {
        $pesan = 'Pengajuan '
            . strtolower($pengajuanHariIni->jenis)
            . ' kamu telah disetujui. Tidak perlu melakukan absensi hari ini.';
    } elseif (!$sudahMasuk && $terlambat) {
        $pesan = 'Kamu belum melakukan absensi masuk. Segera lakukan absensi, status akan tercatat terlambat.';
    } elseif (!$sudahMasuk) {
        $pesan = 'Awali harimu dengan absen masuk. Semangat menjalani magang di PLN!';
    } elseif (!$sudahKeluar) {
        $pesan = 'Kamu sudah absen masuk. Saat absen keluar, kamu akan diminta mengisi logbook kegiatan hari ini.';
    } else {
        $pesan = 'Absensi hari ini sudah lengkap. Terima kasih dan sampai jumpa besok!';
    }
@endphp

@php
  // Status singkat hari ini (chip di panel jam)
  if ($diLuarMasa) {
    [$chipKelas, $chipTeks] = ['', $sudahBerakhir ? 'Magang selesai' : 'Magang belum mulai'];
  } elseif (! $hariKerja) {
    [$chipKelas, $chipTeks] = ['', 'Akhir pekan'];
  } elseif ($dibatasiIzinSakit) {
    [$chipKelas, $chipTeks] = ['info', ucfirst($pengajuanHariIni->jenis).' disetujui'];
  } elseif ($sudahKeluar) {
    [$chipKelas, $chipTeks] = ['ok', 'Absensi selesai'];
  } elseif ($sudahMasuk) {
    [$chipKelas, $chipTeks] = ['ok', 'Sudah absen masuk'];
  } elseif ($terlambat) {
    [$chipKelas, $chipTeks] = ['bad', 'Belum absen, terlambat'];
  } else {
    [$chipKelas, $chipTeks] = ['warn', 'Belum absen'];
  }

  // Tiga langkah absensi: selesai / aktif (giliran berikutnya) / menunggu
  $aktifHariIni = $hariKerja && ! $dibatasiIzinSakit && ! $diLuarMasa;
  $langkah1 = $sudahMasuk ? 'selesai' : ($aktifHariIni ? 'aktif' : '');
  $langkah2 = $sudahIsiLogbook ? 'selesai' : (($sudahMasuk && $aktifHariIni) ? 'aktif' : '');
  $langkah3 = $sudahKeluar ? 'selesai' : (($sudahMasuk && $aktifHariIni) ? 'aktif' : '');

  $fmtJam  = fn ($v) => \Carbon\Carbon::parse($v)->format('H:i');
  $statusMasuk = strtolower((string) ($absensiHariIni->status ?? ''));
  $masaMagang = ($tanggalMulai && $tanggalSelesai)
      ? \Carbon\Carbon::parse($tanggalMulai)->format('d/m/Y').' - '.\Carbon\Carbon::parse($tanggalSelesai)->format('d/m/Y')
      : null;
  $namaLokasi = $konfigurasi->nama_lokasi;
  $radius = (int) $konfigurasi->radius_meter;
@endphp

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Absensi Harian</h1>
        <p>{{ $pesan }}</p>
      </div>

      @include('layout._flash')

      <div class="row">

        {{-- PANEL JAM + TOMBOL ABSEN + LANGKAH --}}
        <div class="col-lg-7">
          <div class="card abs-utama">

            <div class="abs-jam">
              <span class="abs-chip {{ $chipKelas }}"><i></i> {{ $chipTeks }}</span>
              <div class="abs-label">Waktu sekarang ({{ $zonaWaktu === 'Asia/Jakarta' ? 'WIB' : $zonaWaktu }})</div>
              <div id="jam-digital" class="abs-angka">--:--:--</div>
              <div id="tanggal-digital" class="abs-tanggal">Memuat tanggal...</div>
              <div class="abs-lokasi"><i class="fas fa-map-marker-alt"></i> {{ $namaLokasi }}, radius {{ $radius }} meter</div>
            </div>

            <div class="card-body">

              @if ($terlambat)
                <div class="alert alert-warning">
                  <b>Perhatian!</b> Kamu belum absen masuk dan sudah melewati jadwal masuk pukul
                  {{ $batasMasuk }} WIB. Tetap lakukan absensi, status akan tercatat terlambat.
                </div>
              @endif

              {{-- Data kantor untuk JavaScript --}}
              <div id="gps-config" hidden
                   data-lat="{{ (float) $konfigurasi->latitude }}"
                   data-lng="{{ (float) $konfigurasi->longitude }}"
                   data-radius="{{ $radius }}"
                   data-nama="{{ $namaLokasi }}"></div>

              {{-- Hasil pemeriksaan GPS --}}
              <div id="gps-info" class="alert text-left" style="display:none" role="status"></div>

              @if ($diLuarMasa)
                <button type="button" class="btn btn-secondary btn-lg btn-block" disabled>
                  <i class="fas fa-lock mr-1"></i> {{ $sudahBerakhir ? 'Masa Magang Sudah Berakhir' : 'Masa Magang Belum Dimulai' }}
                </button>
                <small class="text-muted d-block text-center mt-2">{{ $pesanMasa }} Absensi tidak tersedia di luar masa magang.</small>

              @elseif (! $hariKerja)
                <button type="button" class="btn btn-secondary btn-lg btn-block" disabled>
                  <i class="fas fa-calendar-times mr-1"></i> Tidak Ada Jadwal Absensi
                </button>

              @elseif ($dibatasiIzinSakit)
                <button type="button" class="btn btn-secondary btn-lg btn-block" disabled>
                  <i class="fas fa-ban mr-1"></i> Absensi Tidak Tersedia
                </button>
                <small class="text-muted d-block text-center mt-2">
                  Pengajuan {{ strtolower($pengajuanHariIni->jenis) }} kamu telah disetujui.
                </small>

              @elseif (! $sudahMasuk)
                <form method="POST" action="{{ route('magang.absensi.masuk') }}" class="form-absensi-lokasi">
                  @csrf
                  <input type="hidden" name="latitude">
                  <input type="hidden" name="longitude">
                  <button type="submit" class="btn btn-success btn-lg btn-block">
                    <i class="fas fa-sign-in-alt mr-1"></i> Absen Masuk
                  </button>
                </form>
                <small class="text-muted d-block text-center mt-2">Batas tepat waktu pukul {{ $batasMasuk }} WIB.</small>

              @elseif (! $sudahKeluar)
                @if (! $bolehKeluar)
                  <button type="button" class="btn btn-secondary btn-lg btn-block" disabled>
                    <i class="fas fa-clock mr-1"></i> Belum Waktunya Absen Keluar
                  </button>
                  <small class="text-muted d-block text-center mt-2">
                    Absen keluar dapat dilakukan mulai pukul {{ $batasKeluar }} WIB.
                  </small>
                @else
                  {{-- Klik Absen Keluar -> form logbook muncul -> setelah dikirim, absen keluar tercatat --}}
                  <form method="POST" action="{{ route('magang.absensi.keluar') }}" enctype="multipart/form-data" class="form-absensi-lokasi" id="formKeluar">
                    @csrf
                    <input type="hidden" name="latitude">
                    <input type="hidden" name="longitude">
                    @if ($sudahIsiLogbook)
                      <button type="submit" class="btn btn-danger btn-lg btn-block">
                        <i class="fas fa-sign-out-alt mr-1"></i> Absen Keluar
                      </button>
                    @else
                      <button type="button" class="btn btn-danger btn-lg btn-block" data-toggle="modal" data-target="#modalLogbook">
                        <i class="fas fa-sign-out-alt mr-1"></i> Absen Keluar
                      </button>
                    @endif
                  </form>
                  <small class="text-muted d-block text-center mt-2">
                    @if ($sudahIsiLogbook)
                      Logbook hari ini sudah kamu isi, jadi absen keluar langsung tercatat.
                    @else
                      Kamu akan mengisi logbook kegiatan hari ini. Absen keluar tercatat setelah logbook dikirim.
                    @endif
                  </small>
                @endif

              @else
                <button type="button" class="btn btn-outline-success btn-lg btn-block" disabled>
                  <i class="fas fa-check-circle mr-1"></i> Absensi Hari Ini Selesai
                </button>
              @endif

              {{-- Langkah absensi hari ini --}}
              <ol class="abs-langkah">
                <li class="{{ $langkah1 }}">
                  <span class="abs-bulat">@if ($sudahMasuk)<i class="fas fa-check"></i>@else 1 @endif</span>
                  <b>Absen Masuk</b>
                  <small>
                    @if ($sudahMasuk)
                      {{ $fmtJam($absensiHariIni->jam_masuk) }} WIB
                      @if ($statusMasuk === 'terlambat') <br><span class="badge badge-warning mt-1">Terlambat</span> @endif
                    @else
                      Batas {{ $batasMasuk }}
                    @endif
                  </small>
                </li>
                <li class="{{ $langkah3 }}">
                  <span class="abs-bulat">@if ($sudahKeluar)<i class="fas fa-check"></i>@else 2 @endif</span>
                  <b>Absen Keluar &amp; Logbook</b>
                  <small>{{ $sudahKeluar ? $fmtJam($jamKeluarAktual).' WIB' : 'Jadwal '.$batasKeluar }}</small>
                </li>
              </ol>

            </div>
          </div>
        </div>

        {{-- JADWAL & KETENTUAN --}}
        <div class="col-lg-5">

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Jadwal dan Lokasi</h3></div>
            <div class="card-body py-2">
              <div class="abs-item">
                <span class="abs-ikon"><i class="fas fa-sign-in-alt"></i></span>
                <div><small>Jam masuk</small><b>{{ $batasMasuk }} WIB</b></div>
              </div>
              <div class="abs-item">
                <span class="abs-ikon"><i class="fas fa-sign-out-alt"></i></span>
                <div><small>Jam keluar {{ $hari === 5 ? '(hari Jumat)' : '' }}</small><b>{{ $batasKeluar }} WIB</b></div>
              </div>
              <div class="abs-item">
                <span class="abs-ikon"><i class="fas fa-map-marker-alt"></i></span>
                <div><small>Lokasi absensi</small><b>{{ $namaLokasi }}</b><small>Radius {{ $radius }} meter</small></div>
              </div>
              @if ($masaMagang)
                <div class="abs-item">
                  <span class="abs-ikon"><i class="fas fa-calendar-alt"></i></span>
                  <div><small>Masa magang</small><b>{{ $masaMagang }}</b></div>
                </div>
              @endif
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Ketentuan Absensi</h3></div>
            <div class="card-body">
              <ul class="abs-aturan">
                <li>Absen masuk bisa dilakukan sebelum jam masuk. Sampai pukul {{ $batasMasuk }} WIB tercatat hadir, lewat dari itu tercatat terlambat.</li>
                <li>Saat absen keluar, isi logbook kegiatan hari ini (foto kegiatan wajib). Absen keluar tercatat setelah logbook dikirim.</li>
                <li>Absen keluar dapat dilakukan mulai pukul {{ $batasKeluar }} WIB.</li>
                <li>Absensi hanya bisa dilakukan di area {{ $namaLokasi }}. Aktifkan GPS dan izinkan akses lokasi.</li>
                <li>Jika izin atau sakit sudah disetujui mentor, kamu tidak perlu absen pada hari itu.</li>
              </ul>
            </div>
          </div>

        </div>
      </div>

    </div>
  </section>
</div>

{{-- ============ Form logbook saat absen keluar ============ --}}
{{-- Isian memakai atribut form="formKeluar" supaya terkirim bersama absen keluar, dan modal tetap di luar area konten agar tampil benar. --}}
<div class="modal fade" id="modalLogbook" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-book mr-1 text-primary"></i> Logbook Kegiatan Hari Ini</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="chip-info mb-3">
          <i class="fas fa-info-circle"></i> Isi logbook dulu. Setelah dikirim, absen keluar kamu otomatis tercatat.
        </div>

        <div id="logbookPesan" class="alert alert-danger" style="display:none"></div>
        @if ($errors->any())
          <div class="alert alert-danger">
            <ul class="mb-0 pl-3">
              @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
          </div>
        @endif

        <div class="form-group">
          <label>Tanggal kegiatan</label>
          <input type="text" class="form-control" value="{{ now('Asia/Jakarta')->format('d/m/Y') }}" readonly style="background:#f4f6f9; cursor:not-allowed;">
          <small class="text-muted"><i class="fas fa-lock mr-1"></i> Dikunci hari ini.</small>
        </div>

        <div class="row">
          <div class="col-6">
            <div class="form-group">
              <label for="lb_jam_mulai">Jam mulai</label>
              <input type="time" form="formKeluar" name="jam_mulai" id="lb_jam_mulai" value="{{ old('jam_mulai') }}" class="form-control" required>
            </div>
          </div>
          <div class="col-6">
            <div class="form-group">
              <label for="lb_jam_selesai">Jam selesai</label>
              <input type="time" form="formKeluar" name="jam_selesai" id="lb_jam_selesai" value="{{ old('jam_selesai') }}" class="form-control" required>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label for="lb_aktivitas">Nama aktivitas</label>
          <textarea form="formKeluar" name="nama_aktivitas" id="lb_aktivitas" rows="3" maxlength="5000" class="form-control"
                    placeholder="Jelaskan kegiatan yang dilakukan (minimal 5 karakter)" required>{{ old('nama_aktivitas') }}</textarea>
        </div>

        <div class="form-group">
          <label for="lb_pic">Nama PIC</label>
          <input type="text" form="formKeluar" name="nama_pic" id="lb_pic" value="{{ old('nama_pic') }}" maxlength="100" class="form-control"
                 placeholder="Nama penanggung jawab / pembimbing kegiatan" required>
        </div>

        <div class="form-group mb-0">
          <label for="lb_foto">Foto kegiatan <span class="text-danger">*</span></label>
          <input type="file" form="formKeluar" name="foto" id="lb_foto" data-maks-mb="10" accept=".jpg,.jpeg,.png,.webp" class="form-control-file" required>
          <small class="text-muted">JPG, PNG, atau WEBP. Maksimal 10 MB.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
        <button type="submit" form="formKeluar" class="btn btn-danger" id="btnKirimLogbook">
          <i class="fas fa-sign-out-alt mr-1"></i> Simpan Logbook &amp; Absen Keluar
        </button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('js')
<script>
(function () {
  function initAbsensi() {
    var cfg = document.getElementById('gps-config');
    var LAT = cfg ? parseFloat(cfg.dataset.lat) : 0;
    var LNG = cfg ? parseFloat(cfg.dataset.lng) : 0;
    var RADIUS = cfg ? parseFloat(cfg.dataset.radius) : 0;
    var NAMA = cfg ? cfg.dataset.nama : 'kantor';
    var info = document.getElementById('gps-info');
    var sibuk = false;
    var timer = null;

    function tampil(pesan, tipe, durasi) {
      if (!info) return;
      info.className = 'alert text-left alert-' + tipe;
      info.textContent = pesan;
      info.style.display = 'block';
      clearTimeout(timer);
      if (durasi > 0) { timer = setTimeout(function () { info.style.display = 'none'; }, durasi); }
    }

    function jarak(lat1, lng1, lat2, lng2) {
      var R = 6371000, rad = function (n) { return n * Math.PI / 180; };
      var dLat = rad(lat2 - lat1), dLng = rad(lng2 - lng1);
      var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
      a = Math.min(1, Math.max(0, a));
      return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function periksa(callback) {
      if (sibuk) { callback({ ok: false, pesan: 'Pemeriksaan GPS sedang berlangsung.' }); return; }
      if (!navigator.geolocation) { callback({ ok: false, pesan: 'Browser tidak mendukung GPS.' }); return; }
      sibuk = true;
      tampil('Memeriksa lokasi GPS... izinkan akses lokasi jika diminta.', 'info', 0);
      navigator.geolocation.getCurrentPosition(function (pos) {
        sibuk = false;
        var lat = pos.coords.latitude, lng = pos.coords.longitude;
        var d = jarak(LAT, LNG, lat, lng);
        if (d <= RADIUS) {
          callback({ ok: true, latitude: lat, longitude: lng, pesan: 'Lokasi sesuai. Kamu berada di area ' + NAMA + '.' });
        } else {
          callback({ ok: false, pesan: 'Lokasi tidak sesuai. Kamu berjarak ' + Math.round(d) + ' meter dari ' + NAMA + ' (maksimal ' + RADIUS + ' meter).' });
        }
      }, function (err) {
        sibuk = false;
        var pesan = 'GPS gagal dideteksi. Absensi tidak dapat diproses.';
        if (err.code === 1) pesan = 'Izin lokasi ditolak. Aktifkan izin lokasi situs ini di browser.';
        else if (err.code === 2) pesan = 'Lokasi tidak tersedia. Aktifkan layanan lokasi perangkat.';
        else if (err.code === 3) pesan = 'Waktu deteksi GPS habis. Periksa sinyal lalu coba lagi.';
        callback({ ok: false, pesan: pesan });
      }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    }

    if (document.querySelector('.form-absensi-lokasi')) {
      periksa(function (h) { tampil(h.pesan, h.ok ? 'success' : 'danger', h.ok ? 4500 : 8000); });
    }

    document.querySelectorAll('.form-absensi-lokasi').forEach(function (form) {
      var tombol = form.querySelector('button[type="submit"]');
      var inLat = form.querySelector('[name="latitude"]');
      var inLng = form.querySelector('[name="longitude"]');
      if (!tombol || !inLat || !inLng) return;
      var proses = false, teksAwal = tombol.innerHTML;

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (proses || tombol.disabled) return;
        proses = true;
        tombol.disabled = true;
        tombol.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa GPS...';
        periksa(function (h) {
          if (!h.ok) {
            proses = false; tombol.disabled = false; tombol.innerHTML = teksAwal;
            tampil(h.pesan, 'danger', 8000);
            return;
          }
          inLat.value = h.latitude; inLng.value = h.longitude;
          tombol.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim absensi...';
          HTMLFormElement.prototype.submit.call(form);
        });
      });
    });

    // Absen keluar: GPS dicek saat logbook dikirim; absen keluar berhasil setelah logbook tersimpan di server
    var formKeluar = document.getElementById('formKeluar');
    if (formKeluar) {
      var tombolKirim = document.getElementById('btnKirimLogbook');
      var pesanModal = document.getElementById('logbookPesan');
      var sedangKirim = false;

      formKeluar.addEventListener('submit', function (e) {
        e.preventDefault();
        if (sedangKirim) return;
        sedangKirim = true;
        var teksAwal = tombolKirim.innerHTML;
        tombolKirim.disabled = true;
        tombolKirim.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa GPS...';
        pesanModal.style.display = 'none';

        periksa(function (h) {
          if (!h.ok) {
            sedangKirim = false; tombolKirim.disabled = false; tombolKirim.innerHTML = teksAwal;
            pesanModal.textContent = h.pesan; pesanModal.style.display = 'block';
            return;
          }
          formKeluar.querySelector('[name="latitude"]').value = h.latitude;
          formKeluar.querySelector('[name="longitude"]').value = h.longitude;
          tombolKirim.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan logbook...';
          HTMLFormElement.prototype.submit.call(formKeluar);
        });
      });

      @if ($errors->any())
        if (window.jQuery) { jQuery('#modalLogbook').modal('show'); }
      @endif
    }

    function jam() {
      var now = new Date();
      var j = document.getElementById('jam-digital'), t = document.getElementById('tanggal-digital');
      if (j) j.textContent = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).format(now);
      if (t) t.textContent = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }).format(now);
    }
    jam(); setInterval(jam, 1000);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAbsensi); else initAbsensi();
})();
</script>
@endsection