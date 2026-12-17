@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Backup &amp; Restore Data</h1>
        <p>Cadangkan database <b>{{ $dbNama }}</b> (dan berkas unggahan peserta), atau pulihkan dari backup sebelumnya</p>
      </div>

      @include('layout._flash')

      <div class="row">
        {{-- Buat backup --}}
        <div class="col-lg-5">
          <div class="card">
            <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-database mr-1"></i> Buat backup baru</h3></div>
            <form method="post" action="{{ route('admin.backup.buat') }}">
              @csrf
              <div class="card-body">
                <div class="custom-control custom-radio mb-2">
                  <input type="radio" id="jenisSql" name="jenis" value="sql" class="custom-control-input" checked>
                  <label for="jenisSql" class="custom-control-label">
                    <b>Database saja</b> (.sql) <br><small class="text-muted">Cepat dan kecil. Cocok untuk backup rutin.</small>
                  </label>
                </div>
                <div class="custom-control custom-radio">
                  <input type="radio" id="jenisZip" name="jenis" value="zip" class="custom-control-input" @disabled(! $zipTersedia)>
                  <label for="jenisZip" class="custom-control-label">
                    <b>Database + berkas unggahan</b> (.zip) <br>
                    <small class="text-muted">
                      Termasuk berkas pendaftar, laporan akhir, foto logbook/absen, dan desain sertifikat.
                      @unless ($zipTersedia) <span class="text-danger">Ekstensi PHP <code>zip</code> belum aktif.</span> @endunless
                    </small>
                  </label>
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Buat backup sekarang</button>
              </div>
            </form>
          </div>

          <div class="alert alert-light border small">
            <i class="fas fa-info-circle text-primary mr-1"></i>
            Sesi login, cache, dan antrean tidak ikut di-backup. Simpan salinan backup di luar komputer server
            (flashdisk / cloud) dengan tombol <b>Unduh</b>, karena backup di server ikut hilang bila disknya rusak.
          </div>
        </div>

        {{-- Restore dari unggahan --}}
        <div class="col-lg-7">
          <div class="card card-outline card-danger">
            <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-upload mr-1"></i> Pulihkan dari berkas backup</h3></div>
            <form method="post" action="{{ route('admin.backup.unggah') }}" enctype="multipart/form-data"
                  onsubmit="return confirm('YAKIN? Seluruh data saat ini akan DITIMPA oleh isi backup.');">
              @csrf
              <div class="card-body">
                <div class="alert alert-warning small mb-3">
                  <i class="fas fa-exclamation-triangle mr-1"></i>
                  Seluruh data saat ini akan <b>ditimpa</b>, termasuk akun dan password sesuai kondisi saat backup dibuat.
                  Sistem otomatis membuat backup <code>_prarestore</code> lebih dulu sebagai jaring pengaman.
                </div>
                <div class="form-group">
                  <label>Berkas backup (.sql / .zip)</label>
                  <input type="file" name="berkas" class="form-control-file" accept=".sql,.zip" required>
                  <small class="text-muted">Hanya berkas hasil backup aplikasi ini. Ukuran dibatasi <code>upload_max_filesize</code> di php.ini.</small>
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>Password Anda</label>
                    <input type="password" name="password" class="form-control" autocomplete="current-password" required>
                  </div>
                  <div class="form-group col-md-6">
                    <label>Ketik <code>PULIHKAN</code></label>
                    <input type="text" name="konfirmasi" class="form-control" autocomplete="off" required>
                  </div>
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" class="btn btn-danger"><i class="fas fa-undo mr-1"></i> Pulihkan dari unggahan</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      {{-- Daftar backup --}}
      <div class="card">
        <div class="card-header"><h3 class="card-title mb-0">Backup tersimpan di server ({{ count($daftar) }})</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr><th>Nama berkas</th><th>Jenis</th><th>Ukuran</th><th>Dibuat</th><th></th></tr>
            </thead>
            <tbody>
              @forelse ($daftar as $b)
                <tr>
                  <td>
                    <code>{{ $b['nama'] }}</code>
                    @if ($b['pra']) <span class="badge badge-warning ml-1">cadangan sebelum restore</span> @endif
                  </td>
                  <td>{{ $b['tipe'] }}</td>
                  <td>{{ \App\Support\BackupData::ukuranTeks($b['ukuran']) }}</td>
                  <td>{{ $b['waktu']->format('d/m/Y H:i') }}</td>
                  <td class="text-right text-nowrap">
                    <a href="{{ route('admin.backup.unduh', $b['nama']) }}" class="btn btn-info btn-sm" title="Unduh"><i class="fas fa-download"></i></a>
                    <button type="button" class="btn btn-warning btn-sm btn-pulihkan" title="Pulihkan"
                            data-nama="{{ $b['nama'] }}"
                            data-aksi="{{ route('admin.backup.pulihkan', $b['nama']) }}">
                      <i class="fas fa-undo"></i>
                    </button>
                    <form action="{{ route('admin.backup.hapus', $b['nama']) }}" method="post" class="d-inline"
                          onsubmit="return confirm('Hapus berkas backup ini dari server?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash-alt"></i></button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada backup. Klik "Buat backup sekarang".</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>

{{-- Modal pulihkan dari backup di server --}}
<div class="modal fade" id="modalPulihkan" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form class="modal-content" method="post" id="formPulihkan" action="#"
          onsubmit="return confirm('YAKIN? Seluruh data saat ini akan DITIMPA oleh isi backup.');">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title">Pulihkan data</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p>Memulihkan dari <code id="namaPulihkan"></code></p>
        <div class="alert alert-warning small">
          Seluruh data saat ini akan <b>ditimpa</b>. Sistem membuat backup <code>_prarestore</code> lebih dulu.
        </div>
        <div class="form-group">
          <label>Password Anda</label>
          <input type="password" name="password" class="form-control" autocomplete="current-password" required>
        </div>
        <div class="form-group mb-0">
          <label>Ketik <code>PULIHKAN</code></label>
          <input type="text" name="konfirmasi" class="form-control" autocomplete="off" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger">Pulihkan</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('js')
<script>
  $('.btn-pulihkan').on('click', function () {
    $('#namaPulihkan').text($(this).data('nama'));
    $('#formPulihkan').attr('action', $(this).data('aksi'));
    $('#formPulihkan')[0].reset();
    $('#modalPulihkan').modal('show');
  });
</script>
@endsection
