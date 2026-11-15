<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email berisi kode OTP verifikasi akun. */
class OtpMail extends Mailable
{
    public function __construct(public string $code, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Kode verifikasi Seatap: {$this->code}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.otp');
    }
}
