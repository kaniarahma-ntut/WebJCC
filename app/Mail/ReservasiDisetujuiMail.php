<?php

namespace App\Mail;

use App\Models\PeminjamanRuang;
use App\Support\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email konfirmasi saat reservasi disetujui admin JCC dalam mode gratis
 * (PAYMENT_ENABLED=false). Mode berbayar sengaja tidak mengirim email tagihan.
 */
class ReservasiDisetujuiMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PeminjamanRuang $booking)
    {
        $this->booking->loadMissing(['ruangan', 'user']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reservasi Dikonfirmasi: ' . $this->booking->nama_event,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reservasi.konfirmasi',
            with: [
                'booking'   => $this->booking,
                'freeLabel' => Payment::freeLabel(),
                'detailUrl' => route('riwayat-booking.detail', $this->booking->id_peminjaman_ruangan),
            ],
        );
    }
}
