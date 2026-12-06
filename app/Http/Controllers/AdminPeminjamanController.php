<?php

namespace App\Http\Controllers;

use App\Mail\ReservasiDisetujuiMail;
use App\Models\PeminjamanRuang;
use App\Support\Notifikasi;
use App\Support\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class AdminPeminjamanController extends Controller
{
    // Akses dibatasi middleware 'admin:admin_JCC,admin_Disporabudpar' di routes/web.php.

    public function index()
    {
        $bookings = PeminjamanRuang::with(['ruangan', 'user'])
            ->latest()
            ->paginate(15);

        $stats = [
            'pending'  => PeminjamanRuang::where('status_peminjaman', 'pending')->count(),
            'approved' => PeminjamanRuang::where('status_peminjaman', 'approved')->count(),
            'declined' => PeminjamanRuang::where('status_peminjaman', 'declined')->count(),
            'total'    => PeminjamanRuang::count(),
        ];

        return view('dashboard.terima-pemesanan.index', compact('bookings', 'stats'));
    }

    public function show($id)
    {
        $booking = PeminjamanRuang::with([
            'ruangan',
            'user',
            'detailPeminjamanBarang.peminjamanBarang.barang',
        ])->findOrFail($id);

        return view('dashboard.terima-pemesanan.detail', compact('booking'));
    }


    public function decline(Request $request, $id)
    {
        $booking = PeminjamanRuang::findOrFail($id);
        $statusSebelumnya = $booking->status_peminjaman;

        $booking->update([
            'status_peminjaman' => 'declined',
            'catatan_admin'     => $request->catatan_admin,
        ]);

        if ($statusSebelumnya !== 'declined') {
            Notifikasi::bookingDitolak($booking);
        }

        return back()->with('success', 'Pemesanan telah ditolak.');
    }

    public function uploadSurat(Request $request, $id)
    {
        $booking = PeminjamanRuang::findOrFail($id);

        // Surat hanya boleh diunggah setelah disetujui dan pembayaran beres
        // (lunas, atau dibebaskan saat mode gratis). Jangan hanya mengandalkan UI.
        if ($booking->status_peminjaman !== 'approved' || !Payment::isSettled($booking->status_pembayaran)) {
            return back()->withErrors([
                'surat_peminjaman' => 'Surat belum dapat diunggah: pemesanan harus disetujui dan pembayaran lunas atau dibebaskan.',
            ]);
        }

        $request->validate([
            'surat_peminjaman' => 'required|file|mimes:pdf,doc,docx|max:10240',
        ]);

        if ($booking->surat_peminjaman && Storage::disk('public')->exists($booking->surat_peminjaman)) {
            Storage::disk('public')->delete($booking->surat_peminjaman);
        }

        $path = $request->file('surat_peminjaman')->store('surat-peminjaman', 'public');

        $booking->update(['surat_peminjaman' => $path]);

        Notifikasi::suratTersedia($booking);

        return back()->with('success', 'Surat peminjaman berhasil diunggah.');
    }

    public function approve(Request $request, $id)
    {
        $booking = PeminjamanRuang::findOrFail($id);

        // Sudah dikonfirmasi gratis sebelumnya? Dipakai agar email tidak terkirim ulang.
        $wasConfirmedFree = $booking->status_peminjaman === 'approved'
            && $booking->status_pembayaran === 'waived';

        $updateData = [
            'status_peminjaman' => $request->status_peminjaman,
            'catatan_admin'     => $request->catatan_admin,
        ];

        if ($request->status_peminjaman === 'approved') {
            if (!Payment::enabled()) {
                // Mode gratis: langsung terkonfirmasi, tanpa batas waktu bayar.
                if ($booking->status_pembayaran !== 'completed') {
                    $updateData['status_pembayaran'] = 'waived';
                }
            } elseif (!$booking->batas_pembayaran) {
                $updateData['batas_pembayaran'] = now()->addHours(6); // <--- 6 Hour Timer
            }
        }

        $statusSebelumnya = $booking->status_peminjaman;

        $booking->update($updateData);

        if ($booking->status_peminjaman !== $statusSebelumnya) {
            match ($booking->status_peminjaman) {
                'approved' => Notifikasi::bookingDisetujui($booking),
                'declined' => Notifikasi::bookingDitolak($booking),
                default    => null,
            };
        }

        $isNowConfirmedFree = $booking->status_peminjaman === 'approved'
            && $booking->status_pembayaran === 'waived';

        if ($isNowConfirmedFree && !$wasConfirmedFree) {
            try {
                Mail::to($booking->user->email)->send(new ReservasiDisetujuiMail($booking));
            } catch (\Throwable $e) {
                // Gagal kirim email tidak boleh membatalkan persetujuan.
                report($e);

                return back()->with('success', 'Status pemesanan berhasil diperbarui, tetapi email konfirmasi gagal dikirim ke pemesan.');
            }

            return back()->with('success', 'Pemesanan disetujui dan email konfirmasi telah dikirim ke pemesan.');
        }

        return back()->with('success', 'Status pemesanan berhasil diperbarui.');
    }
}