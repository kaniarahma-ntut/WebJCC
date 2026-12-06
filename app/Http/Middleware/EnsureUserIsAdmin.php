<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Hanya izinkan user dengan admin_role tertentu.
     *
     * Pemakaian: ->middleware('admin')                               // admin JCC atau Disporabudpar
     *            ->middleware('admin:admin_JCC')                     // hanya admin JCC
     *            ->middleware('admin:admin_JCC,admin_Disporabudpar') // eksplisit
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $roles = $roles ?: ['admin_JCC', 'admin_Disporabudpar'];
        $user = $request->user();

        if (! $user || ! in_array($user->admin_role, $roles, true)) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
