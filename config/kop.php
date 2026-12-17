<?php

/*
|--------------------------------------------------------------------------
| Kop surat PLN
|--------------------------------------------------------------------------
| Dipakai di semua unduhan PDF dan Excel. Ubah di sini bila ada yang perlu dikoreksi.
| Lengkapi 'alamat' dengan nomor jalan, kode pos, dan 'kontak' (telepon / email) bila perlu;
| 'kontak' yang kosong tidak ditampilkan.
*/
return [
    'nama'   => 'PT PLN (Persero)',
    'unit'   => 'UNIT INDUK DISTRIBUSI RIAU DAN KEPULAUAN RIAU',
    'alamat' => 'Jl. Musyawarah, Pekanbaru, Riau',
    'kontak' => '',

    // Logo kop (PDF dan Excel): kiri Danantara Indonesia, kanan PLN. Path relatif terhadap folder public/.
    // Simpan logo Danantara Indonesia (PNG atau JPG, latar transparan lebih baik) di
    // public/dist/img/logo-danantara.png. Bila berkasnya belum ada, kop memakai tulisan DANANTARA INDONESIA sementara.
    'logo_kiri'  => 'dist/img/logo-danantara.png',
    'logo_kanan' => 'dist/img/logo-pln.png',
];
