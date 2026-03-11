<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VendorProduct;
use App\Support\GtbCatalog;
use Illuminate\Database\Seeder;

class CatalogProductsSeeder extends Seeder
{
    public function run(): void
    {
        $vendors = User::query()
            ->where('role', 'vendor')
            ->whereNotNull('vendor_approved_at')
            ->get()
            ->reduce(function (array $carry, User $vendor) {
                $storeKey = strtolower(trim((string) $vendor->vendor_store_name));
                $nameKey = strtolower(trim((string) $vendor->name));

                if ($storeKey !== '' && !isset($carry[$storeKey])) {
                    $carry[$storeKey] = $vendor;
                }

                if ($nameKey !== '' && !isset($carry[$nameKey])) {
                    $carry[$nameKey] = $vendor;
                }

                return $carry;
            }, []);

        foreach (GtbCatalog::products() as $item) {
            $vendorName = trim((string) ($item['vendor'] ?? ''));
            $vendorKey = strtolower($vendorName);
            $vendor = $vendors[$vendorKey] ?? null;

            if (! $vendor) {
                continue;
            }

            $imagePath = trim((string) ($item['image'] ?? ''));
            $otherImages = collect((array) ($item['gallery'] ?? []))
                ->map(fn ($path) => trim((string) $path))
                ->filter(fn (string $path) => $path !== '' && $path !== $imagePath)
                ->values()
                ->all();

            VendorProduct::query()->updateOrCreate(
                [
                    'user_id' => $vendor->id,
                    'name' => (string) ($item['name'] ?? 'Catalog Product'),
                ],
                [
                    'category' => (string) ($item['category'] ?? 'General'),
                    'product_type' => 'physical',
                    'price' => (int) ($item['price'] ?? 0),
                    'stock' => max(5, (int) ($item['sold'] ?? 10)),
                    'image_path' => $imagePath !== '' ? $imagePath : null,
                    'other_images' => $otherImages,
                    'variation_options' => null,
                    'description' => (string) ($item['description'] ?? null),
                    'is_active' => true,
                ]
            );
        }
    }
}
