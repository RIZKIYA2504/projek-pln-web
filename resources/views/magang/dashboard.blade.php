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

    // ABSEN MASUK TETAP TERBUKA SETELAH JAM MASUK
    $bolehMasuk = $hariKerja
        && $jamSekarang >= $batasMasuk
        && !$sudahMasuk
        && !$dibatasiIzinSakit;

    // STATUS TERLAMBAT
    $terlambat = $hariKerja
        && !$sudahMasuk
        && $jamSekarang > $batasMasuk
        && !$dibatasiIzinSakit;

    // ABSEN KELUAR
    $bolehKeluar = $hariKerja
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
    if (!$hariKerja) {
        $pesan = 'Tidak ada jadwal absensi pada akhir pekan. Selamat beristirahat!';
    } elseif ($dibatasiIzinSakit) {
        $pesan = 'Pengajuan '
            . strtolower($pengajuanHariIni->jenis)
            . ' kamu telah disetujui. Tidak perlu melakukan absensi hari ini.';
    } elseif (!$sudahMasuk && $terlambat) {
        $pesan = 'Kamu belum melakukan absensi masuk. Segera lakukan absensi, status akan tercatat terlambat.';
    } elseif (!$sudahMasuk) {
        $pesan = 'Awali harimu dengan absen masuk. Semangat menjalani magang di PLN!';
    } elseif (!$sudahKeluar && !$sudahIsiLogbook) {
        $pesan = 'Kamu sudah absen masuk. Saat absen keluar, kamu akan diminta mengisi logbook kegiatan hari ini.';
    } elseif (!$sudahKeluar) {
        $pesan = 'Kamu sudah absen masuk. Jangan lupa absen keluar sebelum pulang.';
    } else {
        $pesan = 'Absensi hari ini sudah lengkap. Terima kasih dan sampai jumpa besok!';
    }
@endphp

@php
  $d     = $dashboard ?? [];
  $profilDash = $d['profil'] ?? null;
  $masa  = $d['masa'] ?? null;
  $kh    = $d['kehadiran'] ?? [];
  $minggu = $d['minggu'] ?? [];
  $lb    = $d['logbook'] ?? ['total' => 0, 'minggu' => 0, 'terbaru' => collect()];
  $izinDash = $d['izin'] ?? ['menunggu' => 0];
  $akhir = $d['akhir'] ?? [];
  $fase  = $masa['fase'] ?? null;

  $tgl   = fn ($v, $fmt = 'd M Y') => \Carbon\Carbon::parse($v)->locale('id')->translatedFormat($fmt);
  $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',') ?: '0';

  // Kartu "Absensi Hari Ini"
  if ($fase === 'belum') {
    [$absTeks, $absIkon, $absWarna, $absKet] = ['Belum dimulai', 'fa-hourglass-start', 'bg-secondary', 'Magang dimulai '.$tgl($masa['mulai'], 'd F Y')];
  } elseif ($fase === 'selesai') {
    [$absTeks, $absIkon, $absWarna, $absKet] = ['Masa magang selesai', 'fa-flag-checkered', 'bg-secondary', 'Absensi sudah ditutup'];
  } elseif (! $hariKerja) {
    [$absTeks, $absIkon, $absWarna, $absKet] = ['Akhir pekan', 'fa-calendar-times', 'bg-secondary', 'Tidak ada jadwal absensi'];
  } elseif ($dibatasiIzinSakit) {
    [$absTeks, $absIkon, $absWarna, $absKet] = [ucfirst($pengajuanHariIni->jenis).' disetujui', 'fa-file-medical', 'bg-info', 'Tidak perlu absen hari ini'];
  } elseif ($sudahKeluar) {
    [$absTeks, $absIkon, $absWarna, $absKet] = ['Selesai', 'fa-check', 'bg-success', 'Masuk '.\Carbon\Carbon::parse($absensiHariIni->jam_masuk)->format('H:i').', keluar '.\Carbon\Carbon::parse($jamKeluarAktual)->format('H:i')];
  } elseif ($sudahMasuk) {
    [$absTeks, $absIkon, $absWarna, $absKet] = ['Sudah masuk', 'fa-sign-in-alt', 'bg-success', 'Masuk '.\Carbon\Carbon::parse($absensiHariIni->jam_masuk)->format('H:i')];
  } elseif ($terlambat) {
    [$absTeks, $absIkon, $absWarna, $absKet] = ['Belum absen', 'fa-exclamation', 'bg-danger', 'Sudah lewat jam '.$batasMasuk.' WIB'];
  } else {
    [$absTeks, $absIkon, $absWarna, $absKet] = ['Belum absen', 'fa-clock', 'bg-warning', 'Jadwal masuk '.$batasMasuk.' WIB'];
  }

  // Pengingat "hal yang perlu dilakukan" sekarang tampil di lonceng navbar (App\Support\Notifikasi).

  $kelasHari = [
    'hadir' => ['badge-success', 'Hadir'], 'terlambat' => ['badge-warning', 'Terlambat'],
    'izin' => ['badge-info', 'Izin'], 'sakit' => ['badge-info', 'Sakit'], 'alpa' => ['badge-danger', 'Alpa'],
    'menunggu' => ['badge-secondary', 'Izin diproses'], 'hariini' => ['badge-primary', 'Hari ini'],
    'akan' => ['badge-light', 'Belum'], 'luar' => ['badge-light', 'Di luar masa'],
  ];

  $tercatat = max(0, (int) ($kh['total_tercatat'] ?? 0));
  $lebar = fn ($n) => $tercatat > 0 ? round(($n / $tercatat) * 100, 1) : 0;
  $izinSakit = (int) ($kh['izin'] ?? 0) + (int) ($kh['sakit'] ?? 0);

  $lap = $akhir['laporan'] ?? null;
  $nil = $akhir['nilai'] ?? null;
  $ser = $akhir['sertifikat'] ?? null;
  $kartuStatus = $akhir['kartu_status'] ?? null;
  $kartuMenunggu = $akhir['kartu_menunggu'] ?? false;
@endphp

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      @include('layout._sapaan', ['sapaanCatatan' => $pesan])

      @include('layout._flash')

      {{-- RINGKASAN --}}
      <div class="row">
        <div class="col-sm-6 col-lg-3">
          <div class="info-box">
            <span class="info-box-icon {{ $absWarna }}"><i class="fas {{ $absIkon }}"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Absensi Hari Ini</span>
              <span class="info-box-number">{{ $absTeks }}</span>
              <small class="text-muted">{{ $absKet }}</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-percentage"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Kehadiran</span>
              <span class="info-box-number">{{ $angka($kh['persentase'] ?? 0) }}%</span>
              <small class="text-muted">{{ (int) ($kh['total_kehadiran'] ?? 0) }} dari {{ $tercatat }} hari tercatat</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-calendar-alt"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Hari Magang</span>
              <span class="info-box-number">
                @if ($masa && $fase === 'berjalan') Hari ke-{{ $masa['berjalan'] }} dari {{ $masa['total'] }}
                @elseif ($masa && $fase === 'selesai') Selesai
                @elseif ($masa) Belum mulai
                @else - @endif
              </span>
              <small class="text-muted">{{ $masa && $fase === 'berjalan' ? 'Sisa '.$masa['sisa'].' hari' : ($masa ? $masa['total'].' hari total' : '') }}</small>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="info-box">
            <span class="info-box-icon {{ $sudahIsiLogbook ? 'bg-success' : 'bg-warning' }}"><i class="fas fa-book"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Logbook</span>
              <span class="info-box-number">{{ $lb['total'] }} kegiatan</span>
              <small class="text-muted">{{ $lb['minggu'] }} minggu ini, hari ini {{ $sudahIsiLogbook ? 'sudah' : 'belum' }} diisi</small>
            </div>
          </div>
        </div>
      </div>

      {{-- PENGUMUMAN: tepat di bawah 4 kartu ringkasan --}}
      @if (($d['pengumuman'] ?? collect())->isNotEmpty())
        @php $idBaru = collect($d['pengumuman_baru'] ?? [])->pluck('id')->all(); @endphp
        <div class="card">
          <div class="card-header"><h3 class="card-title"><i class="fas fa-bullhorn mr-1 text-primary"></i> Pengumuman</h3></div>
          <ul class="list-group list-group-flush">
            @foreach ($d['pengumuman'] as $u)
              <li class="list-group-item">
                {{-- Anak magang cukup melihat judul dan keterangan --}}
                <b>{{ $u->judul }}</b>
                @if (in_array($u->id, $idBaru, true)) <span class="badge badge-danger ml-1">Baru</span> @endif
                <div class="text-muted small">{!! nl2br(e($u->isi)) !!}</div>
              </li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="row">
        <div class="col-lg-8">

          {{-- MINGGU INI --}}
          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Kehadiran Minggu Ini</h3></div>
            <div class="card-body table-responsive p-0">
              <table class="table table-bordered table-minggu text-center mb-0">
                <thead>
                  <tr>
                    @foreach ($minggu as $h)
                      <th class="{{ $h['hariIni'] ? 'table-active' : '' }}">{{ $h['hari'] }}<br><small class="text-muted font-weight-normal">{{ $h['label'] }}</small></th>
                    @endforeach
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    @foreach ($minggu as $h)
                      @php [$kelasBadge, $labelBadge] = $kelasHari[$h['status']] ?? ['badge-secondary', '-']; @endphp
                      <td class="{{ $h['hariIni'] ? 'table-active' : '' }}">
                        <span class="badge {{ $kelasBadge }}">{{ $labelBadge }}</span>
                        @if ($h['ket'] !== '') <br><small class="text-muted">{{ $h['ket'] }}</small> @endif
                      </td>
                    @endforeach
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          {{-- RINGKASAN KEHADIRAN --}}
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">Ringkasan Kehadiran</h3>
              <a href="{{ route('magang.riwayat') }}" class="btn btn-sm btn-outline-primary">Riwayat</a>
            </div>
            <div class="card-body">
              @if ($tercatat > 0)
                <div class="progress progress-tebal mb-3">
                  <div class="progress-bar bg-success" style="width: {{ $lebar((int) ($kh['hadir'] ?? 0)) }}%" title="Hadir"></div>
                  <div class="progress-bar bg-warning" style="width: {{ $lebar((int) ($kh['terlambat'] ?? 0)) }}%" title="Terlambat"></div>
                  <div class="progress-bar bg-info" style="width: {{ $lebar($izinSakit) }}%" title="Izin / Sakit"></div>
                  <div class="progress-bar bg-danger" style="width: {{ $lebar((int) ($kh['alpha'] ?? 0)) }}%" title="Alpa"></div>
                </div>
              @endif
              <table class="table table-sm mb-0">
                <tbody>
                  <tr><td><span class="titik bg-success"></span> Hadir tepat waktu</td><td class="text-right"><b>{{ (int) ($kh['hadir'] ?? 0) }}</b> hari</td></tr>
                  <tr><td><span class="titik bg-warning"></span> Terlambat</td><td class="text-right"><b>{{ (int) ($kh['terlambat'] ?? 0) }}</b> hari</td></tr>
                  <tr><td><span class="titik bg-info"></span> Izin / Sakit</td><td class="text-right"><b>{{ $izinSakit }}</b> hari</td></tr>
                  <tr><td><span class="titik bg-danger"></span> Alpa</td><td class="text-right"><b>{{ (int) ($kh['alpha'] ?? 0) }}</b> hari</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          {{-- LOGBOOK TERBARU --}}
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">Logbook Terbaru</h3>
              <a href="{{ route('magang.logbook') }}" class="btn btn-sm btn-outline-primary">Riwayat Logbook</a>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-hover mb-0">
                <thead>
                  <tr><th>Waktu</th><th>Aktivitas</th></tr>
                </thead>
                <tbody>
                  @forelse ($lb['terbaru'] as $l)
                    <tr>
                      <td class="text-nowrap">{{ $tgl($l->tanggal) }}<br><small class="text-muted">{{ substr($l->jam_mulai, 0, 5) }} &ndash; {{ substr($l->jam_selesai, 0, 5) }}</small></td>
                      <td>{{ \Illuminate\Support\Str::limit($l->nama_aktivitas, 110) }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="2" class="text-center text-muted">Belum ada logbook. Logbook diisi saat kamu absen keluar.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-4">

          {{-- INFORMASI MAGANG --}}
          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Informasi Magang</h3></div>
            <div class="card-body">
              <small class="text-muted">Sekolah / Kampus</small>
              <div class="mb-2"><b>{{ $profilDash->kampus ?? '-' }}</b></div>
              <small class="text-muted">Jurusan</small>
              <div class="mb-2"><b>{{ $profilDash->jurusan ?? '-' }}</b></div>
              <small class="text-muted">Bidang Penempatan</small>
              <div class="mb-2"><b>{{ $profilDash?->bidang?->nama_bidang ?? 'Belum ditentukan' }}</b></div>
              <small class="text-muted">Mentor Pembimbing</small>
              <div class="mb-2"><b>{{ $profilDash?->mentor?->name ?? 'Belum ditentukan' }}</b></div>
              @if ($masa)
                <small class="text-muted">Periode Magang</small>
                <div class="mb-2"><b>{{ $tgl($masa['mulai'], 'd/m/Y') }} s/d {{ $tgl($masa['selesai'], 'd/m/Y') }}</b></div>
                <div class="progress progress-sm mt-3">
                  <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $masa['persen'] }}%"
                       aria-valuenow="{{ $masa['persen'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <small class="text-muted">{{ $masa['persen'] }}% masa magang berjalan</small>
              @endif
            </div>
          </div>

          {{-- TAHAP AKHIR MAGANG --}}
          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Kartu Akses dan Tahap Akhir</h3></div>
            <ul class="list-group list-group-flush tahap-list">
              @foreach ($akhir['tahap'] as $t)
                <li class="list-group-item tahap-item">
                  <span class="tahap-ikon tone-{{ $t['warna'] }}"><i class="fas {{ $t['ikon'] }}"></i></span>
                  <div class="tahap-isi">
                    <div class="tahap-judul">{{ $t['judul'] }}</div>
                    <div class="tahap-info" title="{{ $t['info'] }}">{{ $t['info'] }}</div>
                  </div>
                  <span class="badge badge-{{ $t['warna'] }}">{{ $t['label'] }}</span>
                </li>
              @endforeach
            </ul>
          </div>
        </div>
      </div>

      {{-- Pop-up pengumuman yang belum dibaca (per pengguna) --}}
      @include('layout._pengumuman_popup', ['daftar' => $d['pengumuman_baru'] ?? [], 'kunciPopup' => 'magang'])

    </div>
  </section>
</div>
@endsection
