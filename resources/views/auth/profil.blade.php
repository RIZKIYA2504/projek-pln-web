@extends('layout.master')

@section('content')
@php
  $namaRole = [
    'superadmin' => 'Super Admin',
    'admin'      => 'Admin',
    'k3'         => 'K3',
    'mentor'     => 'Mentor',
    'magang'     => 'Peserta Magang',
    'peserta'    => 'Peserta',
  ][$user->role] ?? ucwords(str_replace('_', ' ', $user->role));

  $kontak = $kontak ?? null;
  $punyaFoto = (bool) $user->fotoPath();
@endphp

<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Pengaturan Profil</h1>
        <p>Kelola foto profil, nama, email, dan kontak kamu</p>
      </div>

      @include('auth._tab-akun')

      {{-- Pesan sukses & daftar kesalahan validasi --}}
      @include('layout._flash')

      {{-- HEADER PROFIL --}}
      <div class="card">
        <div class="card-body d-flex align-items-center">
          @if ($punyaFoto)
            <img src="{{ $user->fotoUrl() }}" alt="{{ $user->name }}" class="rounded-circle mr-3"
                 style="width:72px;height:72px;object-fit:cover;flex-shrink:0;">
          @else
            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mr-3"
                 style="width:72px;height:72px;font-size:22px;font-weight:700;flex-shrink:0;">
              {{ strtoupper(mb_substr($user->name, 0, 2)) }}
            </div>
          @endif
          <div style="min-width:0;">
            <h4 class="mb-0 text-truncate">{{ $user->name }}</h4>
            <div class="text-muted text-truncate">{{ $user->email }}</div>
            <span class="badge badge-primary mt-1">{{ $namaRole }}</span>
          </div>
        </div>
      </div>

      <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" autocomplete="off">
        @csrf
        @method('PATCH')

        {{-- FOTO PROFIL (semua role) --}}
        <div class="card">
          <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-camera mr-1"></i> Foto Profil</h3>
          </div>
          <div class="card-body">
            <div class="d-flex align-items-center flex-wrap">
              <img id="fotoPratinjau" src="{{ $user->fotoUrl() }}" alt="Foto profil" class="rounded-circle mr-3 mb-2"
                   style="width:96px;height:96px;object-fit:cover;flex-shrink:0;">
              <div class="mb-2" style="min-width:0;">
                <input id="foto" name="foto" type="file" data-maks-mb="2" accept=".jpg,.jpeg,.png,.webp"
                       class="form-control-file @error('foto') is-invalid @enderror">
                @error('foto') <div class="text-danger small">{{ $message }}</div> @enderror
                <small class="text-muted d-block mt-1">JPG, PNG, atau WEBP, maksimal 2 MB.</small>
                @if ($user->foto_profil)
                  <div class="custom-control custom-checkbox mt-2">
                    <input type="checkbox" class="custom-control-input" id="hapus_foto" name="hapus_foto" value="1">
                    <label class="custom-control-label" for="hapus_foto">Hapus foto profil saya</label>
                  </div>
                @elseif ($kontak && $punyaFoto)
                  <small class="text-muted d-block mt-1">Saat ini memakai pas foto dari berkas pendaftaran. Unggah foto di sini untuk menggantinya.</small>
                @endif
              </div>
            </div>
          </div>
        </div>

        {{-- INFORMASI AKUN --}}
        <div class="card">
          <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-id-card mr-1"></i> Informasi Akun</h3>
          </div>
          <div class="card-body">
            <div class="form-group">
              <label for="name">Nama Lengkap</label>
              <input id="name" name="name" type="text" required maxlength="255"
                     value="{{ old('name', $user->name) }}"
                     class="form-control @error('name') is-invalid @enderror">
              @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-0">
              <label for="email">Email</label>
              <input id="email" name="email" type="email" required maxlength="50"
                     value="{{ old('email', $user->email) }}"
                     class="form-control @error('email') is-invalid @enderror">
              @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
              <small class="text-muted">Email dipakai untuk login.</small>
            </div>

            {{-- Muncul hanya saat email diubah --}}
            <div class="form-group mt-3 mb-0" id="blokPasswordEmail" style="display:none;">
              <label for="current_password">Password Saat Ini</label>
              <div class="input-group">
                <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                       class="form-control @error('current_password') is-invalid @enderror">
                <div class="input-group-append">
                  <button type="button" class="btn btn-outline-secondary toggle-password" data-target="current_password" tabindex="-1" aria-label="Tampilkan password">
                    <i class="fas fa-eye"></i>
                  </button>
                </div>
              </div>
              @error('current_password') <div class="text-danger small">{{ $message }}</div> @enderror
              <small class="text-muted">Wajib diisi untuk mengonfirmasi perubahan email.</small>
            </div>
          </div>
        </div>

        {{-- KONTAK (peserta yang sudah diterima) --}}
        @if ($kontak)
          <div class="card">
            <div class="card-header">
              <h3 class="card-title mb-0"><i class="fas fa-address-book mr-1"></i> Kontak</h3>
            </div>
            <div class="card-body">
              <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input id="no_hp" name="no_hp" type="text" required maxlength="20"
                       value="{{ old('no_hp', $kontak->no_hp) }}"
                       class="form-control @error('no_hp') is-invalid @enderror">
                @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
              </div>
              <div class="form-group mb-0">
                <label for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" required maxlength="500"
                          class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $kontak->alamat) }}</textarea>
                @error('alamat') <div class="invalid-feedback">{{ $message }}</div> @enderror
              </div>
            </div>
          </div>
        @endif

        {{-- INFORMASI KHUSUS ROLE (hanya dilihat, dikelola admin) --}}
        @if ($user->role === 'magang')

          <div class="card">
            <div class="card-header">
              <h3 class="card-title mb-0"><i class="fas fa-graduation-cap mr-1"></i> Informasi Akademik dan Magang</h3>
            </div>
            <div class="card-body">
              <p class="text-muted">Informasi berikut berasal dari pendaftaran dan penempatan, sehingga hanya dapat diubah oleh admin.</p>
              <div class="row">
                <div class="col-md-6 form-group">
                  <label>NIM / NIS</label>
                  <input type="text" class="form-control" value="{{ $profilMagang->nim ?? '-' }}" disabled>
                </div>
                <div class="col-md-6 form-group">
                  <label>Sekolah / Kampus</label>
                  <input type="text" class="form-control" value="{{ $profilMagang->kampus ?? '-' }}" disabled>
                </div>
                <div class="col-md-6 form-group">
                  <label>Jurusan / Program Studi</label>
                  <input type="text" class="form-control" value="{{ $profilMagang->jurusan ?? '-' }}" disabled>
                </div>
                <div class="col-md-6 form-group">
                  <label>Bidang Penempatan</label>
                  <input type="text" class="form-control" value="{{ $profilMagang->nama_bidang ?? '-' }}" disabled>
                </div>
                <div class="col-12 form-group mb-0">
                  <label>Mentor Pembimbing</label>
                  <input type="text" class="form-control" value="{{ $profilMagang->nama_pembimbing ?? '-' }}" disabled>
                </div>
              </div>
            </div>
          </div>

        @elseif ($user->role === 'mentor')

          <div class="card">
            <div class="card-header">
              <h3 class="card-title mb-0"><i class="fas fa-building mr-1"></i> Informasi Penempatan</h3>
            </div>
            <div class="card-body">
              <div class="form-group">
                <label>Bidang</label>
                <input type="text" class="form-control" value="{{ $pembimbing->nama_bidang ?? '-' }}" disabled>
              </div>
              <small class="text-muted">
                <i class="fas fa-info-circle mr-1"></i>Bidang penempatan dikelola oleh admin.
              </small>
            </div>
          </div>

        @endif

        {{-- TOMBOL SIMPAN --}}
        <div class="card">
          <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
            <div class="mr-3">
              <strong>Simpan Biodata</strong><br>
              <small class="text-muted">Untuk mengganti password, buka tab Keamanan Akun.</small>
            </div>
            <button type="submit" class="btn btn-primary mt-2 mt-md-0">
              <i class="fas fa-save mr-1"></i> Simpan Perubahan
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

  // Pratinjau foto yang dipilih
  var inputFoto = document.getElementById('foto');
  if (inputFoto) {
    inputFoto.addEventListener('change', function () {
      var f = inputFoto.files && inputFoto.files[0];
      if (f) { document.getElementById('fotoPratinjau').src = URL.createObjectURL(f); }
    });
  }

  // Kolom "Password Saat Ini" hanya muncul bila email diubah
  (function () {
    var email = document.getElementById('email');
    var blok = document.getElementById('blokPasswordEmail');
    var awal = {!! json_encode(strtolower($user->email)) !!};
    var pw = document.getElementById('current_password');
    function atur() {
      var berubah = email.value.trim().toLowerCase() !== awal;
      blok.style.display = berubah ? '' : 'none';
      pw.required = berubah;
    }
    email.addEventListener('input', atur);
    atur();
  })();
</script>
@endsection
