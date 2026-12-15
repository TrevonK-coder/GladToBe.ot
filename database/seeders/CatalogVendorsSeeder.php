<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\GtbCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CatalogVendorsSeeder extends Seeder
{
    public function run(): void
    {
        $vendors = collect(GtbCatalog::products())
            ->pluck('vendor')
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values();

        foreach ($vendors as $storeName) {
            $base = Str::slug($storeName, '.');
            $email = $base . '@gtb.local';
            $suffix = 1;

            while (
                User::query()->where('email', $email)->exists()
                && ! User::query()->where('vendor_store_name', $storeName)->exists()
            ) {
                $suffix++;
                $email = $base . $suffix . '@gtb.local';
            }

            $record = User::query()
                ->where('vendor_store_name', $storeName)
                ->orWhere('email', $email)
                ->first();

            $payload = [
                'name' => $storeName . ' Manager',
                'email' => $record?->email ?: $email,
                'role' => 'vendor',
                'vendor_store_name' => $storeName,
                'vendor_username' => Str::slug($storeName, '_'),
                'vendor_shop_location' => 'Nairobi CBD',
                'vendor_profile_image' => 'img/header1.webp',
                'vendor_cover_image' => 'img/header2.webp',
                'vendor_tagline' => 'Curated products by ' . $storeName . '.',
                'vendor_bio' => $storeName . ' is a test vendor profile seeded for marketplace completeness and discovery flows.',
                'vendor_instagram' => '@' . Str::slug($storeName, ''),
                'vendor_whatsapp' => '254700000000',
                'vendor_website' => 'https://' . Str::slug($storeName) . '.example.com',
                'vendor_payout_method' => 'mpesa',
                'vendor_payout_phone' => '254700000000',
                'vendor_approved_at' => now(),
                'email_verified_at' => now(),
                'is_active' => true,
                'can_manage_commission' => false,
                'can_approve_vendors' => false,
            ];

            if (! $record) {
                $payload['password'] = Hash::make('123456');
                User::query()->create($payload);
                continue;
            }

            $record->update($payload);
        }
    }
}
