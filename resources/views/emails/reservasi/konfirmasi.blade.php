<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservasi Dikonfirmasi</title>
</head>
<body style="margin:0;padding:0;background:#f5f1ea;font-family:Arial,Helvetica,sans-serif;color:#2b2b2b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f1ea;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background:#D62828;color:#ffffff;padding:24px 28px;">
                            <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;opacity:.8;">Jember Creative Center</p>
                            <h1 style="margin:6px 0 0;font-size:22px;">Reservasi Anda dikonfirmasi</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                Halo {{ $booking->user->nama_user ?? 'Pemesan' }},
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
                                Pengajuan reservasi Anda telah disetujui oleh Admin JCC.
                                Reservasi ini <strong>tidak dikenakan biaya</strong> ({{ $freeLabel }}), jadi tidak ada pembayaran yang perlu dilakukan.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-top:1px solid #eee;">
                                <tr>
                                    <td style="padding:10px 0;color:#777;width:40%;">Kegiatan</td>
                                    <td style="padding:10px 0;font-weight:bold;">{{ $booking->nama_event }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;color:#777;border-top:1px solid #eee;">Ruangan</td>
                                    <td style="padding:10px 0;font-weight:bold;border-top:1px solid #eee;">{{ $booking->ruangan->nama_ruangan ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;color:#777;border-top:1px solid #eee;">Tanggal</td>
                                    <td style="padding:10px 0;font-weight:bold;border-top:1px solid #eee;">
                                        {{ $booking->start_time?->locale('id')->translatedFormat('l, d F Y') ?? '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;color:#777;border-top:1px solid #eee;">Waktu</td>
                                    <td style="padding:10px 0;font-weight:bold;border-top:1px solid #eee;">
                                        {{ $booking->start_time?->format('H:i') ?? '-' }} - {{ $booking->end_time?->format('H:i') ?? '-' }} WIB
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;color:#777;border-top:1px solid #eee;">Biaya</td>
                                    <td style="padding:10px 0;font-weight:bold;border-top:1px solid #eee;">
                                        <span style="text-decoration:line-through;color:#999;font-weight:normal;">Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</span>
                                        &nbsp;<span style="color:#047857;">{{ $freeLabel }}</span>
                                    </td>
                                </tr>
                                @if ($booking->catatan_admin)
                                    <tr>
                                        <td style="padding:10px 0;color:#777;border-top:1px solid #eee;">Catatan Admin</td>
                                        <td style="padding:10px 0;border-top:1px solid #eee;">{{ $booking->catatan_admin }}</td>
                                    </tr>
                                @endif
                            </table>

                            <p style="margin:24px 0 8px;font-size:14px;line-height:1.6;">
                                Surat peminjaman resmi akan diunggah oleh Disporabudpar dan dapat Anda lihat di halaman detail booking.
                            </p>

                            <p style="margin:24px 0 0;text-align:center;">
                                <a href="{{ $detailUrl }}" style="display:inline-block;background:#D62828;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:999px;font-size:13px;font-weight:bold;">Lihat Detail Booking</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background:#faf8f4;font-size:11px;color:#999;text-align:center;">
                            Email ini dikirim otomatis oleh sistem reservasi Jember Creative Center.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
