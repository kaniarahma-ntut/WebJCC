<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('dashboard.profil', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        
        $request->validate([
            'nama_user' => 'required|max:255',
            'username' => 'required|max:255|unique:user,username,' . $user->id_user . ',id_user',
            'email' => 'required|email|max:255|unique:user,email,' . $user->id_user . ',id_user',
            'website' => 'nullable|url|max:255',
        ]);

        $user->nama_user = $request->nama_user;
        $user->username = $request->username;
        $user->email = $request->email;
        $user->website = $request->website;

        // Email baru wajib diverifikasi ulang.
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return Redirect::route('verification.notice')
                ->with('status', 'verification-link-sent');
        }

        return Redirect::route('profil')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Ganti password dari kartu "Keamanan Akun" di halaman profil.
     * Form-nya terpisah dari informasi profil, jadi divalidasi sendiri
     * dan error-nya ditaruh di error bag "password".
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'password_sekarang' => ['required', 'current_password'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed', 'different:password_sekarang'],
        ], [
            'password_sekarang.required' => 'Masukkan password lama kamu.',
            'password_sekarang.current_password' => 'Password lama yang kamu masukkan salah.',
            'password_baru.required' => 'Masukkan password baru.',
            'password_baru.min' => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password_baru.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password_baru']),
        ]);

        // Sesi lama di-rotate agar ID sesi sebelum ganti password tidak bisa dipakai lagi.
        $request->session()->regenerate();

        return Redirect::to(route('profil').'#keamanan')->with('password_success', 'Password berhasil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
