<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function __construct()
    {
        // Only admins can access this controller
        if (!Auth::check() || !in_array(Auth::user()->admin_role, ['admin_JCC', 'admin_Disporabudpar'])) {
            abort(403, 'Akses ditolak.');
        }
    }

    public function index()
    {
        $users = User::orderBy('id_user')->get();
        return view('dashboard.manajemen-pengguna.index', compact('users'));
    }

    public function create()
    {
        return view('dashboard.manajemen-pengguna.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_user' => 'required|max:255',
            'username' => 'required|max:20|unique:user,username',
            'email' => 'required|email|max:100|unique:user,email',
            'admin_role' => 'required|in:none,admin_JCC,admin_Disporabudpar',
            'user_role' => 'required|in:user,komunitas,talent,tenant',
            'website' => 'nullable|max:255',
            'password' => 'required|min:6',
        ]);
        
        $data['password'] = Hash::make($data['password']);
        User::create($data);
        
        return redirect('/dashboard/manajemen-pengguna')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        return view('dashboard.manajemen-pengguna.edit', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        $data = $request->validate([
            'nama_user' => 'required|max:255',
            'username' => 'required|max:20|unique:user,username,' . $id . ',id_user',
            'email' => 'required|email|max:100|unique:user,email,' . $id . ',id_user',
            'admin_role' => 'nullable|in:none,admin_JCC,admin_Disporabudpar',
            'user_role' => 'required|in:user,komunitas,talent,tenant',
            'website' => 'nullable|max:255',
            'password' => 'nullable|min:6',
            'verification_status' => 'nullable|in:not_requested,pending,verified,rejected', 
        ]);
        
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        // Only Admin JCC can change admin_role, and can't demote themselves
        if (Auth::user()->admin_role === 'admin_JCC' && isset($data['admin_role'])) {
            if (Auth::id() !== $user->id_user) {
                $user->admin_role = $data['admin_role'];
            }
        }
        unset($data['admin_role']); // Remove from mass assignment to prevent bypass

        $statusSebelumnya = $user->verification_status;

        $user->update($data);

        if ($user->verification_status !== $statusSebelumnya && in_array($user->verification_status, ['verified', 'rejected'], true)) {
            \App\Support\Notifikasi::verifikasiDiputuskan($user);
        }
        
        return redirect('/dashboard/manajemen-pengguna')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy($id)
    {
        User::findOrFail($id)->delete();
        return redirect('/dashboard/manajemen-pengguna')->with('success', 'Pengguna berhasil dihapus.');
    }

}