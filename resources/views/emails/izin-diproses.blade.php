@extends('emails._kerangka')

@section('isi')
  <p>Halo <b>{{ $namaPeserta }}</b>,</p>

  @if ($disetujui)
    <p>Pengajuan <b>{{ $jenis }}</b> kamu untuk tanggal <b>{{ $tanggal }}</b>
      <b style="color:#1b7f3b;">DISETUJUI</b> oleh mentor.</p>
  @else
    <p>Pengajuan <b>{{ $jenis }}</b> kamu untuk tanggal <b>{{ $tanggal }}</b>
      <b style="color:#b3261e;">DITOLAK</b> oleh mentor.</p>
    @if ($catatan)
      <div style="background:#fdecea;color:#b3261e;border-radius:8px;padding:12px 14px;margin:12px 0;">
        <b>Alasan:</b><br>{{ $catatan }}
      </div>
    @endif
    <p>Kamu bisa mengajukan ulang bila perlu, atau hubungi mentor kamu.</p>
  @endif
@endsection

@section('tombol', 'Lihat Pengajuan Saya')
@section('tombol_url', route('magang.izin'))
