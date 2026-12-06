<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerificationController extends Controller
{
    public function __construct()
    {
        // Allow the user to request verification
        if (request()->routeIs('verification.request')) {
            return; 
        }

        // Block non-admins from accessing everything else
        if (!Auth::check() || Auth::user()->admin_role !== 'admin_JCC') {
            abort(403, 'Hanya Admin JCC yang dapat mengakses halaman ini.');
        }
    }
    public function index()
    {
        // Only show CEA (talent, tenant, komunitas) who requested verification
        $users = User::whereIn('user_role', ['talent', 'tenant', 'komunitas'])
            ->whereIn('verification_status', ['pending', 'not_requested', 'rejected'])
            ->latest()
            ->get();

        return view('dashboard.verifikasi-akun.index', compact('users'));
    }

    public function show($id)
    {
        $user = User::findOrFail($id);
        return view('dashboard.verifikasi-akun.detail', compact('user'));
    }

    public function updateStatus(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        $request->validate([
            'verification_status' => 'required|in:not_requested,pending,verified,rejected',
            'catatan_admin' => 'nullable|string|max:1000',
        ]);

        $statusSebelumnya = $user->verification_status;

        $user->update([
            'verification_status' => $request->verification_status,
            // 'catatan_admin' => $request->catatan_admin, // Uncomment if you added this column
        ]);

        if ($user->verification_status !== $statusSebelumnya && in_array($user->verification_status, ['verified', 'rejected'], true)) {
            Notifikasi::verifikasiDiputuskan($user);
        }

        return back()->with('success', 'Status verifikasi berhasil diperbarui.');
    }

        // This method handles the USER's request to be verified
    public function requestVerification()
    {
        $user = Auth::user();

        // 1. Check if they have a website (This is the validation you asked for)
        if (empty($user->website)) {
            return back()->withErrors(['website' => 'Anda harus mengisi Website/Portofolio di profil Anda sebelum mengajukan verifikasi.']);
        }

        // 2. Process the request
        if (in_array($user->user_role, ['talent', 'tenant', 'komunitas']) && $user->verification_status === 'not_requested') {
            $user->update(['verification_status' => 'pending']);
            Notifikasi::verifikasiDiajukan($user);

            return back()->with('success', 'Pengajuan verifikasi berhasil dikirim!');
        }
        
        return back();
    }
}