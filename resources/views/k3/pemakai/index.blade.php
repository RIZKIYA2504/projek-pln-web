@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Data Pemakai Kartu</h1>
        <p>Kartu akses yang telah diterbitkan beserta pemakainya. Kartu yang hilang tercatat nomornya di tab Hilang: gunakan tombol Ganti dan pilih alasan &ldquo;Kartu hilang&rdquo;. Kartu yang sudah diganti ada di menu Riwayat Pemakai.</p>
      </div>

      @include('layout._flash')

      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0 pl-3">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
      @endif

      <div class="card">
        <div class="card-header">
          <div class="d-flex flex-column flex-lg-row align-items-lg-center">
            <ul class="nav nav-pills nav-ringkas flex-wrap mr-lg-3">
              @foreach (['aktif' => 'Aktif', 'kedaluwarsa' => 'Kedaluwarsa', 'dikembalikan' => 'Dikembalikan', 'hilang' => 'Hilang', 'semua' => 'Semua'] as $kunci => $label)
                <li class="nav-item">
                  <a class="nav-link py-1 px-2 {{ $status === $kunci ? 'active' : '' }}" href="{{ route('k3.pemakai', ['status' => $kunci, 'cari' => $cari ?: null]) }}">
                    {{ $label }} <span class="badge badge-light ml-1">{{ $jumlah[$kunci] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
            <form method="GET" action="{{ route('k3.pemakai') }}" class="form-inline form-cari flex-nowrap flex-shrink-0 ml-auto mt-2 mt-lg-0">
              <input type="hidden" name="status" value="{{ $status }}">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm input-cari mr-2" placeholder="Cari pemakai kartu...">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '')
                <a href="{{ route('k3.pemakai', ['status' => $status]) }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
              <span class="ml-2">@include('layout._tombol-unduh', ['url' => route('k3.pemakai.csv')])</span>
            </form>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Nomor Kartu</th>
                <th>Pemakai</th>
                <th>Bidang</th>
                <th>Masa Berlaku</th>
                <th>Status</th>
                <th>Diterbitkan Oleh</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                @php
                  $st = \App\Models\KartuAkses::efektif($r->status, $r->berlaku_sampai);
                  $magangSelesai = $r->tgl_selesai && \Carbon\Carbon::parse($r->tgl_selesai)->lt(today());
                @endphp
                <tr>
                  <td><b>{{ $r->nomor_kartu }}</b></td>
                  <td>
                    {{ $r->name }}<br><small class="text-muted">{{ $r->nim ?? '-' }} &middot; {{ $r->kampus ?? '-' }}</small><br>
                    <small class="text-muted">Magang {{ $r->tgl_mulai ? \Carbon\Carbon::parse($r->tgl_mulai)->format('d/m/Y') : '-' }} &ndash; {{ $r->tgl_selesai ? \Carbon\Carbon::parse($r->tgl_selesai)->format('d/m/Y') : '-' }}</small>
                  </td>
                  <td>{{ $r->nama_bidang ?? '-' }}</td>
                  <td class="text-nowrap">{{ \Carbon\Carbon::parse($r->berlaku_mulai)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($r->berlaku_sampai)->format('d/m/Y') }}</td>
                  <td>
                    <span class="badge badge-{{ \App\Models\KartuAkses::warna($st) }}">{{ \App\Models\KartuAkses::label($st) }}</span>
                    @if ($r->status === 'aktif' && $magangSelesai)<br><small class="text-danger">Magang sudah selesai, kartu belum dikembalikan</small>@endif
                    @if ($r->status === 'hilang' && $r->kartu_pengganti)<br><small class="text-muted">Diganti dengan kartu <b>{{ $r->kartu_pengganti }}</b></small>@endif
                    @if ($r->catatan && $r->status !== 'aktif')<br><small class="text-muted">{{ $r->catatan }}</small>@endif
                  </td>
                  <td>{{ $r->penerbit ?? '-' }}</td>
                  <td class="text-right text-nowrap">
                    @if ($r->status === 'aktif' || ($r->status === 'hilang' && ! $r->kartu_pengganti))
                      <button type="button" class="btn btn-sm btn-outline-primary btn-ganti"
                              data-action="{{ route('k3.pemakai.ganti', $r->id) }}"
                              data-nama="{{ $r->name }}" data-nomor="{{ $r->nomor_kartu }}">
                        <i class="fas fa-sync-alt mr-1"></i> Ganti
                      </button>
                    @endif
                    @if ($r->status === 'aktif')
                      <form method="POST" action="{{ route('k3.pemakai.status', $r->id) }}" class="d-inline"
                            onsubmit="return confirm('Tandai kartu {{ $r->nomor_kartu }} sebagai DIKEMBALIKAN?')">
                        @csrf <input type="hidden" name="status" value="dikembalikan">
                        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo mr-1"></i> Dikembalikan</button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center text-muted py-4">
                    @if ($cari !== '') Tidak ada kartu yang cocok dengan pencarian. @else Belum ada kartu pada kategori ini. @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($rows->hasPages())
          <div class="card-footer">{{ $rows->links() }}</div>
        @endif
      </div>

    </div>
  </section>
</div>

{{-- Ganti kartu: peserta yang kartunya hilang / rusak mengonfirmasi langsung ke petugas K3, penggantiannya diproses di sini --}}
<div class="modal fade" id="modalGanti" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <form method="POST" id="formGanti" class="modal-content">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-sync-alt mr-1 text-primary"></i> Ganti Kartu Akses</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <p class="mb-3 text-muted">
          Kartu <b id="gantiNomor"></b> milik <b id="gantiNama"></b> akan ditandai <b>diganti</b> (atau <b>hilang</b>),
          dan kartu baru langsung aktif sampai akhir masa magang peserta. Bila alasannya <b>hilang</b>, nomor kartu lama tercatat di tab Hilang.
        </p>
        <div class="form-group">
          <label for="gantiAlasan">Alasan penggantian</label>
          <select name="alasan" id="gantiAlasan" class="form-control" required>
            <option value="hilang">Kartu hilang</option>
            <option value="rusak">Kartu rusak</option>
            <option value="lainnya">Lainnya</option>
          </select>
        </div>
        <div class="form-group">
          <label for="gantiNomorBaru">Nomor kartu pengganti</label>
          <input type="text" name="nomor_kartu" id="gantiNomorBaru" maxlength="50" required class="form-control" placeholder="Nomor pada kartu yang baru">
        </div>
        <div class="form-group mb-0">
          <label for="gantiCatatan">Catatan <span class="text-muted font-weight-normal">(opsional)</span></label>
          <textarea name="catatan" id="gantiCatatan" rows="2" maxlength="500" class="form-control"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Terbitkan Kartu Pengganti</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('js')
<script>
  $(document).on('click', '.btn-ganti', function () {
    var b = $(this);
    $('#formGanti').attr('action', b.data('action'));
    $('#gantiNama').text(b.data('nama'));
    $('#gantiNomor').text(b.data('nomor'));
    $('#gantiNomorBaru, #gantiCatatan').val('');
    $('#modalGanti').modal('show');
  });
</script>
@endsection
