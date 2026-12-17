@php
  $u        = auth()->user();
  $role     = $u->role ?? '';
  $isSuper  = $role === 'superadmin';
  $isAdmin  = in_array($role, ['superadmin', 'admin'], true);
  $isPeserta = $role === 'peserta';          // baru mendaftar, belum diterima
  $isMagang = $role === 'magang';
  $ikutDaftar = $isPeserta || $isMagang;     // masih dalam alur pendaftaran bila belum diterima
  $statusDaftar = optional($u->pendaftaran)->status;
  $diterima = $ikutDaftar && $u->sudahDiterima();
  $bisaAjukan = $ikutDaftar && ! $diterima && in_array($statusDaftar, [null, 'draft', 'ditolak'], true);

  // Penentu menu mana yang tampil (superadmin melihat semuanya)
  $isK3 = $role === 'k3';
  $tampilDaftar = $ikutDaftar && ! $diterima;

  // Dashboard per role: admin & superadmin memakai dashboard yang sama
  if ($role === 'mentor') {
      $dashboardUrl   = route('mentor.dashboard');
      $dashboardAktif = request()->routeIs('mentor.dashboard');
  } elseif ($isK3) {
      $dashboardUrl   = route('k3.dashboard');
      $dashboardAktif = request()->routeIs('k3.dashboard');
  } elseif ($isMagang && $diterima) { // peserta magang: dashboard sendiri, terpisah dari menu Absensi
      $dashboardUrl   = route('magang.index');
      $dashboardAktif = request()->routeIs('magang.index');
  } else { // admin, superadmin
      $dashboardUrl   = '/dashboard';
      $dashboardAktif = request()->is('dashboard');
  }
  $tampilDashboard = ! ($ikutDaftar && ! $diterima);
  $tampilMagang = $diterima;

  // Pengingat di menu Kartu Akses: peserta belum punya kartu yang berlaku dan belum mengajukan
  $pengingatKartu = $tampilMagang ? \App\Models\KartuAkses::pengingat($u->id) : null;
  $tampilMentor = $role === 'mentor';
@endphp
<style>
  .nav-sidebar .nav-link.disabled-link { opacity: .55; cursor: not-allowed; }
  .nav-sidebar .nav-link .badge-soon { font-size: 11px; margin-left: auto; background: rgba(255,255,255,.18); color: #fff; }

  /* Badge jumlah di menu: sejajar vertikal dengan teks menu, dan teks tidak boleh tertimpa.
     Catatan: di AdminLTE tag <p> menu bersifat inline, jadi ruang untuk badge dibuat dengan
     inline-block + max-width (padding saja tidak cukup untuk baris pertama teks). */
  .nav-sidebar .nav-link > p.menu-berbadge {
    display: inline-block; vertical-align: middle;
    max-width: calc(100% - 1.8rem - 1.9rem);   /* sisakan tempat ikon (kiri) dan badge (kanan) */
    line-height: 1.25;
  }
  .nav-sidebar .nav-link > p > .badge.right {
    position: absolute; right: .6rem; top: 50% !important; transform: translateY(-50%);
    margin: 0; min-width: 22px; padding: 4px 7px; line-height: 1; text-align: center;
    font-size: 11px; font-weight: 700; border-radius: 10px;
  }
</style>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <!-- Brand Logo -->
  <a href="/dashboard" class="brand-link">
    <img src="{{ asset('dist/img/pln.png') }}" alt="PLN" class="brand-logo"
         onerror="this.style.display='none'">
    <span class="brand-text">SIMMA PLN</span>
  </a>

  <!-- Sidebar -->
  <div class="sidebar">
    <nav class="mt-3">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

        {{-- Dashboard (paling atas): semua role kecuali peserta yang belum diterima --}}
        @if ($tampilDashboard)
          <li class="nav-item">
            <a href="{{ $dashboardUrl }}" class="nav-link {{ $dashboardAktif ? 'active' : '' }}">
              <i class="nav-icon fas fa-home"></i>
              <p>Dashboard</p>
            </a>
          </li>
        @endif

        {{-- Admin: admin + superadmin --}}
        @if ($isAdmin)
          <li class="nav-header">PENDAFTARAN</li>
          <li class="nav-item">
            <a href="/admin/pendaftar" class="nav-link {{ request()->is('admin/pendaftar*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-user-check"></i>
              <p class="menu-berbadge">
                Verifikasi Pendaftar
                @if ($pending > 0) <span class="badge badge-danger right">{{ $pending }}</span> @endif
              </p>
            </a>
          </li>
          <li class="nav-item">
            <a href="/admin/periode" class="nav-link {{ request()->is('admin/periode*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-calendar-check"></i>
              <p>Periode &amp; Kuota</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="/admin/pengumuman" class="nav-link {{ request()->is('admin/pengumuman*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-bullhorn"></i>
              <p>Pengumuman</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="/admin/bidang" class="nav-link {{ request()->is('admin/bidang*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-sitemap"></i>
              <p>Bidang</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="/admin/penempatan" class="nav-link {{ request()->is('admin/penempatan*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-map-marker-alt"></i>
              <p class="menu-berbadge">Penempatan &amp; Mentor
                @if ($badgeMenu['ditempatkan'] > 0)
                  <span class="badge badge-danger right">{{ $badgeMenu['ditempatkan'] }}</span>
                @endif
              </p>
            </a>
          </li>

          <li class="nav-header">MANAJEMEN</li>
          <li class="nav-item">
            <a href="{{ route('admin.peserta') }}" class="nav-link {{ request()->routeIs('admin.peserta*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-user-graduate"></i>
              <p>Data Peserta Magang</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('admin.riwayat-magang') }}" class="nav-link {{ request()->routeIs('admin.riwayat-magang*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-archive"></i>
              <p>Riwayat Peserta Magang</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('admin.rekap-absen') }}" class="nav-link {{ request()->routeIs('admin.rekap-absen*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-calendar-alt"></i>
              <p>Rekap Absen</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('admin.konfigurasi-absen') }}" class="nav-link {{ request()->routeIs('admin.konfigurasi-absen*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-map-marked-alt"></i>
              <p>Pengaturan Absensi</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('admin.rekap-penilaian') }}" class="nav-link {{ request()->routeIs('admin.rekap-penilaian*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-star"></i>
              <p>Rekap Penilaian</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('admin.sertifikat') }}" class="nav-link {{ request()->routeIs('admin.sertifikat*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-certificate"></i>
              <p>Sertifikat</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('admin.laporan-akhir') }}" class="nav-link {{ request()->routeIs('admin.laporan-akhir') ? 'active' : '' }}">
              <i class="nav-icon fas fa-file-alt"></i>
              <p>Laporan Akhir</p>
            </a>
          </li>
          @if ($isSuper)
            <li class="nav-item">
              <a href="/user" class="nav-link {{ request()->is('user*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-users"></i>
                <p>Kelola Akun</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="/admin/log-aktivitas" class="nav-link {{ request()->is('admin/log-aktivitas*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-history"></i>
                <p>Log Aktivitas</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="/admin/backup" class="nav-link {{ request()->is('admin/backup*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-database"></i>
                <p>Backup &amp; Restore Data</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.data') }}" class="nav-link {{ request()->routeIs('admin.data*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-edit"></i>
                <p>Kelola Data</p>
              </a>
            </li>
          @endif

        @endif

        {{-- K3: khusus petugas k3 (admin & superadmin tidak melihat) --}}
        @if ($isK3)
          <li class="nav-item">
            <a href="{{ route('k3.pengajuan') }}" class="nav-link {{ request()->routeIs('k3.pengajuan*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-id-badge"></i>
              <p class="menu-berbadge">
                Verifikasi Pengajuan
                @if ($pendingK3 > 0)
                  <span class="badge badge-danger right">{{ $pendingK3 }}</span>
                @endif
              </p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('k3.pemakai') }}" class="nav-link {{ request()->routeIs('k3.pemakai*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-address-card"></i>
              <p class="menu-berbadge">Data Pemakai Kartu
                @if ($badgeMenu['kartu'] > 0)
                  <span class="badge badge-danger right">{{ $badgeMenu['kartu'] }}</span>
                @endif
              </p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('k3.riwayat-pemakai') }}" class="nav-link {{ request()->routeIs('k3.riwayat-pemakai*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-history"></i>
              <p>Riwayat Pemakai</p>
            </a>
          </li>
        @endif

        {{-- Menu pendaftaran: peserta belum diterima + superadmin --}}
        @if ($tampilDaftar)
          <li class="nav-header">PENDAFTARAN MAGANG</li>

          <li class="nav-item">
            <a href="/pendaftaran#status" class="nav-link {{ request()->is('pendaftaran*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-info-circle"></i>
              <p>Status Pendaftaran</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="/pendaftaran#formulir" class="nav-link">
              <i class="nav-icon fas fa-id-card"></i>
              <p>Data Diri &amp; Magang</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="/pendaftaran#berkas" class="nav-link">
              <i class="nav-icon fas fa-file-upload"></i>
              <p>Upload Berkas</p>
            </a>
          </li>
          @if ($bisaAjukan)
            <li class="nav-item">
              <a href="/pendaftaran#aksi" class="nav-link">
                <i class="nav-icon far fa-paper-plane"></i>
                <p>Simpan / Ajukan</p>
              </a>
            </li>
          @endif
        @endif

        {{-- Menu peserta magang: peserta diterima + superadmin --}}
        @if ($tampilMagang)
          <li class="nav-item"><a href="{{ route('magang.absensi') }}" class="nav-link {{ request()->routeIs('magang.absensi') ? 'active' : '' }}"><i class="nav-icon fas fa-user-check"></i><p>Absensi</p></a></li>
          <li class="nav-item"><a href="{{ route('magang.riwayat') }}" class="nav-link {{ request()->routeIs('magang.riwayat') ? 'active' : '' }}"><i class="nav-icon fas fa-history"></i><p>Riwayat Absensi</p></a></li>
          <li class="nav-item"><a href="{{ route('magang.izin') }}" class="nav-link {{ request()->routeIs('magang.izin') ? 'active' : '' }}"><i class="nav-icon fas fa-file-medical"></i><p>Izin / Sakit</p></a></li>
          <li class="nav-item"><a href="{{ route('magang.logbook') }}" class="nav-link {{ request()->routeIs('magang.logbook') ? 'active' : '' }}"><i class="nav-icon fas fa-book"></i><p>Riwayat Logbook</p></a></li>
          <li class="nav-item"><a href="{{ route('magang.kartu-akses') }}" class="nav-link {{ request()->routeIs('magang.kartu-akses*') ? 'active' : '' }}"><i class="nav-icon fas fa-id-badge"></i><p>Kartu Akses</p></a></li>
          <li class="nav-item"><a href="{{ route('magang.laporan-akhir') }}" class="nav-link {{ request()->routeIs('magang.laporan-akhir*') ? 'active' : '' }}"><i class="nav-icon fas fa-file-alt"></i><p>Laporan Akhir</p></a></li>
          <li class="nav-item"><a href="{{ route('magang.nilai-akhir') }}" class="nav-link {{ request()->routeIs('magang.nilai-akhir') ? 'active' : '' }}"><i class="nav-icon fas fa-star"></i><p>Nilai Akhir</p></a></li>
          <li class="nav-item">
            <a href="{{ route('magang.sertifikat') }}" class="nav-link {{ request()->routeIs('magang.sertifikat*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-certificate"></i>
              <p>Sertifikat</p>
            </a>
          </li>
        @endif

        {{-- Menu mentor / pembimbing: mentor + superadmin --}}
        @if ($tampilMentor)
          <li class="nav-item">
            <a href="{{ route('mentor.anakmagang') }}" class="nav-link {{ request()->routeIs('mentor.anakmagang') ? 'active' : '' }}">
              <i class="nav-icon fas fa-user-graduate"></i><p>Data Peserta</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('mentor.riwayat.index') }}" class="nav-link {{ request()->routeIs('mentor.riwayat.*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-archive"></i><p>Riwayat Peserta</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('mentor.logbook') }}" class="nav-link {{ request()->routeIs('mentor.logbook*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-book-open"></i><p>Logbook Peserta</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('mentor.izin.index') }}" class="nav-link {{ request()->routeIs('mentor.izin.*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-clipboard-list"></i>
              <p class="menu-berbadge">Laporan Izin
                @if (($jumlahIzinMenunggu ?? 0) > 0)
                  <span class="badge badge-danger right">{{ $jumlahIzinMenunggu }}</span>
                @endif
              </p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('mentor.laporan.index') }}" class="nav-link {{ request()->routeIs('mentor.laporan.*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-file-alt"></i><p>Laporan Bulanan</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('mentor.laporan-akhir') }}" class="nav-link {{ request()->routeIs('mentor.laporan-akhir') ? 'active' : '' }}">
              <i class="nav-icon fas fa-file-signature"></i><p>Laporan Akhir</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{ route('mentor.penilaian') }}" class="nav-link {{ request()->routeIs('mentor.penilaian*') ? 'active' : '' }}">
              <i class="nav-icon fas fa-star"></i>
              <p class="menu-berbadge">Penilaian
                @if ($badgeMenu['dinilai'] > 0)
                  <span class="badge badge-danger right">{{ $badgeMenu['dinilai'] }}</span>
                @endif
              </p>
            </a>
          </li>
        @endif

      </ul>
    </nav>
  </div>
</aside>