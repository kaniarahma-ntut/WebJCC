<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    // Semua notifikasi milik user yang login.
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('dashboard.notifikasi.index', compact('notifications'));
    }

    // Klik notifikasi: tandai dibaca, lalu buka halaman tujuannya.
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($this->safeUrl($notification->data['url'] ?? null));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    /** Hanya izinkan redirect ke aplikasi ini sendiri. */
    private function safeUrl(?string $url): string
    {
        if (! $url) {
            return route('notifikasi.index');
        }

        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
        $host = parse_url($url, PHP_URL_HOST);

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        return $host && in_array($host, [$appHost, request()->getHost()], true) ? $url : route('notifikasi.index');
    }
}
