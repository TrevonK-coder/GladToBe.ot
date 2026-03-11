<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanManageFeature
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role === 'superadmin') {
            return $next($request);
        }

        if ($user->role !== 'admin') {
            abort(403, 'You are not allowed to access this area.');
        }

        $allowed = match ($feature) {
            'commission' => (bool) $user->can_manage_commission,
            'vendor-approval' => (bool) $user->can_approve_vendors,
            default => false,
        };

        if (! $allowed) {
            abort(403, 'You are not allowed to access this area.');
        }

        return $next($request);
    }
}
