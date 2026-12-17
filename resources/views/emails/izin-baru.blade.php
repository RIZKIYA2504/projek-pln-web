@extends('emails._kerangka')

@section('isi')
  <p>Halo <b>{{ $namaMentor }}</b>,</p>
  <p><b>{{ $namaPeserta }}</b> mengajukan <b>{{ $jenis }}</b> untuk tanggal <b>{{ $tanggal }}</b> dan menunggu persetujuan kamu.</p>
  @if ($keterangan)
    <div style="background:#f1f5fb;border-radius:8px;padding:12px 14px;margin:12px 0;">
      <b>Keterangan:</b><br>{{ $keterangan }}
    </div>
  @endif
@endsection

@section('tombol', 'Tinjau Pengajuan')
@section('tombol_url', route('mentor.izin.index'))
