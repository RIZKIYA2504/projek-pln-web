{{-- Kop surat untuk PDF (DomPDF): logo Danantara Indonesia di kiri, nama unit dan alamat di tengah, logo PLN di kanan, garis ganda di bawah. --}}
@php
  $src = function (?string $rel) {
    $path = $rel ? public_path($rel) : null;

    return $path && is_file($path) ? str_replace('\\', '/', $path) : null;
  };
  $logoKiri  = $src(config('kop.logo_kiri'));
  $logoKanan = $src(config('kop.logo_kanan'));
@endphp
<table style="width:100%; border-collapse:collapse;">
  <tr>
    <td style="width:130px; vertical-align:middle; text-align:left; padding:0 8px 0 0;">
      @if ($logoKiri)
        <img src="{{ $logoKiri }}" alt="Danantara Indonesia" style="height:42px; width:auto;">
      @else
        <div style="font-size:10px; font-weight:bold; color:#1f2d3d; line-height:1.2;">DANANTARA<br>INDONESIA</div>
      @endif
    </td>
    <td style="text-align:center; vertical-align:middle; line-height:1.3;">
      <div style="font-size:13px; font-weight:bold; color:#1565B8;">{{ config('kop.nama') }}</div>
      <div style="font-size:11px; font-weight:bold; color:#1f2d3d;">{{ config('kop.unit') }}</div>
      <div style="font-size:8.5px; color:#44505e;">{{ config('kop.alamat') }}</div>
      @if (config('kop.kontak'))
        <div style="font-size:8.5px; color:#44505e;">{{ config('kop.kontak') }}</div>
      @endif
    </td>
    <td style="width:130px; vertical-align:middle; text-align:right; padding:0 0 0 8px;">
      @if ($logoKanan)
        <img src="{{ $logoKanan }}" alt="PLN" style="height:42px; width:auto;">
      @endif
    </td>
  </tr>
</table>
<div style="border-top:3px solid #1565B8; border-bottom:1px solid #1565B8; height:2px; margin:5px 0 10px;"></div>
