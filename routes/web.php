<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\KaryaController;
use App\Http\Controllers\VerificationController;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\AdminPeminjamanController;
use App\Http\Controllers\NotifikasiController;

// ==========================================
// PUBLIC ROUTES
// ==========================================
Route::get('/jelajahi', [PeminjamanController::class, 'index'])->name('jelajahi');
Route::get('/karya', [KaryaController::class, 'publicIndex'])->name('karya.public'); // New Public Karya Showcase
Route::post('/midtrans/callback', [PeminjamanController::class, 'callback'])->middleware('payment.enabled:503')->name('midtrans.callback');

Route::get('/', function () {
    return view('home');
})->middleware(['auth', 'verified'])->name('home');

// ==========================================
// AUTHENTICATED ROUTES
// ==========================================
Route::middleware(['auth', 'verified'])->group(function () {
    
    // 1. Dashboard & Profile
    Route::get('/dashboard', function () {
        $totalRuangan = \App\Models\Ruangan::where('is_active', 1)->count();
        $totalPengguna = \App\Models\User::count();
        $totalEvents = \App\Models\PeminjamanRuang::where('status_peminjaman', 'approved')->count();

        $userId = Auth::id();
        $myActiveBookings = \App\Models\PeminjamanRuang::where('user_id_user', $userId)->where('status_peminjaman', 'approved')->count();
        $myCompletedBookings = \App\Models\PeminjamanRuang::where('user_id_user', $userId)->where('status_peminjaman', 'approved')->where('end_time', '<', now())->count();
        $myPendingPayment = \App\Models\PeminjamanRuang::where('user_id_user', $userId)->where('status_peminjaman', 'approved')->where('status_pembayaran', 'pending')->count();
        $myTotalBookings = \App\Models\PeminjamanRuang::where('user_id_user', $userId)->count();

        $pendingApprovals = \App\Models\PeminjamanRuang::where('status_peminjaman', 'pending')->count();

        return view('dashboard.dashboard', compact(
            'totalRuangan', 'totalPengguna', 'totalEvents',
            'myActiveBookings', 'myCompletedBookings', 'myPendingPayment', 'myTotalBookings',
            'pendingApprovals'
        ));
    })->name('dashboard');

    Route::get('/dashboard/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/dashboard/notifikasi/baca-semua', [NotifikasiController::class, 'readAll'])->name('notifikasi.read-all');
    Route::get('/dashboard/notifikasi/{id}', [NotifikasiController::class, 'open'])->name('notifikasi.open');

    Route::get('/dashboard/profil', [ProfileController::class, 'edit'])->name('profil');
    Route::post('/dashboard/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::post('/dashboard/request-verification', [VerificationController::class, 'requestVerification'])->name('verification.request');

    // 2. Manajemen Ruangan & Barang
    Route::prefix('dashboard')->group(function () {
        Route::get('/manajemen-ruangan',          [RuanganController::class, 'index'])  ->name('ruangan.index');
        Route::get('/manajemen-ruangan/tambah',   [RuanganController::class, 'create']) ->name('ruangan.create');
        Route::post('/manajemen-ruangan',         [RuanganController::class, 'store'])  ->name('ruangan.store');
        Route::get('/manajemen-ruangan/edit/{id_ruangan}', [RuanganController::class, 'edit'])   ->name('ruangan.edit');
        Route::put('/manajemen-ruangan/{id_ruangan}',      [RuanganController::class, 'update']) ->name('ruangan.update');
        Route::delete('/manajemen-ruangan/{id_ruangan}',   [RuanganController::class, 'destroy'])->name('ruangan.destroy');

        Route::get('/manajemen-barang',          [BarangController::class, 'index'])  ->name('barang.index');
        Route::get('/manajemen-barang/tambah',   [BarangController::class, 'create']) ->name('barang.create');
        Route::post('/manajemen-barang',         [BarangController::class, 'store'])  ->name('barang.store');
        Route::get('/manajemen-barang/edit/{id_barang}', [BarangController::class, 'edit'])   ->name('barang.edit');
        Route::put('/manajemen-barang/{id_barang}',      [BarangController::class, 'update']) ->name('barang.update');
        Route::delete('/manajemen-barang/{id_barang}',   [BarangController::class, 'destroy'])->name('barang.destroy');
    });

    // 3. Manajemen Pengguna (Admin Only)
    Route::prefix('dashboard/manajemen-pengguna')->group(function () {
        Route::get('/',          [UserController::class, 'index'])  ->name('manajemen-pengguna');
        Route::get('/tambah',    [UserController::class, 'create']) ->name('manajemen-pengguna.create');
        Route::post('/',         [UserController::class, 'store'])  ->name('manajemen-pengguna.store');
        Route::get('/edit/{id}', [UserController::class, 'edit'])   ->name('manajemen-pengguna.edit');
        Route::put('/{id}',      [UserController::class, 'update']) ->name('manajemen-pengguna.update');
        Route::delete('/{id}',   [UserController::class, 'destroy'])->name('manajemen-pengguna.destroy');
        Route::post('/{id}/verify', [UserController::class, 'verify'])->name('manajemen-pengguna.verify');
    });

    // 4. Verifikasi Akun (Admin JCC Only)
    Route::prefix('dashboard/verifikasi-akun')->group(function () {
        Route::get('/', [VerificationController::class, 'index'])->name('verifikasi-akun.index');
        Route::get('/{id}', [VerificationController::class, 'show'])->name('verifikasi-akun.show');
        Route::put('/{id}', [VerificationController::class, 'updateStatus'])->name('verifikasi-akun.update');
    });

    // 5. Manajemen Karya (CEA & Admin JCC)
    Route::prefix('dashboard/manajemen-karya')->group(function () {
        Route::get('/', [KaryaController::class, 'index'])->name('karya.index');
        Route::get('/tambah', [KaryaController::class, 'create'])->name('karya.create');
        Route::post('/', [KaryaController::class, 'store'])->name('karya.store');
        Route::get('/edit/{id}', [KaryaController::class, 'edit'])->name('karya.edit');
        Route::put('/{id}', [KaryaController::class, 'update'])->name('karya.update');
        Route::delete('/{id}', [KaryaController::class, 'destroy'])->name('karya.destroy');
    });

    // 6. Peminjaman (User)
    Route::post('/peminjaman/{id}/pay', [PeminjamanController::class, 'pay'])->middleware('payment.enabled')->name('peminjaman.pay');
    Route::get('/konfirmasi/{id_ruangan}', [PeminjamanController::class, 'create'])->name('konfirmasi');
    Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
    Route::get('/api/ruangan/{id}/availability', [PeminjamanController::class, 'getAvailability'])->name('api.ruangan.availability');
    Route::get('/dashboard/riwayat-booking', [PeminjamanController::class, 'riwayat'])->name('riwayat-booking.index');
    Route::get('/dashboard/riwayat-booking/{id}', [PeminjamanController::class, 'detail'])->name('riwayat-booking.detail');

    // 7. Admin Peminjaman
    Route::prefix('dashboard/terima-pemesanan')->middleware('admin:admin_JCC,admin_Disporabudpar')->group(function () {
        Route::get('/', [AdminPeminjamanController::class, 'index'])->name('admin.peminjaman.index');
        Route::get('/{id}', [AdminPeminjamanController::class, 'show'])->where('id', '[0-9]+')->name('admin.peminjaman.show');
        Route::post('/{id}/approve', [AdminPeminjamanController::class, 'approve'])->name('admin.peminjaman.approve');
        Route::post('/{id}/decline', [AdminPeminjamanController::class, 'decline'])->name('admin.peminjaman.decline');
        Route::post('/{id}/surat', [AdminPeminjamanController::class, 'uploadSurat'])->name('admin.peminjaman.uploadSurat');
    });
});

// ==========================================
// OTHER PUBLIC PAGES
// ==========================================
Route::get('/tentang', function () { return view('tentang'); });
Route::get('/event', function () { return view('event'); });
Route::get('/event/detail-event', function () { return view('detail-event'); });

require __DIR__ . '/auth.php';