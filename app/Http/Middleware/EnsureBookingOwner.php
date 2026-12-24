<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guest tidak punya akun: hanya sesi yang membuat booking yang boleh mengaksesnya.
 */
class EnsureBookingOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $booking = $request->route('booking');

        abort_unless(
            in_array($booking?->getKey(), $request->session()->get('owned_bookings', []), true),
            404
        );

        return $next($request);
    }
}
