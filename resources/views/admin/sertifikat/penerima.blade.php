@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Sertifikat</h1>
        <p>Status sertifikat seluruh peserta magang: siapa yang sudah menerima, siap diterbitkan, atau belum memenuhi syarat</p>
      </div>

      @include('layout._flash')
      @include('admin.sertifikat._tab')

      @unless ($desainAda)
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle mr-1"></i>
          Desain sertifikat belum diunggah, sehingga belum ada peserta yang bisa menerbitkan sertifikat.
          <a href="{{ route('admin.sertifikat') }}" class="alert-link">Unggah desain sekarang</a>.
        </div>
      @endunless

      <div class="card">
        <div class="card-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap">
            <ul class="nav nav-pills">
              @foreach (['' => ['Semua', 'semua'], 'terbit' => ['Sudah terbit', 'terbit'], 'siap' => ['Siap diterbitkan', 'siap'], 'belum' => ['Belum memenuhi syarat', 'belum']] as $kunci => [$label, $hitung])
                <li class="nav-item">
                  <a class="nav-link py-1 {{ $status === $kunci ? 'active' : '' }}" href="{{ route('admin.sertifikat.penerima', ['status' => $kunci ?: null, 'cari' => $cari ?: null]) }}">
                    {{ $label }} <span class="badge badge-light ml-1">{{ $jumlah[$hitung] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
            <form method="GET" action="{{ route('admin.sertifikat.penerima') }}" class="form-inline mt-2 mt-md-0">
              <input type="hidden" name="status" value="{{ $status }}">
              <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
              @if ($cari !== '')
                <a href="{{ route('admin.sertifikat.penerima', ['status' => $status ?: null]) }}" class="btn btn-default btn-sm ml-2">Reset</a>
              @endif
            </form>
          </div>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>Bidang</th>
                <th class="text-center">Laporan</th>
                <th class="text-center">Nilai</th>
                <th>Status Sertifikat</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $r)
                <tr>
                  <td><b>{{ $r->name }}</b><br><small class="text-muted">{{ $r->nim ?? '-' }} &middot; {{ $r->kampus ?? '-' }}</small></td>
                  <td>{{ $r->nama_bidang ?? '-' }}</td>
                  <td class="text-center">
                    @if ($r->laporan_id) <i class="fas fa-check-circle text-success"></i> @else <i class="fas fa-times-circle text-danger"></i> @endif
                  </td>
                  <td class="text-center">
                    @if ($r->nilai_id)
                      <b>{{ \App\Models\NilaiAkhir::format($r->nilai_akhir) }}</b>
                      <span class="badge badge-{{ \App\Models\NilaiAkhir::warna($r->predikat) }}">{{ $r->predikat }}</span>
                    @else
                      <i class="fas fa-times-circle text-danger"></i>
                    @endif
                  </td>
                  <td>
                    @if ($r->status === 'terbit')
                      <span class="badge badge-success">Sudah terbit</span><br>
                      <small class="text-muted">{{ $r->nomor }} &middot; {{ \Carbon\Carbon::parse($r->diterbitkan_at)->format('d/m/Y') }}</small>
                    @elseif ($r->status === 'siap')
                      <span class="badge badge-info">Siap diterbitkan</span><br>
                      <small class="text-muted">Menunggu peserta menerbitkan</small>
                    @else
                      <span class="badge badge-warning">Belum memenuhi syarat</span><br>
                      <small class="text-muted">Kurang: {{ implode(', ', $r->kurang) }}</small>
                    @endif
                  </td>
                  <td class="text-right text-nowrap">
                    @if ($r->status === 'terbit')
                      <a href="{{ route('admin.sertifikat.pdf', $r->sertifikat_id) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye mr-1"></i> Lihat</a>
                      <a href="{{ route('admin.sertifikat.pdf', ['sertifikat' => $r->sertifikat_id, 'unduh' => 1]) }}" class="btn btn-sm btn-outline-success"><i class="fas fa-download"></i></a>
                      <form method="POST" action="{{ route('admin.sertifikat.hapus', $r->sertifikat_id) }}" class="d-inline"
                            onsubmit="return confirm('Hapus sertifikat {{ $r->nomor }}? Peserta bisa menerbitkannya ulang dengan nomor baru.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus agar bisa diterbitkan ulang"><i class="fas fa-redo"></i></button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted py-4">
                    @if ($cari !== '' || $status !== '') Tidak ada peserta yang cocok dengan pencarian atau filter. @else Belum ada peserta magang yang diterima. @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
