<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Ke peserta: pengajuan izin / sakit sudah disetujui atau ditolak mentor. */
class IzinDiprosesMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $namaPeserta,
        public string $jenis,
        public string $tanggal,
        public bool $disetujui,
        public ?string $catatan = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pengajuan ' . ucfirst($this->jenis) . ' Kamu ' . ($this->disetujui ? 'Disetujui' : 'Ditolak'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.izin-diproses', with: [
            'namaPeserta' => $this->namaPeserta,
            'jenis'       => $this->jenis,
            'tanggal'     => $this->tanggal,
            'disetujui'   => $this->disetujui,
            'catatan'     => $this->catatan,
        ]);
    }
}
