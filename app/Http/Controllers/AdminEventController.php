<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\TicketInstance;
use Illuminate\Http\Request;

class AdminEventController extends Controller
{
    public function index(Request $request)
    {
        $status = trim((string) $request->query('status', 'all'));

        $events = Event::query()
            ->with(['vendor:id,name,vendor_store_name', 'approver:id,name', 'category:id,name,slug'])
            ->withCount(['ticketProducts as ticket_types_count', 'tickets as tickets_sold_count'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.events', [
            'events' => $events,
            'categories' => EventCategory::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'status' => $status,
        ]);
    }

    public function approve(Request $request, Event $event)
    {
        $event->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'cancelled_at' => null,
            'cancel_reason' => null,
        ]);

        return back()->with('success', 'Event approved.');
    }

    public function cancel(Request $request, Event $event)
    {
        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $event->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => trim((string) ($validated['cancel_reason'] ?? 'Cancelled by platform admin.')),
        ]);

        TicketInstance::query()
            ->where('event_id', $event->id)
            ->whereIn('status', ['reserved', 'valid'])
            ->update(['status' => 'cancelled']);

        return back()->with('success', 'Event cancelled and active tickets marked cancelled.');
    }

    public function attendees(Event $event)
    {
        $tickets = TicketInstance::query()
            ->with(['holder:id,name,email', 'product:id,name', 'order:id,order_number', 'audits.actor:id,name,role', 'audits.fromUser:id,name,email', 'audits.toUser:id,name,email'])
            ->where('event_id', $event->id)
            ->latest('id')
            ->paginate(50);

        return view('admin.event-attendees', [
            'event' => $event,
            'tickets' => $tickets,
        ]);
    }
}
