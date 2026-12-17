<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Ke mentor: ada pengajuan izin / sakit baru dari peserta bimbingannya. */
class IzinBaruMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $namaMentor,
        public string $namaPeserta,
        public string $jenis,
        public string $tanggal,
        public ?string $keterangan = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pengajuan {$this->jenis} baru dari {$this->namaPeserta}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.izin-baru', with: [
            'namaMentor'  => $this->namaMentor,
            'namaPeserta' => $this->namaPeserta,
            'jenis'       => $this->jenis,
            'tanggal'     => $this->tanggal,
            'keterangan'  => $this->keterangan,
        ]);
    }
}
