@extends('layout.master')

@section('content')
@php
  $jam = fn ($v) => substr((string) $v, 0, 5);
@endphp
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
  #petaAbsen { height: 360px; border-radius: 10px; border: 1px solid #d5dde8; z-index: 0; }
  .ka-hint { font-size: 12px; color: #6b7a8c; }
  .ka-ringkas { background: #f6f9fd; border: 1px solid #d9e6f5; border-radius: 10px; padding: 12px 14px; font-size: 13px; color: #35465a; }
</style>

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Pengaturan Absensi</h1>
        <p>Atur jam masuk, jam keluar, dan lokasi GPS tempat peserta boleh absen</p>
      </div>

      @include('layout._flash')

      <form action="{{ route('admin.konfigurasi-absen.update') }}" method="post">
        @csrf
        @method('PUT')

        <div class="row">

          {{-- ============ JAM ABSENSI ============ --}}
          <div class="col-lg-4">
            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0"><i class="far fa-clock mr-1"></i> Jam Absensi</h3></div>
              <div class="card-body">
                <div class="form-group">
                  <label for="jam_masuk">Jam masuk</label>
                  <input type="time" id="jam_masuk" name="jam_masuk" class="form-control @error('jam_masuk') is-invalid @enderror"
                         value="{{ old('jam_masuk', $jam($konf->jam_masuk)) }}" required>
                  <small class="ka-hint">Absen masuk setelah jam ini dicatat <b>terlambat</b>.</small>
                </div>
                <div class="form-group">
                  <label for="jam_keluar">Jam keluar (Senin–Kamis)</label>
                  <input type="time" id="jam_keluar" name="jam_keluar" class="form-control @error('jam_keluar') is-invalid @enderror"
                         value="{{ old('jam_keluar', $jam($konf->jam_keluar)) }}" required>
                  <small class="ka-hint">Absen keluar baru bisa dilakukan mulai jam ini.</small>
                </div>
                <div class="form-group mb-0">
                  <label for="jam_keluar_jumat">Jam keluar (hari Jumat)</label>
                  <input type="time" id="jam_keluar_jumat" name="jam_keluar_jumat" class="form-control @error('jam_keluar_jumat') is-invalid @enderror"
                         value="{{ old('jam_keluar_jumat', $jam($konf->jam_keluar_jumat)) }}" required>
                </div>
                <div class="ka-ringkas mt-3">
                  Zona waktu: <b>WIB</b> ({{ $konf->zona_waktu }}). Jam di atas mengikuti zona waktu ini.
                </div>
              </div>
            </div>
          </div>

          {{-- ============ LOKASI GPS ============ --}}
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-map-marker-alt mr-1"></i> Lokasi Absensi (GPS)</h3></div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-8 form-group">
                    <label for="nama_lokasi">Nama lokasi</label>
                    <input type="text" id="nama_lokasi" name="nama_lokasi" maxlength="255" class="form-control @error('nama_lokasi') is-invalid @enderror"
                           value="{{ old('nama_lokasi', $konf->nama_lokasi) }}" placeholder="Contoh: Kantor PLN UID RKR" required>
                  </div>
                  <div class="col-md-4 form-group">
                    <label for="radius_meter">Radius (meter)</label>
                    <input type="number" id="radius_meter" name="radius_meter" min="20" max="5000" step="1"
                           class="form-control @error('radius_meter') is-invalid @enderror"
                           value="{{ old('radius_meter', $konf->radius_meter) }}" required>
                  </div>
                  <div class="col-md-6 form-group">
                    <label for="latitude">Latitude</label>
                    <input type="text" id="latitude" name="latitude" inputmode="decimal" class="form-control @error('latitude') is-invalid @enderror"
                           value="{{ old('latitude', (float) $konf->latitude) }}" required>
                  </div>
                  <div class="col-md-6 form-group">
                    <label for="longitude">Longitude</label>
                    <input type="text" id="longitude" name="longitude" inputmode="decimal" class="form-control @error('longitude') is-invalid @enderror"
                           value="{{ old('longitude', (float) $konf->longitude) }}" required>
                  </div>
                </div>

                <div class="form-group">
                  <label for="tempelKoordinat">Tempel koordinat dari Google Maps <span class="text-muted font-weight-normal">(opsional)</span></label>
                  <div class="input-group">
                    <input type="text" id="tempelKoordinat" class="form-control" placeholder="Contoh: 0.5021978, 101.4101487">
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-primary" id="btnTempel">Isi</button>
                    </div>
                  </div>
                  <small class="ka-hint">Di Google Maps, klik kanan pada titik lokasi lalu klik angka koordinatnya untuk menyalin.</small>
                  <div class="text-danger small mt-1" id="galatTempel" style="display:none"></div>
                </div>

                <div class="d-flex flex-wrap mb-2" style="gap:8px">
                  <button type="button" class="btn btn-sm btn-outline-secondary" id="btnLokasiSaya">
                    <i class="fas fa-crosshairs mr-1"></i> Pakai lokasi saya sekarang
                  </button>
                  <a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" id="btnGmaps">
                    <i class="fas fa-external-link-alt mr-1"></i> Buka di Google Maps
                  </a>
                </div>

                <div id="petaAbsen"></div>
                <small class="ka-hint d-block mt-2">
                  Klik atau geser penanda di peta untuk memindahkan lokasi. Lingkaran biru menunjukkan area yang dianggap "di kantor".
                </small>
                <div id="petaGagal" class="alert alert-light border mt-2" style="display:none">
                  Peta tidak bisa dimuat (butuh internet). Kamu tetap bisa mengisi latitude dan longitude secara manual.
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end mb-4">
          <button type="submit" class="btn btn-primary"><i class="far fa-save mr-1"></i> Simpan Pengaturan</button>
        </div>
      </form>

    </div>
  </section>
</div>
@endsection

@section('js')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
  var elLat = document.getElementById('latitude');
  var elLng = document.getElementById('longitude');
  var elRad = document.getElementById('radius_meter');
  var elGmaps = document.getElementById('btnGmaps');
  var peta = null, penanda = null, lingkaran = null;

  function angka(v) { return parseFloat(String(v).replace(',', '.')); }
  function valid(lat, lng) {
    return isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
  }

  function perbaruiLink() {
    var lat = angka(elLat.value), lng = angka(elLng.value);
    elGmaps.href = valid(lat, lng) ? 'https://www.google.com/maps?q=' + lat + ',' + lng : '#';
  }

  // Isi kolom dari titik baru, lalu sinkronkan peta
  function setTitik(lat, lng, geserPeta) {
    elLat.value = Number(lat).toFixed(9).replace(/0+$/, '').replace(/\.$/, '');
    elLng.value = Number(lng).toFixed(9).replace(/0+$/, '').replace(/\.$/, '');
    sinkronPeta(geserPeta !== false);
  }

  function sinkronPeta(geser) {
    perbaruiLink();
    if (!peta) return;
    var lat = angka(elLat.value), lng = angka(elLng.value), r = parseInt(elRad.value, 10);
    if (!valid(lat, lng)) return;
    penanda.setLatLng([lat, lng]);
    if (isFinite(r) && r > 0) lingkaran.setRadius(r);
    lingkaran.setLatLng([lat, lng]);
    if (geser) peta.setView([lat, lng], peta.getZoom());
  }

  // ---- Peta (Leaflet + OpenStreetMap). Bila gagal dimuat, formulir tetap bisa dipakai ----
  if (window.L) {
    var lat0 = angka(elLat.value), lng0 = angka(elLng.value), r0 = parseInt(elRad.value, 10) || 100;
    if (!valid(lat0, lng0)) { lat0 = 0.5021978; lng0 = 101.4101487; }

    peta = L.map('petaAbsen').setView([lat0, lng0], 17);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap'
    }).addTo(peta);

    penanda   = L.marker([lat0, lng0], { draggable: true }).addTo(peta);
    lingkaran = L.circle([lat0, lng0], { radius: r0, color: '#1565b8', fillColor: '#1565b8', fillOpacity: 0.12, weight: 2 }).addTo(peta);

    penanda.on('dragend', function () { var p = penanda.getLatLng(); setTitik(p.lat, p.lng, false); });
    peta.on('click', function (e) { setTitik(e.latlng.lat, e.latlng.lng, false); });
  } else {
    document.getElementById('petaAbsen').style.display = 'none';
    document.getElementById('petaGagal').style.display = 'block';
  }

  ['input', 'change'].forEach(function (ev) {
    elLat.addEventListener(ev, function () { sinkronPeta(true); });
    elLng.addEventListener(ev, function () { sinkronPeta(true); });
    elRad.addEventListener(ev, function () { sinkronPeta(false); });
  });
  perbaruiLink();

  // ---- Tempel "lat, lng" dari Google Maps ----
  document.getElementById('btnTempel').addEventListener('click', function () {
    var galat = document.getElementById('galatTempel');
    var m = document.getElementById('tempelKoordinat').value.match(/(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)/);
    var lat = m ? angka(m[1]) : NaN, lng = m ? angka(m[2]) : NaN;
    if (!valid(lat, lng)) {
      galat.textContent = 'Koordinat tidak dikenali. Format yang benar: latitude, longitude (contoh 0.5021978, 101.4101487).';
      galat.style.display = 'block';
      return;
    }
    galat.style.display = 'none';
    setTitik(lat, lng, true);
  });

  // ---- Pakai lokasi perangkat sekarang ----
  document.getElementById('btnLokasiSaya').addEventListener('click', function () {
    var tombol = this;
    if (!navigator.geolocation) { alert('Browser ini tidak mendukung GPS.'); return; }
    tombol.disabled = true;
    navigator.geolocation.getCurrentPosition(function (pos) {
      tombol.disabled = false;
      setTitik(pos.coords.latitude, pos.coords.longitude, true);
    }, function () {
      tombol.disabled = false;
      alert('Lokasi tidak bisa diambil. Pastikan izin lokasi browser diaktifkan (butuh HTTPS atau localhost).');
    }, { enableHighAccuracy: true, timeout: 15000 });
  });
})();
</script>
@endsection
