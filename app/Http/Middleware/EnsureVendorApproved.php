<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVendorApproved
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role !== 'vendor') {
            abort(403, 'You are not allowed to access this area.');
        }

        if (! $user->vendor_approved_at) {
            return redirect()->route('vendor.pending');
        }

        return $next($request);
    }
}
