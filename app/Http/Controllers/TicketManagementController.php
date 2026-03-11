<?php

namespace App\Http\Controllers;

use App\Models\TicketInstance;
use App\Services\EventTicketService;
use Illuminate\Http\Request;

class TicketManagementController extends Controller
{
    public function transfer(Request $request, TicketInstance $ticket, EventTicketService $service)
    {
        $validated = $request->validate([
            'target_email' => ['required', 'email', 'max:255'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $service->transferTicket(
            $ticket,
            $request->user(),
            (string) $validated['target_email'],
            isset($validated['reason']) ? trim((string) $validated['reason']) : null
        );

        if (! ($result['success'] ?? false)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => (string) ($result['message'] ?? 'Ticket transfer failed.'),
                ], 422);
            }

            return back()->withErrors([
                'ticket_ops' => (string) ($result['message'] ?? 'Ticket transfer failed.'),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => (string) ($result['message'] ?? 'Ticket transferred.'),
            ]);
        }

        return back()->with('success', (string) ($result['message'] ?? 'Ticket transferred.'));
    }

    public function revoke(Request $request, TicketInstance $ticket, EventTicketService $service)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $service->revokeTicket(
            $ticket,
            $request->user(),
            isset($validated['reason']) ? trim((string) $validated['reason']) : null
        );

        if (! ($result['success'] ?? false)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => (string) ($result['message'] ?? 'Ticket revoke failed.'),
                ], 422);
            }

            return back()->withErrors([
                'ticket_ops' => (string) ($result['message'] ?? 'Ticket revoke failed.'),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => (string) ($result['message'] ?? 'Ticket revoked.'),
            ]);
        }

        return back()->with('success', (string) ($result['message'] ?? 'Ticket revoked.'));
    }
}
