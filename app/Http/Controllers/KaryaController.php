<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class KaryaController extends Controller
{
    // 1. Show the Manajemen Karya page
    public function index()
    {
        $user = Auth::user();
        $isAdmin = $user->admin_role === 'admin_JCC';

        // Check if user is a CEA (if not admin)
        if (!$isAdmin && !in_array($user->user_role, ['talent', 'tenant', 'komunitas'])) {
            abort(403, 'Hanya Kreator yang dapat mengakses halaman ini.');
        }

        // Check verification for CEAs
        if (!$isAdmin && $user->verification_status !== 'verified') {
            return redirect()->route('profil')->with('error', 'Akun Anda belum terverifikasi untuk mengunggah karya.');
        }

        // ADMIN JCC sees EVERYTHING. CEA sees only THEIR OWN.
        if ($isAdmin) {
            $karyas = Karya::with('user')->latest()->get(); // Load user data for admin
        } else {
            $karyas = Karya::where('user_id_user', $user->id_user)->latest()->get();
        }

        return view('dashboard.manajemen-karya.index', compact('karyas', 'isAdmin'));
    }

    // 2. Form Create (Admin cannot create)
    public function create()
    {
        if (Auth::user()->admin_role === 'admin_JCC') {
            abort(403, 'Admin JCC tidak dapat membuat karya. Silakan login sebagai Kreator.');
        }
        return view('dashboard.manajemen-karya.create');
    }

    // 3. Store (Admin cannot store)
    public function store(Request $request)
    {
        if (Auth::user()->admin_role === 'admin_JCC') {
            abort(403, 'Admin JCC tidak dapat membuat karya.');
        }

        $request->validate([
            'judul_karya' => 'required|max:150',
            'deskripsi_karya' => 'nullable|string',
            'foto_karya' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'link_video' => 'nullable|url',
        ]);

        $data = $request->all();
        $data['user_id_user'] = Auth::id();

        if ($request->hasFile('foto_karya')) {
            $data['foto_karya'] = $request->file('foto_karya')->store('karya/gambar', 'public');
        }

        Karya::create($data);

        return redirect()->route('karya.index')->with('success', 'Karya berhasil diunggah!');
    }

    // 4. Edit (Admin cannot edit)
    public function edit($id)
    {
        if (Auth::user()->admin_role === 'admin_JCC') {
            abort(403, 'Admin JCC tidak dapat mengedit karya.');
        }

        $karya = Karya::where('user_id_user', Auth::id())->findOrFail($id);
        return view('dashboard.manajemen-karya.edit', compact('karya'));
    }

    // 5. Update (Admin cannot update)
    public function update(Request $request, $id)
    {
        if (Auth::user()->admin_role === 'admin_JCC') {
            abort(403, 'Admin JCC tidak dapat mengubah karya.');
        }

        $karya = Karya::where('user_id_user', Auth::id())->findOrFail($id);

        $request->validate([
            'judul_karya' => 'required|max:150',
            'deskripsi_karya' => 'nullable|string',
            'foto_karya' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'link_video' => 'nullable|url',
        ]);

        $data = $request->all();

        if ($request->hasFile('foto_karya')) {
            if ($karya->foto_karya) Storage::disk('public')->delete($karya->foto_karya);
            $data['foto_karya'] = $request->file('foto_karya')->store('karya/gambar', 'public');
        }

        $karya->update($data);
        return redirect()->route('karya.index')->with('success', 'Karya berhasil diperbarui!');
    }

    // 6. Delete (Admin CAN delete, but let's restrict this to the owner or Admin)
    public function destroy($id)
    {
        $user = Auth::user();
        $karya = Karya::findOrFail($id);

        // Only the owner or an Admin JCC can delete
        if ($karya->user_id_user !== $user->id_user && $user->admin_role !== 'admin_JCC') {
            abort(403, 'Anda tidak memiliki izin untuk menghapus karya ini.');
        }

        if ($karya->foto_karya) Storage::disk('public')->delete($karya->foto_karya);
        $karya->delete();
        
        return redirect()->route('karya.index')->with('success', 'Karya berhasil dihapus!');
    }

    public function publicIndex()
    {
        $karyas = Karya::with('user')->latest()->get();
        return view('karya', compact('karyas')); 
    }
}