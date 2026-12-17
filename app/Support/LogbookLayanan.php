<?php

namespace App\Support;

/**
 * Aturan isian logbook. Logbook diisi saat absen keluar (satu form dengan absen keluar),
 * jadi aturan ini dipakai oleh Magang\AbsensiController::absenKeluar().
 * Tanggal logbook selalu hari absen keluar itu sendiri (tidak bisa diisi untuk tanggal sebelumnya).
 */
final class LogbookLayanan
{
    public static function aturan(): array
    {
        return [
            'nama_aktivitas' => ['required', 'string', 'min:5', 'max:5000'],
            'nama_pic'       => ['required', 'string', 'min:3', 'max:100'],
            'jam_mulai'      => ['required', 'date_format:H:i'],
            'jam_selesai'    => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'foto'           => AturanUnggah::fotoLogbook(),
        ];
    }

    public static function pesan(): array
    {
        return [
            'nama_aktivitas.required' => 'Nama aktivitas wajib diisi.',
            'nama_aktivitas.min'      => 'Nama aktivitas minimal 5 karakter.',
            'nama_aktivitas.max'      => 'Nama aktivitas maksimal 5000 karakter.',
            'nama_pic.required'       => 'Nama PIC wajib diisi.',
            'nama_pic.min'            => 'Nama PIC minimal 3 karakter.',
            'nama_pic.max'            => 'Nama PIC maksimal 100 karakter.',
            'jam_mulai.required'      => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format'   => 'Format jam mulai tidak valid.',
            'jam_selesai.required'    => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
            'jam_selesai.after'       => 'Jam selesai harus lebih besar dari jam mulai.',
            'foto.required'           => 'Foto kegiatan wajib diunggah.',
            'foto.uploaded'           => 'Foto gagal diunggah. Ukurannya melebihi batas server atau terjadi kesalahan upload.',
            'foto.image'              => 'File yang diunggah harus berupa gambar.',
            'foto.mimes'              => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max'                => 'Ukuran foto maksimal 10 MB.',
        ];
    }
}
