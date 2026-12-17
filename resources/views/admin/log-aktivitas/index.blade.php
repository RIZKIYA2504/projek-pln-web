@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Log Aktivitas</h1>
        <p>Riwayat login serta perubahan data (tambah, ubah, hapus) yang dilakukan pengguna</p>
      </div>

      @include('layout._flash')

      {{-- Filter --}}
      <div class="card">
        <div class="card-body">
          <form method="get" action="{{ route('admin.log') }}">
            <div class="form-row">
              <div class="form-group col-md-3">
                <label class="small mb-1">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari aktivitas...">
              </div>
              <div class="form-group col-md-2">
                <label class="small mb-1">Aksi</label>
                <select name="aksi" class="form-control form-control-sm">
                  <option value="">Semua</option>
                  @foreach ($aksiList as $a)
                    <option value="{{ $a }}" @selected(request('aksi') === $a)>{{ $a }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group col-md-2">
                <label class="small mb-1">Modul</label>
                <select name="modul" class="form-control form-control-sm">
                  <option value="">Semua</option>
                  @foreach ($modulList as $m)
                    <option value="{{ $m }}" @selected(request('modul') === $m)>{{ $m }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group col-md-2">
                <label class="small mb-1">Dari tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}" class="form-control form-control-sm">
              </div>
              <div class="form-group col-md-2">
                <label class="small mb-1">Sampai tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control form-control-sm">
              </div>
              <div class="form-group col-md-1 d-flex align-items-end">
                <button class="btn btn-primary btn-sm btn-block" type="submit"><i class="fas fa-search"></i></button>
              </div>
            </div>
            <a href="{{ route('admin.log') }}" class="btn btn-link btn-sm px-0">Reset filter</a>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
          <h3 class="card-title mb-0">{{ number_format($daftar->total()) }} catatan <small class="text-muted">(dari {{ number_format($total) }} total)</small></h3>
          <div>
            @include('layout._tombol-unduh', ['url' => route('admin.log.csv')])
            <button type="button" class="btn btn-outline-danger btn-sm" data-toggle="modal" data-target="#modalBersih">
              <i class="fas fa-broom mr-1"></i> Bersihkan log lama
            </button>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover table-sm mb-0">
            <thead>
              <tr>
                <th style="white-space:nowrap">Waktu</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Modul</th>
                <th>Deskripsi</th>
                <th>IP</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftar as $log)
                <tr>
                  <td class="text-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                  <td>
                    {{ $log->user_nama ?: 'Sistem / tamu' }}
                    @if ($log->role) <br><small class="text-muted">{{ $log->role }}</small> @endif
                  </td>
                  <td><span class="badge badge-{{ $log->badge() }}">{{ $log->aksi }}</span></td>
                  <td>{{ $log->modul ?: '-' }}</td>
                  <td style="min-width:260px">{{ $log->deskripsi }}</td>
                  <td class="text-nowrap"><small>{{ $log->ip_address }}</small></td>
                  <td class="text-right">
                    @if ($log->data_lama || $log->data_baru)
                      <button type="button" class="btn btn-info btn-xs btn-detail"
                              data-judul="{{ $log->deskripsi }}"
                              data-lama='@json($log->data_lama)'
                              data-baru='@json($log->data_baru)'>
                        <i class="fas fa-eye"></i> Detail
                      </button>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($daftar->hasPages())
          <div class="card-footer">{{ $daftar->links() }}</div>
        @endif
      </div>

    </div>
  </section>
</div>

{{-- Modal detail perubahan --}}
<div class="modal fade" id="modalDetail" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail perubahan</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="text-muted" id="detailJudul"></p>
        <table class="table table-sm table-bordered mb-0">
          <thead><tr><th style="width:28%">Kolom</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
          <tbody id="detailBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

{{-- Modal bersihkan log --}}
<div class="modal fade" id="modalBersih" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form class="modal-content" method="post" action="{{ route('admin.log.bersihkan') }}"
          onsubmit="return confirm('Hapus permanen log sesuai pilihan ini? Tindakan ini tidak bisa dibatalkan.');">
      @csrf
      @method('DELETE')
      <div class="modal-header">
        <h5 class="modal-title">Bersihkan log</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="text-muted mb-3">
          Saat ini ada <b>{{ number_format($total) }}</b> log.
          @if ($tertua)
            Yang tertua tercatat <b>{{ \Illuminate\Support\Carbon::parse($tertua)->format('d/m/Y H:i') }}</b>.
          @endif
        </p>

        <div class="custom-control custom-radio mb-2">
          <input type="radio" id="modeLama" name="mode" value="lama" class="custom-control-input" checked>
          <label class="custom-control-label" for="modeLama">Hapus log yang lebih tua dari N hari</label>
        </div>
        <div class="form-group ml-4" id="kotakHari">
          <div class="input-group" style="max-width:220px">
            <input type="number" name="hari" min="1" max="3650" value="30" class="form-control">
            <div class="input-group-append"><span class="input-group-text">hari</span></div>
          </div>
          <small class="text-muted">Contoh: 30 = log yang lebih lama dari sebulan lalu dihapus.</small>
        </div>

        <div class="custom-control custom-radio">
          <input type="radio" id="modeSemua" name="mode" value="semua" class="custom-control-input">
          <label class="custom-control-label text-danger" for="modeSemua">Hapus semua log</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger">Hapus</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('js')
<script>
  // Kolom "hari" hanya aktif bila memilih hapus berdasarkan umur log
  $('input[name=mode]').on('change', function () {
    var lama = $('#modeLama').is(':checked');
    $('#kotakHari input').prop('disabled', !lama);
    $('#kotakHari').css('opacity', lama ? 1 : .4);
  });

  $('.btn-detail').on('click', function () {
    var lama = $(this).data('lama') || {};
    var baru = $(this).data('baru') || {};
    var kunci = Object.keys(Object.assign({}, lama, baru));
    var $body = $('#detailBody').empty();

    function teks(v) { return (v === null || v === undefined || v === '') ? '-' : String(v); }

    kunci.forEach(function (k) {
      var $tr = $('<tr>');
      $tr.append($('<td>').append($('<code>').text(k)));
      $tr.append($('<td>').text(teks(lama[k])));
      $tr.append($('<td>').text(teks(baru[k])));
      $body.append($tr);
    });

    $('#detailJudul').text($(this).data('judul'));
    $('#modalDetail').modal('show');
  });
</script>
@endsection
