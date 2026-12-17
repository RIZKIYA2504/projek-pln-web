@extends('layout.auth')

@section('title', 'Login')
@section('heading', 'Selamat Datang')
@section('subtitle', 'Silakan login untuk melanjutkan')

@section('content')
<form action="/login" method="post">
  @csrf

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

  <div class="row-extra">
    <label>
      <input type="checkbox" name="remember" id="remember"> Ingat Saya
    </label>
    <a href="{{ route('password.request') }}">Lupa Password?</a>
  </div>

  <button type="submit" class="btn-login">Login</button>
</form>

<p class="register">
  Belum punya akun? <a href="/register">Daftar di sini</a>
</p>
@endsection
