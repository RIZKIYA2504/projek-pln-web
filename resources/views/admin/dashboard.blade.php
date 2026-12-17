@extends('layout.master')

@section('content')
@php
  \Carbon\Carbon::setLocale('id');
  $h = $hadirHariIni;
  $totalH = max(1, $h['total']);
  $pct = fn ($n) => round($n / $totalH * 100, 1);
  $hadirTotal = $h['hadir'] + $h['terlambat'];
  $persenHadir = $h['total'] > 0 ? round($hadirTotal / $totalH * 100) : null;
  $maksTren = max(1, collect($tren)->max(fn ($t) => $t['hadir'] + $t['terlambat']));
  $maksBidang = max(1, (int) $perBidang->max('jumlah'));
  $warnaPeriode = ['dibuka' => 'success', 'penuh' => 'danger', 'akan_dibuka' => 'info', 'ditutup' => 'secondary'];
@endphp

<style>
  /* ===== Tata letak: grid 12 kolom, card dalam satu baris selalu sama tinggi ===== */
  .dsb-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 20px; margin-bottom: 20px; }
  .dsb-grid > * { min-width: 0; }
  .dsb-grid .s4 { grid-column: span 4; } .dsb-grid .s6 { grid-column: span 6; }
  .dsb-grid .s8 { grid-column: span 8; } .dsb-grid .s12 { grid-column: span 12; }
  @media (max-width: 991.98px) { .dsb-grid .s4, .dsb-grid .s6, .dsb-grid .s8 { grid-column: span 12; } }

  .dsb-hero { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 14px; margin-bottom: 20px; }
  .dsb-hero h1 { margin: 0; }
  .dsb-hero .tgl { color: #6b7a90; font-size: 13px; margin-top: 2px; }

  /* ===== KPI ===== */
  .dsb-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; margin-bottom: 20px; }
  @media (max-width: 1199.98px) { .dsb-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 575.98px) { .dsb-kpis { grid-template-columns: 1fr; } }
  .dsb-kpi { display: flex; align-items: center; gap: 14px; background: #fff; border: 1px solid #e3e8ef; border-radius: 14px; padding: 18px 20px;
             color: inherit; text-decoration: none !important; transition: box-shadow .15s, transform .15s, border-color .15s; }
  .dsb-kpi:hover { box-shadow: 0 6px 18px rgba(21,101,184,.10); transform: translateY(-1px); border-color: #c9def3; }
  .dsb-kpi .ikon { flex: none; width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; }
  .dsb-kpi .teks { min-width: 0; flex: 1; }
  .dsb-kpi .angka { font-size: 22px; font-weight: 700; line-height: 1.1; color: #14325c; }
  .dsb-kpi .label { font-size: 13px; color: #6b7a90; line-height: 1.3; }
  .dsb-kpi .panah { flex: none; color: #b4bfcf; font-size: 12px; }
  .dsb-kpi.perlu { border-color: #f1d98a; background: #fffdf6; }
  .bg-biru { background: #1565a8; } .bg-kuning { background: #e0a800; } .bg-hijau { background: #1e9e55; } .bg-ungu { background: #6f42c1; }

  /* ===== Card ===== */
  .dsb-card { background: #fff; border: 1px solid #e3e8ef; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; height: 100%; }
  .dsb-card > .judul { flex: none; padding: 15px 20px; border-bottom: 1px solid #eef1f6; display: flex; justify-content: space-between; align-items: center; gap: 8px; min-height: 54px; }
  .dsb-card > .judul h3 { margin: 0; font-size: 15px; font-weight: 700; color: #14325c; }
  .dsb-card > .judul .small { white-space: nowrap; }
  .dsb-card > .isi { flex: 1; padding: 20px; display: flex; flex-direction: column; justify-content: center; }
  .dsb-card > .isi.atas { justify-content: flex-start; }
  .dsb-card > .gulir { flex: 1; overflow-y: auto; max-height: 320px; }
  .dsb-card > .tabel { flex: 1; }

  .tindakan { display: flex; align-items: flex-start; gap: 12px; padding: 13px 20px; border-bottom: 1px solid #f0f3f8; color: inherit; text-decoration: none !important; }
  .tindakan:last-child { border-bottom: 0; }
  .tindakan:hover { background: #f7f9fc; }
  .tindakan .titik { flex: none; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
  .tindakan .titik.warning { background: #fff4d6; color: #9a6b00; } .tindakan .titik.danger { background: #fde8e7; color: #c62828; }
  .tindakan .titik.info { background: #e3f1fb; color: #1565a8; } .tindakan .titik.success { background: #e2f5e9; color: #1e7e46; }
  .tindakan b { display: block; color: #14325c; font-size: 13px; } .tindakan small { color: #6b7a90; }
  .kosong { text-align: center; color: #8a97ab; padding: 28px 16px; margin: auto; }
  .kosong i { font-size: 28px; display: block; margin-bottom: 8px; color: #1e9e55; }
  .kosong.abu i { color: #b4bfcf; }

  .bar-bertumpuk { display: flex; height: 16px; border-radius: 8px; overflow: hidden; background: #eef1f6; }
  .bar-bertumpuk span { display: block; height: 100%; }
  .legenda { display: flex; flex-wrap: wrap; gap: 8px 18px; margin-top: 14px; font-size: 13px; color: #4a5a70; }
  .legenda i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; }
  .angka-besar { font-size: 28px; font-weight: 700; color: #14325c; line-height: 1; }

  .tren { display: flex; align-items: flex-end; gap: 8px; height: 160px; padding-top: 8px; }
  .tren .kolom { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; }
  .tren .tumpuk { width: 100%; max-width: 34px; display: flex; flex-direction: column-reverse; border-radius: 6px 6px 0 0; overflow: hidden; }
  .tren .nilai { font-size: 11px; color: #4a5a70; margin-bottom: 3px; }
  .tren .tgl { font-size: 11px; color: #8a97ab; margin-top: 6px; white-space: nowrap; }

  .bidang-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 40px; }
  @media (max-width: 767.98px) { .bidang-grid { grid-template-columns: 1fr; } }
  .baris-bidang .atas { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; margin-bottom: 4px; }
  .baris-bidang .atas span:first-child { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .baris-bidang .lintasan { height: 8px; background: #eef1f6; border-radius: 4px; overflow: hidden; }
  .baris-bidang .isi-bar { height: 100%; background: #1565a8; border-radius: 4px; }

  .daftar-mini { width: 100%; margin: 0; }
  .daftar-mini td { padding: 12px 20px; border-top: 1px solid #f0f3f8; vertical-align: middle; }
  .daftar-mini tr:first-child td { border-top: 0; }
  .daftar-mini .sub { display: block; font-size: 12px; color: #8a97ab; }
  .kuota-bar { height: 10px; background: #eef1f6; border-radius: 5px; overflow: hidden; margin: 10px 0 8px; }
  .kuota-bar span { display: block; height: 100%; background: #1e9e55; }
</style>

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      @include('layout._flash')

      {{-- SAPAAN --}}
      @include('layout._sapaan')

      {{-- KPI: bisa diklik ke halaman terkait --}}
      <div class="dsb-kpis">
        <a href="{{ route('admin.peserta') }}" class="dsb-kpi">
          <span class="ikon bg-biru"><i class="fas fa-user-graduate"></i></span>
          <span class="teks"><div class="angka">{{ $kpi['aktif'] }}</div><div class="label">Peserta magang aktif</div></span>
          <i class="fas fa-chevron-right panah"></i>
        </a>
        <a href="{{ route('admin.pendaftar.index') }}" class="dsb-kpi {{ $kpi['menunggu'] > 0 ? 'perlu' : '' }}">
          <span class="ikon bg-kuning"><i class="fas fa-hourglass-half"></i></span>
          <span class="teks"><div class="angka">{{ $kpi['menunggu'] }}</div><div class="label">Pendaftar menunggu verifikasi</div></span>
          <i class="fas fa-chevron-right panah"></i>
        </a>
        <a href="/admin/bidang" class="dsb-kpi">
          <span class="ikon bg-hijau"><i class="fas fa-chalkboard-teacher"></i></span>
          <span class="teks"><div class="angka">{{ $kpi['mentor'] }}</div><div class="label">Mentor pembimbing</div></span>
          <i class="fas fa-chevron-right panah"></i>
        </a>
        <a href="{{ route('admin.sertifikat.penerima') }}" class="dsb-kpi">
          <span class="ikon bg-ungu"><i class="fas fa-certificate"></i></span>
          <span class="teks"><div class="angka">{{ $kpi['sertifikat'] }}</div><div class="label">Sertifikat terbit</div></span>
          <i class="fas fa-chevron-right panah"></i>
        </a>
      </div>

      {{-- BARIS 1: kehadiran + perlu tindakan --}}
      <div class="dsb-grid">
        <div class="s8">
          <div class="dsb-card">
            <div class="judul">
              <h3><i class="fas fa-calendar-check mr-1"></i> Kehadiran Hari Ini</h3>
              <a href="{{ route('admin.rekap-absen') }}" class="small">Lihat rekap</a>
            </div>
            <div class="isi">
              @if (! $hariKerja)
                <div class="kosong abu"><i class="fas fa-mug-hot"></i>Hari ini akhir pekan, absensi tidak dihitung.</div>
              @elseif ($h['total'] === 0)
                <div class="kosong abu"><i class="fas fa-user-slash"></i>Belum ada peserta yang masa magangnya sedang berjalan.</div>
              @else
                <div class="mb-3">
                  <div class="angka-besar">{{ $persenHadir }}%</div>
                  <small class="text-muted">sudah hadir ({{ $hadirTotal }} dari {{ $h['total'] }} peserta)</small>
                </div>
                <div class="bar-bertumpuk" role="img" aria-label="Komposisi kehadiran hari ini">
                  <span style="width:{{ $pct($h['hadir']) }}%;background:#1e9e55"></span>
                  <span style="width:{{ $pct($h['terlambat']) }}%;background:#e0a800"></span>
                  <span style="width:{{ $pct($h['izin']) }}%;background:#1565a8"></span>
                  <span style="width:{{ $pct($h['belum']) }}%;background:#c9d2df"></span>
                </div>
                <div class="legenda">
                  <span><i style="background:#1e9e55"></i>Hadir <b>{{ $h['hadir'] }}</b></span>
                  <span><i style="background:#e0a800"></i>Terlambat <b>{{ $h['terlambat'] }}</b></span>
                  <span><i style="background:#1565a8"></i>Izin / sakit <b>{{ $h['izin'] }}</b></span>
                  <span><i style="background:#c9d2df"></i>Belum absen <b>{{ $h['belum'] }}</b></span>
                </div>
              @endif
            </div>
          </div>
        </div>

        <div class="s4">
          <div class="dsb-card">
            <div class="judul">
              <h3><i class="fas fa-bell mr-1"></i> Perlu Tindakan</h3>
              @if (count($perluTindakan)) <span class="badge badge-danger">{{ count($perluTindakan) }}</span> @endif
            </div>
            <div class="gulir d-flex flex-column">
              @forelse ($perluTindakan as $n)
                <a class="tindakan" href="{{ $n['url'] }}">
                  <span class="titik {{ $n['warna'] }}"><i class="fas {{ $n['ikon'] }}"></i></span>
                  <span><b>{{ $n['judul'] }}</b><small>{{ $n['teks'] }}</small></span>
                </a>
              @empty
                <div class="kosong"><i class="fas fa-check-circle"></i>Semua beres, tidak ada yang perlu ditindaklanjuti.</div>
              @endforelse
            </div>
          </div>
        </div>
      </div>

      {{-- BARIS 2: tren + periode --}}
      <div class="dsb-grid">
        <div class="s8">
          <div class="dsb-card">
            <div class="judul"><h3><i class="fas fa-chart-column mr-1"></i> Tren Kehadiran, 10 Hari Kerja Terakhir</h3></div>
            <div class="isi">
              <div class="tren">
                @foreach ($tren as $t)
                  @php $tot = $t['hadir'] + $t['terlambat']; @endphp
                  <div class="kolom" title="{{ $t['tgl']->translatedFormat('d F Y') }}: {{ $t['hadir'] }} tepat waktu, {{ $t['terlambat'] }} terlambat">
                    <span class="nilai">{{ $tot ?: '' }}</span>
                    <div class="tumpuk" style="height: {{ round($tot / $maksTren * 120) }}px">
                      <div style="flex:{{ $t['hadir'] }};background:#1e9e55"></div>
                      <div style="flex:{{ $t['terlambat'] }};background:#e0a800"></div>
                    </div>
                    <span class="tgl">{{ $t['tgl']->format('d/m') }}</span>
                  </div>
                @endforeach
              </div>
              <div class="legenda">
                <span><i style="background:#1e9e55"></i>Tepat waktu</span>
                <span><i style="background:#e0a800"></i>Terlambat</span>
              </div>
            </div>
          </div>
        </div>

        <div class="s4">
          <div class="dsb-card">
            <div class="judul"><h3><i class="fas fa-door-open mr-1"></i> Periode Pendaftaran</h3><a href="{{ route('admin.periode.index') }}" class="small">Kelola</a></div>
            <div class="isi">
              @if ($periode)
                @php
                  $st = $periode->status();
                  $terisi = $periode->kuota > 0 ? min(100, round($periode->jumlahDiterima() / $periode->kuota * 100)) : 0;
                @endphp
                <div class="d-flex justify-content-between align-items-start" style="gap:8px">
                  <b>{{ $periode->nama }}</b>
                  <span class="badge badge-{{ $warnaPeriode[$st] ?? 'secondary' }}">{{ $periode->statusLabel() }}</span>
                </div>
                <div class="kuota-bar"><span style="width:{{ $terisi }}%"></span></div>
                <small class="text-muted">{{ $periode->jumlahDiterima() }} dari {{ $periode->kuota }} kuota terisi &middot; sisa {{ $periode->sisaKuota() }}</small>
                <div class="small text-muted mt-1">{{ $periode->tanggal_buka->format('d/m/Y') }} &ndash; {{ $periode->tanggal_tutup->format('d/m/Y') }}</div>
              @else
                <div class="kosong abu"><i class="fas fa-calendar-times"></i>Belum ada periode pendaftaran aktif.</div>
              @endif
            </div>
          </div>
        </div>
      </div>

      {{-- BARIS 3: pendaftar terbaru + segera berakhir --}}
      <div class="dsb-grid">
        <div class="s8">
          <div class="dsb-card">
            <div class="judul">
              <h3><i class="fas fa-user-plus mr-1"></i> Pendaftar Terbaru</h3>
              <a href="{{ route('admin.pendaftar.index') }}" class="small">Semua pendaftar</a>
            </div>
            <div class="table-responsive tabel d-flex">
              <table class="daftar-mini">
                <tbody>
                  @forelse ($pendaftarBaru as $p)
                    <tr>
                      <td>
                        <a href="{{ route('admin.pendaftar.show', $p->id) }}"><b>{{ $p->nama_lengkap ?: ($p->user->name ?? '-') }}</b></a>
                        <span class="sub">{{ $p->institusi ?: '-' }}@if ($p->jenjang) &middot; {{ $p->jenjang === 'smk' ? 'SMK / SMA' : 'Mahasiswa' }}@endif</span>
                      </td>
                      <td class="text-muted small text-nowrap">{{ ($p->diajukan_at ?? $p->created_at)?->format('d/m/Y') }}</td>
                      <td class="text-right"><span class="badge badge-{{ $p->statusBadge() }}">{{ $p->statusLabel() }}</span></td>
                    </tr>
                  @empty
                    <tr><td class="kosong abu" colspan="3"><i class="fas fa-inbox"></i>Belum ada pendaftar.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="s4">
          <div class="dsb-card">
            <div class="judul"><h3><i class="fas fa-hourglass-end mr-1"></i> Magang Segera Berakhir</h3></div>
            <div class="table-responsive tabel d-flex">
              <table class="daftar-mini">
                <tbody>
                  @forelse ($segeraBerakhir as $s)
                    <tr>
                      <td><b>{{ $s->name }}</b><span class="sub">{{ $s->nama_bidang ?? 'Belum ditempatkan' }}</span></td>
                      <td class="text-right text-nowrap small">{{ \Carbon\Carbon::parse($s->tgl_selesai)->format('d/m/Y') }}</td>
                    </tr>
                  @empty
                    <tr><td class="kosong abu" colspan="2"><i class="fas fa-check-circle"></i>Tidak ada yang berakhir dalam 14 hari ke depan.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      {{-- BARIS 4: per bidang, selebar halaman --}}
      <div class="dsb-grid">
        <div class="s12">
          <div class="dsb-card">
            <div class="judul"><h3><i class="fas fa-sitemap mr-1"></i> Peserta Aktif per Bidang</h3><a href="/admin/bidang" class="small">Kelola bidang</a></div>
            <div class="isi atas">
              @if ($perBidang->isEmpty())
                <div class="kosong abu"><i class="fas fa-user-slash"></i>Belum ada peserta aktif.</div>
              @else
                <div class="bidang-grid">
                  @foreach ($perBidang as $b)
                    <div class="baris-bidang">
                      <div class="atas"><span title="{{ $b->nama }}">{{ $b->nama }}</span><b>{{ $b->jumlah }}</b></div>
                      <div class="lintasan"><div class="isi-bar" style="width:{{ round($b->jumlah / $maksBidang * 100) }}%"></div></div>
                    </div>
                  @endforeach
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
