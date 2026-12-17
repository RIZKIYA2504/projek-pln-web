@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>{{ $cfg['label'] }}</h1>
        <p><a href="{{ route('admin.data') }}">&larr; Kelola Data</a></p>
      </div>

      @include('layout._flash')

      <div class="card">
        <div class="card-header">
          <form method="get" class="form-inline">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm mr-2" style="min-width:260px"
                   placeholder="Cari data...">
            <button class="btn btn-primary btn-sm mr-2" type="submit"><i class="fas fa-search"></i></button>
            @if (request('q')) <a href="{{ route('admin.data.tabel', $slug) }}" class="btn btn-link btn-sm">Reset</a> @endif
            <span class="ml-auto text-muted small">{{ number_format($daftar->total()) }} data</span>
          </form>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover table-sm mb-0">
            <thead>
              <tr>
                <th>ID</th>
                @foreach ($tampil as $c)
                  <th>{{ $c === 'user_id' ? 'Pemilik' : $kolom[$c]['label'] }}</th>
                @endforeach
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftar as $row)
                <tr>
                  <td>{{ $row->getKey() }}</td>
                  @foreach ($tampil as $c)
                    @php
                      $v = $row->getRawOriginal($c);
                      $tipe = $kolom[$c]['tipe'];
                    @endphp
                    <td>
                      @if ($v === null || $v === '')
                        <span class="text-muted">—</span>
                      @elseif ($c === 'user_id')
                        {{ $namaUser[$v] ?? 'Akun dihapus' }} <small class="text-muted">#{{ $v }}</small>
                      @elseif ($tipe === 'checkbox')
                        {{ $v ? 'Ya' : 'Tidak' }}
                      @elseif ($tipe === 'date')
                        {{ \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') }}
                      @elseif ($tipe === 'datetime-local')
                        {{ \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') }}
                      @else
                        {{ \Illuminate\Support\Str::limit((string) $v, 40) }}
                      @endif
                    </td>
                  @endforeach
                  <td class="text-right text-nowrap">
                    <a href="{{ route('admin.data.edit', [$slug, $row->getKey()]) }}" class="btn btn-warning btn-xs" title="Ubah"><i class="fas fa-edit"></i></a>
                    @if ($slug === 'akun' && $row->status !== 'nonaktif')
                      <form action="{{ route('admin.data.destroy', [$slug, $row->getKey()]) }}" method="post" class="d-inline"
                            onsubmit="return confirm('Arsipkan akun #{{ $row->getKey() }}? Akun dinonaktifkan tetapi semua datanya tetap tersimpan.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-xs" title="Arsipkan"><i class="fas fa-archive"></i></button>
                      </form>
                    @else
                      <form action="{{ route('admin.data.destroy', [$slug, $row->getKey()]) }}" method="post" class="d-inline"
                            onsubmit="return confirm('Hapus data #{{ $row->getKey() }} secara permanen?{{ isset($cfg['berkas']) ? ' Berkas terkait di storage juga ikut terhapus.' : '' }}{{ $cfg['peringatanHapus'] ?? '' }}');">
                        @csrf
                        @method('DELETE')
                        @if ($slug === 'akun') <input type="hidden" name="permanen" value="1"> @endif
                        <button type="submit" class="btn btn-danger btn-xs" title="Hapus permanen"><i class="fas fa-trash-alt"></i></button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="{{ count($tampil) + 2 }}" class="text-center text-muted py-4">Tidak ada data.</td></tr>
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
@endsection
