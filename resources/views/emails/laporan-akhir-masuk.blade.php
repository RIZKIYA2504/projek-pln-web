@extends('emails._kerangka')

@section('isi')
  <p>Halo <b>{{ $namaMentor }}</b>,</p>
  <p><b>{{ $namaPeserta }}</b> sudah mengunggah <b>laporan akhir</b>
    (<i>{{ $judul }}</i>). Peserta ini sekarang bisa kamu beri nilai akhir.</p>
@endsection

@section('tombol', 'Buka Penilaian')
@section('tombol_url', route('mentor.penilaian'))
