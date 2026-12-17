@extends('layout.auth')

@section('title', 'Lupa Password')
@section('heading', 'Lupa Password?')
@section('subtitle', 'Masukkan email terdaftar, kami kirim link untuk reset password')

@section('content')
<form action="{{ route('password.email') }}" method="post">
  @csrf

  @error('email')
    <small class="error-text">{{ $message }}</small>
  @enderror
  <div class="field">
    <i class="icon far fa-envelope"></i>
    <input type="email" name="email" placeholder="Email" value="{{ old('email') }}" required autofocus>
  </div>

  <button type="submit" class="btn-login">Kirim Link Reset</button>
</form>

<p class="back-link">
  <a href="{{ route('login') }}"><i class="fas fa-arrow-left"></i> Kembali ke Login</a>
</p>
@endsection
