<?php

namespace App\Support;

use App\Models\PeminjamanRuang;
use App\Models\User;
use App\Notifications\JccNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Semua pemicu notifikasi in-app ada di sini, supaya controller cukup memanggil
 * satu baris dan teksnya konsisten.
 *
 * Penerima:
 * - Admin booking  : Admin JCC + Admin Disporabudpar (booking masuk, pembayaran lunas)
 * - Admin JCC      : pengajuan verifikasi kreator
 * - Pemesan        : booking disetujui/ditolak, pembayaran, surat peminjaman
 * - Kreator        : hasil verifikasi akun
 */
class Notifikasi
{
    public static function kode(PeminjamanRuang $booking): string
    {
        return 'JCC-' . str_pad($booking->id_peminjaman_ruangan, 4, '0', STR_PAD_LEFT);
    }

    private static function ruang(PeminjamanRuang $booking): string
    {
        return $booking->ruangan->nama_ruangan ?? 'ruangan';
    }

    private static function bookingAdmins()
    {
        return User::whereIn('admin_role', ['admin_JCC', 'admin_Disporabudpar'])->get();
    }

    // ------------------------------------------------------------- BOOKING

    public static function bookingMasuk(PeminjamanRuang $booking): void
    {
        $booking->loadMissing(['ruangan', 'user']);

        Notification::send(self::bookingAdmins(), new JccNotification(
            title: 'Booking baru masuk',
            body: self::kode($booking) . ' · ' . self::ruang($booking) . ' oleh ' . ($booking->user->nama_user ?? 'pengguna') . '.',
            icon: 'inbox',
            tone: 'amber',
            url: route('admin.peminjaman.show', $booking->id_peminjaman_ruangan),
            kind: 'booking.masuk',
        ));
    }

    public static function bookingDisetujui(PeminjamanRuang $booking): void
    {
        $booking->loadMissing(['ruangan', 'user']);

        $perluBayar = Payment::enabled() && $booking->status_pembayaran === 'pending';
        $body = self::ruang($booking) . ' · ' . $booking->start_time?->locale('id')->translatedFormat('d M Y') . '.';
        if ($perluBayar && $booking->batas_pembayaran) {
            $body .= ' Selesaikan pembayaran sebelum ' . $booking->batas_pembayaran->format('d/m H:i') . ' WIB.';
        }

        $booking->user?->notify(new JccNotification(
            title: $perluBayar ? 'Booking disetujui, menunggu pembayaran' : 'Booking disetujui',
            body: $body,
            icon: $perluBayar ? 'payments' : 'event_available',
            tone: $perluBayar ? 'amber' : 'emerald',
            url: route('riwayat-booking.detail', $booking->id_peminjaman_ruangan),
            kind: 'booking.disetujui',
        ));
    }

    public static function bookingDitolak(PeminjamanRuang $booking): void
    {
        $booking->loadMissing(['ruangan', 'user']);

        $body = self::kode($booking) . ' · ' . self::ruang($booking) . '.';
        if ($booking->catatan_admin) {
            $body .= ' Catatan: ' . \Illuminate\Support\Str::limit($booking->catatan_admin, 120);
        }

        $booking->user?->notify(new JccNotification(
            title: 'Booking ditolak',
            body: $body,
            icon: 'event_busy',
            tone: 'merah',
            url: route('riwayat-booking.detail', $booking->id_peminjaman_ruangan),
            kind: 'booking.ditolak',
        ));
    }

    public static function suratTersedia(PeminjamanRuang $booking): void
    {
        $booking->loadMissing(['ruangan', 'user']);

        $booking->user?->notify(new JccNotification(
            title: 'Surat peminjaman tersedia',
            body: 'Surat untuk ' . self::kode($booking) . ' · ' . self::ruang($booking) . ' sudah bisa diunduh.',
            icon: 'description',
            tone: 'emerald',
            url: route('riwayat-booking.detail', $booking->id_peminjaman_ruangan),
            kind: 'booking.surat',
        ));
    }

    public static function pembayaranLunas(PeminjamanRuang $booking): void
    {
        $booking->loadMissing(['ruangan', 'user']);

        $booking->user?->notify(new JccNotification(
            title: 'Pembayaran berhasil',
            body: 'Pembayaran ' . self::kode($booking) . ' · ' . self::ruang($booking) . ' telah kami terima.',
            icon: 'check_circle',
            tone: 'emerald',
            url: route('riwayat-booking.detail', $booking->id_peminjaman_ruangan),
            kind: 'pembayaran.lunas',
        ));

        Notification::send(self::bookingAdmins(), new JccNotification(
            title: 'Pembayaran diterima',
            body: self::kode($booking) . ' · ' . self::ruang($booking) . ' sudah lunas. Surat peminjaman bisa diunggah.',
            icon: 'payments',
            tone: 'emerald',
            url: route('admin.peminjaman.show', $booking->id_peminjaman_ruangan),
            kind: 'pembayaran.lunas',
        ));
    }

    public static function pembayaranGagal(PeminjamanRuang $booking): void
    {
        $booking->loadMissing(['ruangan', 'user']);

        $booking->user?->notify(new JccNotification(
            title: 'Pembayaran gagal atau kedaluwarsa',
            body: self::kode($booking) . ' · ' . self::ruang($booking) . '. Silakan hubungi admin JCC bila perlu bantuan.',
            icon: 'error',
            tone: 'merah',
            url: route('riwayat-booking.detail', $booking->id_peminjaman_ruangan),
            kind: 'pembayaran.gagal',
        ));
    }

    // -------------------------------------------------------- VERIFIKASI

    public static function verifikasiDiajukan(User $kreator): void
    {
        Notification::send(User::where('admin_role', 'admin_JCC')->get(), new JccNotification(
            title: 'Pengajuan verifikasi kreator',
            body: $kreator->nama_user . ' (' . ucfirst($kreator->user_role) . ') mengajukan verifikasi akun.',
            icon: 'verified_user',
            tone: 'amber',
            url: route('verifikasi-akun.show', $kreator->id_user),
            kind: 'verifikasi.diajukan',
        ));
    }

    /** Dipanggil saat status verifikasi berubah ke verified / rejected. */
    public static function verifikasiDiputuskan(User $kreator): void
    {
        $diterima = $kreator->verification_status === 'verified';

        $kreator->notify(new JccNotification(
            title: $diterima ? 'Akun kamu terverifikasi' : 'Pengajuan verifikasi ditolak',
            body: $diterima
                ? 'Sekarang kamu bisa mengunggah karya ke halaman Karya JCC.'
                : 'Perbarui data profilmu, lalu ajukan verifikasi kembali.',
            icon: $diterima ? 'verified' : 'gpp_bad',
            tone: $diterima ? 'emerald' : 'merah',
            url: $diterima ? route('karya.index') : route('profil'),
            kind: 'verifikasi.' . ($diterima ? 'diterima' : 'ditolak'),
        ));
    }
}
