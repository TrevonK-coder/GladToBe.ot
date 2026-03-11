<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\TicketInstance;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VendorEventController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::query()
            ->with('category:id,name')
            ->withCount(['ticketProducts as ticket_types_count'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(20);

        return view('vendor.events', [
            'events' => $events,
        ]);
    }

    public function create()
    {
        return view('vendor.event-form', [
            'event' => null,
            'categories' => EventCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);
        $slug = Str::slug((string) $validated['title']);
        $validated['slug'] = $this->uniqueSlug($slug !== '' ? $slug : 'event');
        $validated['user_id'] = $request->user()->id;
        $validated['status'] = 'pending';

        if ($request->hasFile('banner')) {
            $stored = $request->file('banner')->store('events/banners', 'public');
            $validated['banner_path'] = 'storage/' . $stored;
        }

        if ($request->hasFile('gallery_images')) {
            $gallery = [];
            foreach ((array) $request->file('gallery_images', []) as $image) {
                if (! $image) {
                    continue;
                }
                $stored = $image->store('events/gallery', 'public');
                $gallery[] = 'storage/' . $stored;
            }
            $validated['gallery_images'] = $gallery;
        }

        Event::query()->create($validated);

        return redirect()->route('vendor.events.index')->with('success', 'Event submitted. It will appear publicly after admin approval.');
    }

    public function edit(Request $request, Event $event)
    {
        abort_unless((int) $event->user_id === (int) $request->user()->id, 403);

        return view('vendor.event-form', [
            'event' => $event,
            'categories' => EventCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Event $event)
    {
        abort_unless((int) $event->user_id === (int) $request->user()->id, 403);

        $validated = $this->validatePayload($request);

        if ($request->hasFile('banner')) {
            $stored = $request->file('banner')->store('events/banners', 'public');
            $validated['banner_path'] = 'storage/' . $stored;
        }

        if ($request->hasFile('gallery_images')) {
            $gallery = [];
            foreach ((array) $request->file('gallery_images', []) as $image) {
                if (! $image) {
                    continue;
                }
                $stored = $image->store('events/gallery', 'public');
                $gallery[] = 'storage/' . $stored;
            }
            $validated['gallery_images'] = $gallery;
        }

        if ((string) $event->title !== (string) $validated['title']) {
            $validated['slug'] = $this->uniqueSlug(Str::slug((string) $validated['title']), $event->id);
        }

        if ((string) $event->status === 'cancelled') {
            return back()->withErrors(['title' => 'Cancelled events cannot be edited.']);
        }

        $validated['status'] = in_array((string) $event->status, ['approved'], true) ? 'approved' : 'pending';
        $validated['approved_at'] = $validated['status'] === 'approved' ? $event->approved_at : null;

        $event->update($validated);

        return redirect()->route('vendor.events.index')->with('success', 'Event updated.');
    }

    public function attendees(Request $request, Event $event)
    {
        abort_unless((int) $event->user_id === (int) $request->user()->id, 403);

        $tickets = TicketInstance::query()
            ->with(['holder:id,name,email', 'product:id,name', 'order:id,order_number', 'audits.actor:id,name,role', 'audits.fromUser:id,name,email', 'audits.toUser:id,name,email'])
            ->where('event_id', $event->id)
            ->orderByDesc('id')
            ->paginate(40);

        return view('vendor.event-attendees', [
            'event' => $event,
            'tickets' => $tickets,
        ]);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:event_categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'artist_lineup' => ['nullable', 'string', 'max:3000'],
            'age_restriction' => ['nullable', 'string', 'max:100'],
            'dress_code' => ['nullable', 'string', 'max:255'],
            'banner' => ['nullable', 'image', 'max:6144'],
            'gallery_images' => ['nullable', 'array', 'max:8'],
            'gallery_images.*' => ['image', 'max:6144'],
        ]);
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = $base;
        $i = 2;

        while (Event::query()
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }
}
