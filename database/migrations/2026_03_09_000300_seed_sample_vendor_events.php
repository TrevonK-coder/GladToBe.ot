<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('events')->exists();
        if ($exists) {
            return;
        }

        DB::table('product_categories')->updateOrInsert(
            ['slug' => 'event-tickets'],
            [
                'name' => 'Event Tickets',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $vendors = DB::table('users')
            ->where('role', 'vendor')
            ->whereNotNull('vendor_approved_at')
            ->orderBy('id')
            ->limit(3)
            ->get(['id', 'name', 'vendor_store_name']);

        if ($vendors->isEmpty()) {
            return;
        }

        foreach ($vendors as $index => $vendor) {
            $vendorLabel = trim((string) ($vendor->vendor_store_name ?: $vendor->name ?: ('Vendor ' . $vendor->id)));
            $start = Carbon::now()->addDays(5 + ($index * 3))->setTime(18, 0, 0);
            $end = (clone $start)->addHours(6);

            $eventTitle = $vendorLabel . ' Live Sessions ' . ($index + 1);
            $eventSlug = Str::slug($eventTitle) . '-' . $vendor->id;

            $eventId = DB::table('events')->insertGetId([
                'user_id' => $vendor->id,
                'title' => $eventTitle,
                'slug' => $eventSlug,
                'description' => 'A premium underground music event hosted by ' . $vendorLabel . '. Featuring live acts, creator pop-ups, and community networking.',
                'banner_path' => 'img/header' . (($index % 3) + 1) . '.png',
                'location_name' => 'GTB Dome Stage',
                'address' => 'Nairobi, Kenya',
                'latitude' => -1.286389,
                'longitude' => 36.817223,
                'start_at' => $start,
                'end_at' => $end,
                'capacity' => 900,
                'artist_lineup' => 'Headliner Set\nRising Artist Showcase\nDJ Closing Set',
                'age_restriction' => '18+',
                'dress_code' => 'Street luxe / creative black',
                'gallery_images' => json_encode(['img/header1.png', 'img/header2.png', 'img/header3.png'], JSON_UNESCAPED_UNICODE),
                'status' => 'approved',
                'approved_by' => null,
                'approved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $ticketRows = [
                ['name' => 'Early Bird', 'price' => 1500, 'stock' => 200, 'group' => null],
                ['name' => 'VIP Pass', 'price' => 4500, 'stock' => 120, 'group' => null],
                ['name' => 'Group Ticket (5 Pax)', 'price' => 6000, 'stock' => 80, 'group' => 5],
            ];

            foreach ($ticketRows as $ticket) {
                DB::table('vendor_products')->insert([
                    'user_id' => $vendor->id,
                    'name' => $eventTitle . ' - ' . $ticket['name'],
                    'category' => 'Event Tickets',
                    'event_id' => $eventId,
                    'product_type' => 'event_ticket',
                    'price' => $ticket['price'],
                    'stock' => $ticket['stock'],
                    'ticket_group_size' => $ticket['group'],
                    'ticket_max_per_order' => 10,
                    'ticket_code_prefix' => 'GTB' . ($index + 1),
                    'image_path' => 'img/header' . (($index % 3) + 1) . '.png',
                    'description' => 'Admission ticket for ' . $eventTitle . ' (' . $ticket['name'] . ').',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep seeded sample data intact on rollback.
    }
};
