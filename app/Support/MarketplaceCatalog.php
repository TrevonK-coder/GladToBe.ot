<?php

namespace App\Support;

use App\Models\VendorProduct;

class MarketplaceCatalog
{
    /**
     * @var array<string, string>|null
     */
    private static ?array $legacySlugMap = null;

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allProducts(): array
    {
        return self::vendorProducts();
    }

    /**
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return array_values(array_unique(array_map(
            fn (array $product) => $product['category'],
            self::allProducts()
        )));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        $slug = trim($slug);

        if ($slug === '') {
            return null;
        }

        if (! str_starts_with($slug, 'vp-')) {
            $slug = self::legacySlugMap()[strtolower($slug)] ?? '';
        }

        if (! str_starts_with($slug, 'vp-')) {
            return null;
        }

        $id = (int) str_replace('vp-', '', $slug);

        if ($id < 1) {
            return null;
        }

        $product = VendorProduct::query()
            ->with(['user.shippingProfile.selectedPickupLocations', 'orders', 'event'])
            ->where('id', $id)
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query
                ->where('role', 'vendor')
                ->whereNotNull('vendor_approved_at')
                ->whereNotNull('vendor_profile_image')
                ->whereNotNull('vendor_cover_image')
                ->whereNotNull('vendor_shop_location')
                ->whereNotNull('vendor_payout_method')
                ->whereNotNull('vendor_payout_phone'))
            ->first();

        return $product ? self::mapVendorProduct($product) : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function similar(string $slug, int $limit = 4): array
    {
        $current = self::findBySlug($slug);

        if (! $current) {
            return [];
        }

        $currentSlug = (string) ($current['slug'] ?? $slug);

        $items = array_filter(self::allProducts(), function (array $item) use ($currentSlug, $current) {
            return $item['slug'] !== $currentSlug && $item['category'] === $current['category'];
        });

        if (count($items) < $limit) {
            $fallback = array_filter(self::allProducts(), fn (array $item) => $item['slug'] !== $currentSlug);
            $items = [...$items, ...$fallback];
        }

        $unique = [];
        $seen = [];

        foreach ($items as $item) {
            if (isset($seen[$item['slug']])) {
                continue;
            }

            $seen[$item['slug']] = true;
            $unique[] = $item;

            if (count($unique) >= $limit) {
                break;
            }
        }

        return $unique;
    }

    /**
     * @return array<string, string>
     */
    private static function legacySlugMap(): array
    {
        if (self::$legacySlugMap !== null) {
            return self::$legacySlugMap;
        }

        $products = VendorProduct::query()
            ->with('user:id,name,vendor_store_name,role,vendor_approved_at')
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query
                ->where('role', 'vendor')
                ->whereNotNull('vendor_approved_at'))
            ->get();

        $compositeLookup = [];
        $nameLookup = [];

        foreach ($products as $product) {
            $canonicalSlug = 'vp-' . $product->id;
            $nameKey = strtolower(trim((string) $product->name));

            if ($nameKey !== '') {
                $nameLookup[$nameKey] = $nameLookup[$nameKey] ?? [];
                if (! in_array($canonicalSlug, $nameLookup[$nameKey], true)) {
                    $nameLookup[$nameKey][] = $canonicalSlug;
                }
            }

            $vendorKeys = array_filter([
                strtolower(trim((string) ($product->user?->vendor_store_name ?? ''))),
                strtolower(trim((string) ($product->user?->name ?? ''))),
            ]);

            foreach ($vendorKeys as $vendorKey) {
                if ($nameKey === '') {
                    continue;
                }

                $compositeKey = $nameKey . '|' . $vendorKey;
                if (! isset($compositeLookup[$compositeKey])) {
                    $compositeLookup[$compositeKey] = $canonicalSlug;
                }
            }
        }

        $map = [];

        foreach (GtbCatalog::products() as $catalogItem) {
            $legacySlug = strtolower(trim((string) ($catalogItem['slug'] ?? '')));

            if ($legacySlug === '' || str_starts_with($legacySlug, 'vp-')) {
                continue;
            }

            $nameKey = strtolower(trim((string) ($catalogItem['name'] ?? '')));
            $vendorKey = strtolower(trim((string) ($catalogItem['vendor'] ?? '')));

            if ($nameKey === '') {
                continue;
            }

            $compositeKey = $nameKey . '|' . $vendorKey;

            if (isset($compositeLookup[$compositeKey])) {
                $map[$legacySlug] = $compositeLookup[$compositeKey];
                continue;
            }

            $nameMatches = $nameLookup[$nameKey] ?? [];
            if (count($nameMatches) === 1) {
                $map[$legacySlug] = $nameMatches[0];
            }
        }

        self::$legacySlugMap = $map;

        return self::$legacySlugMap;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function vendorProducts(): array
    {
        return VendorProduct::query()
            ->with(['user.shippingProfile.selectedPickupLocations', 'orders', 'event'])
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query
                ->where('role', 'vendor')
                ->whereNotNull('vendor_approved_at')
                ->whereNotNull('vendor_profile_image')
                ->whereNotNull('vendor_cover_image')
                ->whereNotNull('vendor_shop_location')
                ->whereNotNull('vendor_payout_method')
                ->whereNotNull('vendor_payout_phone'))
            ->latest('id')
            ->get()
            ->map(fn (VendorProduct $product) => self::mapVendorProduct($product))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapVendorProduct(VendorProduct $product): array
    {
        $unitsSold = (int) $product->orders->sum('quantity');
        $rating = $unitsSold > 0 ? min(5, 4.2 + ($unitsSold / 240)) : 4.2;
        $vendorName = $product->user?->vendor_store_name ?: ($product->user?->name ?: 'Vendor');

        $imagePath = $product->image_path ?: 'img/header1.webp';
        $gallery = collect([$imagePath, ...((array) ($product->other_images ?? []))])
            ->filter()
            ->map(fn ($path) => asset($path))
            ->unique()
            ->values()
            ->all();

        if (empty($gallery)) {
            $gallery = [asset('img/header1.webp')];
        }

        $variationOptions = is_array($product->variation_options) ? $product->variation_options : [];
        $shippingProfile = $product->user?->shippingProfile;
        $pickupItems = [];

        if ($shippingProfile) {
            $pickupItems = collect($shippingProfile->selectedPickupLocations)
                ->where('is_active', true)
                ->pluck('name')
                ->map(fn ($name) => trim((string) $name))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ((bool) $shippingProfile->use_custom_pickup) {
                $customPickupLabel = trim((string) ($shippingProfile->custom_pickup_name ?: ($vendorName . ' Pickup')));
                if ($customPickupLabel !== '') {
                    $pickupItems[] = $customPickupLabel;
                }
            }

            $pickupItems = array_values(array_unique(array_filter($pickupItems)));
        }

        if (count($pickupItems) > 1) {
            $variationOptions[] = [
                'title' => 'Pickup Location',
                'items' => $pickupItems,
            ];
        }

        return [
            'source' => 'vendor',
            'vendor_product_id' => $product->id,
            'vendor_user_id' => $product->user_id,
            'vendor_slug' => $product->user?->vendorProfileSlug(),
            'slug' => 'vp-' . $product->id,
            'name' => $product->name,
            'vendor' => $vendorName,
            'vendor_profile_url' => route('vendors.show', ['slug' => $product->user?->vendorProfileSlug() ?? $product->user_id]),
            'price' => (int) $product->price,
            // No invented "was" prices: only show a discount once a real compare-at price exists.
            'old_price' => null,
            'category' => $product->category,
            'product_type' => $product->product_type ?: 'physical',
            'event_id' => $product->event_id,
            'event' => $product->event ? [
                'id' => $product->event->id,
                'title' => $product->event->title,
                'slug' => $product->event->slug,
                'location_name' => $product->event->location_name,
                'address' => $product->event->address,
                'start_at' => optional($product->event->start_at)->toISOString(),
                'end_at' => optional($product->event->end_at)->toISOString(),
            ] : null,
            'ticket_group_size' => $product->ticket_group_size,
            'ticket_max_per_order' => $product->ticket_max_per_order,
            'image' => asset($imagePath),
            'gallery' => $gallery,
            'mockup_3d' => self::mockup3d((string) $product->name),
            'variation_options' => $variationOptions,
            'rating' => round($rating, 1),
            'sold' => $unitsSold,
            'description' => $product->description ?: 'Vendor listed product available in the GTB marketplace.',
            'highlights' => array_values(array_filter([
                (int) $product->stock > 0 ? ((int) $product->stock <= 10 ? 'Only ' . (int) $product->stock . ' left' : 'In stock') : 'Sold out',
                'Sold by ' . $vendorName,
            ])),
            // Reviews stay empty until buyers can leave real ones.
            'reviews' => [],
        ];
    }

    /**
     * The interactive 3D mockup for a product (config/mockups.php), with asset URLs resolved,
     * or null when the product only has photos.
     */
    /**
     * Products that have a turning video, shaped for the reels feed and the shop's reel strip.
     */
    public static function reels(?array $products = null): array
    {
        $reels = [];
        foreach ($products ?? self::allProducts() as $product) {
            $video = $product['mockup_3d']['video'] ?? null;
            if (! $video) {
                continue;
            }
            $options = array_values(array_filter((array) ($product['variation_options'] ?? []), fn ($option) => ! empty($option['items'])));
            $reels[] = [
                'slug' => $product['slug'],
                'name' => $product['name'],
                'price' => (int) $product['price'],
                'category' => $product['category'] ?? null,
                'vendor' => $product['vendor'] ?? null,
                'url' => route('product.show', ['slug' => $product['slug']]),
                'video' => $video,
                'poster' => $product['mockup_3d']['poster'] ?? null,
                // One choice (size) can be picked right in the feed; more go to the product page.
                'option' => count($options) === 1 ? [
                    'title' => (string) $options[0]['title'],
                    'items' => array_values(array_map('strval', (array) $options[0]['items'])),
                ] : null,
                'needs_page' => count($options) > 1,
            ];
        }

        return $reels;
    }

    public static function mockup3d(string $name): ?array
    {
        $mockup = (config('mockups.products') ?? [])[$name] ?? null;
        if (! is_array($mockup)) {
            return null;
        }

        foreach (['front', 'back'] as $side) {
            $print = $mockup[$side] ?? null;
            if (! is_array($print)) {
                $mockup[$side] = null;
                continue;
            }
            if (($print['design'] ?? null) === 'monogram') {
                $print['src'] = asset('img/logo.png');
            }
            if (! empty($print['image'])) {
                $print['image'] = asset($print['image']);
            }
            $mockup[$side] = $print;
        }

        return [
            // A turning video (full 360°, front first) makes the viewer photo-real.
            'video' => ! empty($mockup['video']) ? asset($mockup['video']) : null,
            'poster' => ! empty($mockup['poster']) ? asset($mockup['poster']) : null,
            // 'back' when the turning video opens on the printed back.
            'start' => $mockup['start'] ?? 'front',
            'garment' => in_array($mockup['garment'] ?? 'tee', ['tee', 'crew'], true) ? $mockup['garment'] : 'tee',
            'color' => (string) ($mockup['color'] ?? '#EDEBE6'),
            'front' => $mockup['front'],
            'back' => $mockup['back'],
        ];
    }
}
