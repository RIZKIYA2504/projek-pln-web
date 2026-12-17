<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SIMMA PLN</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="{{asset('plugins/fontawesome-free/css/all.min.css')}}">
  <!-- Ionicons -->
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <!-- Tempusdominus Bootstrap 4 -->
  <link rel="stylesheet" href="{{asset('plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css')}}">
  <!-- iCheck -->
  <link rel="stylesheet" href="{{asset('plugins/icheck-bootstrap/icheck-bootstrap.min.css')}}">
  <!-- Theme style -->
  <link rel="stylesheet" href="{{asset('dist/css/adminlte.min.css')}}">
  <!-- overlayScrollbars -->
  <link rel="stylesheet" href="{{asset('plugins/overlayScrollbars/css/OverlayScrollbars.min.css')}}">
  <!-- Daterange picker -->
  <link rel="stylesheet" href="{{asset('plugins/daterangepicker/daterangepicker.css')}}">
  <!-- Tema SIMMA PLN (harus paling akhir supaya menimpa AdminLTE) -->
  <link rel="stylesheet" href="{{asset('dist/css/pln-theme.css')}}?v={{ @filemtime(public_path('dist/css/pln-theme.css')) }}">
</head>
{{-- Halaman tanpa sidebar: view anak cukup mendefinisikan section 'tanpa_sidebar' (isinya bebas) --}}
@php($tanpaSidebar = $__env->hasSection('tanpa_sidebar'))
<body class="hold-transition {{ $tanpaSidebar ? 'layout-top-nav' : 'sidebar-mini layout-fixed' }} {{ auth()->check() ? 'role-'.auth()->user()->role : '' }}">
@unless ($tanpaSidebar)
<script>
  /* Sidebar mengikuti pilihan pengguna: bila disembunyikan, tetap tersembunyi saat pindah menu
     sampai tombol menu (☰) ditekan lagi. Dipasang sebelum halaman digambar supaya tidak berkedip. */
  (function () {
    try {
      if (window.innerWidth >= 992 && localStorage.getItem('sidebarCollapsed') === '1') {
        document.body.classList.add('sidebar-collapse');
      }
    } catch (e) {}
  })();
</script>
@endunless
<div class="wrapper">

  <!-- Navbar -->
    @include('layout._navbar', ['tanpaSidebar' => $tanpaSidebar])
  <!-- /.navbar -->

  @unless ($tanpaSidebar)
  <!-- Main Sidebar Container -->
    @include('layout._sidebar')
  @endunless

  <!-- Content Wrapper. Contains page content -->
    @yield('content')
  <!-- /.content-wrapper -->

  @unless ($tanpaSidebar)
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
  @endunless
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="{{asset('plugins/jquery/jquery.min.js')}}"></script>
<!-- jQuery UI 1.11.4 -->
<script src="{{asset('plugins/jquery-ui/jquery-ui.min.js')}}"></script>
<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
<script>
  $.widget.bridge('uibutton', $.ui.button)
</script>
<!-- Bootstrap 4 -->
<script src="{{asset('plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>

<!-- AdminLTE App -->
<script src="{{asset('dist/js/adminlte.js')}}"></script>
@unless ($tanpaSidebar)
<script>
  (function () {
    var simpan = function () {
      try {
        if (window.innerWidth >= 992) {
          localStorage.setItem('sidebarCollapsed', document.body.classList.contains('sidebar-collapse') ? '1' : '0');
        }
      } catch (e) {}
    };
    // AdminLTE memicu event ini di body setiap tombol menu ditekan
    $(document).on('collapsed.lte.pushmenu shown.lte.pushmenu', simpan);
    // Cadangan bila event tidak terpicu: pantau perubahan class pada body
    new MutationObserver(simpan).observe(document.body, { attributes: true, attributeFilter: ['class'] });
  })();
</script>
@endunless
    <script src="{{ asset('dist/js/tabel-rapi.js') }}?v={{ @filemtime(public_path('dist/js/tabel-rapi.js')) }}"></script>
    <script>
    // Pengecekan ukuran berkas di browser: tampilkan ukuran ASLI berkas dan blokir bila melebihi batas input.
    (function () {
      function fmt(b) { return b >= 1048576 ? (b / 1048576).toFixed(2) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
      document.addEventListener('change', function (e) {
        var el = e.target;
        if (!el.matches || !el.matches('input[type=file][data-maks-mb]') || !el.files || !el.files[0]) return;
        var f = el.files[0], maks = parseFloat(el.dataset.maksMb) * 1048576;
        var info = el.parentNode.querySelector('.info-ukuran');
        if (!info) { info = document.createElement('div'); info.className = 'info-ukuran small mt-1'; el.insertAdjacentElement('afterend', info); }
        if (f.size > maks) {
          info.className = 'info-ukuran small mt-1 text-danger';
          info.textContent = 'Ukuran berkas ini ' + fmt(f.size) + ', melebihi batas ' + el.dataset.maksMb + ' MB. Pilih berkas lain.';
          el.value = '';
        } else {
          info.className = 'info-ukuran small mt-1 text-success';
          info.textContent = 'Ukuran berkas: ' + fmt(f.size) + ' (batas ' + el.dataset.maksMb + ' MB).';
        }
      });
    })();
    </script>
    @yield('js')
</body>
</html>