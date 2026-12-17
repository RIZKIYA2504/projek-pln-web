@extends('layout.master')

@section('content')
<div class="content-wrapper">
  <section class="content pt-4">
    <div class="container-fluid">

      <div class="welcome">
        <h1>Ubah {{ $cfg['label'] }} #{{ $model->getKey() }}</h1>
        <p><a href="{{ route('admin.data.tabel', $slug) }}">&larr; Kembali ke daftar</a></p>
      </div>

      @include('layout._flash')

      <div class="alert alert-warning small">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        Perubahan langsung disimpan ke database dan dicatat di Log Aktivitas. Kolom abu-abu hanya bisa dilihat.
      </div>

      <div class="card">
        <form method="post" action="{{ route('admin.data.update', [$slug, $model->getKey()]) }}">
          @csrf
          @method('PUT')

          <div class="card-body">
            <div class="row">
              @foreach ($kolom as $nama => $k)
                @php
                  $nilai = old($nama, $model->getRawOriginal($nama));
                  $ro    = ! $k['editable'];
                  $lebar = $k['tipe'] === 'textarea' ? 'col-12' : 'col-md-6';
                @endphp
                <div class="form-group {{ $lebar }}">
                  <label for="f_{{ $nama }}">
                    {{ $k['label'] }}
                    @if ($k['wajib'] && ! $ro) <span class="text-danger">*</span> @endif
                  </label>

                  @if ($k['tipe'] === 'checkbox')
                    <div class="custom-control custom-checkbox">
                      <input type="checkbox" class="custom-control-input" id="f_{{ $nama }}" name="{{ $nama }}" value="1"
                             @checked((bool) $nilai) @disabled($ro)>
                      <label class="custom-control-label" for="f_{{ $nama }}">Ya</label>
                    </div>

                  @elseif ($k['tipe'] === 'select')
                    <select id="f_{{ $nama }}" name="{{ $nama }}" class="form-control" @disabled($ro)>
                      @unless ($k['wajib']) <option value="">—</option> @endunless
                      @foreach ($k['opsi'] as $o)
                        <option value="{{ $o }}" @selected((string) $nilai === (string) $o)>{{ $o }}</option>
                      @endforeach
                    </select>

                  @elseif ($k['tipe'] === 'textarea')
                    <textarea id="f_{{ $nama }}" name="{{ $nama }}" rows="4" class="form-control" @disabled($ro)>{{ $nilai }}</textarea>

                  @elseif ($k['tipe'] === 'datetime-local')
                    <input type="datetime-local" id="f_{{ $nama }}" name="{{ $nama }}" class="form-control"
                           value="{{ filled($nilai) ? \Illuminate\Support\Carbon::parse($nilai)->format('Y-m-d\TH:i') : '' }}" @disabled($ro)>

                  @elseif ($k['tipe'] === 'number')
                    <input type="number" id="f_{{ $nama }}" name="{{ $nama }}" class="form-control"
                           @if ($k['desimal']) step="any" @endif
                           @if ($k['unsigned']) min="0" @endif
                           value="{{ $nilai }}" @disabled($ro)>

                  @else
                    <input type="{{ $k['tipe'] }}" id="f_{{ $nama }}" name="{{ $nama }}" class="form-control"
                           @if ($k['maks']) maxlength="{{ $k['maks'] }}" @endif
                           value="{{ $nilai }}" @disabled($ro)>
                  @endif
                </div>
              @endforeach
            </div>
          </div>

          <div class="card-footer d-flex justify-content-end">
            <a href="{{ route('admin.data.tabel', $slug) }}" class="btn btn-secondary mr-2">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan perubahan</button>
          </div>
        </form>

        <div class="card-footer bg-white border-top">
          @if ($slug === 'akun' && $model->status !== 'nonaktif')
            <form action="{{ route('admin.data.destroy', [$slug, $model->getKey()]) }}" method="post" class="d-inline"
                  onsubmit="return confirm('Arsipkan akun ini? Akun dinonaktifkan tetapi semua datanya tetap tersimpan.');">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="fas fa-archive mr-1"></i> Arsipkan akun ini</button>
            </form>
          @else
            <form action="{{ route('admin.data.destroy', [$slug, $model->getKey()]) }}" method="post" class="d-inline"
                  onsubmit="return confirm('Hapus data ini secara permanen?{{ isset($cfg['berkas']) ? ' Berkas terkait di storage juga ikut terhapus.' : '' }}{{ $cfg['peringatanHapus'] ?? '' }}');">
              @csrf
              @method('DELETE')
              @if ($slug === 'akun') <input type="hidden" name="permanen" value="1"> @endif
              <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash-alt mr-1"></i> {{ $slug === 'akun' ? 'Hapus permanen akun ini' : 'Hapus data ini' }}</button>
            </form>
          @endif
        </div>
      </div>

    </div>
  </section>
</div>
@endsection
