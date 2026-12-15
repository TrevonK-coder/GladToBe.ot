<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use App\Models\User;
use App\Models\VendorProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The official Glad To Be store and its merch, built from the brand photos in public/img.
 *
 * Safe for production: it creates no known passwords. The store owner signs in by using
 * "Forgot password" with GTB_STORE_EMAIL. Prices are starting values for the team to
 * confirm in the vendor dashboard.
 */
class GtbMerchSeeder extends Seeder
{
    public function run(): void
    {
        // The container runs this on every start: only fill an empty shop, so prices,
        // stock and store details edited in the admin are never reset by a deploy.
        if (VendorProduct::query()->exists()) {
            $this->command?->info('Shop already has products; GtbMerchSeeder skipped.');

            return;
        }

        $email = Str::lower(trim((string) env('GTB_STORE_EMAIL', 'store@gladtobe.local')));

        $store = User::query()->firstOrNew(['email' => $email]);
        if (! $store->exists) {
            $store->password = Hash::make(Str::random(48));
        }

        $store->fill([
            'name' => 'Glad To Be',
            'role' => 'vendor',
            'vendor_store_name' => 'Glad To Be',
            'vendor_username' => 'gladtobe',
            'vendor_shop_location' => 'Nairobi',
            'vendor_profile_image' => 'img/logo.png',
            'vendor_cover_image' => 'img/header1.webp',
            'vendor_tagline' => 'Glad To Be Free. Wear your rebellion.',
            'vendor_bio' => 'The official Glad To Be studio store: tees, crews and drops designed and shot in Nairobi.',
            'vendor_payout_method' => 'mpesa',
            'vendor_payout_phone' => (string) env('GTB_PAYOUT_PHONE', '254700000000'),
            'is_active' => true,
        ]);
        $store->vendor_approved_at = $store->vendor_approved_at ?: now();
        $store->email_verified_at = $store->email_verified_at ?: now();
        $store->save();

        $sizes = [['title' => 'Size', 'items' => ['S', 'M', 'L', 'XL', 'XXL']]];

        $products = [
            [
                'name' => 'Glad To Be Free Tee — White / Green',
                'category' => 'T-Shirts',
                'price' => 1800,
                'image' => 'img/gtb6.webp',
                'gallery' => ['img/header1.webp', 'img/banner1.webp'],
                'description' => 'Heavyweight white tee with the stacked "Glad To Be Free" print in green. Boxy fit, made to be lived in.',
            ],
            [
                'name' => 'FREE Tee — Black / Gold',
                'category' => 'T-Shirts',
                'price' => 1800,
                'image' => 'img/gtbimg3.webp',
                'gallery' => [],
                'description' => 'Black tee with the bold FREE print and fist mark in gold on the chest.',
            ],
            [
                'name' => 'Glad To Be Free Tee — Black / Yellow',
                'category' => 'T-Shirts',
                'price' => 1800,
                'image' => 'img/header2.webp',
                'gallery' => ['img/banner2.webp'],
                'description' => 'The "Live Inspired" tee: black cotton with the stacked "Glad To Be Free" print in yellow.',
            ],
            [
                'name' => 'Glad To Be Free Tee — Pink',
                'category' => 'T-Shirts',
                'price' => 1800,
                'image' => 'img/header3.webp',
                'gallery' => [],
                'description' => 'Washed pink tee with a tonal "Glad To Be Free" print. Live free.',
            ],
            [
                'name' => 'GB Monogram Tee — Royal Blue',
                'category' => 'T-Shirts',
                'price' => 1800,
                'image' => 'img/gtb4.webp',
                'gallery' => ['img/gtb3.webp'],
                'description' => 'Royal blue tee with the big GB monogram across the back.',
            ],
            [
                'name' => 'Glad To Be Script Crew — Red',
                'category' => 'Hoodies & Crews',
                'price' => 3200,
                'image' => 'img/gtb5.webp',
                'gallery' => [],
                'description' => 'Red crewneck with "Glad To Be" in white blackletter across the back.',
            ],
        ];

        foreach (['T-Shirts', 'Hoodies & Crews'] as $categoryName) {
            ProductCategory::query()->firstOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName]
            );
        }

        foreach ($products as $item) {
            VendorProduct::query()->updateOrCreate(
                ['user_id' => $store->id, 'name' => $item['name']],
                [
                    'category' => $item['category'],
                    'product_type' => 'physical',
                    'price' => $item['price'],
                    'stock' => 25,
                    'image_path' => $item['image'],
                    'other_images' => $item['gallery'],
                    'variation_options' => $sizes,
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
