@php
  $user = auth()->user();
  $roleLabel = [
    'superadmin' => 'Super Admin',
    'admin'      => 'Admin',
    'k3'         => 'K3',
    'mentor'     => 'Mentor',
    'magang'     => 'Peserta Magang',
    'peserta'    => 'Peserta',
  ][$user->role ?? ''] ?? ($user->role ?? '');

  // Notifikasi di lonceng untuk semua role (lihat App\Support\Notifikasi).
  $notifList = \App\Support\Notifikasi::untuk($user);
  $notifCount = count($notifList);
  $topNav = isset($tanpaSidebar) && $tanpaSidebar;

  // Peserta yang masih tahap mendaftar (belum diterima) tidak perlu menu Pengaturan Profil.
  $sembunyikanProfil = $user && in_array($user->role, ['peserta', 'magang'], true) && ! $user->sudahDiterima();
@endphp

<style>
  /* Lonceng */
  .navbar-bell .badge {
    position: absolute; top: 4px; right: 2px;
    font-size: 11px; padding: 2px 5px; border-radius: 10px;
    background: #e53935; color: #fff;
  }
  .navbar-bell .dropdown-menu { min-width: 320px; max-width: 360px; padding: 0; }
  .navbar-bell .dropdown-header { font-weight: 700; color: #14325c; border-bottom: 1px solid #e3e8ef; }
  .navbar-bell .notif-item { display: flex; gap: 12px; align-items: flex-start; padding: 12px 16px; white-space: normal; border-bottom: 1px solid #eef1f6; }
  .navbar-bell .notif-item:last-child { border-bottom: 0; }
  .navbar-bell .notif-ikon { flex: none; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: #fff4d6; color: #b07d00; }
  .navbar-bell .notif-ikon.warna-danger  { background: #fde8e7; color: #c62828; }
  .navbar-bell .notif-ikon.warna-info    { background: #e3f1fb; color: #1565a8; }
  .navbar-bell .notif-ikon.warna-success { background: #e2f5e9; color: #1e7e46; }
  .navbar-bell .dropdown-menu { max-height: 70vh; overflow-y: auto; }
  .navbar-bell .notif-judul { display: block; font-size: 13px; font-weight: 700; color: #14325c; }
  .navbar-bell .notif-teks { display: block; font-size: 12px; line-height: 1.4; color: #6b7686; }
  .navbar-bell .empty { padding: 24px 16px; text-align: center; color: #8a97a8; font-size: 13px; }
  .navbar-bell .empty i { display: block; font-size: 28px; margin-bottom: 8px; color: #c3ccd9; }

  /* Profil */
  .main-header .navbar-nav.ml-auto { padding-right: 12px; }

  .navbar-profile {
    display: flex; align-items: center;
    padding-left: 18px; margin-left: 16px;
    border-left: 1px solid #e3e8ef;
  }
  .navbar-profile img { width: 38px; height: 38px; object-fit: cover; border-radius: 50%; flex-shrink: 0; }
  .navbar-profile .info {
    margin-left: 12px; margin-right: 6px;
    line-height: 1.25; text-align: left;
    max-width: 160px; min-width: 0;
  }
  .navbar-profile .name,
  .navbar-profile .role {
    display: block;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  .navbar-profile .name { font-size: 13px; font-weight: 700; color: #14325c; }
  .navbar-profile .role { font-size: 11px; color: #6b7686; }
  .navbar-profile .chevron { margin-left: 8px; font-size: 11px; color: #8a97a8; flex-shrink: 0; }

  .navbar-profile-toggle { display: block; padding: 0; text-decoration: none !important; cursor: pointer; }
  .navbar-profile-menu { min-width: 220px; max-width: 280px; padding: 0; border: 0; box-shadow: 0 8px 24px rgba(15, 60, 110, .15); }
  .navbar-profile-menu .menu-head { padding: 14px 16px; border-bottom: 1px solid #e3e8ef; }
  .navbar-profile-menu .menu-head .name { display: block; font-size: 13px; font-weight: 700; color: #14325c; overflow-wrap: anywhere; }
  .navbar-profile-menu .menu-head .email { display: block; font-size: 12px; color: #6b7686; overflow-wrap: anywhere; }
  .navbar-profile-menu .dropdown-item { padding: 10px 16px; font-size: 13px; color: #2b3a4f; }
  .navbar-profile-menu .dropdown-item i { width: 20px; color: #8a97a8; }
  .navbar-profile-menu .dropdown-item.logout,
  .navbar-profile-menu .dropdown-item.logout i { color: #b3261e; }

  .navbar-inner { display: flex; align-items: center; width: 100%; }
</style>

<nav class="main-header navbar navbar-expand navbar-white navbar-light">
  <div class="navbar-inner {{ $topNav ? 'container' : '' }}">

    <!-- Kiri -->
    <ul class="navbar-nav">
      @if ($topNav)
        <li class="nav-item">
          <a href="/pendaftaran" class="nav-link" style="font-weight:700;color:#14325c">
            <img src="{{ asset('dist/img/pln.png') }}" alt="PLN" style="height:26px;margin-right:6px"
                 onerror="this.style.display='none'">
            SIMMA PLN
          </a>
        </li>
      @else
        <li class="nav-item">
          <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
      @endif
    </ul>

    <!-- Kanan: lonceng + profil -->
    <ul class="navbar-nav ml-auto align-items-center">

      <!-- Lonceng notifikasi -->
      <li class="nav-item dropdown navbar-bell">
        <a class="nav-link" data-toggle="dropdown" href="#" role="button" aria-label="Notifikasi">
          <i class="far fa-bell"></i>
          @if ($notifCount > 0)
            <span class="badge">{{ $notifCount > 9 ? '9+' : $notifCount }}</span>
          @endif
        </a>
        <div class="dropdown-menu dropdown-menu-right">
          <span class="dropdown-header">Notifikasi @if ($notifCount > 0)<span class="text-muted font-weight-normal">({{ $notifCount }})</span>@endif</span>
          @forelse ($notifList as $n)
            <a href="{{ $n['url'] }}" class="dropdown-item notif-item">
              <span class="notif-ikon warna-{{ $n['warna'] ?? 'warning' }}"><i class="fas {{ $n['ikon'] }}"></i></span>
              <span>
                <span class="notif-judul">{{ $n['judul'] }}</span>
                <span class="notif-teks">{{ $n['teks'] }}</span>
              </span>
            </a>
          @empty
            <div class="empty">
              <i class="far fa-bell-slash"></i>
              Belum ada notifikasi
            </div>
          @endforelse
        </div>
      </li>

      <!-- Profil user + menu -->
      @auth
      <li class="nav-item dropdown">
        <a class="navbar-profile-toggle" data-toggle="dropdown" href="#" role="button" aria-expanded="false">
          <div class="navbar-profile">
            <img src="{{ $user->fotoUrl() }}" alt="{{ $user->name }}">
            <div class="info d-none d-md-block">
              <span class="name" title="{{ $user->name }}">{{ $user->name }}</span>
              <span class="role">{{ $roleLabel }}</span>
            </div>
            <i class="fas fa-chevron-down chevron"></i>
          </div>
        </a>
        <div class="dropdown-menu dropdown-menu-right navbar-profile-menu">
          <div class="menu-head">
            <span class="name">{{ $user->name }}</span>
            <span class="email">{{ $user->email }}</span>
          </div>
          @unless ($sembunyikanProfil)
            <a href="{{ route('profil.edit') }}" class="dropdown-item">
              <i class="far fa-user"></i> Pengaturan Profil
            </a>
            <div class="dropdown-divider m-0"></div>
          @endunless
          <form action="/logout" method="post" class="m-0">
            @csrf
            <button type="submit" class="dropdown-item logout">
              <i class="fas fa-power-off"></i> Logout
            </button>
          </form>
        </div>
      </li>
      @endauth
    </ul>

  </div>
</nav>