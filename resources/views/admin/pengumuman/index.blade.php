@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Pengumuman</h1>
        <p>Kelola pengumuman untuk pendaftar dan untuk anak magang. Pengumuman yang aktif muncul sebagai pop-up di layar mereka.</p>
      </div>

      @include('layout._flash')

      <ul class="nav nav-pills mb-3">
        @foreach (\App\Models\Pengumuman::UNTUK as $kunci => $label)
          <li class="nav-item mr-2">
            <a class="nav-link {{ $tab === $kunci ? 'active' : 'bg-white border' }}"
               href="{{ route('admin.pengumuman.index', ['untuk' => $kunci]) }}">
              <i class="fas {{ $kunci === 'pendaftar' ? 'fa-user-plus' : 'fa-user-graduate' }} mr-1"></i>
              Untuk {{ $kunci === 'pendaftar' ? 'Pendaftar' : 'Anak Magang' }}
              <span class="badge badge-light ml-1">{{ $jumlah[$kunci] ?? 0 }}</span>
            </a>
          </li>
        @endforeach
      </ul>

      <div class="alert alert-light border">
        <i class="fas fa-info-circle text-primary mr-1"></i>
        @if ($tab === 'pendaftar')
          Tampil di halaman pendaftaran calon peserta, sebagai pop-up saat halaman dibuka dan sebagai catatan di halaman.
          Status kuota (penuh / periode berikutnya) sudah tampil otomatis, jadi pakai pengumuman untuk pesan tambahan seperti jadwal periode baru.
        @else
          Tampil di dashboard anak magang yang sudah diterima, sebagai pop-up saat dashboard dibuka dan di kartu Pengumuman.
          Cocok untuk info kegiatan, perubahan jam, libur, atau pengingat laporan akhir.
        @endif
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Pengumuman untuk {{ $tab === 'pendaftar' ? 'Pendaftar' : 'Anak Magang' }}</h3>
          <a href="{{ route('admin.pengumuman.create', ['untuk' => $tab]) }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus mr-1"></i> Tambah Pengumuman
          </a>
        </div>

        <div class="card-body table-responsive p-0">
          <table class="table table-hover mb-0">
            <thead>
              <tr><th>Judul</th><th>Jenis</th><th>Tampil</th><th>Dibuat</th><th></th></tr>
            </thead>
            <tbody>
              @forelse ($daftar as $u)
                <tr>
                  <td>
                    <b>{{ $u->judul }}</b><br>
                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($u->isi, 90) }}</small>
                  </td>
                  <td><span class="badge badge-{{ $u->jenisKelas() }}">{{ $u->jenisLabel() }}</span></td>
                  <td>
                    @if ($u->tampil)
                      <span class="badge badge-success">Tampil</span>
                    @else
                      <span class="badge badge-secondary">Disembunyikan</span>
                    @endif
                  </td>
                  <td>
                    {{ $u->created_at->format('d/m/Y') }}<br>
                    <small class="text-muted">{{ $u->pembuat?->name ?? '-' }}</small>
                  </td>
                  <td class="text-right text-nowrap">
                    <a href="{{ route('admin.pengumuman.edit', $u) }}" class="btn btn-warning btn-sm" title="Ubah">
                      <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('admin.pengumuman.destroy', $u) }}" method="post" class="d-inline"
                          onsubmit="return confirm('Hapus pengumuman ini?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash-alt"></i></button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengumuman untuk {{ $tab === 'pendaftar' ? 'pendaftar' : 'anak magang' }}.</td></tr>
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
