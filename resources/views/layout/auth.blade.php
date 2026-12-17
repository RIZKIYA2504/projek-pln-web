<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title')</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('dist/css/auth.css') }}">
</head>
<body>

<div class="login-card">

  <!-- Kiri: identitas aplikasi -->
  <div class="left">
    <img class="logo" src="{{ asset('dist/img/logo-pln.png') }}" alt="PLN"
         onerror="this.style.display='none'">
    <h1>Sistem Informasi<br>Manajemen Peserta Magang<br>PLN UID RKR</h1>
    <p class="tagline">Bersama Membangun Energi untuk Masa Depan</p>
  </div>

  <!-- Kanan: form (diisi tiap halaman) -->
  <div class="right @yield('right_class')">
    <h2>@yield('heading')</h2>
    <p class="subtitle">@yield('subtitle')</p>

    @foreach (['status', 'success'] as $key)
      @if (session($key))
        <div class="alert alert-success">{{ session($key) }}</div>
      @endif
    @endforeach
    @if (session('failed'))
      <div class="alert alert-danger">{{ session('failed') }}</div>
    @endif

    @yield('content')
  </div>

</div>

<script>
  // Tampil/sembunyikan password: ikon mata dengan data-target = id input
  document.querySelectorAll('.toggle[data-target]').forEach(function (icon) {
    icon.addEventListener('click', function () {
      var input = document.getElementById(this.dataset.target);
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      this.className = 'toggle far ' + (show ? 'fa-eye-slash' : 'fa-eye');
    });
  });
</script>
@stack('scripts')
</body>
</html>
