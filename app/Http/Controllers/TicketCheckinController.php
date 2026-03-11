<?php

namespace App\Http\Controllers;

use App\Services\EventTicketService;
use Illuminate\Http\Request;

class TicketCheckinController extends Controller
{
    public function checkin(Request $request, EventTicketService $service)
    {
        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:64'],
            'event_id' => ['nullable', 'integer'],
        ]);

        $result = $service->checkInByCode(
            (string) $validated['ticket_code'],
            $request->user(),
            isset($validated['event_id']) ? (int) $validated['event_id'] : null
        );

        if (! ($result['success'] ?? false)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => (string) ($result['message'] ?? 'Check-in failed.'),
                ], 422);
            }

            return back()->withErrors([
                'ticket_code' => (string) ($result['message'] ?? 'Check-in failed.'),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => (string) ($result['message'] ?? 'Ticket checked in.'),
            ]);
        }

        return back()->with('success', (string) ($result['message'] ?? 'Ticket checked in.'));
    }
}
