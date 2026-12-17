{{-- Tombol Unduh (Excel & PDF). Pakai: @include('layout._tombol-unduh', ['url' => route('...'), 'params' => [...]]) --}}
@php
  $q = request()->query();
  unset($q['format'], $q['page']);
  $q = array_merge($q, $params ?? []);
  $tautan = fn ($f) => $url . (str_contains($url, '?') ? '&' : '?') . http_build_query(array_merge($q, ['format' => $f]));
@endphp
<div class="btn-group btn-unduh">
  <button type="button" class="btn btn-success btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
    <i class="fas fa-download mr-1"></i> Unduh
  </button>
  <div class="dropdown-menu dropdown-menu-right">
    <a class="dropdown-item" href="{{ $tautan('xlsx') }}"><i class="fas fa-file-excel text-success mr-2"></i> Excel (.xlsx)</a>
    <a class="dropdown-item" href="{{ $tautan('pdf') }}"><i class="fas fa-file-pdf text-danger mr-2"></i> PDF</a>
  </div>
</div>
