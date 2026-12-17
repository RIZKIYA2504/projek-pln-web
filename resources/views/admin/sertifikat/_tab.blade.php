<ul class="nav nav-tabs mb-3">
  <li class="nav-item">
    <a class="nav-link {{ request()->routeIs('admin.sertifikat') ? 'active' : '' }}" href="{{ route('admin.sertifikat') }}">
      <i class="fas fa-paint-brush mr-1"></i> Desain Sertifikat
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link {{ request()->routeIs('admin.sertifikat.penerima') ? 'active' : '' }}" href="{{ route('admin.sertifikat.penerima') }}">
      <i class="fas fa-user-graduate mr-1"></i> Penerima Sertifikat
    </a>
  </li>
</ul>
