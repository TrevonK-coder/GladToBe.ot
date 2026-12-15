<?php

namespace Database\Seeders;

use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo accounts below all share one known password. Never seed them into production:
        // run `php artisan db:seed --class=GtbMerchSeeder --force` there instead.
        if (app()->environment('production')) {
            $this->call(GtbMerchSeeder::class);

            return;
        }

        $password = Hash::make('123456');

        User::query()->updateOrCreate(
            ['email' => 'superadmin@gtb.local'],
            [
                'name' => 'GTB Super Admin',
                'role' => 'superadmin',
                'vendor_store_name' => null,
                'can_manage_commission' => true,
                'can_approve_vendors' => true,
                'vendor_approved_at' => null,
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@gtb.local'],
            [
                'name' => 'GTB Admin',
                'role' => 'admin',
                'vendor_store_name' => null,
                'can_manage_commission' => true,
                'can_approve_vendors' => true,
                'vendor_approved_at' => null,
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'vendor1@gtb.local'],
            [
                'name' => 'Nova Time Manager',
                'role' => 'vendor',
                'vendor_store_name' => 'Nova Time',
                'vendor_profile_image' => 'img/header1.webp',
                'vendor_tagline' => 'Precision accessories for modern routines.',
                'vendor_bio' => 'Nova Time crafts modern wearables and accessories blending precision, comfort, and minimal style for everyday use.',
                'vendor_instagram' => '@novatime.ke',
                'vendor_whatsapp' => '254712345678',
                'vendor_website' => 'https://novatime.example.com',
                'can_manage_commission' => false,
                'can_approve_vendors' => false,
                'vendor_approved_at' => now(),
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'vendor2@gtb.local'],
            [
                'name' => 'Maison Noir Manager',
                'role' => 'vendor',
                'vendor_store_name' => 'Maison Noir',
                'vendor_profile_image' => 'img/header2.webp',
                'vendor_tagline' => 'Expressive fashion with timeless edge.',
                'vendor_bio' => 'Maison Noir curates premium fashion pieces inspired by gallery culture, sharp tailoring, and city movement.',
                'vendor_instagram' => '@maisonnoir.ke',
                'vendor_whatsapp' => '254723456789',
                'vendor_website' => 'https://maisonnoir.example.com',
                'can_manage_commission' => false,
                'can_approve_vendors' => false,
                'vendor_approved_at' => now(),
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'customer@gtb.local'],
            [
                'name' => 'GTB Customer',
                'role' => 'customer',
                'vendor_store_name' => null,
                'can_manage_commission' => false,
                'can_approve_vendors' => false,
                'vendor_approved_at' => null,
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );

        \App\Support\PlatformSettings::set('commission_mode', 'per_sale');
        \App\Support\PlatformSettings::set('commission_value', '10');

        $vendorOne = User::query()->where('email', 'vendor1@gtb.local')->first();

        $vendorTwo = User::query()->where('email', 'vendor2@gtb.local')->first();

        VendorOrder::query()->delete();
        VendorProduct::query()->delete();

        $seedProducts = [
            $vendorOne->id => [
                ['name' => 'Nova Apex Watch', 'category' => 'Watches', 'price' => 12500, 'stock' => 36, 'image_path' => 'img/gtb4.webp', 'description' => 'Minimal steel watch with luminous index.', 'is_active' => true],
                ['name' => 'Nova Carbon Chrono', 'category' => 'Watches', 'price' => 16800, 'stock' => 21, 'image_path' => 'img/gtb5.webp', 'description' => 'Performance chronograph with carbon tone body.', 'is_active' => true],
                ['name' => 'Nova Leather Strap', 'category' => 'Accessories', 'price' => 2800, 'stock' => 64, 'image_path' => 'img/gtb6.webp', 'description' => 'Premium replacement strap for daily style.', 'is_active' => true],
                ['name' => 'Nova Gift Set', 'category' => 'Accessories', 'price' => 5200, 'stock' => 15, 'image_path' => 'img/gtb3.webp', 'description' => 'Curated watch care and strap gift pack.', 'is_active' => true],
            ],
            $vendorTwo->id => [
                ['name' => 'Maison Noir Blazer', 'category' => 'Fashion', 'price' => 9800, 'stock' => 28, 'image_path' => 'img/header1.webp', 'description' => 'Tailored blazer with soft matte finish.', 'is_active' => true],
                ['name' => 'Maison Pleated Dress', 'category' => 'Fashion', 'price' => 11200, 'stock' => 19, 'image_path' => 'img/header2.webp', 'description' => 'Flow dress with elevated evening silhouette.', 'is_active' => true],
                ['name' => 'Maison Statement Tote', 'category' => 'Bags', 'price' => 7600, 'stock' => 33, 'image_path' => 'img/header3.webp', 'description' => 'Structured carry bag for work and travel.', 'is_active' => true],
                ['name' => 'Maison Silk Scarf', 'category' => 'Accessories', 'price' => 3200, 'stock' => 50, 'image_path' => 'img/WEBSITE-BANNER-2-01.png', 'description' => 'Printed silk scarf with subtle contrast edge.', 'is_active' => true],
            ],
        ];

        foreach ($seedProducts as $vendorId => $products) {
            $createdProducts = collect($products)
                ->map(fn (array $product) => VendorProduct::query()->create([
                    ...$product,
                    'user_id' => $vendorId,
                ]));

            $orderCounter = 1;

            foreach ($createdProducts as $index => $product) {
                $ordersToCreate = 8 + ($index * 2);

                for ($i = 0; $i < $ordersToCreate; $i++) {
                    $quantity = random_int(1, 4);
                    $placedAt = Carbon::now()->subDays(random_int(0, 24))->subHours(random_int(0, 20));
                    $statuses = ['pending', 'paid', 'processing', 'shipped', 'completed'];
                    $status = $statuses[array_rand($statuses)];

                    VendorOrder::query()->create([
                        'user_id' => $vendorId,
                        'vendor_product_id' => $product->id,
                        'order_number' => 'ORD-' . strtoupper(Str::random(4)) . str_pad((string) $orderCounter, 4, '0', STR_PAD_LEFT),
                        'customer_name' => 'Customer ' . $orderCounter,
                        'customer_email' => 'customer' . $orderCounter . '@mail.local',
                        'quantity' => $quantity,
                        'unit_price' => (int) $product->price,
                        'total_amount' => (int) $product->price * $quantity,
                        'status' => $status,
                        'placed_at' => $placedAt,
                        'notes' => null,
                    ]);

                    $orderCounter++;
                }
            }
        }

        $this->call(GtbMerchSeeder::class);
    }
}
