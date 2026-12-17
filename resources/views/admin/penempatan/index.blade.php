@extends('layout.master')

@section('content')
@php
  $editId = old('_edit_id');
@endphp
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Penempatan &amp; Mentor</h1>
        <p>Tentukan bidang dan mentor pembimbing untuk peserta yang sudah diterima</p>
      </div>

      @include('layout._flash')

      @unless ($siap)
        <div class="alert alert-warning">
          Tabel <code>bidang</code>, <code>profil_magang</code>, atau <code>pembimbing_magangs</code> belum tersedia.
          Jalankan migrasi dulu supaya penempatan bisa dipakai.
        </div>
      @endunless

      @if ($siap && $bidangs->isEmpty())
        <div class="alert alert-info">
          Belum ada bidang. <a href="{{ route('admin.bidang.index') }}" class="alert-link">Tambah bidang</a> dulu sebelum menempatkan peserta.
        </div>
      @endif

      @if ($siap && $mentors->isEmpty())
        <div class="alert alert-info">
          Belum ada akun mentor. Buat akun dengan role <b>mentor</b> di <b>Kelola Akun</b>.
        </div>
      @endif

      <div class="card">
        <div class="card-header">
          <div class="d-flex flex-column flex-lg-row align-items-lg-center">
            <ul class="nav nav-pills nav-ringkas flex-wrap mr-lg-3">
              @foreach (['semua' => 'Semua', 'belum' => 'Belum ditempatkan', 'sudah' => 'Sudah ditempatkan'] as $k => $label)
                <li class="nav-item">
                  <a class="nav-link py-1 px-2 {{ $tampil === $k ? 'active' : '' }}"
                     href="{{ route('admin.penempatan.index', array_filter(['tampil' => $k, 'cari' => $cari])) }}">
                    {{ $label }} <span class="badge badge-light ml-1">{{ $jumlah[$k] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>

            <form method="get" action="{{ route('admin.penempatan.index') }}" class="form-inline flex-nowrap flex-shrink-0 ml-auto mt-2 mt-lg-0">
              <input type="hidden" name="tampil" value="{{ $tampil }}">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '')
                <a href="{{ route('admin.penempatan.index', ['tampil' => $tampil]) }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
            </form>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>Sekolah / Kampus</th>
                <th>Masa Magang</th>
                <th>Bidang</th>
                <th>Mentor</th>
                <th style="width:110px"></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftar as $p)
                @php
                  $profil = $p->user?->profilMagang;
                  $pb     = $profil?->mentor;
                  // id akun mentor saat ini (untuk dipilih otomatis di modal)
                  $mentorUserId = $pb?->user_id ?? $mentors->firstWhere('email', $pb?->email)?->id;
                  $lengkap = $profil?->bidang_id && $pb;
                @endphp
                <tr>
                  <td>
                    <b>{{ $p->nama_lengkap }}</b>
                    <br><small class="text-muted">{{ $p->nim }}</small>
                  </td>
                  <td>{{ $p->institusi }}<br><small class="text-muted">{{ $p->jurusan }}</small></td>
                  <td class="text-nowrap">{{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai->format('d/m/Y') }}</td>
                  <td>
                    @if ($profil?->bidang)
                      <span class="badge badge-primary">{{ $profil->bidang->nama_bidang }}</span>
                    @else
                      <span class="badge badge-secondary">Belum ditempatkan</span>
                    @endif
                  </td>
                  <td>{{ $pb?->name ?? '-' }}</td>
                  <td class="text-right">
                    <button type="button" class="btn btn-sm btn-{{ $lengkap ? 'warning' : 'primary' }} btn-tempatkan"
                            data-action="{{ route('admin.penempatan.update', $p) }}"
                            data-id="{{ $p->id }}"
                            data-nama="{{ $p->nama_lengkap }}"
                            data-bidang="{{ $profil?->bidang_id }}"
                            data-mentor="{{ $mentorUserId }}">
                      <i class="fas fa-{{ $lengkap ? 'edit' : 'map-marker-alt' }} mr-1"></i>{{ $lengkap ? 'Ubah' : 'Tempatkan' }}
                    </button>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-4">
                  @if ($jumlah['semua'] === 0)
                    Belum ada peserta yang diterima. Terima pendaftar dulu di menu Verifikasi Pendaftar.
                  @else
                    Tidak ada data yang cocok dengan filter ini.
                  @endif
                </td></tr>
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

{{-- Modal penempatan --}}
<div class="modal fade" id="modalTempat" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form class="modal-content" id="formTempat" method="post"
          action="{{ $editId ? route('admin.penempatan.update', $editId) : '#' }}">
      @csrf
      @method('PUT')
      <input type="hidden" name="_edit_id" id="fieldEditId" value="{{ $editId }}">

      <div class="modal-header">
        <h5 class="modal-title">Penempatan: <span id="namaPeserta"></span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>

      <div class="modal-body">
        <div class="form-group">
          <label for="fieldBidang">Bidang</label>
          <select name="bidang_id" id="fieldBidang" class="form-control" required>
            <option value="">— Pilih bidang —</option>
            @foreach ($bidangs as $b)
              <option value="{{ $b->id }}" {{ (string) old('bidang_id') === (string) $b->id ? 'selected' : '' }}>{{ $b->nama_bidang }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group mb-0">
          <label for="fieldMentor">Mentor Pembimbing</label>
          <select name="mentor_id" id="fieldMentor" class="form-control" required disabled>
            <option value="">— Pilih bidang dulu —</option>
          </select>
          <small class="text-muted" id="infoMentor">Daftar mentor mengikuti bidang yang dipilih.</small>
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
    var $modal = $('#modalTempat');
    var mentorPerBidang = @json($mentorPerBidang);
    var urlBidang = @json(route('admin.bidang.index'));
    var oldBidang = @json(old('bidang_id'));
    var oldMentor = @json(old('mentor_id'));

    // isi dropdown mentor sesuai bidang; pilih mentor tertentu bila ada
    function isiMentor(bidangId, pilih) {
      var $sel = $('#fieldMentor').empty();
      var $info = $('#infoMentor').removeClass('text-danger text-muted');

      if (!bidangId) {
        $sel.append('<option value="">— Pilih bidang dulu —</option>').prop('disabled', true);
        $info.addClass('text-muted').text('Daftar mentor mengikuti bidang yang dipilih.');
        return;
      }

      var daftar = mentorPerBidang[bidangId] || [];
      if (!daftar.length) {
        $sel.append('<option value="">— Belum ada mentor —</option>').prop('disabled', true);
        $info.addClass('text-danger').html('Bidang ini belum punya mentor. Tambahkan di menu <a href="' + urlBidang + '">Bidang</a>.');
        return;
      }

      $sel.append('<option value="">— Pilih mentor —</option>').prop('disabled', false);
      daftar.forEach(function (m) {
        $sel.append($('<option>').val(m.id).text(m.nama + ' (' + m.beban + ' peserta)'));
      });
      $info.addClass('text-muted').text('Angka di kurung = jumlah peserta yang sedang dibimbing mentor itu.');
      $sel.val(pilih ? String(pilih) : '');
    }

    $('#fieldBidang').on('change', function () { isiMentor($(this).val(), null); });

    $('.btn-tempatkan').on('click', function () {
      var d = $(this).data();
      $('#formTempat').attr('action', d.action);
      $('#fieldEditId').val(d.id);
      $('#namaPeserta').text(d.nama);
      $('#fieldBidang').val(d.bidang ? String(d.bidang) : '');
      isiMentor(d.bidang, d.mentor);
      $modal.modal('show');
    });

    @if ($errors->any() && $editId)
      // validasi gagal: buka lagi modal untuk peserta yang sama dengan isian lama
      var $tombol = $('.btn-tempatkan[data-id="{{ $editId }}"]');
      $('#namaPeserta').text($tombol.data('nama') || '');
      $('#fieldBidang').val(oldBidang ? String(oldBidang) : '');
      isiMentor(oldBidang, oldMentor);
      $modal.modal('show');
    @endif
  })();
</script>
@endsection
