@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Logbook Peserta</h1>
        <p>Bidang {{ $namaBidang ?? '-' }} &middot; aktivitas harian anak magang yang kamu bimbing</p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-body">
          <form method="GET" action="{{ route('mentor.logbook') }}" class="form-inline w-100">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm mr-2" placeholder="Cari peserta...">
            <input type="month" name="bulan" value="{{ request('bulan', now()->format('Y-m')) }}" class="form-control form-control-sm mr-2">
            <button type="submit" class="btn btn-primary btn-sm" title="Tampilkan"><i class="fas fa-search"></i></button>
            <a href="{{ route('mentor.logbook') }}" class="btn btn-default btn-sm ml-2">Reset</a>
            {{-- Unduh selalu di sisi kanan --}}
            <span class="ml-auto">@include('layout._tombol-unduh', ['url' => route('mentor.logbook.unduh')])</span>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>NIM / NIS</th>
                <th>Sekolah / Kampus</th>
                <th class="text-center">Aktivitas</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($peserta as $p)
                <tr>
                  <td><b>{{ $p->nama }}</b></td>
                  <td>{{ $p->nim ?? '-' }}</td>
                  <td>{{ $p->kampus ?? '-' }}</td>
                  <td class="text-center"><span class="badge badge-primary">{{ $p->logbooks->count() }}</span></td>
                  <td class="text-right">
                    <a href="{{ route('mentor.logbookdetail', $p->id) }}" class="btn btn-outline-primary btn-sm">
                      <i class="fas fa-book-open mr-1"></i> Lihat Logbook
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">
                    Tidak ada peserta ditemukan. Peserta belum ditugaskan kepadamu atau tidak sesuai pencarian.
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
