<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Ke mentor: peserta bimbingannya sudah mengunggah laporan akhir (siap dinilai). */
class LaporanAkhirMasukMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $namaMentor,
        public string $namaPeserta,
        public string $judul,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->namaPeserta} sudah mengunggah laporan akhir");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.laporan-akhir-masuk', with: [
            'namaMentor'  => $this->namaMentor,
            'namaPeserta' => $this->namaPeserta,
            'judul'       => $this->judul,
        ]);
    }
}
