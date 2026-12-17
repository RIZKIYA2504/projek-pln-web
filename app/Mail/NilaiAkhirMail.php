<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Ke peserta: nilai akhir magang sudah diberikan mentor. */
class NilaiAkhirMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $namaPeserta,
        public string $nilaiAkhir,
        public string $predikat,
        public ?string $catatan = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nilai Akhir Magang Kamu Sudah Keluar');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.nilai-akhir', with: [
            'namaPeserta' => $this->namaPeserta,
            'nilaiAkhir'  => $this->nilaiAkhir,
            'predikat'    => $this->predikat,
            'catatan'     => $this->catatan,
        ]);
    }
}
