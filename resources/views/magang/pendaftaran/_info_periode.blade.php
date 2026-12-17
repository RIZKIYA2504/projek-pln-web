@php
  $info        = $info ?? ['periode' => null, 'status' => 'dibuka', 'boleh' => true, 'berikutnya' => null];
  $pengumumans = $pengumumans ?? collect();
  $periode     = $info['periode'];
  $st          = $info['status'];
  $berikutnya  = $info['berikutnya'];

  $tampilkanBanner = $p->bisaDiedit();   // hanya untuk yang masih bisa mendaftar
  $kelas = ['dibuka' => 'success', 'penuh' => 'danger', 'akan_dibuka' => 'info'][$st] ?? 'secondary';
  $ikon  = ['dibuka' => 'fa-door-open', 'penuh' => 'fa-exclamation-triangle', 'akan_dibuka' => 'fa-calendar-alt'][$st] ?? 'fa-lock';
@endphp

<style>
  .kp-banner { display:flex; gap:14px; padding:16px 20px; border-radius:14px; margin-bottom:16px; border-width:1px; border-style:solid; }
  .kp-banner .kp-ico { font-size:22px; line-height:1.2; }
  .kp-banner h5 { margin:0 0 4px; font-size:15px; font-weight:700; }
  .kp-banner p  { margin:0 0 4px; font-size:13px; }
  .kp-banner p:last-child { margin-bottom:0; }
  .kp-success   { background:#f0faf4; border-color:#bfe5cc; color:#17613a; }
  .kp-danger    { background:#fff4f3; border-color:#f0c4c0; color:#8f241d; }
  .kp-info      { background:#eef6fd; border-color:#c9def3; color:#0d4a8a; }
  .kp-secondary { background:#f4f6f9; border-color:#dde3ea; color:#4a5668; }
  .kp-next { margin-top:8px; padding-top:8px; border-top:1px dashed rgba(0,0,0,.15); }
  .kp-note { border-radius:12px; padding:12px 16px; margin-bottom:12px; border-width:1px; border-style:solid; }
  .kp-note .kp-judul { font-weight:700; font-size:15px; }
  .kp-note .kp-judul small { font-weight:500; opacity:.7; margin-left:6px; }
  .kp-note .kp-isi { font-size:13px; margin-top:3px; }
</style>

@if ($tampilkanBanner)
  <div class="kp-banner kp-{{ $kelas }}">
    <div class="kp-ico"><i class="fas {{ $ikon }}"></i></div>
    <div>
      @if ($st === 'dibuka')
        <h5>Pendaftaran {{ $periode->nama }} sedang dibuka</h5>
        <p>Pendaftaran dibuka sampai <b>{{ $periode->tanggal_tutup->format('d/m/Y') }}</b> dengan kuota
           <b>{{ $periode->kuota }} peserta magang</b>. Segera lengkapi formulir dan berkas persyaratan Anda sebelum periode ditutup.</p>
      @elseif ($st === 'penuh')
        <h5>Kuota {{ $periode->nama }} sudah penuh</h5>
        <p>Seluruh {{ $periode->kuota }} kuota sudah terisi, sehingga pendaftaran baru tidak dapat diajukan.</p>
      @elseif ($st === 'akan_dibuka')
        <h5>Pendaftaran {{ $periode->nama }} akan dibuka</h5>
        <p>Pendaftaran dibuka pada <b>{{ $periode->tanggal_buka->format('d/m/Y') }}</b> sampai
           <b>{{ $periode->tanggal_tutup->format('d/m/Y') }}</b> dengan kuota <b>{{ $periode->kuota }} peserta magang</b>.
           Siapkan data diri dan berkas persyaratan Anda dari sekarang.</p>
      @elseif ($st === 'ditutup')
        <h5>Pendaftaran {{ $periode->nama }} sudah ditutup</h5>
        <p>Masa pendaftaran periode ini telah berakhir.</p>
      @else
        <h5>Pendaftaran belum dibuka</h5>
        <p>Saat ini belum ada periode pendaftaran. Pantau terus pengumuman di halaman ini.</p>
      @endif

      @if ($periode && $periode->catatan)
        <p>{{ $periode->catatan }}</p>
      @endif

      @if ($berikutnya)
        <p class="kp-next">
          <b>Periode berikutnya:</b> {{ $berikutnya->nama }}, dibuka mulai {{ $berikutnya->tanggal_buka->format('d/m/Y') }}
          dengan kuota {{ $berikutnya->kuota }} peserta magang.
        </p>
      @endif
    </div>
  </div>
@endif

@foreach ($pengumumans as $u)
  <div class="kp-note kp-{{ $u->jenisKelas() }}">
    <div class="kp-judul">
      <i class="{{ $u->jenisIkon() }} mr-1"></i>{{ $u->judul }}
      <small>{{ $u->created_at->format('d/m/Y') }}</small>
    </div>
    <div class="kp-isi">{!! nl2br(e($u->isi)) !!}</div>
  </div>
@endforeach
