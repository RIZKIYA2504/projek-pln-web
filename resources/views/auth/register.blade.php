@extends('layout.auth')

@section('title', 'Daftar')
@section('heading', 'Buat Akun')
@section('subtitle', 'Daftar sebagai peserta magang')
@section('right_class', 'right--compact')

@section('content')
<form action="/register" method="post">
  @csrf

  @error('name')
    <small class="error-text">{{ $message }}</small>
  @enderror
  <div class="field">
    <i class="icon far fa-user"></i>
    <input type="text" name="name" placeholder="Nama Lengkap" value="{{ old('name') }}">
  </div>

  @error('email')
    <small class="error-text">{{ $message }}</small>
  @enderror
  <div class="field">
    <i class="icon far fa-envelope"></i>
    <input type="email" name="email" placeholder="Email" value="{{ old('email') }}">
  </div>

  @error('password')
    <small class="error-text">{{ $message }}</small>
  @enderror
  <div class="field">
    <i class="icon fas fa-lock"></i>
    <input type="password" name="password" id="password" placeholder="Password">
    <i class="toggle far fa-eye" data-target="password"></i>
  </div>

  @error('confirm-password')
    <small class="error-text">{{ $message }}</small>
  @enderror
  <div class="field">
    <i class="icon fas fa-lock"></i>
    <input type="password" name="confirm-password" id="confirm-password" placeholder="Konfirmasi Password">
    <i class="toggle far fa-eye" data-target="confirm-password"></i>
  </div>

  <button type="submit" class="btn-login">Daftar</button>
</form>

<p class="register">
  Sudah punya akun? <a href="/login">Masuk di sini</a>
</p>
@endsection

@push('scripts')
<script>
  // Hilangkan alert setelah 3 detik
  setTimeout(function () {
    document.querySelectorAll('.alert').forEach(function (el) { el.style.display = 'none'; });
  }, 3000);
</script>
@endpush
