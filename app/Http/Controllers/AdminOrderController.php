<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VendorOrder;
use App\Models\OrderPayment;
use App\Models\PlatformSettings;
use App\Services\MpesaDarajaService;

class AdminOrderController extends Controller
{
    /**
     * List all orders for admin panel.
     */
    public function index(Request $request)
    {
        $query = VendorOrder::query()->with(['product', 'user']);
        // Add filters if needed, e.g. by status, search, etc.
        $orders = $query->orderByDesc('placed_at')->paginate(30);

        // Status counts for dashboard
        $statusCounts = VendorOrder::selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $filters = [
            'q' => $request->input('q', ''),
            'status' => $request->input('status', 'all'),
            'vendor_id' => $request->input('vendor_id', null),
        ];

        return view('admin.orders', compact('orders', 'statusCounts', 'filters'));
    }
    // ...existing code...
    /**
     * Show order detail with payments and global custom payment methods.
     */
    public function show($id)
    {
        $order = VendorOrder::with(['product', 'customer', 'user', 'payments', 'ticketInstances', 'shipment'])->findOrFail($id);
        $payments = $order->payments()->orderByDesc('created_at')->get();

        $totalPaid = (int) $payments->where('status', 'success')->sum('amount');
        $remainingBalance = max(0, (int) $order->total_amount - $totalPaid);

        $paymentMethods = $this->getGlobalPaymentMethods();

        $productType = 'physical';
        if ($order->product) {
            $productType = (string) ($order->product->product_type ?? 'physical');
            if ($productType === 'event_ticket') {
                $productType = 'ticket';
            }
        }

        return view('admin.order-detail', compact(
            'order', 'payments', 'paymentMethods', 'totalPaid', 'remainingBalance', 'productType'
        ));
    }

    /**
     * Record a new payment for an order.
     */
    public function storePayment(Request $request, $id)
    {
        $request->validate([
            'payment_method' => 'required|string|max:60',
            'payment_reference' => 'nullable|string|max:120',
            'till_number' => 'nullable|string|max:40',
            'payer_name' => 'nullable|string|max:120',
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'nullable|date',
        ]);

        $order = VendorOrder::with('product')->findOrFail($id);

        $method = $request->payment_method;
        $checkoutRequestId = null;
        $status = 'pending';
        $reason = null;

        // For M-Pesa payments, try to query the STK status if a reference is provided
        if ($method === 'mpesa' && filled($request->payment_reference)) {
            $mpesaResult = $this->queryMpesaStatus($request->payment_reference);
            $checkoutRequestId = $request->payment_reference;
            $status = $mpesaResult['status'];
            $reason = $mpesaResult['reason'];
        } elseif ($method !== 'mpesa') {
            // Non-mpesa payments are marked as success by default (manual recording)
            $status = 'success';
        }

        $payment = OrderPayment::create([
            'vendor_order_id' => $order->id,
            'method' => $method,
            'reference' => $request->payment_reference,
            'till_number' => $request->till_number,
            'name' => $request->payer_name,
            'date' => $request->payment_date,
            'status' => $status,
            'reason' => $reason,
            'amount' => (int) $request->amount,
            'checkout_request_id' => $checkoutRequestId,
        ]);

        // Check if fully paid and auto-transition status
        $this->checkAndTransitionOrderStatus($order);

        return redirect()->route('admin.orders.detail', $order->id)
            ->with('success', 'Payment recorded successfully.');
    }

    /**
     * Delete a payment record.
     */
    public function deletePayment($orderId, $paymentId)
    {
        $order = VendorOrder::findOrFail($orderId);
        $payment = OrderPayment::where('vendor_order_id', $order->id)->findOrFail($paymentId);
        $payment->delete();

        return redirect()->route('admin.orders.detail', $orderId)
            ->with('success', 'Payment deleted.');
    }

    /**
     * Query M-Pesa STK status for a specific payment.
     */
    public function checkMpesaPayment($orderId, $paymentId)
    {
        $order = VendorOrder::findOrFail($orderId);
        $payment = OrderPayment::where('vendor_order_id', $order->id)->findOrFail($paymentId);

        $checkoutId = $payment->checkout_request_id ?: $payment->reference;

        if (!filled($checkoutId)) {
            return redirect()->route('admin.orders.detail', $orderId)
                ->with('error', 'No checkout request ID available to query M-Pesa.');
        }

        $result = $this->queryMpesaStatus($checkoutId);

        $payment->update([
            'status' => $result['status'],
            'reason' => $result['reason'],
        ]);

        // Check if this changes the full payment picture
        $this->checkAndTransitionOrderStatus($order);

        return redirect()->route('admin.orders.detail', $orderId)
            ->with('success', 'M-Pesa status checked: ' . ($result['reason'] ?: $result['status']));
    }

    /**
     * Update order status manually.
     */
    public function updateOrderStatus(Request $request, $id)
    {
        if (auth()->user()->role === 'vendor') {
            abort(403, 'Vendors are not allowed to update order statuses.');
        }
        $request->validate([
            'status' => 'required|string|in:pending,paid,processing,shipped,completed,cancelled,refunded',
        ]);

        $order = VendorOrder::with('product')->findOrFail($id);
        $oldStatus = $order->status;
        $order->update(['status' => $request->status]);

        // If transitioning to completed/paid trigger delivery
        if (in_array($request->status, ['completed', 'paid']) && !in_array($oldStatus, ['completed', 'paid'])) {
            $this->triggerDelivery($order->fresh());
        }

        return redirect()->route('admin.orders.detail', $id)
            ->with('success', 'Order status updated to ' . $request->status . '.');
    }

    // ─── Global Custom Payment Methods ───────────────────────────────────

    /**
     * Show global custom payment methods management page.
     */
    public function customPaymentMethodsIndex()
    {
        $methods = $this->getGlobalPaymentMethods();
        return view('admin.custom-payment-methods', compact('methods'));
    }

    /**
     * Store a new global custom payment method.
     */
    public function storeGlobalPaymentMethod(Request $request)
    {
        $request->validate([
            'method_name' => 'required|string|max:60',
        ]);

        $methods = $this->getGlobalPaymentMethods();
        $newMethod = [
            'name' => trim($request->method_name),
            'slug' => \Illuminate\Support\Str::slug(trim($request->method_name)),
            'is_system' => false,
        ];

        // Prevent duplicates
        foreach ($methods as $m) {
            if (strtolower($m['name']) === strtolower($newMethod['name'])) {
                return redirect()->route('admin.custom-payment-methods.index')
                    ->with('error', 'A payment method with that name already exists.');
            }
        }

        $methods[] = $newMethod;
        $this->saveGlobalPaymentMethods($methods);

        return redirect()->route('admin.custom-payment-methods.index')
            ->with('success', 'Payment method "' . $newMethod['name'] . '" added.');
    }

    /**
     * Update a global custom payment method.
     */
    public function updateGlobalPaymentMethod(Request $request, $index)
    {
        $request->validate([
            'method_name' => 'required|string|max:60',
        ]);

        $methods = $this->getGlobalPaymentMethods();
        $index = (int) $index;

        if (!isset($methods[$index]) || ($methods[$index]['is_system'] ?? false)) {
            return redirect()->route('admin.custom-payment-methods.index')
                ->with('error', 'Cannot edit system payment methods.');
        }

        $methods[$index]['name'] = trim($request->method_name);
        $methods[$index]['slug'] = \Illuminate\Support\Str::slug(trim($request->method_name));
        $this->saveGlobalPaymentMethods($methods);

        return redirect()->route('admin.custom-payment-methods.index')
            ->with('success', 'Payment method updated.');
    }

    /**
     * Delete a global custom payment method.
     */
    public function deleteGlobalPaymentMethod($index)
    {
        $methods = $this->getGlobalPaymentMethods();
        $index = (int) $index;

        if (!isset($methods[$index]) || ($methods[$index]['is_system'] ?? false)) {
            return redirect()->route('admin.custom-payment-methods.index')
                ->with('error', 'Cannot delete system payment methods.');
        }

        array_splice($methods, $index, 1);
        $this->saveGlobalPaymentMethods($methods);

        return redirect()->route('admin.custom-payment-methods.index')
            ->with('success', 'Payment method deleted.');
    }

    // ─── Private Helpers ─────────────────────────────────────────────────

    /**
     * Get all payment methods (system + custom) from platform settings.
     */
    private function getGlobalPaymentMethods(): array
    {
        $raw = PlatformSettings::get('custom_payment_methods', '[]');
        $custom = json_decode($raw, true);

        if (!is_array($custom) || empty($custom)) {
            // Initialize with system defaults
            $custom = [
                ['name' => 'M-Pesa', 'slug' => 'mpesa', 'is_system' => true],
                ['name' => 'Till', 'slug' => 'till', 'is_system' => true],
            ];
            $this->saveGlobalPaymentMethods($custom);
        }

        // Ensure system methods always exist
        $hasMpesa = collect($custom)->contains(fn($m) => ($m['slug'] ?? '') === 'mpesa');
        $hasTill = collect($custom)->contains(fn($m) => ($m['slug'] ?? '') === 'till');

        if (!$hasMpesa) {
            array_unshift($custom, ['name' => 'M-Pesa', 'slug' => 'mpesa', 'is_system' => true]);
        }
        if (!$hasTill) {
            $mpesaIndex = collect($custom)->search(fn($m) => ($m['slug'] ?? '') === 'mpesa');
            array_splice($custom, $mpesaIndex !== false ? $mpesaIndex + 1 : 1, 0, [
                ['name' => 'Till', 'slug' => 'till', 'is_system' => true],
            ]);
        }

        return $custom;
    }

    /**
     * Save global payment methods to platform settings.
     */
    private function saveGlobalPaymentMethods(array $methods): void
    {
        PlatformSettings::set('custom_payment_methods', json_encode(array_values($methods)));
    }

    /**
     * Query M-Pesa STK push status.
     */
    private function queryMpesaStatus(string $checkoutRequestId): array
    {
        $mpesa = app(MpesaDarajaService::class);
        $result = $mpesa->queryStkPush($checkoutRequestId);

        if (!($result['success'] ?? false)) {
            return [
                'status' => 'pending',
                'reason' => $result['error'] ?? $result['result_desc'] ?? 'Unable to query M-Pesa status.',
            ];
        }

        $resultCode = $result['result_code'] ?? null;

        if ($resultCode === 0) {
            return [
                'status' => 'success',
                'reason' => $result['result_desc'] ?? 'Payment successful.',
            ];
        }

        return [
            'status' => 'failed',
            'reason' => $result['result_desc'] ?? 'Payment failed (code: ' . $resultCode . ').',
        ];
    }

    /**
     * Check if the order is fully paid and auto-transition its status.
     */
    private function checkAndTransitionOrderStatus(VendorOrder $order): void
    {
        $order->loadMissing('product');

        $totalPaid = (int) OrderPayment::where('vendor_order_id', $order->id)
            ->where('status', 'success')
            ->sum('amount');

        $orderAmount = (int) $order->total_amount;

        if ($totalPaid >= $orderAmount && $totalPaid > 0) {
            $productType = (string) ($order->product->product_type ?? 'physical');

            if (in_array($productType, ['digital', 'event_ticket'])) {
                // Digital products and tickets → completed
                if (!in_array($order->status, ['completed'])) {
                    $order->update([
                        'status' => 'completed',
                        'payment_status' => 'paid',
                    ]);
                    $this->triggerDelivery($order->fresh());
                }
            } else {
                // Physical products → processing (admins can further change)
                if (in_array($order->status, ['pending', 'paid'])) {
                    $order->update([
                        'status' => 'processing',
                        'payment_status' => 'paid',
                    ]);
                }
            }
        }
    }

    /**
     * Trigger delivery for tickets and digital products.
     */
    private function triggerDelivery(VendorOrder $order): void
    {
        if (!$order) {
            return;
        }

        // Use the existing global helper for full delivery logic
        if (function_exists('gtb_mark_order_paid_and_notify')) {
            gtb_mark_order_paid_and_notify($order);
        }
    }
}
