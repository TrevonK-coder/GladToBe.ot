<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVendorProfileComplete
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'vendor') {
            return $next($request);
        }

        $currentRouteName = $request->route()?->getName();
        $allowedRoutes = [
            'vendor.profile',
            'vendor.profile.update',
            'vendor.settings',
            'vendor.settings.update',
            'vendor.wallet',
            'vendor.wallet.payout.update',
            'vendor.notifications.feed',
            'vendor.notifications.read',
            'vendor.notifications.readAll',
            'vendor.pending',
        ];

        if ($currentRouteName && in_array($currentRouteName, $allowedRoutes, true)) {
            return $next($request);
        }

        $hasProfileMediaAndLocation =
            ! blank($user->vendor_profile_image)
            && ! blank($user->vendor_cover_image)
            && ! blank($user->vendor_shop_location);

        $hasPayoutSetup =
            ! blank($user->vendor_payout_method)
            && ! blank($user->vendor_payout_phone);

        $isComplete = $hasProfileMediaAndLocation && $hasPayoutSetup;

        if (! $isComplete) {
            if (! $hasProfileMediaAndLocation) {
                return redirect()->route('vendor.profile')->with('warning', 'Complete your vendor profile (logo, cover image, and shop location) to continue.');
            }

            return redirect()->route('vendor.wallet')->with('warning', 'Complete your payout setup (method and payout phone) in Wallet to continue.');
        }

        return $next($request);
    }
}
