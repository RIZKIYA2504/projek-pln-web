{{-- Tab pengaturan akun: Biodata | Keamanan Akun --}}
<ul class="nav nav-pills mb-3">
  <li class="nav-item">
    <a class="nav-link {{ request()->routeIs('profil.edit') ? 'active' : '' }}" href="{{ route('profil.edit') }}">
      <i class="far fa-id-card mr-1"></i> Biodata
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link {{ request()->routeIs('profil.keamanan') ? 'active' : '' }}" href="{{ route('profil.keamanan') }}">
      <i class="fas fa-shield-alt mr-1"></i> Keamanan Akun
    </a>
  </li>
</ul>
