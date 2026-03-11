# GTB Event Ticketing Admission Logic

## Purpose
This document explains how GTB handles event ticket issuance, activation, delivery, and gate admission (check-in) for event customers.

## Core Components
- `app/Services/EventTicketService.php`: central business logic for issue/activate/send/check-in.
- `app/Http/Controllers/TicketCheckinController.php`: receives check-in requests from admin/vendor attendee screens.
- `app/Models/TicketInstance.php`: stores each generated ticket instance.
- `routes/web.php`: wires checkout/payment hooks and check-in endpoints.

## Ticket Lifecycle
1. Customer places order containing an `event_ticket` product.
2. System creates `ticket_instances` (one per quantity) using `EventTicketService::issueForOrder()`.
3. Initial status is:
- `reserved` when payment is not yet confirmed.
- `valid` when order payment status is already paid.
4. On successful payment confirmation, system calls:
- `activateForOrder()` to move `reserved -> valid`.
- `sendTicketsToCustomer()` to email ticket codes and QR links.
5. At gate entry, staff checks in via ticket code:
- `checkInByCode()` moves `valid -> used` and records check-in metadata.

## Data Stored Per Ticket
From `ticket_instances`:
- `event_id`, `product_id`, `order_id`, `user_id`
- `ticket_code` (human-readable unique code)
- `qr_code` (deterministic payload string: `GTB:TICKET:{code}`)
- `status` (`reserved`, `valid`, `used`, `cancelled`)
- `checkin_time`, `checked_in_by`
- `meta` (`ticket_index`, `ticket_name`, `order_number`)

## Admission (Check-in) Rules
Implemented in `EventTicketService::checkInByCode()`:
1. Ticket code must exist.
2. If `event_id` is passed, ticket must belong to that event.
3. Role must be one of: `vendor`, `admin`, `superadmin`.
4. Vendor can only check-in tickets for events they own.
5. Ticket with status `used` is rejected as duplicate entry.
6. Ticket must be `valid` to admit customer.
7. On success, updates:
- `status = used`
- `checkin_time = now()`
- `checked_in_by = current staff user`

## Staff Check-in Endpoints
- Admin: `POST /admin/events/checkin` (`admin.events.checkin`)
- Vendor: `POST /vendor/events/checkin` (`vendor.events.checkin`)
- Native QR image endpoint: `GET /tickets/{ticket}/qr/{token}` (`tickets.qr`)

Both use `TicketCheckinController::checkin()` and pass:
- `ticket_code` (required)
- `event_id` (optional but recommended for strict event-level validation)

## Native QR Image Generation (Implemented)
- QR images are now generated server-side using `endroid/qr-code` via `app/Services/TicketQrCodeService.php`.
- No external chart URL dependency is used for QR rendering.
- Token-protected route `tickets.qr` validates QR access using HMAC token from ticket code + app key.
- Email and customer ticket views now point to local QR URLs.

## Dedicated Camera Scanner UI (Implemented)
- Scanner UI is available in:
- `resources/views/admin/event-attendees.blade.php`
- `resources/views/vendor/event-attendees.blade.php`
- Camera scanner uses `html5-qrcode` to decode ticket QR codes and submits JSON check-in requests.
- `TicketCheckinController` returns JSON responses for scanner calls when `Accept: application/json` is sent.

## Offline Check-in Sync Queue (Implemented)
- Both admin and vendor scanner screens include offline queue logic using browser `localStorage`.
- If network is offline or request fails, check-ins are queued locally.
- Queue is synced automatically when connection returns, and manually via "Sync Queue" button.
- Synced entries call the same check-in endpoints and preserve event scope.

## Ticket Transfer / Revocation + Audit Trail (Implemented)
- Transfer endpoint:
- Admin: `POST /admin/events/tickets/{ticket}/transfer`
- Vendor: `POST /vendor/events/tickets/{ticket}/transfer`
- Revoke endpoint:
- Admin: `POST /admin/events/tickets/{ticket}/revoke`
- Vendor: `POST /vendor/events/tickets/{ticket}/revoke`
- Operations are handled in `TicketManagementController` and validated by `EventTicketService` role/ownership rules.

### Audit Logging Model
- Table: `ticket_audit_logs`
- Model: `app/Models/TicketAuditLog.php`
- Captures:
- action type (`ticket_issued`, `ticket_activated`, `ticket_email_sent`, `checkin_success`, `checkin_failed`, `ticket_transferred`, `ticket_revoked`)
- actor identity/role
- from/to user ids for transfer tracking
- metadata (reason, status transition, requested event, etc.)
- IP address + user agent + timestamp

### Where Audit Is Visible
- Admin attendee page and vendor attendee page now show an inline "Audit Trail" history for each ticket.
- This enables post-incident traceability to pinpoint exactly what happened and who performed each action.

## What Prevents Fraud / Misuse
- Duplicate check-in prevention via `used` status check.
- Event-scope enforcement through `event_id` check.
- Vendor ownership restriction for vendor role.
- Role-based authorization at service layer.

## Email Ticket Delivery
`sendTicketsToCustomer()` sends customer email containing:
- Event details (title/date/location)
- Order number
- Ticket code(s)
- QR preview links

## Operational Notes
- If payment succeeds but ticket issuance fails unexpectedly, payment flow remains resilient and continues. Ticket exceptions are isolated in the payment success hook.
- Event cancellation logic marks active tickets (`reserved`, `valid`) as `cancelled`.

## Suggested Future Enhancements
- Camera scanner hardening for very low-light conditions and older devices.
- Signed downloadable ticket PDF including embedded local QR SVG.
- Alerting hooks for suspicious transfer/revoke patterns.
