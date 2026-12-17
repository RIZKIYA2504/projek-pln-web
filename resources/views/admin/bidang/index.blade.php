@extends('layout.master')

@section('content')
@php
  $bukaMentor = session('buka_mentor') ?? old('_mentor_bidang');   // modal mentor dibuka lagi setelah simpan/gagal
  $gagalBidang = $errors->any() && ! old('_mentor_bidang');         // modal tambah/ubah bidang dibuka lagi
  $editId   = old('_edit_id');
  $aksiForm = $editId ? route('admin.bidang.update', $editId) : route('admin.bidang.store');
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Bidang</h1>
        <p>Daftar bidang beserta mentor dan anak magang di tiap bidang</p>
      </div>

      @include('layout._flash')

      @unless ($adaMentor)
        <div class="alert alert-warning">
          Tabel <code>pembimbing_magangs</code> belum tersedia, jadi mentor belum bisa dikelola.
        </div>
      @endunless

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Daftar Bidang</h3>
          <button type="button" class="btn btn-primary btn-sm" id="btnTambah">
            <i class="fas fa-plus mr-1"></i> Tambah Bidang
          </button>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th style="width:60px">No</th>
                <th>Nama Bidang</th>
                <th>Keterangan</th>
                <th>Senior Manajer</th>
                <th>Mentor</th>
                <th class="text-center">Anak Magang</th>
                <th style="width:140px"></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftar as $i => $b)
                @php $jmlPeserta = $b->peserta_magang_count ?? 0; @endphp
                <tr>
                  <td>{{ $i + 1 }}</td>
                  <td><b>{{ $b->nama_bidang }}</b></td>
                  <td>{{ $b->keterangan ?: '-' }}</td>
                  <td>{{ $b->nama_senior_manajer ?: '-' }}</td>
                  <td>
                    @forelse ($mentorData[$b->id] as $m)
                      <div>{{ $m['nama'] }} <small class="text-muted">({{ $m['peserta'] }} peserta)</small></div>
                    @empty
                      <span class="text-muted">Belum ada mentor</span>
                    @endforelse
                  </td>
                  <td class="text-center">
                    <span class="badge badge-{{ $jmlPeserta > 0 ? 'primary' : 'secondary' }}">{{ $jmlPeserta }}</span>
                  </td>
                  <td class="text-right text-nowrap">
                    @if ($adaMentor)
                      <button type="button" class="btn btn-info btn-sm btn-mentor" title="Kelola mentor"
                              data-id="{{ $b->id }}" data-nama="{{ $b->nama_bidang }}">
                        <i class="fas fa-user-tie"></i>
                      </button>
                    @endif
                    <button type="button" class="btn btn-warning btn-sm btn-edit" title="Ubah"
                            data-action="{{ route('admin.bidang.update', $b) }}"
                            data-id="{{ $b->id }}"
                            data-nama="{{ $b->nama_bidang }}"
                            data-keterangan="{{ $b->keterangan }}"
                            data-senior="{{ $b->nama_senior_manajer }}">
                      <i class="fas fa-edit"></i>
                    </button>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-4">
                  Belum ada bidang. Klik <b>Tambah Bidang</b> untuk membuat yang pertama.
                </td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>

{{-- Modal tambah / ubah bidang (satu modal dipakai bersama) --}}
<div class="modal fade" id="modalBidang" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form class="modal-content" id="formBidang" method="post" action="{{ $aksiForm }}">
      @csrf
      <input type="hidden" name="_method" id="fieldMethod" value="{{ $editId ? 'PUT' : 'POST' }}">
      <input type="hidden" name="_edit_id" id="fieldEditId" value="{{ $editId }}">

      <div class="modal-header">
        <h5 class="modal-title" id="judulModal">{{ $editId ? 'Ubah Bidang' : 'Tambah Bidang' }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>

      <div class="modal-body">
        <div class="form-group">
          <label for="fieldNama">Nama Bidang</label>
          <input type="text" name="nama_bidang" id="fieldNama" class="form-control" maxlength="100"
                 placeholder="Contoh: Umum, Teknik, Keuangan" value="{{ old('nama_bidang') }}" required>
        </div>
        <div class="form-group">
          <label for="fieldKet">Keterangan</label>
          <textarea name="keterangan" id="fieldKet" rows="3" class="form-control" maxlength="500"
                    placeholder="Penjelasan singkat tentang bidang ini">{{ old('keterangan') }}</textarea>
        </div>
        <div class="form-group mb-0">
          <label for="fieldSenior">Nama Senior Manajer</label>
          <input type="text" name="nama_senior_manajer" id="fieldSenior" class="form-control" maxlength="100"
                 placeholder="Contoh: Inu Suprianto" value="{{ old('nama_senior_manajer') }}">
          <small class="text-muted">Dicetak di sertifikat sebagai penanda tangan untuk peserta di bidang ini.</small>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="far fa-save mr-1"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

{{-- Modal mentor bidang --}}
@if ($adaMentor)
<div class="modal fade" id="modalMentor" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form class="modal-content" id="formMentor" method="post" action="#">
      @csrf
      <input type="hidden" name="_mentor_bidang" id="fieldMentorBidang" value="">

      <div class="modal-header">
        <h5 class="modal-title">Mentor bidang: <span id="namaBidangMentor"></span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>

      <div class="modal-body">
        <h6 class="text-muted">Mentor saat ini</h6>
        <ul class="list-group mb-3" id="daftarMentor"></ul>

        <div class="form-group mb-0">
          <label for="fieldMentorId">Tambah mentor ke bidang ini</label>
          <select name="mentor_id" id="fieldMentorId" class="form-control" required>
            <option value="">— Pilih akun mentor —</option>
            @foreach ($akunMentor as $a)
              <option value="{{ $a['id'] }}">{{ $a['label'] }}</option>
            @endforeach
          </select>
          @if ($akunMentor->isEmpty())
            <div class="text-danger small mt-1">Belum ada akun mentor. Buat dulu di menu Kelola Akun.</div>
          @endif
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-dismiss="modal">Tutup</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Tambahkan</button>
      </div>
    </form>
  </div>
</div>
@endif
@endsection

@section('js')
<script>
  (function () {
    var $modal = $('#modalBidang');
    var urlTambah = @json(route('admin.bidang.store'));
    var urlMentor = @json(route('admin.bidang.mentor.tambah', ['bidang' => '__ID__']));
    var mentorData = @json($mentorData);

    /* ---- modal bidang ---- */
    function siapkan(mode, data) {
      var edit = mode === 'edit';
      $('#judulModal').text(edit ? 'Ubah Bidang' : 'Tambah Bidang');
      $('#formBidang').attr('action', edit ? data.action : urlTambah);
      $('#fieldMethod').val(edit ? 'PUT' : 'POST');
      $('#fieldEditId').val(edit ? data.id : '');
      $('#fieldNama').val(edit ? data.nama : '');
      $('#fieldKet').val(edit ? data.keterangan : '');
      $('#fieldSenior').val(edit ? (data.senior || '') : '');
    }

    $('#btnTambah').on('click', function () {
      siapkan('tambah');
      $modal.modal('show');
    });

    $('.btn-edit').on('click', function () {
      var d = $(this).data();
      siapkan('edit', { action: d.action, id: d.id, nama: d.nama, keterangan: d.keterangan, senior: d.senior });
      $modal.modal('show');
    });

    $modal.on('shown.bs.modal', function () { $('#fieldNama').trigger('focus'); });

    /* ---- modal mentor ---- */
    function bukaMentor(id, nama) {
      var $ul = $('#daftarMentor').empty();
      var daftar = mentorData[id] || [];

      if (!daftar.length) {
        $ul.append($('<li class="list-group-item text-muted">').text('Belum ada mentor di bidang ini.'));
      }
      daftar.forEach(function (m) {
        var $li = $('<li class="list-group-item d-flex justify-content-between align-items-center">');
        $li.append($('<span>').append($('<b>').text(m.nama), '<br>', $('<small class="text-muted">').text(m.email)));
        $li.append($('<span class="badge badge-primary badge-pill">').text(m.peserta + ' peserta'));
        $ul.append($li);
      });

      $('#namaBidangMentor').text(nama);
      $('#fieldMentorBidang').val(id);
      $('#formMentor').attr('action', urlMentor.replace('__ID__', id));
      $('#fieldMentorId').val('');
      $('#modalMentor').modal('show');
    }

    $('.btn-mentor').on('click', function () {
      bukaMentor($(this).data('id'), $(this).data('nama'));
    });

    @if ($gagalBidang)
      $modal.modal('show'); // buka lagi supaya pesan error & isian lama terlihat
    @endif

    @if ($bukaMentor)
      var $t = $('.btn-mentor[data-id="{{ $bukaMentor }}"]');
      if ($t.length) { bukaMentor($t.data('id'), $t.data('nama')); }
    @endif
  })();
</script>
@endsection
