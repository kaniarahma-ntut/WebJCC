<?php

namespace App\Http\Middleware;

use App\Support\Payment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePaymentEnabled
{
    /**
     * Tolak request ke route pembayaran saat PAYMENT_ENABLED=false.
     *
     * Pemakaian: ->middleware('payment.enabled')       // 403 (default)
     *            ->middleware('payment.enabled:503')   // 503, mis. webhook agar Midtrans mencoba ulang
     */
    public function handle(Request $request, Closure $next, string $status = '403'): Response
    {
        if (Payment::enabled()) {
            return $next($request);
        }

        $code = (int) $status === 503 ? 503 : 403;

        return response()->json([
            'error'   => 'Pembayaran sedang tidak diaktifkan. Reservasi saat ini gratis.',
            'message' => 'Pembayaran sedang tidak diaktifkan. Reservasi saat ini gratis.',
        ], $code);
    }
}
