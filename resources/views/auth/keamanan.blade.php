@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Pengaturan Profil</h1>
        <p>Kelola biodata dan keamanan akun kamu</p>
      </div>

      @include('auth._tab-akun')

      {{-- Pesan sukses & daftar kesalahan validasi --}}
      @include('layout._flash')

      <form method="POST" action="{{ route('profil.keamanan.update') }}" autocomplete="off">
        @csrf
        @method('PUT')

        <div class="card">
          <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-lock mr-1"></i> Ganti Password</h3>
          </div>
          <div class="card-body">
            <p class="text-muted">
              Masukkan password saat ini, lalu password baru minimal 8 karakter yang berbeda dari password saat ini.
            </p>

            <div class="form-group">
              <label for="current_password">Password Saat Ini</label>
              <div class="input-group">
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                       class="form-control @error('current_password') is-invalid @enderror">
                <div class="input-group-append">
                  <button type="button" class="btn btn-outline-secondary toggle-password" data-target="current_password" tabindex="-1" aria-label="Tampilkan password">
                    <i class="fas fa-eye"></i>
                  </button>
                </div>
                @error('current_password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 form-group">
                <label for="password">Password Baru</label>
                <div class="input-group">
                  <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                         class="form-control @error('password') is-invalid @enderror">
                  <div class="input-group-append">
                    <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password" tabindex="-1" aria-label="Tampilkan password">
                      <i class="fas fa-eye"></i>
                    </button>
                  </div>
                  @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <small class="text-muted">Minimal 8 karakter.</small>
              </div>
              <div class="col-md-6 form-group">
                <label for="password_confirmation">Konfirmasi Password Baru</label>
                <div class="input-group">
                  <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                         class="form-control">
                  <div class="input-group-append">
                    <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password_confirmation" tabindex="-1" aria-label="Tampilkan password">
                      <i class="fas fa-eye"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-save mr-1"></i> Simpan Password
            </button>
          </div>
        </div>
      </form>

    </div>
  </section>
</div>
@endsection

@section('js')
<script>
  // Tampilkan / sembunyikan isi kolom password
  document.querySelectorAll('.toggle-password').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      var kolom = document.getElementById(tombol.dataset.target);
      var ikon = tombol.querySelector('i');
      var tampil = kolom.type === 'password';
      kolom.type = tampil ? 'text' : 'password';
      ikon.classList.toggle('fa-eye', !tampil);
      ikon.classList.toggle('fa-eye-slash', tampil);
    });
  });
</script>
@endsection
