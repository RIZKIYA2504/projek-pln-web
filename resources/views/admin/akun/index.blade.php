@extends('layout.master')

@section('content')
@php
  $namaRole = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'k3' => 'K3', 'mentor' => 'Mentor', 'magang' => 'Peserta Magang'];
  $warnaRole = ['superadmin' => 'dark', 'admin' => 'primary', 'k3' => 'info', 'mentor' => 'success', 'magang' => 'secondary'];
  $namaStatus = ['active' => 'Aktif', 'verify' => 'Menunggu verifikasi', 'banned' => 'Diblokir', 'nonaktif' => 'Nonaktif'];
  $warnaStatus = ['active' => 'success', 'verify' => 'warning', 'banned' => 'danger', 'nonaktif' => 'secondary'];

  // Modal dibuka lagi bila simpan gagal, supaya pesan kesalahan dan isian lama terlihat
  $editId   = old('_edit_id');
  $gagal    = $errors->any();
  $aksiForm = $editId ? route('user.update', $editId) : route('user.store');
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Kelola Akun</h1>
        <p>Tambah dan ubah akun admin, K3, mentor, dan peserta magang. Akun pendaftar yang belum diterima tidak ditampilkan di sini. Untuk menghapus akun, gunakan menu Kelola Data.</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px">
            <form method="get" action="{{ route('user.index') }}" class="form-inline flex-wrap" style="gap:8px">
              <input type="text" name="q" value="{{ $cari }}" class="form-control form-control-sm" style="min-width:220px" placeholder="Cari akun...">
              <select name="role" class="form-control form-control-sm">
                <option value="">Semua role</option>
                @foreach ($namaRole as $k => $v)
                  <option value="{{ $k }}" @selected($role === $k)>{{ $v }} ({{ $jumlah[$k] ?? 0 }})</option>
                @endforeach
              </select>
              <select name="status" class="form-control form-control-sm">
                <option value="">Semua status</option>
                @foreach ($namaStatus as $k => $v)
                  <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                @endforeach
              </select>
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search mr-1"></i> Tampilkan</button>
              @if ($cari !== '' || $role || $status)
                <a href="{{ route('user.index') }}" class="btn btn-link btn-sm">Reset</a>
              @endif
            </form>
            <button type="button" class="btn btn-primary btn-sm" id="btnTambah"><i class="fas fa-plus mr-1"></i> Tambah Akun</button>
          </div>
        </div>
      </div>

      {{-- Tabel terpisah, urut: admin / superadmin / mentor / K3, peserta magang, selesai magang, lalu nonaktif --}}
      @php
        $hariIni = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
        $hariNonaktif = \App\Console\Commands\NonaktifkanAkunSelesai::HARI;
        $kelompok = array_filter([
          ['judul' => 'Admin, Superadmin, Mentor & K3', 'ikon' => 'fa-user-shield', 'data' => $petugas, 'kolomRole' => true, 'tipe' => 'petugas',
           'ket' => null, 'kosong' => 'Tidak ada akun yang cocok.'],
          ['judul' => 'Peserta Magang', 'ikon' => 'fa-user-graduate', 'data' => $aktif, 'kolomRole' => false, 'tipe' => 'aktif',
           'ket' => 'Magang masih berjalan atau belum dimulai.', 'kosong' => 'Tidak ada akun peserta magang yang cocok.'],
          ['judul' => 'Selesai Magang', 'ikon' => 'fa-flag-checkered', 'data' => $selesai, 'kolomRole' => false, 'tipe' => 'selesai',
           'ket' => 'Magang sudah selesai. Akun dinonaktifkan otomatis '.$hariNonaktif.' hari setelah tanggal selesai, lalu pindah ke tabel Nonaktif.', 'kosong' => 'Tidak ada akun yang sudah selesai magang.'],
          ['judul' => 'Nonaktif', 'ikon' => 'fa-user-clock', 'data' => $alumni, 'kolomRole' => false, 'tipe' => 'alumni',
           'ket' => 'Akun yang sudah dinonaktifkan. Seluruh datanya tetap tersimpan.', 'kosong' => 'Belum ada akun nonaktif.'],
        ], fn ($k) => $k['data'] !== null);
      @endphp

      @foreach ($kelompok as $k)
        @php
          $daftar = $k['data'];
          $tipe = $k['tipe'];
          $jmlKolom = 5 + ($k['kolomRole'] ? 1 : 0) + ($tipe === 'selesai' ? 2 : ($tipe === 'alumni' ? 1 : 0));
        @endphp
        <div class="card">
          <div class="card-header">
            <h3 class="card-title mb-0">
              <i class="fas {{ $k['ikon'] }} mr-1"></i> {{ $k['judul'] }}
              <span class="badge badge-primary ml-1">{{ $daftar->total() }}</span>
            </h3>
          </div>

          <div class="card-body table-responsive p-0">
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th style="width:60px">No</th>
                  <th>Nama</th>
                  <th class="text-center">Email</th>
                  @if ($k['kolomRole']) <th>Role</th> @endif
                  @if (in_array($tipe, ['selesai', 'alumni'], true)) <th>Selesai Magang</th> @endif
                  @if ($tipe === 'selesai') <th>Dinonaktifkan Pada</th> @endif
                  <th>Status</th>
                  <th style="width:80px"></th>
                </tr>
              </thead>
              <tbody>
                @forelse ($daftar as $i => $u)
                  @php
                    $tglSelesai = $u->tgl_selesai ? \Carbon\Carbon::parse($u->tgl_selesai)->startOfDay() : null;
                    $nonaktifPada = $tglSelesai ? $tglSelesai->copy()->addDays($hariNonaktif)->addDay() : null;
                    $sisaHari = $nonaktifPada ? max(0, (int) round($hariIni->diffInDays($nonaktifPada, false))) : null;
                  @endphp
                  <tr>
                    <td class="text-center">{{ $daftar->firstItem() + $i }}</td>
                    <td><b>{{ $u->name }}</b></td>
                    <td class="text-center">{{ $u->email }}</td>
                    @if ($k['kolomRole'])
                      <td class="text-center"><span class="badge badge-{{ $warnaRole[$u->role] ?? 'secondary' }}">{{ $namaRole[$u->role] ?? $u->role }}</span></td>
                    @endif
                    @if (in_array($tipe, ['selesai', 'alumni'], true))
                      <td class="text-center text-nowrap">{{ $tglSelesai ? $tglSelesai->format('d/m/Y') : '-' }}</td>
                    @endif
                    @if ($tipe === 'selesai')
                      <td class="text-center text-nowrap">
                        @if ($nonaktifPada)
                          {{ $nonaktifPada->format('d/m/Y') }}<br>
                          <small class="text-muted">{{ $sisaHari > 0 ? $sisaHari.' hari lagi' : 'segera' }}</small>
                        @else
                          -
                        @endif
                      </td>
                    @endif
                    <td class="text-center"><span class="badge badge-{{ $warnaStatus[$u->status] ?? 'secondary' }}">{{ $namaStatus[$u->status] ?? $u->status }}</span></td>
                    <td class="text-right text-nowrap">
                      <button type="button" class="btn btn-warning btn-sm btn-edit" title="Ubah"
                              data-action="{{ route('user.update', $u->id) }}"
                              data-id="{{ $u->id }}"
                              data-name="{{ $u->name }}"
                              data-email="{{ $u->email }}"
                              data-role="{{ $u->role }}"
                              data-status="{{ $u->status }}"
                              data-halangan="{{ $halangan[$u->id] ?? '' }}">
                        <i class="fas fa-edit"></i>
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="{{ $jmlKolom }}" class="text-center text-muted py-4">{{ $k['kosong'] ?? 'Tidak ada akun yang cocok.' }}</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          @if ($daftar->hasPages())
            <div class="card-footer">{{ $daftar->links() }}</div>
          @endif
        </div>
      @endforeach

    </div>
  </section>
</div>

{{-- Modal tambah / ubah akun (satu modal dipakai bersama) --}}
<div class="modal fade" id="modalAkun" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form class="modal-content" id="formAkun" method="post" action="{{ $aksiForm }}" autocomplete="off">
      @csrf
      <input type="hidden" name="_method" id="fieldMethod" value="{{ $editId ? 'PUT' : 'POST' }}">
      <input type="hidden" name="_edit_id" id="fieldEditId" value="{{ $editId }}">

      <div class="modal-header">
        <h5 class="modal-title" id="judulModal">{{ $editId ? 'Ubah Akun' : 'Tambah Akun' }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>

      <div class="modal-body">
        @if ($gagal)
          <div class="alert alert-danger py-2">
            <ul class="mb-0 pl-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
          </div>
        @endif

        <div class="form-group">
          <label for="fieldName">Nama</label>
          <input type="text" name="name" id="fieldName" class="form-control" maxlength="255" value="{{ old('name') }}" required>
        </div>
        <div class="form-group">
          <label for="fieldEmail">Email</label>
          <input type="email" name="email" id="fieldEmail" class="form-control" maxlength="50" value="{{ old('email') }}" required>
        </div>

        <div class="row">
          <div class="col-md-6 form-group">
            <label for="fieldRole">Role</label>
            <select name="role" id="fieldRole" class="form-control" required>
              <option value="admin">Admin</option>
              <option value="k3">K3</option>
              <option value="mentor">Mentor</option>
              <option value="magang">Peserta Magang</option>
            </select>
          </div>
          <div class="col-md-6 form-group" id="grupStatus">
            <label for="fieldStatus">Status</label>
            <select name="status" id="fieldStatus" class="form-control">
              <option value="active">Aktif</option>
              <option value="verify">Menunggu verifikasi</option>
              <option value="banned">Diblokir</option>
              <option value="nonaktif">Nonaktif</option>
            </select>
          </div>
        </div>
        <div class="text-muted small mb-3 d-none" id="infoSuper">
          <i class="fas fa-lock mr-1"></i> Role dan status akun superadmin dikunci.
        </div>
        <div class="alert alert-warning py-2 small d-none" id="infoHalangan"><i class="fas fa-lock mr-1"></i> <span></span></div>
        {{-- Role yang dikunci (select disabled tidak ikut terkirim) dikirim lewat kolom tersembunyi ini --}}
        <input type="hidden" name="role" id="roleKunci" value="" disabled>

        <div class="row">
          <div class="col-md-6 form-group mb-0">
            <label for="fieldPassword">Password <span class="text-muted font-weight-normal" id="ketPassword"></span></label>
            <div class="input-group">
              <input type="password" name="password" id="fieldPassword" class="form-control" minlength="8" maxlength="50" autocomplete="new-password">
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="fieldPassword" tabindex="-1" aria-label="Tampilkan password"><i class="fas fa-eye"></i></button>
              </div>
            </div>
          </div>
          <div class="col-md-6 form-group mb-0">
            <label for="fieldPassword2">Konfirmasi password</label>
            <div class="input-group">
              <input type="password" name="password_confirmation" id="fieldPassword2" class="form-control" minlength="8" maxlength="50" autocomplete="new-password">
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="fieldPassword2" tabindex="-1" aria-label="Tampilkan password"><i class="fas fa-eye"></i></button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="far fa-save mr-1"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('js')
<script>
  (function () {
    var $modal = $('#modalAkun');
    var urlTambah = @json(route('user.store'));

    function siapkan(mode, d) {
      var edit = mode === 'edit';
      var super_ = edit && d.role === 'superadmin';

      $('#judulModal').text(edit ? 'Ubah Akun' : 'Tambah Akun');
      $('#formAkun').attr('action', edit ? d.action : urlTambah);
      $('#fieldMethod').val(edit ? 'PUT' : 'POST');
      $('#fieldEditId').val(edit ? d.id : '');
      $('#fieldName').val(edit ? d.name : '');
      $('#fieldEmail').val(edit ? d.email : '');
      var halangan = edit && !super_ ? (d.halangan || '') : '';
      $('#fieldRole').val(edit && !super_ ? d.role : 'admin').prop('disabled', super_ || halangan !== '');
      $('#roleKunci').val(halangan !== '' ? d.role : '').prop('disabled', halangan === '');
      $('#infoHalangan').toggleClass('d-none', halangan === '').find('span').text(halangan);
      $('#fieldStatus').val(edit && !super_ ? d.status : 'active').prop('disabled', super_ || !edit);
      $('#grupStatus').toggle(edit);
      $('#infoSuper').toggleClass('d-none', !super_);
      $('#fieldPassword, #fieldPassword2').val('').prop('required', !edit);
      $('#ketPassword').text(edit ? '(kosongkan bila tidak diganti)' : '');
    }

    $('#btnTambah').on('click', function () { siapkan('tambah'); $modal.modal('show'); });
    $('.btn-edit').on('click', function () { siapkan('edit', $(this).data()); $modal.modal('show'); });
    $modal.on('shown.bs.modal', function () { $('#fieldName').trigger('focus'); });

    // Tampilkan / sembunyikan isi kolom password
    $('.toggle-password').on('click', function () {
      var $k = $('#' + $(this).data('target'));
      var tampil = $k.attr('type') === 'password';
      $k.attr('type', tampil ? 'text' : 'password');
      $(this).find('i').toggleClass('fa-eye', !tampil).toggleClass('fa-eye-slash', tampil);
    });

    // Setiap modal dibuka, password kembali tersembunyi
    $modal.on('show.bs.modal', function () {
      $('#fieldPassword, #fieldPassword2').attr('type', 'password');
      $('.toggle-password i').removeClass('fa-eye-slash').addClass('fa-eye');
    });

    @if ($gagal)
      // Kembalikan mode & isian lama setelah validasi gagal
      @if ($editId)
        var $tombol = $('.btn-edit[data-id="{{ $editId }}"]');
        siapkan('edit', $tombol.length ? $tombol.data() : { action: @json($aksiForm), id: @json($editId), role: @json(old('role', 'admin')) });
      @else
        siapkan('tambah');
      @endif
      $('#fieldName').val(@json(old('name', '')));
      $('#fieldEmail').val(@json(old('email', '')));
      @if (old('role')) $('#fieldRole').val(@json(old('role'))); @endif
      @if (old('status') && $editId) $('#fieldStatus').val(@json(old('status'))); @endif
      $modal.modal('show');
    @endif
  })();
</script>
@endsection
