<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $city = trim((string) $request->query('city', ''));
        $category = trim((string) $request->query('category', ''));

        $categories = EventCategory::query()
            ->orderBy('name')
            ->get();

        $events = Event::query()
            ->with(['vendor:id,name,vendor_store_name', 'category:id,name,slug', 'ticketProducts' => fn ($q) => $q->where('is_active', true)->orderBy('price')])
            ->where('status', 'approved')
            ->where('start_at', '>=', now()->subDay())
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('title', 'like', '%' . $query . '%')
                        ->orWhere('description', 'like', '%' . $query . '%')
                        ->orWhere('artist_lineup', 'like', '%' . $query . '%');
                });
            })
            ->when($city !== '', fn ($builder) => $builder->where('address', 'like', '%' . $city . '%'))
            ->when($category !== '', fn ($builder) => $builder->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $category)))
            ->orderBy('start_at')
            ->paginate(12)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'categories' => $categories,
            'filters' => [
                'q' => $query,
                'city' => $city,
                'category' => $category,
            ],
        ]);
    }

    public function show(string $slug)
    {
        $event = Event::query()
            ->with([
                'vendor:id,name,vendor_store_name,vendor_username,vendor_profile_image',
                'category:id,name,slug',
                'ticketProducts' => fn ($q) => $q->where('is_active', true)->orderBy('price'),
            ])
            ->where('slug', $slug)
            ->where('status', 'approved')
            ->firstOrFail();

        return view('events.show', [
            'event' => $event,
        ]);
    }
}
