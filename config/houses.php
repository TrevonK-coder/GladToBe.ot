<?php

// The Glad To Be family: each member gets a "house" (their own store) on the shop.
// A card shows "Coming soon" until a vendor store with this exact store name is
// approved, active and has at least one live product; then it links to the store.
// Store names match public.gtb_shop_members in the shared Supabase project, which
// is what "Sign in with Glad To Build" uses to open the member's store.
// No photos, bios or products here until each member sends their own.
return [
    'family' => [
        ['store_name' => 'GTB Emzee', 'title' => 'Founding member'],
        ['store_name' => 'Lecco', 'title' => null],
        ['store_name' => 'Chef Kenar', 'title' => null],
        ['store_name' => 'GTB Nivral', 'title' => null],
        ['store_name' => 'GTB Zion', 'title' => null],
        ['store_name' => 'GTB Lofe', 'title' => null],
    ],
];
