<?php

namespace App\Mail;

use App\Models\Pendaftaran;
use App\Models\Periode;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PendaftaranDitolakMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Pendaftaran $pendaftaran, public bool $karenaKuota = false)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->karenaKuota
                ? 'Pendaftaran Magang PLN: Kuota Penuh, Silakan Daftar di Periode Berikutnya'
                : 'Hasil Verifikasi Pendaftaran Magang PLN'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pendaftaran-ditolak',
            with: ['berikutnya' => Periode::berikutnya()],
        );
    }
}