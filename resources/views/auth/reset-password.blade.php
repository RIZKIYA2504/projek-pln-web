@extends('layout.auth')

@section('title', 'Reset Password')
@section('heading', 'Password Baru')
@section('subtitle', 'Silakan buat password baru untuk akun Anda')

@section('content')
<form action="{{ route('password.update') }}" method="post">
  @csrf
  <input type="hidden" name="token" value="{{ $token }}">

  @error('email')
    <small class="error-text">{{ $message }}</small>
  @enderror
  <div class="field">
    <i class="icon far fa-envelope"></i>
    <input type="email" name="email" placeholder="Email" value="{{ old('email', request('email')) }}" required>
  </div>

  @error('password')
    <small class="error-text">{{ $message }}</small>
  @enderror
  <div class="field">
    <i class="icon fas fa-lock"></i>
    <input type="password" name="password" id="password" placeholder="Password Baru" required>
    <i class="toggle far fa-eye" data-target="password"></i>
  </div>

  <div class="field">
    <i class="icon fas fa-lock"></i>
    <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Konfirmasi Password Baru" required>
    <i class="toggle far fa-eye" data-target="password_confirmation"></i>
  </div>

  <button type="submit" class="btn-login">Reset Password</button>
</form>

<p class="back-link">
  <a href="{{ route('login') }}"><i class="fas fa-arrow-left"></i> Kembali ke Login</a>
</p>
@endsection
