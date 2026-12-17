@extends('emails._kerangka')

@section('isi')
  <p>Halo <b>{{ $namaPeserta }}</b>,</p>
  <p>Mentor kamu sudah memberikan <b>nilai akhir magang</b>.</p>
  <div style="background:#eaf6ee;color:#1b5e30;border-radius:8px;padding:14px 16px;margin:12px 0;text-align:center;">
    <div style="font-size:12px;">Nilai Akhir</div>
    <div style="font-size:28px;font-weight:bold;">{{ $nilaiAkhir }}</div>
    <div>Predikat: <b>{{ $predikat }}</b></div>
  </div>
  @if ($catatan)
    <p><b>Catatan mentor:</b><br>{{ $catatan }}</p>
  @endif
@endsection

@section('tombol', 'Lihat Nilai Akhir')
@section('tombol_url', route('magang.nilai-akhir'))
