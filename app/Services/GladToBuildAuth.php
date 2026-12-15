<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Sign in with Glad To Build": the shop trusts the shared Supabase account
 * (the same one used by TrendSync, the hub and GTB).
 *
 * The browser signs in with Supabase and hands the shop its access token. The
 * shop checks that token with Supabase Auth itself (never trusting the browser)
 * and asks public.gtb_shop_access() who the account is:
 *   - platform_admins super_admin  -> shop superadmin
 *   - one of the GTB group members in public.gtb_shop_members (matched by
 *     email, or by TrendSync team name until the email is known)
 *                                  -> shop vendor with an approved store
 *   - anyone else                  -> customer
 * Roles are re-read on every sign-in, so adding a member's email (or adding
 * them to TrendSync under their listed name) is enough to open their store.
 */
class GladToBuildAuth
{
    public function enabled(): bool
    {
        return (string) config('services.gladtobuild.url') !== '' && (string) config('services.gladtobuild.key') !== '';
    }

    /**
     * Verify the access token with Supabase and return the account's shop access, or null.
     *
     * @return array{user_id:string,email:string,platform_level:?string,store_name:?string,store_title:?string}|null
     */
    public function lookup(string $accessToken): ?array
    {
        if (! $this->enabled() || $accessToken === '' || strlen($accessToken) > 4096) {
            return null;
        }

        $base = rtrim((string) config('services.gladtobuild.url'), '/');
        $key = (string) config('services.gladtobuild.key');

        $userResponse = Http::timeout(8)
            ->withHeaders(['apikey' => $key])
            ->withToken($accessToken)
            ->get($base . '/auth/v1/user');

        if (! $userResponse->ok()) {
            return null;
        }

        $authUser = $userResponse->json();
        $email = Str::lower(trim((string) ($authUser['email'] ?? '')));
        $confirmed = ! empty($authUser['email_confirmed_at']) || ! empty($authUser['confirmed_at']);

        if ($email === '' || ! $confirmed) {
            return null;
        }

        $accessResponse = Http::timeout(8)
            ->withHeaders(['apikey' => $key])
            ->withToken($accessToken)
            ->post($base . '/rest/v1/rpc/gtb_shop_access', (object) []);

        $access = $accessResponse->ok() ? (array) $accessResponse->json() : [];

        return [
            'user_id' => (string) ($authUser['id'] ?? ''),
            'email' => $email,
            'platform_level' => $access['platform_level'] ?? null,
            'store_name' => $access['store_name'] ?? null,
            'store_title' => $access['store_title'] ?? null,
        ];
    }

    /** The shop role an account should have. */
    public static function roleFor(array $account): string
    {
        if (($account['platform_level'] ?? null) === 'super_admin') {
            return 'superadmin';
        }

        if (! empty($account['store_name'])) {
            return 'vendor';
        }

        return 'customer';
    }

    /** Find or create the shop user for this account and bring its role in line with TrendSync. */
    public function syncUser(array $account): User
    {
        $user = User::query()->where('gtb_auth_id', $account['user_id'])->first()
            ?? User::query()->where('email', $account['email'])->first()
            ?? new User();

        $role = self::roleFor($account);
        $storeName = trim((string) ($account['store_name'] ?? ''));

        if (! $user->exists) {
            $user->forceFill([
                'name' => $storeName !== '' ? $storeName : Str::before($account['email'], '@'),
                'email' => $account['email'],
                'password' => Hash::make(Str::random(48)),
                'terms_accepted_at' => now(),
                'terms_version' => '2026-03-08',
                'is_active' => true,
            ]);
        }

        // A shop-made admin keeps that role; every other role follows the Glad To Build account.
        if ($user->role !== 'admin' || $role === 'superadmin') {
            $user->role = $role;
        }

        $user->gtb_auth_id = $account['user_id'];
        $user->email_verified_at = $user->email_verified_at ?: now();

        if ($user->role === 'vendor') {
            $user->vendor_approved_at = $user->vendor_approved_at ?: now();
            $user->vendor_store_name = $user->vendor_store_name ?: ($storeName !== '' ? $storeName : $user->name);
            // The member's title (e.g. "Founding member", "Chef") is the store's tagline until they write their own.
            $user->vendor_tagline = $user->vendor_tagline ?: ($account['store_title'] ?? null);

            if (! $user->vendor_username) {
                $user->vendor_username = $this->freeUsername($user->vendor_store_name, $user->id);
            }
        }

        $user->save();

        return $user;
    }

    /** Lowercase letters and digits only, so it can later be a subdomain (chefkenar.gladtobe.shop). */
    private function freeUsername(string $name, ?int $ignoreId): string
    {
        $base = Str::limit(preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($name))) ?: 'store', 30, '');
        $candidate = $base;
        $n = 2;

        while (User::query()->where('vendor_username', $candidate)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $candidate = $base . $n++;
        }

        return $candidate;
    }
}
