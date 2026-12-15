<?php

namespace App\Support;

class GtbCatalog
{
    public static function products(): array
    {
        return [
            [
                'slug' => 'aurora-smart-chrono',
                'name' => 'Aurora Smart Chrono',
                'category' => 'Accessories',
                'price' => 39999,
                'old_price' => 47999,
                'image' => 'img/gtb3.webp',
                'gallery' => ['img/gtb3.webp', 'img/header1.webp', 'img/banner1.webp'],
                'vendor' => 'Nova Time',
                'sold' => 67,
                'rating' => 4.9,
                'description' => 'A clean, artistic timepiece blending modern function with timeless visual form for everyday expression.',
                'highlights' => ['Minimal crafted design', 'Premium strap finish', 'Smart notifications support'],
                'reviews' => [
                    ['name' => 'Akinyi W.', 'rating' => 5, 'comment' => 'Beautifully finished and surprisingly comfortable.', 'date' => '2026-02-12'],
                    ['name' => 'Brian K.', 'rating' => 4.8, 'comment' => 'Exactly what I wanted for a clean daily look.', 'date' => '2026-01-27'],
                ],
            ],
            [
                'slug' => 'velvet-luxe-jacket',
                'name' => 'Velvet Luxe Jacket',
                'category' => 'Fashion',
                'price' => 24500,
                'old_price' => 29999,
                'image' => 'img/gtb4.webp',
                'gallery' => ['img/gtb4.webp', 'img/header2.webp', 'img/banner2.webp'],
                'vendor' => 'Maison Noir',
                'sold' => 104,
                'rating' => 4.8,
                'description' => 'An expressive fashion layer with rich texture, made to elevate personal style with subtle confidence.',
                'highlights' => ['Tailored silhouette', 'Soft premium texture', 'All-season layering'],
                'reviews' => [
                    ['name' => 'Kevin M.', 'rating' => 4.8, 'comment' => 'Great texture and fit. Looks even better in person.', 'date' => '2026-02-15'],
                    ['name' => 'Faith N.', 'rating' => 4.7, 'comment' => 'Elegant and versatile for both casual and events.', 'date' => '2026-01-30'],
                ],
            ],
            [
                'slug' => 'obsidian-wireless-pods',
                'name' => 'Obsidian Wireless Pods',
                'category' => 'Tech',
                'price' => 18900,
                'old_price' => 22900,
                'image' => 'img/gtb5.webp',
                'gallery' => ['img/gtb5.webp', 'img/banner3.png', 'img/header3.webp'],
                'vendor' => 'Echo Prime',
                'sold' => 89,
                'rating' => 4.7,
                'description' => 'Immersive audio pods with refined acoustic tuning and a form designed for modern urban routines.',
                'highlights' => ['Noise reduction', 'Long battery life', 'Fast pairing'],
                'reviews' => [
                    ['name' => 'Linet P.', 'rating' => 4.7, 'comment' => 'Clear sound and stable connection all day.', 'date' => '2026-02-03'],
                    ['name' => 'Sam O.', 'rating' => 4.6, 'comment' => 'Good bass and very comfortable fit.', 'date' => '2026-01-19'],
                ],
            ],
            [
                'slug' => 'titanium-sneaker-x',
                'name' => 'Titanium Sneaker X',
                'category' => 'Sneakers',
                'price' => 31250,
                'old_price' => 35900,
                'image' => 'img/gtb6.webp',
                'gallery' => ['img/gtb6.webp', 'img/header1.webp', 'img/banner1.webp'],
                'vendor' => 'Urban Circuit',
                'sold' => 142,
                'rating' => 4.9,
                'description' => 'A statement sneaker balancing artistic edge and wearable comfort for daily city movement.',
                'highlights' => ['Cushioned sole', 'Breathable upper', 'Distinctive silhouette'],
                'reviews' => [
                    ['name' => 'Dennis T.', 'rating' => 5, 'comment' => 'Instant favorite pair. Great comfort and style.', 'date' => '2026-02-10'],
                    ['name' => 'June R.', 'rating' => 4.8, 'comment' => 'Gets compliments every time I wear them.', 'date' => '2026-01-22'],
                ],
            ],
            [
                'slug' => 'carbon-carry-pack',
                'name' => 'Carbon Carry Pack',
                'category' => 'Accessories',
                'price' => 16750,
                'old_price' => 19950,
                'image' => 'img/banner1.webp',
                'gallery' => ['img/banner1.webp', 'img/gtb3.webp', 'img/header2.webp'],
                'vendor' => 'Aero Utility',
                'sold' => 53,
                'rating' => 4.6,
                'description' => 'Functional carry gear with an artful finish, ideal for creators on the move.',
                'highlights' => ['Multi-compartment design', 'Water-resistant fabric', 'Lightweight build'],
                'reviews' => [
                    ['name' => 'Martha G.', 'rating' => 4.6, 'comment' => 'Very practical and clean design language.', 'date' => '2026-02-08'],
                ],
            ],
            [
                'slug' => 'curated-wall-piece',
                'name' => 'Curated Wall Piece',
                'category' => 'Art Objects',
                'price' => 52000,
                'old_price' => 61000,
                'image' => 'img/banner2.webp',
                'gallery' => ['img/banner2.webp', 'img/header2.webp', 'img/banner3.png'],
                'vendor' => 'Vision Grid',
                'sold' => 38,
                'rating' => 4.9,
                'description' => 'An expressive visual object designed to transform spaces with contemporary artistic presence.',
                'highlights' => ['Gallery-inspired finish', 'Statement scale', 'Premium materials'],
                'reviews' => [
                    ['name' => 'Rose A.', 'rating' => 4.9, 'comment' => 'The centerpiece of my living room now.', 'date' => '2026-02-01'],
                ],
            ],
            [
                'slug' => 'glacier-minimal-lamp',
                'name' => 'Glacier Minimal Lamp',
                'category' => 'Home Decor',
                'price' => 15400,
                'old_price' => 17900,
                'image' => 'img/gtbimg3.webp',
                'gallery' => ['img/gtbimg3.webp', 'img/header3.webp', 'img/WEBSITE-BANNER-2-01.png'],
                'vendor' => 'Lume Atelier',
                'sold' => 73,
                'rating' => 4.7,
                'description' => 'A sculptural light object built to add warmth, rhythm, and calm to curated spaces.',
                'highlights' => ['Warm ambient glow', 'Compact artistic form', 'Energy efficient'],
                'reviews' => [
                    ['name' => 'Ivy C.', 'rating' => 4.7, 'comment' => 'Soft lighting and beautiful profile.', 'date' => '2026-01-29'],
                ],
            ],
            [
                'slug' => 'premium-gold-frame',
                'name' => 'Premium Gold Frame',
                'category' => 'Art Objects',
                'price' => 11800,
                'old_price' => 14500,
                'image' => 'img/banner3.png',
                'gallery' => ['img/banner3.png', 'img/header1.webp', 'img/gtb4.webp'],
                'vendor' => 'Frame House',
                'sold' => 120,
                'rating' => 4.8,
                'description' => 'An elegant frame designed to honor artwork, prints, and meaningful visual moments.',
                'highlights' => ['Refined metallic finish', 'Durable construction', 'Studio-ready display'],
                'reviews' => [
                    ['name' => 'Paul S.', 'rating' => 4.8, 'comment' => 'Perfect build quality and easy to mount.', 'date' => '2026-02-14'],
                ],
            ],
            [
                'slug' => 'gallery-edition-print',
                'name' => 'Gallery Edition Print',
                'category' => 'Art Objects',
                'price' => 22100,
                'old_price' => 27100,
                'image' => 'img/header1.webp',
                'gallery' => ['img/header1.webp', 'img/header2.webp', 'img/header3.webp'],
                'vendor' => 'Studio Nine',
                'sold' => 44,
                'rating' => 4.7,
                'description' => 'Limited-edition visual print for collectors and home curation enthusiasts.',
                'highlights' => ['Limited release', 'High-resolution print', 'Archival quality paper'],
                'reviews' => [
                    ['name' => 'Njeri L.', 'rating' => 4.7, 'comment' => 'Looks premium and the colors are rich.', 'date' => '2026-02-09'],
                ],
            ],
            [
                'slug' => 'contour-home-accent',
                'name' => 'Contour Home Accent',
                'category' => 'Home Decor',
                'price' => 9800,
                'old_price' => 12900,
                'image' => 'img/header2.webp',
                'gallery' => ['img/header2.webp', 'img/banner2.webp', 'img/gtbimg3.webp'],
                'vendor' => 'Atelier House',
                'sold' => 96,
                'rating' => 4.6,
                'description' => 'An architectural accent object crafted to complement modern interior storytelling.',
                'highlights' => ['Hand-finished details', 'Compact footprint', 'Contemporary form'],
                'reviews' => [
                    ['name' => 'Edna M.', 'rating' => 4.6, 'comment' => 'Simple, artistic and fits many spaces.', 'date' => '2026-02-06'],
                ],
            ],
            [
                'slug' => 'heritage-statement-piece',
                'name' => 'Heritage Statement Piece',
                'category' => 'Fashion',
                'price' => 28700,
                'old_price' => 33200,
                'image' => 'img/header3.webp',
                'gallery' => ['img/header3.webp', 'img/gtb6.webp', 'img/banner1.webp'],
                'vendor' => 'Craft District',
                'sold' => 51,
                'rating' => 4.8,
                'description' => 'A fashion-forward piece inspired by heritage textures and contemporary tailoring.',
                'highlights' => ['Limited run', 'Artist-led design', 'Premium finishing'],
                'reviews' => [
                    ['name' => 'Sharon P.', 'rating' => 4.8, 'comment' => 'Distinctive design and very comfortable.', 'date' => '2026-02-11'],
                ],
            ],
            [
                'slug' => 'artisan-daily-tote',
                'name' => 'Artisan Daily Tote',
                'category' => 'Accessories',
                'price' => 7600,
                'old_price' => 9200,
                'image' => 'img/WEBSITE-BANNER-2-01.png',
                'gallery' => ['img/WEBSITE-BANNER-2-01.png', 'img/banner3.png', 'img/gtb5.webp'],
                'vendor' => 'Makers Circle',
                'sold' => 165,
                'rating' => 4.7,
                'description' => 'A practical yet artistic tote bag for daily routines and creative movement.',
                'highlights' => ['Durable stitching', 'Easy carry handles', 'Versatile style'],
                'reviews' => [
                    ['name' => 'Tina J.', 'rating' => 4.7, 'comment' => 'Lightweight and stylish for daily use.', 'date' => '2026-01-25'],
                ],
            ],
        ];
    }

    public static function categories(): array
    {
        return array_values(array_unique(array_map(fn ($product) => $product['category'], self::products())));
    }

    public static function findBySlug(string $slug): ?array
    {
        foreach (self::products() as $product) {
            if ($product['slug'] === $slug) {
                return $product;
            }
        }

        return null;
    }

    public static function similar(string $slug, int $limit = 4): array
    {
        $product = self::findBySlug($slug);
        if (! $product) {
            return [];
        }

        $sameCategory = array_values(array_filter(
            self::products(),
            fn ($item) => $item['slug'] !== $slug && $item['category'] === $product['category']
        ));

        if (count($sameCategory) >= $limit) {
            return array_slice($sameCategory, 0, $limit);
        }

        $fallback = array_values(array_filter(
            self::products(),
            fn ($item) => $item['slug'] !== $slug && $item['category'] !== $product['category']
        ));

        return array_slice(array_merge($sameCategory, $fallback), 0, $limit);
    }
}
