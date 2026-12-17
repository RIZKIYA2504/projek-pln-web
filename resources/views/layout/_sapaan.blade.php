{{--
  Kepala dashboard (dipakai semua dashboard: admin/superadmin, mentor, K3, peserta magang).
  Contoh hasil:
    Selamat Pagi, Nama 👋
    Rabu, 25 November 2026 · SIMMA PLN UID Riau & Kepulauan Riau

  Opsional: @include('layout._sapaan', ['sapaanCatatan' => 'teks pendek di bawah tanggal'])
--}}
@php
  $sapaanWaktu  = now('Asia/Jakarta');
  $sapaanJam    = $sapaanWaktu->hour;
  $sapaanSalam  = $sapaanJam < 11 ? 'Selamat Pagi'
                  : ($sapaanJam < 15 ? 'Selamat Siang'
                  : ($sapaanJam < 18 ? 'Selamat Sore' : 'Selamat Malam'));
  $sapaanNamaDepan = \Illuminate\Support\Str::before(trim((string) (auth()->user()?->name ?? '')), ' ');
  $sapaanTanggal   = $sapaanWaktu->copy()->locale('id')->translatedFormat('l, d F Y');
@endphp

<style>
  .sapaan-hero { margin-bottom: 20px; }
  .sapaan-hero h1 { margin: 0; font-size: 22px; font-weight: 700; color: #14325c; }
  .sapaan-hero .tgl { color: #6b7a90; font-size: 13px; margin-top: 2px; }
  .sapaan-hero .catatan { color: #4a5a70; font-size: 13px; margin-top: 8px; }
</style>

<div class="sapaan-hero">
  <h1>{{ $sapaanSalam }}, {{ $sapaanNamaDepan }} 👋</h1>
  <div class="tgl">{{ $sapaanTanggal }} &middot; SIMMA PLN UID Riau &amp; Kepulauan Riau</div>
  @if (! empty($sapaanCatatan))
    <div class="catatan">{{ $sapaanCatatan }}</div>
  @endif
</div>
