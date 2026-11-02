<?php

namespace App\Mail;

use App\Models\NotificationOutbox;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OutboxMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public NotificationOutbox $outbox) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectFor($this->outbox->event),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.outbox',
            with: [
                'event' => $this->outbox->event,
                'payload' => $this->outbox->payload ?? [],
            ],
        );
    }

    protected function subjectFor(string $event): string
    {
        return match ($event) {
            'customer.verification' => 'Verifikasi email akun pelanggan RONCE',
            'inquiry.created' => 'Permintaan Anda telah diterima',
            'quotation.sent' => 'Penawaran baru tersedia',
            'quotation.accepted' => 'Penawaran diterima',
            'quotation.declined' => 'Penawaran ditolak',
            'booking.confirmed' => 'Booking dikonfirmasi',
            'booking.rescheduled' => 'Jadwal booking berubah',
            'booking.cancelled' => 'Booking dibatalkan',
            'invoice.issued' => 'Invoice baru',
            'payment.recorded' => 'Pembayaran dicatat',
            'payment.verified' => 'Pembayaran terverifikasi',
            'member.invited' => 'Undangan bergabung workspace',
            'job.assigned' => 'Anda ditugaskan pada pekerjaan',
            default => 'Pembaruan dari RONCE',
        };
    }
}
