<?php

use App\Support\GtbCatalog;
use App\Support\MarketplaceCatalog;
use App\Support\PlatformSettings;
use App\Support\VendorActivity;
use App\Support\VendorDashboard;
use App\Services\MpesaDarajaService;
use App\Services\EventTicketService;
use App\Services\TicketQrCodeService;
use App\Http\Controllers\EventController;
use App\Http\Controllers\VendorEventController;
use App\Http\Controllers\AdminEventController;
use App\Http\Controllers\TicketCheckinController;
use App\Http\Controllers\TicketManagementController;
use App\Models\VendorActivityLog;
use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Models\ProductCategory;
use App\Models\PickupLocation;
use App\Models\VendorShippingProfile;
use App\Models\OrderShipment;
use App\Models\VendorSupportTicket;
use App\Models\VendorSupportTicketReply;
use App\Models\VendorWithdrawalRequest;
use App\Models\CustomerAddress;
use App\Models\UserCartItem;
use App\Models\UserWishlistItem;
use App\Models\User;
use App\Models\NewsletterSubscriber;
use App\Models\EmailCampaign;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\TicketInstance;
use App\Models\TicketAuditLog;
use App\Models\HouseApplication;
use App\Notifications\VendorNewOrderNotification;
use App\Notifications\VendorSupportTicketNotification;
use App\Notifications\VendorWithdrawalStatusNotification;
use App\Notifications\CustomerOrderStatusUpdatedNotification;
use App\Notifications\CustomerShipmentStatusUpdatedNotification;
use App\Notifications\CustomerSupportReplyNotification;
use App\Notifications\CustomerSupportTicketStatusUpdatedNotification;
use App\Notifications\OrderPaymentSuccessfulNotification;
use App\Notifications\DigitalProductDownloadReadyNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Validation\Rule;

if (! function_exists('gtb_mark_order_paid_and_notify')) {
    function gtb_mark_order_paid_and_notify(VendorOrder $order, ?array $callbackPayload = null): void
    {
        $meta = is_array($order->payment_meta) ? $order->payment_meta : [];

        if (($meta['success_notified_at'] ?? null) && (string) $order->payment_status === 'paid' && in_array((string) $order->status, ['paid', 'completed'], true)) {
            return;
        }

        $meta['success_notified_at'] = now()->toISOString();

        if ($callbackPayload) {
            $meta['callback'] = $callbackPayload;
        }

        $order->update([
            'payment_status' => 'paid',
            'status' => 'paid',
            'payment_meta' => $meta,
        ]);

        $customer = $order->customer_user_id ? User::query()->find($order->customer_user_id) : null;
        $vendor = User::query()->find($order->user_id);

        if ($customer) {
            $customer->notify(new OrderPaymentSuccessfulNotification($order, 'customer'));
        }

        if ($vendor) {
            $vendor->notify(new OrderPaymentSuccessfulNotification($order, 'vendor'));
        }

        User::query()
            ->where('role', 'admin')
            ->get()
            ->each(fn (User $admin) => $admin->notify(new OrderPaymentSuccessfulNotification($order, 'admin')));

        User::query()
            ->where('role', 'superadmin')
            ->get()
            ->each(fn (User $superadmin) => $superadmin->notify(new OrderPaymentSuccessfulNotification($order, 'superadmin')));

        if (function_exists('gtb_provision_digital_delivery')) {
            gtb_provision_digital_delivery($order->fresh());
        }

        try {
            $ticketService = app(EventTicketService::class);
            $freshOrder = $order->fresh();
            if ($freshOrder) {
                $ticketService->issueForOrder($freshOrder);
                $ticketService->activateForOrder($freshOrder);
                $ticketService->sendTicketsToCustomer($freshOrder);
            }
        } catch (\Throwable $exception) {
            // Keep payment success flow resilient even if ticket issuance fails.
        }
    }
}

if (! function_exists('gtb_provision_digital_delivery')) {
    function gtb_provision_digital_delivery(VendorOrder $order): void
    {
        $order->loadMissing('product');

        $product = $order->product;
        if (! $product) {
            return;
        }

        if (! in_array((string) ($product->product_type ?? 'physical'), ['digital', 'both'], true)) {
            return;
        }

        if (! $product->digital_file_path) {
            return;
        }

        $token = (string) ($order->digital_download_token ?: Str::random(64));
        $expiresAt = $order->digital_download_expires_at ?: now()->addHours((int) ($product->download_expiry_hours ?: 72));
        $downloadMax = $order->digital_download_max ?: (int) ($product->download_limit ?: 10);

        $order->update([
            'digital_download_token' => $token,
            'digital_download_expires_at' => $expiresAt,
            'digital_download_max' => $downloadMax,
            'digital_delivery_sent_at' => $order->digital_delivery_sent_at ?: now(),
            'status' => (string) ($product->product_type ?? 'physical') === 'digital' ? 'completed' : $order->status,
        ]);

        if (! $order->customer_user_id) {
            return;
        }

        $customer = User::query()->find($order->customer_user_id);
        if (! $customer) {
            return;
        }

        $downloadUrl = route('customer.downloads.download', [
            'order' => $order->id,
            'token' => $token,
        ]);

        $customer->notify(new DigitalProductDownloadReadyNotification($order->fresh(), $downloadUrl));
    }
}

if (! function_exists('gtb_initiate_withdrawal_b2c')) {
    function gtb_initiate_withdrawal_b2c(VendorWithdrawalRequest $withdrawalRequest, ?string $initiatedBy = null): array
    {
        $mpesa = app(MpesaDarajaService::class);

        if (! $mpesa->b2cEnabled()) {
            return [
                'success' => false,
                'error' => 'M-Pesa B2C is not fully configured. Complete B2C settings under Payment Methods.',
            ];
        }

        $b2c = $mpesa->initiateB2cPayout(
            (int) $withdrawalRequest->amount,
            (string) $withdrawalRequest->payout_phone,
            'Vendor withdrawal #' . $withdrawalRequest->id,
            'VendorWithdrawal'
        );

        if (! ($b2c['success'] ?? false)) {
            return [
                'success' => false,
                'error' => (string) ($b2c['error'] ?? 'Unable to initiate M-Pesa B2C payout.'),
            ];
        }

        $timeline = is_array($withdrawalRequest->status_timeline) ? $withdrawalRequest->status_timeline : [];
        $timeline[] = [
            'status' => 'processing',
            'at' => now()->toISOString(),
            'reason' => 'M-Pesa B2C payout initiated.',
            'initiated_by' => $initiatedBy,
            'conversation_id' => (string) ($b2c['conversation_id'] ?? ''),
            'originator_conversation_id' => (string) ($b2c['originator_conversation_id'] ?? ''),
        ];

        $withdrawalRequest->update([
            'status' => 'processing',
            'payout_reference' => null,
            'payout_sent_at' => null,
            'rejection_reason' => null,
            'mpesa_originator_conversation_id' => (string) ($b2c['originator_conversation_id'] ?? null),
            'mpesa_conversation_id' => (string) ($b2c['conversation_id'] ?? null),
            'mpesa_result_code' => null,
            'mpesa_result_desc' => null,
            'status_timeline' => $timeline,
            'processed_at' => null,
        ]);

        return [
            'success' => true,
            'b2c' => $b2c,
            'withdrawal' => $withdrawalRequest->fresh(),
        ];
    }
}

if (! function_exists('gtb_normalize_city_key')) {
    function gtb_normalize_city_key(?string $city): string
    {
        return Str::lower(trim((string) $city));
    }
}

if (! function_exists('gtb_shipping_city_fee_map')) {
    /**
     * @return array<string, int>
     */
    function gtb_shipping_city_fee_map(): array
    {
        $decoded = json_decode((string) PlatformSettings::get('shipping_city_fees_json', '{}'), true);
        $map = [];

        if (! is_array($decoded)) {
            return $map;
        }

        foreach ($decoded as $city => $fee) {
            $key = gtb_normalize_city_key((string) $city);
            if ($key === '') {
                continue;
            }

            $map[$key] = max(0, (int) $fee);
        }

        return $map;
    }
}

if (! function_exists('gtb_shipping_fee_for_city')) {
    function gtb_shipping_fee_for_city(?string $city): ?int
    {
        $map = gtb_shipping_city_fee_map();
        $cityKey = gtb_normalize_city_key($city);

        if ($cityKey !== '' && array_key_exists($cityKey, $map)) {
            return (int) $map[$cityKey];
        }

        $defaultFeeRaw = PlatformSettings::get('shipping_default_fee', '');
        if ($defaultFeeRaw !== '' && is_numeric($defaultFeeRaw)) {
            return max(0, (int) $defaultFeeRaw);
        }

        return null;
    }
}

if (! function_exists('gtb_resolve_checkout_pickup_locations')) {
    /**
     * @param array<int, int> $physicalVendorIds
     * @return \Illuminate\Support\Collection<int, PickupLocation>
     */
    function gtb_resolve_checkout_pickup_locations(array $physicalVendorIds, ?string $city)
    {
        $adminLocationIds = PickupLocation::query()
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $allowedLocationIds = $adminLocationIds;

        if (count($physicalVendorIds) === 1) {
            $shippingProfile = VendorShippingProfile::query()
                ->with(['pickupLocation', 'selectedPickupLocations'])
                ->where('user_id', (int) $physicalVendorIds[0])
                ->first();

            if ($shippingProfile) {
                $vendorLocationIds = collect($shippingProfile->selectedPickupLocations)
                    ->filter(fn (PickupLocation $location) => (bool) $location->is_active)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all();

                if ($shippingProfile->pickupLocation && (bool) $shippingProfile->pickupLocation->is_active) {
                    $vendorLocationIds[] = (int) $shippingProfile->pickupLocation->id;
                }

                $allowedLocationIds = array_values(array_unique([
                    ...$adminLocationIds,
                    ...$vendorLocationIds,
                ]));
            }
        }

        $locations = PickupLocation::query()
            ->where('is_active', true)
            ->whereIn('id', $allowedLocationIds)
            ->orderBy('name')
            ->get();

        $cityKey = gtb_normalize_city_key($city);
        if ($cityKey !== '') {
            $locations = $locations->filter(fn (PickupLocation $location) => gtb_normalize_city_key((string) $location->city) === $cityKey)->values();
        }

        return $locations;
    }
}

if (! function_exists('gtb_apply_smtp_settings_from_platform')) {
    function gtb_apply_smtp_settings_from_platform(): array
    {
        $host = trim((string) PlatformSettings::get('smtp_host', ''));
        $port = (int) PlatformSettings::get('smtp_port', '587');
        $encryptionRaw = Str::lower(trim((string) PlatformSettings::get('smtp_encryption', 'tls')));
        $username = trim((string) PlatformSettings::get('smtp_username', ''));
        $password = (string) PlatformSettings::get('smtp_password', '');
        $fromAddress = trim((string) PlatformSettings::get('smtp_from_address', ''));
        $fromName = trim((string) PlatformSettings::get('smtp_from_name', (string) config('app.name', 'GTB')));

        if ($host === '' || $port <= 0 || $fromAddress === '') {
            return [
                'success' => false,
                'error' => 'SMTP host, port, and from address are required in Global Settings.',
            ];
        }

        $encryption = in_array($encryptionRaw, ['tls', 'ssl'], true) ? $encryptionRaw : null;

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.encryption' => $encryption,
            'mail.mailers.smtp.username' => $username !== '' ? $username : null,
            'mail.mailers.smtp.password' => $password !== '' ? $password : null,
            'mail.from.address' => $fromAddress,
            'mail.from.name' => $fromName !== '' ? $fromName : (string) config('app.name', 'GTB'),
        ]);

        $mailManager = app('mail.manager');
        if (method_exists($mailManager, 'forgetMailers')) {
            $mailManager->forgetMailers();
        }

        return [
            'success' => true,
        ];
    }
}

if (! function_exists('gtb_build_campaign_html')) {
    function gtb_build_campaign_html(array $payload): string
    {
        $title = trim((string) ($payload['builder_title'] ?? ''));
        $intro = trim((string) ($payload['builder_intro'] ?? ''));
        $body = trim((string) ($payload['builder_body'] ?? ''));
        $imageUrl = trim((string) ($payload['builder_image_url'] ?? ''));
        $buttonText = trim((string) ($payload['builder_button_text'] ?? ''));
        $buttonUrl = trim((string) ($payload['builder_button_url'] ?? ''));
        $footerNote = trim((string) ($payload['builder_footer_note'] ?? ''));

        $safeTitle = $title !== '' ? e($title) : 'GTB Campaign Update';
        $safeIntro = $intro !== '' ? nl2br(e($intro)) : '';
        $safeBody = $body !== '' ? nl2br(e($body)) : '';
        $safeFooter = $footerNote !== '' ? nl2br(e($footerNote)) : '';

        $imageBlock = '';
        if (filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $imageBlock = '<p style="margin:0 0 20px;"><img src="' . e($imageUrl) . '" alt="Campaign image" style="display:block;width:100%;height:auto;border-radius:10px;"></p>';
        }

        $buttonBlock = '';
        if ($buttonText !== '' && filter_var($buttonUrl, FILTER_VALIDATE_URL)) {
            $buttonBlock = '<p style="margin:24px 0 0;"><a href="' . e($buttonUrl) . '" style="display:inline-block;background:#111111;color:#f4e8c0;text-decoration:none;padding:12px 18px;border-radius:8px;border:1px solid #2f2618;">' . e($buttonText) . '</a></p>';
        }

        return '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.7;color:#222;">'
            . '<h2 style="margin:0 0 12px;color:#111;">' . $safeTitle . '</h2>'
            . ($safeIntro !== '' ? '<p style="margin:0 0 14px;">' . $safeIntro . '</p>' : '')
            . $imageBlock
            . ($safeBody !== '' ? '<p style="margin:0;">' . $safeBody . '</p>' : '')
            . $buttonBlock
            . ($safeFooter !== '' ? '<p style="margin:20px 0 0;font-size:12px;color:#666;">' . $safeFooter . '</p>' : '')
            . '<p style="margin:20px 0 0;font-size:12px;color:#777;">To stop receiving these emails, use: {unsubscribe_link}</p>'
            . '</div>';
    }
}

if (! function_exists('gtb_send_email_campaign')) {
    function gtb_send_email_campaign(EmailCampaign $campaign): array
    {
        $mailSetup = gtb_apply_smtp_settings_from_platform();
        if (! ($mailSetup['success'] ?? false)) {
            return [
                'success' => false,
                'error' => (string) ($mailSetup['error'] ?? 'SMTP settings are incomplete in Global Settings.'),
            ];
        }

        $subscribers = NewsletterSubscriber::query()
            ->where('status', 'active')
            ->whereNotNull('email')
            ->orderBy('id')
            ->get();

        $recipientsCount = (int) $subscribers->count();
        $sentCount = 0;
        $failedCount = 0;
        $lastError = null;

        foreach ($subscribers as $subscriber) {
            try {
                if (blank($subscriber->unsubscribe_token)) {
                    $subscriber->unsubscribe_token = NewsletterSubscriber::generateUnsubscribeToken();
                    $subscriber->save();
                }

                $unsubscribeUrl = route('newsletter.unsubscribe', ['token' => $subscriber->unsubscribe_token]);
                $rawContent = (string) $campaign->content;
                $messageContent = str_replace('{unsubscribe_link}', $unsubscribeUrl, $rawContent);

                $looksLikeHtml = Str::contains($messageContent, ['<p', '<div', '<img', '<a', '<br', '<table', '<h1', '<h2', '<h3']);
                $bodyHtml = $looksLikeHtml
                    ? $messageContent
                    : nl2br(e($messageContent));

                $html = '<!doctype html><html><body style="margin:0;padding:0;background:#f6f6f6;font-family:Arial,sans-serif;">'
                    . '<div style="max-width:640px;margin:0 auto;background:#ffffff;padding:24px;">'
                    . '<div style="font-size:14px;color:#222;line-height:1.7;">' . $bodyHtml . '</div>'
                    . '<hr style="border:none;border-top:1px solid #eee;margin:24px 0;">'
                    . '<p style="font-size:12px;color:#666;">If you no longer want these emails, '
                    . '<a href="' . e($unsubscribeUrl) . '">unsubscribe here</a>.</p>'
                    . '</div></body></html>';

                Mail::html($html, function ($message) use ($campaign, $subscriber) {
                    $message->to((string) $subscriber->email, (string) ($subscriber->name ?? ''));
                    $message->subject((string) $campaign->subject);
                });

                $sentCount++;
            } catch (\Throwable $exception) {
                $failedCount++;
                $lastError = Str::limit($exception->getMessage(), 1000, '');
            }
        }

        $status = 'sent';
        if ($recipientsCount > 0 && $sentCount === 0) {
            $status = 'failed';
        }

        $campaign->update([
            'status' => $status,
            'recipients_count' => $recipientsCount,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'sent_at' => now(),
            'last_error' => $lastError,
        ]);

        return [
            'success' => $status !== 'failed',
            'status' => $status,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'recipients_count' => $recipientsCount,
            'last_error' => $lastError,
        ];
    }
}

if (! function_exists('gtb_find_or_create_product_category')) {
    function gtb_find_or_create_product_category(string $rawName): ProductCategory
    {
        $name = trim((string) Str::of($rawName)->replaceMatches('/\s+/', ' '));
        $existing = ProductCategory::query()
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->first();

        if ($existing) {
            return $existing;
        }

        $baseSlug = Str::slug($name);
        $slug = $baseSlug !== '' ? $baseSlug : 'category';
        $suffix = 2;

        while (ProductCategory::query()->where('slug', $slug)->exists()) {
            $slug = ($baseSlug !== '' ? $baseSlug : 'category') . '-' . $suffix;
            $suffix++;
        }

        return ProductCategory::query()->create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }
}

if (! function_exists('gtb_manual_mpesa_number_normalize')) {
    /**
     * Normalises a Kenyan mobile number to 07XXXXXXXX / 01XXXXXXXX, or '' if empty/invalid.
     */
    function gtb_manual_mpesa_number_normalize(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '254')) {
            $digits = '0' . substr($digits, 3);
        } elseif (strlen($digits) === 9) {
            $digits = '0' . $digits;
        }

        return preg_match('/^0[17]\d{8}$/', $digits) ? $digits : '';
    }
}

if (! function_exists('gtb_cart_line_key')) {
    function gtb_cart_line_key(string $slug, string $variationHash = ''): string
    {
        return $slug . '::' . ($variationHash !== '' ? $variationHash : 'default');
    }
}

if (! function_exists('gtb_parse_cart_key')) {
    function gtb_parse_cart_key(string $cartKey): array
    {
        $parts = explode('::', $cartKey, 2);

        return [
            'slug' => (string) ($parts[0] ?? ''),
            'variation_hash' => (string) (($parts[1] ?? 'default') === 'default' ? '' : ($parts[1] ?? '')),
        ];
    }
}

if (! function_exists('gtb_cart_normalize_lines')) {
    function gtb_cart_normalize_lines(array $rawCart): array
    {
        $lines = [];

        foreach ($rawCart as $key => $value) {
            if (is_array($value) && array_key_exists('slug', $value)) {
                $slug = (string) ($value['slug'] ?? '');
                $quantity = max(1, (int) ($value['quantity'] ?? 1));
                $selectedVariations = is_array($value['selected_variations'] ?? null) ? $value['selected_variations'] : [];
                $variationHash = (string) ($value['variation_hash'] ?? '');
                $cartKey = is_string($key) && str_contains($key, '::')
                    ? $key
                    : gtb_cart_line_key($slug, $variationHash);

                if ($slug === '') {
                    continue;
                }

                $lines[] = [
                    'cart_key' => $cartKey,
                    'slug' => $slug,
                    'quantity' => $quantity,
                    'variation_hash' => $variationHash,
                    'selected_variations' => $selectedVariations,
                ];

                continue;
            }

            $slug = is_string($key) ? $key : '';
            $quantity = max(1, (int) $value);

            if ($slug === '') {
                continue;
            }

            $lines[] = [
                'cart_key' => gtb_cart_line_key($slug, ''),
                'slug' => $slug,
                'quantity' => $quantity,
                'variation_hash' => '',
                'selected_variations' => [],
            ];
        }

        return $lines;
    }
}

if (! function_exists('gtb_cart_total_quantity')) {
    function gtb_cart_total_quantity(array $cartLines): int
    {
        return (int) collect($cartLines)->sum(fn (array $line) => max(1, (int) ($line['quantity'] ?? 1)));
    }
}

Route::get('/', function () {
    $vendorBaseQuery = User::query()
        ->where('role', 'vendor')
        ->whereNotNull('vendor_approved_at');

    $homeVendors = (clone $vendorBaseQuery)
        ->where('role', 'vendor')
        ->withCount(['vendorProducts as products_count' => fn ($query) => $query->where('is_active', true)])
        ->withSum('vendorOrders as units_sold', 'quantity')
        ->orderByDesc('units_sold')
        ->take(3)
        ->get()
        ->map(function (User $vendor) {
            return [
                'name' => $vendor->vendor_store_name ?: $vendor->name,
                'logo' => $vendor->vendor_profile_image ? asset($vendor->vendor_profile_image) : asset('img/header1.webp'),
                'image' => $vendor->vendor_cover_image ? asset($vendor->vendor_cover_image) : asset('img/header2.webp'),
                'rating' => 4.8,
                'products' => (int) ($vendor->products_count ?? 0),
                'description' => $vendor->vendor_bio ?: 'Creative vendor on GTB sharing curated products for the community.',
                'profile_url' => route('vendors.show', ['slug' => $vendor->vendorProfileSlug()]),
            ];
        })
        ->all();

    $homeVendorStats = [
        'vendors' => (clone $vendorBaseQuery)->count(),
        'products' => (int) VendorProduct::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query
                ->where('role', 'vendor')
                ->whereNotNull('vendor_approved_at'))
            ->count(),
        'units_sold' => (int) VendorOrder::query()
            ->whereHas('user', fn ($query) => $query
                ->where('role', 'vendor')
                ->whereNotNull('vendor_approved_at'))
            ->sum('quantity'),
    ];

    return view('home', [
        'homeVendors' => $homeVendors,
        'homeVendorStats' => $homeVendorStats,
    ]);
})->name('home');

Route::view('/privacy-policy', 'privacy-policy')->name('legal.privacy');
Route::view('/termsofservice', 'termsofservice')->name('legal.terms');


Route::middleware(['auth', 'role:admin,superadmin'])->prefix('admin')->group(function () {
    Route::get('/orders', [\App\Http\Controllers\AdminOrderController::class, 'index'])->name('orders.index');
    // ...other admin routes
});
// Admin order detail, payments, and custom payment methods
Route::middleware(['auth', 'role:admin,superadmin'])->prefix('admin')->group(function () {
        Route::get('/orders', [\App\Http\Controllers\AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}/detail', [\App\Http\Controllers\AdminOrderController::class, 'show'])->name('admin.orders.detail');
    Route::post('/orders/{order}/payments', [\App\Http\Controllers\AdminOrderController::class, 'storePayment'])->name('admin.orders.payments.store');
    Route::delete('/orders/{order}/payments/{payment}', [\App\Http\Controllers\AdminOrderController::class, 'deletePayment'])->name('admin.orders.payments.delete');
    Route::post('/orders/{order}/check-mpesa/{payment}', [\App\Http\Controllers\AdminOrderController::class, 'checkMpesaPayment'])->name('admin.orders.check-mpesa');
    Route::post('/orders/{order}/status', [\App\Http\Controllers\AdminOrderController::class, 'updateOrderStatus'])->name('admin.orders.status.update');

    // Global custom payment methods
    Route::get('/custom-payment-methods', [\App\Http\Controllers\AdminOrderController::class, 'customPaymentMethodsIndex'])->name('admin.custom-payment-methods.index');
    Route::post('/custom-payment-methods', [\App\Http\Controllers\AdminOrderController::class, 'storeGlobalPaymentMethod'])->name('admin.custom-payment-methods.store');
    Route::put('/custom-payment-methods/{index}', [\App\Http\Controllers\AdminOrderController::class, 'updateGlobalPaymentMethod'])->name('admin.custom-payment-methods.update');
    Route::delete('/custom-payment-methods/{index}', [\App\Http\Controllers\AdminOrderController::class, 'deleteGlobalPaymentMethod'])->name('admin.custom-payment-methods.delete');
});

Route::post('/newsletter/subscribe', function (Request $request) {
    $validated = $request->validate([
        'email' => ['required', 'email', 'max:255'],
        'name' => ['nullable', 'string', 'max:120'],
    ]);

    $email = Str::lower(trim((string) $validated['email']));

    $subscriber = NewsletterSubscriber::query()->firstOrNew([
        'email' => $email,
    ]);

    $subscriber->name = trim((string) ($validated['name'] ?? $subscriber->name));
    if (blank($subscriber->unsubscribe_token)) {
        $subscriber->unsubscribe_token = NewsletterSubscriber::generateUnsubscribeToken();
    }
    $subscriber->status = 'active';
    $subscriber->subscribed_at = now();
    $subscriber->unsubscribed_at = null;
    $subscriber->save();

    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'You have been subscribed successfully.',
        ]);
    }

    return back()->with('success', 'You have been subscribed successfully.');
})->name('newsletter.subscribe');

Route::get('/newsletter/unsubscribe/{token}', function (Request $request, string $token) {
    $subscriber = NewsletterSubscriber::query()
        ->where('unsubscribe_token', trim((string) $token))
        ->first();

    if (! $subscriber) {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid unsubscribe link.',
            ], 404);
        }

        return redirect()->route('home')->with('warning', 'Invalid unsubscribe link.');
    }

    $subscriber->update([
        'status' => 'unsubscribed',
        'unsubscribed_at' => now(),
    ]);

    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'You have been unsubscribed successfully.',
        ]);
    }

    return redirect()->route('home')->with('success', 'You have been unsubscribed successfully.');
})->name('newsletter.unsubscribe');

// Houses: the Glad To Be house line plus one house (store) per family member.
Route::get('/houses', function () {
    $family = collect(config('houses.family', []));
    $names = $family->map(fn (array $m) => Str::lower($m['store_name']))->all();

    $stores = User::query()
        ->where('role', 'vendor')
        ->where('is_active', true)
        ->whereNotNull('vendor_approved_at')
        ->where(function ($q) use ($names) {
            $q->whereIn(\DB::raw('lower(vendor_store_name)'), $names)
              ->orWhere('vendor_username', 'gladtobe');
        })
        ->withCount(['vendorProducts as live_products_count' => fn ($q) => $q->where('is_active', true)])
        ->get();

    $houseLine = $stores->firstWhere('vendor_username', 'gladtobe');

    $members = $family->map(function (array $m) use ($stores) {
        $store = $stores->first(fn (User $u) => Str::lower((string) $u->vendor_store_name) === Str::lower($m['store_name']));
        $words = collect(preg_split('/\s+/', trim(preg_replace('/^GTB\s+/i', '', $m['store_name']))))->filter();

        return [
            'name' => $m['store_name'],
            'title' => $m['title'] ?: ($store?->vendor_tagline ?: null),
            'initials' => Str::upper($words->count() > 1 ? $words->take(2)->map(fn ($w) => Str::substr($w, 0, 1))->implode('') : Str::substr((string) $words->first(), 0, 2)),
            'live' => $store && $store->live_products_count > 0,
            'url' => $store ? route('vendors.show', ['slug' => $store->vendorProfileSlug()]) : null,
        ];
    });

    return view('houses', [
        'houseLine' => $houseLine,
        'members' => $members,
    ]);
})->name('houses');

Route::post('/houses/apply', function (Request $request) {
    $validated = $request->validate([
        'brand_name' => ['required', 'string', 'max:120'],
        'contact_name' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email', 'max:255'],
        'socials' => ['nullable', 'string', 'max:500'],
        'makes' => ['required', 'string', 'max:1500'],
        'region' => ['required', Rule::in(['KE', 'CA'])],
        'website' => ['prohibited'], // honeypot
    ]);

    HouseApplication::query()->create([
        ...collect($validated)->except('website')->all(),
        'status' => 'new',
        'user_id' => $request->user()?->id,
    ]);

    return redirect()->to(route('houses') . '#apply')->with('house_applied', true);
})->middleware('throttle:5,10')->name('houses.apply');

Route::get('/vendors', function () {
    $vendors = User::query()
        ->where('role', 'vendor')
        ->whereNotNull('vendor_approved_at')
        ->with(['vendorProducts' => fn ($query) => $query->where('is_active', true)->latest('id')])
        ->withCount(['vendorProducts as products_count' => fn ($query) => $query->where('is_active', true)])
        ->withSum('vendorOrders as units_sold', 'quantity')
        ->withSum('vendorOrders as revenue_total', 'total_amount')
        ->orderByDesc('units_sold')
        ->orderByDesc('products_count')
        ->get();

    return view('vendors', compact('vendors'));
})->name('vendors.index');

Route::get('/vendors/{slug}', function (string $slug) {
    $normalizedSlug = strtolower($slug);

    if (ctype_digit($slug)) {
        $legacyVendor = User::query()
            ->where('id', (int) $slug)
            ->where('role', 'vendor')
            ->whereNotNull('vendor_approved_at')
            ->first();

        if ($legacyVendor) {
            return redirect()->route('vendors.show', ['slug' => $legacyVendor->vendorProfileSlug()], 301);
        }
    }

    $viewer = Auth::user();
    $viewerCanPreviewOwnProfile =
        $viewer
        && $viewer->role === 'vendor'
        && strtolower($viewer->vendorProfileSlug()) === $normalizedSlug;

    if ($viewerCanPreviewOwnProfile) {
        $vendor = User::query()
            ->where('id', $viewer->id)
            ->where('role', 'vendor')
            ->first();
    } else {
        $vendor = User::query()
            ->where('role', 'vendor')
            ->whereNotNull('vendor_approved_at')
            ->where(function ($query) use ($normalizedSlug) {
                $query
                    ->whereRaw("LOWER(REPLACE(vendor_store_name, ' ', '-')) = ?", [$normalizedSlug])
                    ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [$normalizedSlug]);
            })
            ->first();
    }

    abort_unless($vendor, 404);

    $products = VendorProduct::query()
        ->where('user_id', $vendor->id)
        ->where('is_active', true)
        ->withCount('orders')
        ->withSum('orders as units_sold', 'quantity')
        ->withSum('orders as revenue_total', 'total_amount')
        ->latest('id')
        ->get();

    $stats = [
        'products' => $products->count(),
        'orders' => (int) VendorOrder::query()->where('user_id', $vendor->id)->count(),
        'units_sold' => (int) VendorOrder::query()->where('user_id', $vendor->id)->sum('quantity'),
        'revenue_total' => (int) VendorOrder::query()->where('user_id', $vendor->id)->sum('total_amount'),
    ];

    $categories = $products->pluck('category')->filter()->unique()->values();

    return view('vendor.public-profile', [
        'vendor' => $vendor,
        'products' => $products,
        'stats' => $stats,
        'categories' => $categories,
    ]);
})->name('vendors.show');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');

//new qrcode design
Route::get('/tickets/{ticket}/qr/{token}', function (TicketInstance $ticket, string $token, TicketQrCodeService $qrCodeService) {

    if (! $qrCodeService->validateToken((string) $ticket->ticket_code, $token)) {
        abort(403);
    }

    $qrSvg = $qrCodeService->toSvg((string) $ticket->qr_code);

    return view('tickets.qr', [
        'ticket' => $ticket,
        'qrSvg' => $qrSvg
    ]);

})->name('tickets.qr');

//old down
/*
Route::get('/tickets/{ticket}/qr/{token}', function (TicketInstance $ticket, string $token, TicketQrCodeService $qrCodeService) {
    if (! $qrCodeService->validateToken((string) $ticket->ticket_code, $token)) {
        abort(403);
    }

    $svg = $qrCodeService->toSvg((string) $ticket->qr_code);

    return response($svg, 200)
        ->header('Content-Type', 'image/svg+xml; charset=UTF-8')
        ->header('Cache-Control', 'public, max-age=3600');
})->name('tickets.qr'); 
*/
//custom qr
/*Route::get('/tickets/{ticket}/qr-preview/{token}', function (TicketInstance $ticket, string $token, TicketQrCodeService $qrCodeService) {
    if (! $qrCodeService->validateToken((string) $ticket->ticket_code, $token)) {
        abort(403);
    }

    $svg = $qrCodeService->toSvg((string) $ticket->qr_code);

    return response($svg, 200)
        ->header('Content-Type', 'image/svg+xml; charset=UTF-8')
        ->header('Cache-Control', 'public, max-age=3600');
})->name('tickets.qr.preview');
*/

//newtry
Route::get('/tickets/{ticket}/qr-preview/{token}', function (
    \App\Models\TicketInstance $ticket,
    string $token,
    \App\Services\TicketQrCodeService $qrCodeService
) {

    if (! $qrCodeService->validateToken((string) $ticket->ticket_code, $token)) {
        abort(403);
    }

    $png = $qrCodeService->toPng((string) $ticket->qr_code);

    return response($png, 200)
        ->header('Content-Type', 'image/png');

})->name('tickets.qr.preview');


Route::get('/shop', function (Request $request) {
    $wishlist = $request->user()
        ? array_fill_keys(UserWishlistItem::query()->where('user_id', $request->user()->id)->pluck('slug')->all(), true)
        : session('wishlist', []);
    $vendorSlug = trim((string) $request->query('vendor', ''));

    $products = array_map(function ($product) {
        return [
            ...$product,
            'url' => route('product.show', ['slug' => $product['slug']]),
        ];
    }, MarketplaceCatalog::allProducts());

    if ($vendorSlug !== '') {
        $products = array_values(array_filter($products, function (array $product) use ($vendorSlug) {
            return strtolower((string) ($product['vendor_slug'] ?? '')) === strtolower($vendorSlug);
        }));
    }

    $categoryNamesFromProducts = array_values(array_filter(array_map(
        fn (array $product) => trim((string) ($product['category'] ?? '')),
        $products
    )));

    $categoryNamesFromAdmin = ProductCategory::query()
        ->orderBy('name')
        ->pluck('name')
        ->map(fn ($name) => trim((string) $name))
        ->filter()
        ->values()
        ->all();

    $categories = array_values(array_unique(array_merge($categoryNamesFromAdmin, $categoryNamesFromProducts)));
    sort($categories, SORT_NATURAL | SORT_FLAG_CASE);

    $selectedVendor = null;
    if ($vendorSlug !== '') {
        $selectedVendor = User::query()
            ->where('role', 'vendor')
            ->whereNotNull('vendor_approved_at')
            ->where(function ($query) use ($vendorSlug) {
                $query
                    ->whereRaw("LOWER(REPLACE(vendor_store_name, ' ', '-')) = ?", [strtolower($vendorSlug)])
                    ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [strtolower($vendorSlug)]);
            })
            ->first();
    }

    return view('shop', [
        'products' => $products,
        'categories' => $categories,
        'wishlistSlugs' => array_values(array_keys($wishlist)),
        'selectedVendor' => $selectedVendor,
        // The video strip shows on the plain shop page, not on a vendor's filtered page.
        'reels' => $vendorSlug === '' ? MarketplaceCatalog::reels($products) : [],
    ]);
})->name('shop');

// Reels-style feed of the products that have a turning video (config/mockups.php).
// Phone: full-screen vertical swipe. Desktop: a showroom grid. Videos load only near the screen.
Route::get('/watch', function (Request $request) {
    $reels = MarketplaceCatalog::reels();

    return view('watch', [
        'reels' => $reels,
        'startSlug' => (string) $request->query('p', ''),
    ]);
})->name('watch');

Route::get('/shop/{slug}', function (string $slug) {
    $product = MarketplaceCatalog::findBySlug($slug);

    abort_unless($product, 404);

    $canonicalSlug = (string) ($product['slug'] ?? $slug);
    if ($canonicalSlug !== '' && $canonicalSlug !== $slug) {
        return redirect()->route('product.show', ['slug' => $canonicalSlug], 301);
    }

    $similarProducts = array_map(function ($item) {
        return [
            ...$item,
            'url' => route('product.show', ['slug' => $item['slug']]),
        ];
    }, MarketplaceCatalog::similar($canonicalSlug, 4));

    return view('product-show', [
        'product' => $product,
        'similarProducts' => $similarProducts,
        'inWishlist' => auth()->check()
            ? UserWishlistItem::query()->where('user_id', auth()->id())->where('slug', $canonicalSlug)->exists()
            : array_key_exists($canonicalSlug, session('wishlist', [])),
    ]);
})->name('product.show');

Route::get('/wishlist', function (Request $request) {
    $wishlist = $request->user()
        ? array_fill_keys(UserWishlistItem::query()->where('user_id', $request->user()->id)->pluck('slug')->all(), true)
        : session('wishlist', []);
    $items = [];

    foreach (array_keys($wishlist) as $slug) {
        $product = MarketplaceCatalog::findBySlug($slug);

        if (! $product) {
            continue;
        }

        $items[] = [
            ...$product,
            'url' => route('product.show', ['slug' => $product['slug']]),
        ];
    }

    return view('wishlist', [
        'items' => $items,
        'totalItems' => count($items),
    ]);
})->name('wishlist.index');

Route::post('/wishlist/toggle', function (Request $request) {
    $validated = $request->validate([
        'slug' => ['required', 'string'],
    ]);

    $product = MarketplaceCatalog::findBySlug($validated['slug']);
    abort_unless($product, 404);
    $canonicalSlug = (string) ($product['slug'] ?? $validated['slug']);

    $wishlist = $request->user()
        ? array_fill_keys(UserWishlistItem::query()->where('user_id', $request->user()->id)->pluck('slug')->all(), true)
        : session('wishlist', []);

    if (array_key_exists($canonicalSlug, $wishlist)) {
        if ($request->user()) {
            UserWishlistItem::query()->where('user_id', $request->user()->id)->where('slug', $canonicalSlug)->delete();
            $wishlist = array_fill_keys(UserWishlistItem::query()->where('user_id', $request->user()->id)->pluck('slug')->all(), true);
        } else {
            unset($wishlist[$canonicalSlug]);
            session(['wishlist' => $wishlist]);
        }
        $inWishlist = false;
    } else {
        if ($request->user()) {
            UserWishlistItem::query()->updateOrCreate([
                'user_id' => $request->user()->id,
                'slug' => $canonicalSlug,
            ], [
                'slug' => $canonicalSlug,
            ]);

            $wishlist = array_fill_keys(UserWishlistItem::query()->where('user_id', $request->user()->id)->pluck('slug')->all(), true);
        } else {
            $wishlist[$canonicalSlug] = true;
            session(['wishlist' => $wishlist]);
        }
        $inWishlist = true;
    }

    $wishlistCount = count($wishlist);

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => true,
            'count' => $wishlistCount,
            'in_wishlist' => $inWishlist,
            'message' => $inWishlist ? 'Added to wishlist.' : 'Removed from wishlist.',
        ]);
    }

    return back()->with('success', $inWishlist ? 'Added to wishlist.' : 'Removed from wishlist.');
})->name('wishlist.toggle');

Route::post('/wishlist/move-to-cart', function (Request $request) {
    $validated = $request->validate([
        'slug' => ['required', 'string'],
        'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
    ]);

    $product = MarketplaceCatalog::findBySlug($validated['slug']);
    abort_unless($product, 404);
    $canonicalSlug = (string) ($product['slug'] ?? $validated['slug']);

    $quantity = $validated['quantity'] ?? 1;

    if ((string) ($product['product_type'] ?? '') === 'event_ticket') {
        $maxPerOrder = (int) ($product['ticket_max_per_order'] ?? 0);
        if ($maxPerOrder > 0 && $quantity > $maxPerOrder) {
            return back()->withErrors([
                'quantity' => 'You can only add up to ' . $maxPerOrder . ' tickets for this ticket type per order.',
            ])->withInput();
        }
    }

    if ($request->user()) {
        $cartLookup = [
            'user_id' => $request->user()->id,
            'slug' => $canonicalSlug,
        ];

        if (Schema::hasColumn('user_cart_items', 'variation_hash')) {
            $cartLookup['variation_hash'] = '';
        }

        $cartItem = UserCartItem::query()->firstOrNew($cartLookup);

        if (Schema::hasColumn('user_cart_items', 'selected_variations')) {
            $cartItem->selected_variations = [];
        }

        $cartItem->quantity = ((int) $cartItem->quantity ?: 0) + $quantity;
        $cartItem->save();

        UserWishlistItem::query()->where('user_id', $request->user()->id)->where('slug', $canonicalSlug)->delete();

        $cartCount = (int) UserCartItem::query()->where('user_id', $request->user()->id)->sum('quantity');
        $wishlistCount = (int) UserWishlistItem::query()->where('user_id', $request->user()->id)->count();
    } else {
        $cart = (array) session('cart', []);
        $lineKey = gtb_cart_line_key($canonicalSlug, '');
        $existing = $cart[$lineKey] ?? [
            'slug' => $canonicalSlug,
            'variation_hash' => '',
            'selected_variations' => [],
            'quantity' => 0,
        ];

        if (! is_array($existing)) {
            $existing = [
                'slug' => $canonicalSlug,
                'variation_hash' => '',
                'selected_variations' => [],
                'quantity' => (int) $existing,
            ];
        }

        $existing['quantity'] = max(1, ((int) ($existing['quantity'] ?? 0)) + $quantity);
        $cart[$lineKey] = $existing;
        session(['cart' => $cart]);

        $wishlist = session('wishlist', []);
        unset($wishlist[$canonicalSlug]);
        session(['wishlist' => $wishlist]);

        $cartCount = gtb_cart_total_quantity(gtb_cart_normalize_lines($cart));
        $wishlistCount = count($wishlist);
    }

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => true,
            'cart_count' => $cartCount,
            'wishlist_count' => $wishlistCount,
            'message' => 'Item moved to cart.',
        ]);
    }

    return back()->with('success', 'Item moved to cart.');
})->name('wishlist.moveToCart');

Route::get('/cart', function (Request $request) {
    if ($request->user()) {
        $query = UserCartItem::query()->where('user_id', $request->user()->id);
        $hasVariationHash = Schema::hasColumn('user_cart_items', 'variation_hash');
        $hasSelectedVariations = Schema::hasColumn('user_cart_items', 'selected_variations');

        $cartLines = $query->get()->map(function (UserCartItem $line) use ($hasVariationHash, $hasSelectedVariations) {
            $variationHash = $hasVariationHash ? (string) ($line->variation_hash ?? '') : '';

            return [
                'cart_key' => gtb_cart_line_key((string) $line->slug, $variationHash),
                'slug' => (string) $line->slug,
                'quantity' => max(1, (int) $line->quantity),
                'variation_hash' => $variationHash,
                'selected_variations' => $hasSelectedVariations && is_array($line->selected_variations)
                    ? $line->selected_variations
                    : [],
            ];
        })->values()->all();
    } else {
        $cartLines = gtb_cart_normalize_lines((array) session('cart', []));
    }

    $items = [];
    $subtotal = 0;
    $physicalVendorIds = [];
    $hasPhysicalItems = false;

    foreach ($cartLines as $line) {
        $slug = (string) ($line['slug'] ?? '');
        $product = MarketplaceCatalog::findBySlug($slug);
        $quantity = max(1, (int) ($line['quantity'] ?? 1));

        if (! $product) {
            continue;
        }

        $selectedVariations = is_array($line['selected_variations'] ?? null) ? $line['selected_variations'] : [];

        $lineTotal = $product['price'] * $quantity;
        $subtotal += $lineTotal;

        $productType = (string) ($product['product_type'] ?? 'physical');
        if (in_array($productType, ['physical', 'both'], true)) {
            $hasPhysicalItems = true;
            $physicalVendorIds[] = (int) ($product['vendor_user_id'] ?? 0);
        }

        $items[] = [
            ...$product,
            'url' => route('product.show', ['slug' => $product['slug']]),
            'cart_key' => (string) ($line['cart_key'] ?? gtb_cart_line_key($slug, (string) ($line['variation_hash'] ?? ''))),
            'quantity' => $quantity,
            'selected_variations' => $selectedVariations,
            'line_total' => $lineTotal,
        ];
    }

    $physicalVendorIds = array_values(array_filter(array_unique($physicalVendorIds), fn (int $id) => $id > 0));
    $physicalVendorCount = count($physicalVendorIds);

    $customerAddresses = collect();
    $selectedAddressId = null;
    $selectedAddress = null;

    if ($request->user()) {
        $customerAddresses = CustomerAddress::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();

        $defaultAddress = $customerAddresses->firstWhere('is_default', true) ?: $customerAddresses->first();
        $selectedAddressId = (int) old('address_id', $defaultAddress?->id ?? 0);
        $selectedAddress = $selectedAddressId > 0
            ? $customerAddresses->firstWhere('id', $selectedAddressId)
            : $defaultAddress;
    }

    $cityForCheckout = trim((string) old('delivery_city', (string) ($selectedAddress?->city ?? '')));
    $fulfillmentMethod = (string) old('fulfillment_method', $hasPhysicalItems ? 'delivery' : 'digital_only');

    $shippingFeePreview = 0;
    if ($hasPhysicalItems && $fulfillmentMethod === 'delivery') {
        $shippingFeePreview = (int) (gtb_shipping_fee_for_city($cityForCheckout) ?? 0);
    }

    $eligiblePickupLocations = gtb_resolve_checkout_pickup_locations($physicalVendorIds, null);
    $matchingPickupLocations = $cityForCheckout === ''
        ? $eligiblePickupLocations
        : $eligiblePickupLocations
            ->filter(fn (PickupLocation $location) => gtb_normalize_city_key((string) $location->city) === gtb_normalize_city_key($cityForCheckout))
            ->values();

    $paymentMethodCatalog = [
        'mpesa' => [
            'name' => 'M-Pesa',
            'description' => 'Pay instantly via Safaricom Daraja STK push.',
        ],
        'custom' => [
            'name' => PlatformSettings::get('payment_method_custom_label', 'Custom'),
            'description' => PlatformSettings::get('payment_method_custom_description', 'Use manual payment instructions provided by the merchant.'),
        ],
    ];

    $enabledMethods = collect(array_keys($paymentMethodCatalog))
        ->filter(fn (string $key) => PlatformSettings::get('payment_method_' . $key . '_enabled', $key === 'mpesa' ? '1' : '0') === '1')
        ->values();

    if ($enabledMethods->isEmpty()) {
        $enabledMethods = collect(['custom']);
    }

    $defaultMethod = PlatformSettings::get('payment_method_default', 'mpesa');
    if (! $enabledMethods->contains($defaultMethod)) {
        $defaultMethod = (string) $enabledMethods->first();
    }

    return view('cart', [
        'items' => $items,
        'subtotal' => $subtotal,
        'shipping' => $subtotal > 0 ? $shippingFeePreview : 0,
        'total' => $subtotal > 0 ? $subtotal + $shippingFeePreview : 0,
        'availablePaymentMethods' => $enabledMethods->map(fn (string $key) => [
            'key' => $key,
            'name' => $paymentMethodCatalog[$key]['name'],
            'description' => $paymentMethodCatalog[$key]['description'],
        ])->values(),
        'defaultPaymentMethod' => $defaultMethod,
        'customPaymentName' => $paymentMethodCatalog['custom']['name'],
        'customPaymentDescription' => $paymentMethodCatalog['custom']['description'],
        'hasPhysicalItems' => $hasPhysicalItems,
        'physicalVendorCount' => $physicalVendorCount,
        'customerAddresses' => $customerAddresses,
        'selectedAddressId' => $selectedAddress?->id,
        'cityForCheckout' => $cityForCheckout,
        'shippingFeeByCity' => gtb_shipping_city_fee_map(),
        'defaultShippingFee' => gtb_shipping_fee_for_city(null),
        'eligiblePickupLocations' => $eligiblePickupLocations,
        'matchingPickupLocations' => $matchingPickupLocations,
        'fulfillmentMethod' => $fulfillmentMethod,
    ]);
})->name('cart.index');

Route::post('/cart/add', function (Request $request) {
    $validated = $request->validate([
        'slug' => ['required', 'string'],
        'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        'selected_variations' => ['nullable', 'array'],
        'selected_variations_json' => ['nullable', 'string'],
        'redirect' => ['nullable', 'string'],
    ]);

    $product = MarketplaceCatalog::findBySlug($validated['slug']);
    abort_unless($product, 404);
    $canonicalSlug = (string) ($product['slug'] ?? $validated['slug']);

    $quantity = $validated['quantity'] ?? 1;

    $selectedVariationsInput = is_array($validated['selected_variations'] ?? null)
        ? $validated['selected_variations']
        : [];

    if (empty($selectedVariationsInput) && ! empty($validated['selected_variations_json'])) {
        $decoded = json_decode((string) $validated['selected_variations_json'], true);
        if (is_array($decoded)) {
            $selectedVariationsInput = $decoded;
        }
    }

    $allowedOptions = collect((array) ($product['variation_options'] ?? []))
        ->map(function ($option) {
            $title = trim((string) ($option['title'] ?? ''));
            $items = collect((array) ($option['items'] ?? []))
                ->map(fn ($item) => trim((string) $item))
                ->filter()
                ->values()
                ->all();

            if ($title === '' || empty($items)) {
                return null;
            }

            return [
                'title' => $title,
                'items' => $items,
            ];
        })
        ->filter()
        ->values();

    $selectedVariations = [];
    $missingVariationTitles = [];

    foreach ($allowedOptions as $option) {
        $title = (string) $option['title'];
        $selectedValue = trim((string) ($selectedVariationsInput[$title] ?? ''));

        if ($selectedValue === '') {
            $missingVariationTitles[] = $title;
            continue;
        }

        if (! in_array($selectedValue, (array) $option['items'], true)) {
            return back()->withErrors([
                'selected_variations' => 'Invalid variation selection for ' . $title . '.',
            ])->withInput();
        }

        $selectedVariations[$title] = $selectedValue;
    }

    if (! empty($missingVariationTitles)) {
        return back()->withErrors([
            'selected_variations' => 'Please select: ' . implode(', ', $missingVariationTitles) . '.',
        ])->withInput();
    }

    ksort($selectedVariations);
    $variationHash = empty($selectedVariations)
        ? ''
        : sha1(json_encode($selectedVariations, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    if ($request->user()) {
        $cartLookup = [
            'user_id' => $request->user()->id,
            'slug' => $canonicalSlug,
        ];

        if (Schema::hasColumn('user_cart_items', 'variation_hash')) {
            $cartLookup['variation_hash'] = $variationHash;
        }

        $cartItem = UserCartItem::query()->firstOrNew($cartLookup);

        if (Schema::hasColumn('user_cart_items', 'selected_variations')) {
            $cartItem->selected_variations = $selectedVariations;
        }

        if ((string) ($product['product_type'] ?? '') === 'event_ticket') {
            $maxPerOrder = (int) ($product['ticket_max_per_order'] ?? 0);
            $existingQty = (int) ($cartItem->quantity ?? 0);
            if ($maxPerOrder > 0 && ($existingQty + $quantity) > $maxPerOrder) {
                return back()->withErrors([
                    'quantity' => 'Maximum ' . $maxPerOrder . ' tickets allowed for this ticket type in one order.',
                ])->withInput();
            }
        }

        $cartItem->quantity = ((int) $cartItem->quantity ?: 0) + $quantity;
        $cartItem->save();
        $cartCount = (int) UserCartItem::query()->where('user_id', $request->user()->id)->sum('quantity');
    } else {
        $cart = (array) session('cart', []);
        $lineKey = gtb_cart_line_key($canonicalSlug, $variationHash);
        $existing = $cart[$lineKey] ?? [
            'slug' => $canonicalSlug,
            'variation_hash' => $variationHash,
            'selected_variations' => $selectedVariations,
            'quantity' => 0,
        ];

        if (! is_array($existing)) {
            $existing = [
                'slug' => $canonicalSlug,
                'variation_hash' => $variationHash,
                'selected_variations' => $selectedVariations,
                'quantity' => (int) $existing,
            ];
        }

        if ((string) ($product['product_type'] ?? '') === 'event_ticket') {
            $maxPerOrder = (int) ($product['ticket_max_per_order'] ?? 0);
            $existingQty = (int) ($existing['quantity'] ?? 0);
            if ($maxPerOrder > 0 && ($existingQty + $quantity) > $maxPerOrder) {
                return back()->withErrors([
                    'quantity' => 'Maximum ' . $maxPerOrder . ' tickets allowed for this ticket type in one order.',
                ])->withInput();
            }
        }

        $existing['quantity'] = max(1, ((int) ($existing['quantity'] ?? 0)) + $quantity);
        $existing['selected_variations'] = $selectedVariations;
        $existing['variation_hash'] = $variationHash;
        $cart[$lineKey] = $existing;
        session(['cart' => $cart]);
        $cartCount = gtb_cart_total_quantity(gtb_cart_normalize_lines($cart));
    }

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success' => true,
            'count' => $cartCount,
            'message' => 'Product added to cart.',
        ]);
    }

    if (($validated['redirect'] ?? '') === 'cart') {
        return redirect()->route('cart.index')->with('success', 'Product added to cart.');
    }

    return back()->with('success', 'Product added to cart.');
})->name('cart.add');

Route::post('/cart/update', function (Request $request) {
    $validated = $request->validate([
        'cart_key' => ['nullable', 'string'],
        'slug' => ['nullable', 'string'],
        'quantity' => ['required', 'integer', 'min:1', 'max:20'],
    ]);

    $cartKey = (string) ($validated['cart_key'] ?? '');
    $cartIdentity = $cartKey !== '' ? gtb_parse_cart_key($cartKey) : [
        'slug' => (string) ($validated['slug'] ?? ''),
        'variation_hash' => '',
    ];

    if ($cartIdentity['slug'] === '') {
        return back();
    }

    if ($request->user()) {
        $query = UserCartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('slug', $cartIdentity['slug']);

        if (Schema::hasColumn('user_cart_items', 'variation_hash')) {
            $query->where('variation_hash', (string) ($cartIdentity['variation_hash'] ?? ''));
        }

        $item = $query->first();
        if (! $item) {
            return back();
        }

        $item->update([
            'quantity' => $validated['quantity'],
        ]);
    } else {
        $cart = (array) session('cart', []);
        $lineKey = $cartKey !== '' ? $cartKey : gtb_cart_line_key($cartIdentity['slug'], (string) ($cartIdentity['variation_hash'] ?? ''));

        if (! array_key_exists($lineKey, $cart)) {
            return back();
        }

        if (is_array($cart[$lineKey])) {
            $cart[$lineKey]['quantity'] = $validated['quantity'];
        } else {
            $cart[$lineKey] = [
                'slug' => $cartIdentity['slug'],
                'variation_hash' => (string) ($cartIdentity['variation_hash'] ?? ''),
                'selected_variations' => [],
                'quantity' => $validated['quantity'],
            ];
        }

        session(['cart' => $cart]);
    }

    return back()->with('success', 'Cart updated.');
})->name('cart.update');

Route::post('/cart/remove', function (Request $request) {
    $validated = $request->validate([
        'cart_key' => ['nullable', 'string'],
        'slug' => ['nullable', 'string'],
    ]);

    $cartKey = (string) ($validated['cart_key'] ?? '');
    $cartIdentity = $cartKey !== '' ? gtb_parse_cart_key($cartKey) : [
        'slug' => (string) ($validated['slug'] ?? ''),
        'variation_hash' => '',
    ];

    if ($cartIdentity['slug'] === '') {
        return back();
    }

    if ($request->user()) {
        $query = UserCartItem::query()
            ->where('user_id', $request->user()->id)
            ->where('slug', $cartIdentity['slug']);

        if (Schema::hasColumn('user_cart_items', 'variation_hash')) {
            $query->where('variation_hash', (string) ($cartIdentity['variation_hash'] ?? ''));
        }

        $query->delete();
    } else {
        $cart = (array) session('cart', []);
        $lineKey = $cartKey !== '' ? $cartKey : gtb_cart_line_key($cartIdentity['slug'], (string) ($cartIdentity['variation_hash'] ?? ''));
        unset($cart[$lineKey]);
        session(['cart' => $cart]);
    }

    return back()->with('success', 'Item removed from cart.');
})->name('cart.remove');

Route::post('/checkout', function (Request $request) {
    $validated = $request->validate([
        'customer_name' => ['required', 'string', 'max:255'],
        'customer_email' => ['nullable', 'email', 'max:255'],
        'payment_method' => ['required', Rule::in(['mpesa', 'custom'])],
        'mpesa_phone' => ['nullable', 'string', 'max:20'],
        'fulfillment_method' => ['nullable', Rule::in(['pickup', 'delivery'])],
        'address_id' => ['nullable', 'integer'],
        'delivery_city' => ['nullable', 'string', 'max:120'],
        'delivery_address_line_1' => ['nullable', 'string', 'max:255'],
        'delivery_address_line_2' => ['nullable', 'string', 'max:255'],
        'pickup_location_id' => ['nullable', 'integer'],
        'terms_consent' => ['accepted'],
    ]);

    $enabledMethods = collect(['mpesa', 'custom'])
        ->filter(fn (string $key) => PlatformSettings::get('payment_method_' . $key . '_enabled', $key === 'mpesa' ? '1' : '0') === '1')
        ->values()
        ->all();

    if (! in_array($validated['payment_method'], $enabledMethods, true)) {
        return back()->withErrors([
            'payment_method' => 'Selected payment method is currently disabled.',
        ])->withInput();
    }

    if ($validated['payment_method'] === 'mpesa' && empty($validated['mpesa_phone'])) {
        return back()->withErrors([
            'mpesa_phone' => 'M-Pesa phone number is required.',
        ])->withInput();
    }

    $termsVersion = '2026-03-08';

    if ($request->user()) {
        $hasVariationHash = Schema::hasColumn('user_cart_items', 'variation_hash');
        $hasSelectedVariations = Schema::hasColumn('user_cart_items', 'selected_variations');

        $cartLines = UserCartItem::query()
            ->where('user_id', $request->user()->id)
            ->get()
            ->map(function (UserCartItem $line) use ($hasVariationHash, $hasSelectedVariations) {
                $variationHash = $hasVariationHash ? (string) ($line->variation_hash ?? '') : '';

                return [
                    'cart_key' => gtb_cart_line_key((string) $line->slug, $variationHash),
                    'slug' => (string) $line->slug,
                    'quantity' => max(1, (int) $line->quantity),
                    'variation_hash' => $variationHash,
                    'selected_variations' => $hasSelectedVariations && is_array($line->selected_variations)
                        ? $line->selected_variations
                        : [],
                ];
            })
            ->values()
            ->all();
    } else {
        $cartLines = gtb_cart_normalize_lines((array) session('cart', []));
    }

    if (empty($cartLines)) {
        return redirect()->route('cart.index')->withErrors([
            'checkout' => 'Your cart is empty.',
        ]);
    }

    $resolvedCartItems = [];
    $physicalVendorIds = [];

    foreach ($cartLines as $cartLine) {
        $slug = (string) ($cartLine['slug'] ?? '');
        $quantity = max(1, (int) ($cartLine['quantity'] ?? 1));
        $selectedVariations = is_array($cartLine['selected_variations'] ?? null) ? $cartLine['selected_variations'] : [];
        $product = MarketplaceCatalog::findBySlug($slug);

        if (! $product || ($product['source'] ?? null) !== 'vendor') {
            continue;
        }

        $vendorProductId = (int) ($product['vendor_product_id'] ?? 0);
        if ($vendorProductId < 1) {
            continue;
        }

        $vendorProduct = VendorProduct::query()->find($vendorProductId);
        if (! $vendorProduct) {
            continue;
        }

        $productType = (string) ($vendorProduct->product_type ?: 'physical');
        $isPhysical = in_array($productType, ['physical', 'both'], true);

        if ($isPhysical) {
            $physicalVendorIds[] = (int) $vendorProduct->user_id;
        }

        $resolvedCartItems[] = [
            'vendorProduct' => $vendorProduct,
            'quantity' => $quantity,
            'selected_variations' => $selectedVariations,
            'product_type' => $productType,
            'is_physical' => $isPhysical,
        ];
    }

    if (empty($resolvedCartItems)) {
        return redirect()->route('cart.index')->withErrors([
            'checkout' => 'No vendor orders were created. Some items may be unavailable.',
        ]);
    }

    $physicalVendorIds = array_values(array_filter(array_unique($physicalVendorIds), fn (int $id) => $id > 0));
    $hasPhysicalItems = ! empty($physicalVendorIds);

    $selectedAddress = null;
    if ($request->user()) {
        $requestedAddressId = (int) ($validated['address_id'] ?? 0);
        if ($requestedAddressId > 0) {
            $selectedAddress = CustomerAddress::query()
                ->where('user_id', $request->user()->id)
                ->where('id', $requestedAddressId)
                ->first();

            if (! $selectedAddress) {
                return back()->withErrors([
                    'address_id' => 'Selected address was not found in your account.',
                ])->withInput();
            }
        } else {
            $selectedAddress = CustomerAddress::query()
                ->where('user_id', $request->user()->id)
                ->orderByDesc('is_default')
                ->latest('id')
                ->first();
        }
    }

    $fulfillmentMethod = (string) ($validated['fulfillment_method'] ?? '');
    $deliveryCity = trim((string) ($validated['delivery_city'] ?? ''));
    if ($deliveryCity === '' && $selectedAddress) {
        $deliveryCity = trim((string) $selectedAddress->city);
    }

    $shippingFeeAmount = 0;
    $matchedPickupLocation = null;

    if ($hasPhysicalItems) {
        if (! in_array($fulfillmentMethod, ['pickup', 'delivery'], true)) {
            return back()->withErrors([
                'fulfillment_method' => 'Choose pickup or delivery for physical products.',
            ])->withInput();
        }

        if ($deliveryCity === '') {
            return back()->withErrors([
                'delivery_city' => 'Enter/select your city so we can match pickup locations and shipping rates.',
            ])->withInput();
        }

        if ($fulfillmentMethod === 'pickup') {
            $eligiblePickupLocations = gtb_resolve_checkout_pickup_locations($physicalVendorIds, $deliveryCity);
            $pickupLocationId = (int) ($validated['pickup_location_id'] ?? 0);

            $matchedPickupLocation = $eligiblePickupLocations->firstWhere('id', $pickupLocationId);
            if (! $matchedPickupLocation) {
                return back()->withErrors([
                    'pickup_location_id' => 'Select a pickup location that matches your city.',
                ])->withInput();
            }
        }

        if ($fulfillmentMethod === 'delivery') {
            $cityFee = gtb_shipping_fee_for_city($deliveryCity);
            if ($cityFee === null) {
                return back()->withErrors([
                    'delivery_city' => 'No shipping fee has been configured for this city yet. Contact support or choose pickup.',
                ])->withInput();
            }

            $shippingFeeAmount = (int) $cityFee;
        }
    }

    $ticketService = app(EventTicketService::class);
    $createdOrders = 0;
    $createdOrderIds = [];
    $shippingFeeRemaining = $shippingFeeAmount;

    DB::transaction(function () use (&$createdOrders, &$createdOrderIds, &$shippingFeeRemaining, $resolvedCartItems, $validated, $termsVersion, $ticketService, $hasPhysicalItems, $fulfillmentMethod, $deliveryCity, $selectedAddress, $matchedPickupLocation) {
        foreach ($resolvedCartItems as $cartItem) {
            $vendorProduct = $cartItem['vendorProduct'];
            $quantity = (int) $cartItem['quantity'];
            $selectedVariations = (array) ($cartItem['selected_variations'] ?? []);

            if ((string) $vendorProduct->product_type === 'event_ticket') {
                $maxPerOrder = (int) ($vendorProduct->ticket_max_per_order ?? 0);
                if ($maxPerOrder > 0 && $quantity > $maxPerOrder) {
                    continue;
                }
            }

            $lineTotal = (int) $vendorProduct->price * $quantity;
            $shippingForOrder = 0;
            if ((bool) ($cartItem['is_physical'] ?? false) && $shippingFeeRemaining > 0) {
                $shippingForOrder = $shippingFeeRemaining;
                $shippingFeeRemaining = 0;
            }

            $notes = 'Placed via customer checkout flow (' . strtoupper($validated['payment_method']) . ').';
            if ($hasPhysicalItems) {
                if ($fulfillmentMethod === 'pickup') {
                    $notes .= ' Fulfillment: pickup at ' . ($matchedPickupLocation?->name ?? 'selected location') . ' (' . $deliveryCity . ').';
                } elseif ($fulfillmentMethod === 'delivery') {
                    $notes .= ' Fulfillment: delivery to city ' . $deliveryCity . ' (shipping fee Ksh ' . number_format((int) ($shippingForOrder > 0 ? $shippingForOrder : 0)) . ').';
                }
            }

            $order = VendorOrder::query()->create([
                'user_id' => $vendorProduct->user_id,
                'customer_user_id' => Auth::id(),
                'vendor_product_id' => $vendorProduct->id,
                'order_number' => 'ORD-' . strtoupper(Str::random(8)),
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'quantity' => $quantity,
                'unit_price' => (int) $vendorProduct->price,
                'total_amount' => $lineTotal + $shippingForOrder,
                'payment_method' => $validated['payment_method'],
                'payment_status' => $validated['payment_method'] === 'mpesa' ? 'initiating' : 'instructions_pending',
                'payment_meta' => [
                    'checkout' => [
                        'fulfillment_method' => $hasPhysicalItems ? $fulfillmentMethod : 'digital_only',
                        'delivery_city' => $hasPhysicalItems ? $deliveryCity : null,
                        'delivery_address_line_1' => $selectedAddress?->address_line_1 ?: ($validated['delivery_address_line_1'] ?? null),
                        'delivery_address_line_2' => $selectedAddress?->address_line_2 ?: ($validated['delivery_address_line_2'] ?? null),
                        'delivery_phone' => $selectedAddress?->phone,
                        'pickup_location_id' => $matchedPickupLocation?->id,
                        'pickup_location_name' => $matchedPickupLocation?->name,
                        'shipping_fee_allocated' => $shippingForOrder,
                    ],
                ],
                'selected_variations' => ! empty($selectedVariations) ? $selectedVariations : null,
                'status' => 'pending',
                'stock_deducted' => false,
                'placed_at' => now(),
                'terms_accepted_at' => now(),
                'terms_version' => $termsVersion,
                'notes' => $notes,
            ]);

            $createdOrderIds[] = $order->id;
            $ticketService->issueForOrder($order);

            $createdOrders++;
        }
    });

    if ($createdOrders < 1 || empty($createdOrderIds)) {
        return redirect()->route('cart.index')->withErrors([
            'checkout' => 'No vendor orders were created. Some items may be unavailable.',
        ]);
    }

    $createdOrderCollection = VendorOrder::query()->whereIn('id', $createdOrderIds)->get();

    if ($validated['payment_method'] === 'mpesa') {
        $mpesa = app(MpesaDarajaService::class);

        if (! $mpesa->enabled()) {
            VendorOrder::query()->whereIn('id', $createdOrderIds)->delete();

            return back()->withErrors([
                'payment_method' => 'M-Pesa is currently unavailable. Please use custom payment or contact support.',
            ])->withInput();
        }

        $totalAmount = (int) $createdOrderCollection->sum('total_amount');
        $referenceOrder = (string) ($createdOrderCollection->first()?->order_number ?? ('ORD-' . strtoupper(Str::random(8))));

        $stkResult = $mpesa->initiateStkPush(
            $totalAmount,
            (string) $validated['mpesa_phone'],
            $referenceOrder,
            'GTB Order Checkout'
        );

        if (! ($stkResult['success'] ?? false)) {
            VendorOrder::query()->whereIn('id', $createdOrderIds)->delete();

            return back()->withErrors([
                'payment_method' => (string) ($stkResult['error'] ?? 'Unable to initiate M-Pesa payment.'),
            ])->withInput();
        }

        VendorOrder::query()->whereIn('id', $createdOrderIds)->update([
            'payment_status' => 'initiated',
            'payment_reference' => (string) ($stkResult['checkout_request_id'] ?? null),
        ]);

        foreach ($createdOrderCollection as $order) {
            $meta = is_array($order->payment_meta) ? $order->payment_meta : [];
            $meta['mpesa_phone'] = $mpesa->formatPhoneNumber((string) $validated['mpesa_phone']);
            $meta['checkout_request_id'] = (string) ($stkResult['checkout_request_id'] ?? '');
            $meta['merchant_request_id'] = (string) ($stkResult['merchant_request_id'] ?? '');
            $meta['daraja_request'] = $stkResult['request'] ?? null;
            $meta['daraja_response'] = $stkResult['response'] ?? null;

            $order->update([
                'payment_meta' => $meta,
            ]);
        }
    }

    if ($request->user()) {
        UserCartItem::query()->where('user_id', $request->user()->id)->delete();
    } else {
        session()->forget('cart');
    }

    foreach ($createdOrderCollection as $order) {
        $vendor = User::query()->find($order->user_id);
        if ($vendor) {
            $vendor->notify(new VendorNewOrderNotification($order));
        }

        VendorActivity::log(
            $order->user_id,
            null,
            'order.created.checkout',
            'New order ' . $order->order_number . ' placed via checkout.',
            VendorOrder::class,
            $order->id,
            [
                'quantity' => (int) $order->quantity,
                'total_amount' => (int) $order->total_amount,
                'payment_method' => (string) $order->payment_method,
            ]
        );
    }

    if ($validated['payment_method'] === 'mpesa') {
        return redirect()->route('cart.index')->with('success', 'Order created. Complete the M-Pesa STK prompt on your phone to finalize payment.');
    }

    if (gtb_manual_mpesa_number_normalize((string) PlatformSettings::get('manual_mpesa_number', '')) !== '') {
        session(['manual_pay_orders' => $createdOrderCollection->pluck('id')->all()]);

        return redirect()->route('checkout.pay');
    }

    return redirect()->route('cart.index')->with('success', 'Order placed with custom payment instructions. Vendors have been notified.');
})->name('checkout.store');

// M-Pesa "Send Money" for orders placed with the manual (custom) method.
// The number is a platform setting and is only shown here, to the buyer of the order:
// right after checkout (session) or from their own orders list (signed in).
$gtbManualPayOrders = function (Request $request) {
    $ids = collect((array) session('manual_pay_orders', []))->map(fn ($id) => (int) $id);

    if ($request->filled('order') && $request->user()) {
        $ids = VendorOrder::query()
            ->where('customer_user_id', $request->user()->id)
            ->where('order_number', (string) $request->query('order'))
            ->pluck('id');
    }

    return VendorOrder::query()
        ->whereIn('id', $ids->all())
        ->where('payment_method', 'custom')
        ->with('product')
        ->get();
};

Route::get('/checkout/pay', function (Request $request) use ($gtbManualPayOrders) {
    $orders = $gtbManualPayOrders($request);
    $number = gtb_manual_mpesa_number_normalize((string) PlatformSettings::get('manual_mpesa_number', ''));
    abort_if($orders->isEmpty() || $number === '', 404);

    return response()
        ->view('checkout-pay', [
            'orders' => $orders,
            'total' => (int) $orders->sum('total_amount'),
            'reference' => (string) $orders->first()->order_number,
            'number' => $number,
            'numberDisplay' => substr($number, 0, 4) . ' ' . substr($number, 4, 3) . ' ' . substr($number, 7),
            'submittedCode' => $orders->pluck('payment_reference')->filter()->first(),
            'orderQuery' => $request->filled('order') ? (string) $request->query('order') : null,
        ])
        ->header('Cache-Control', 'no-store, private')
        ->header('X-Robots-Tag', 'noindex');
})->name('checkout.pay');

Route::post('/checkout/pay', function (Request $request) use ($gtbManualPayOrders) {
    $request->merge(['mpesa_code' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('mpesa_code')))]);
    $validated = $request->validate([
        'mpesa_code' => ['required', 'regex:/^[A-Z0-9]{10}$/'],
    ], [
        'mpesa_code.regex' => 'That doesn\'t look like an M-Pesa code. It is 10 letters and numbers, like SLK4ABC123.',
    ]);

    $orders = $gtbManualPayOrders($request);
    abort_if($orders->isEmpty(), 404);

    foreach ($orders as $order) {
        if ($order->payment_status === 'paid') {
            continue;
        }

        $order->update([
            'payment_reference' => $validated['mpesa_code'],
            'payment_status' => 'code_submitted',
            'payment_meta' => array_merge((array) ($order->payment_meta ?? []), [
                'manual_mpesa_code' => $validated['mpesa_code'],
                'manual_mpesa_code_at' => now()->toIso8601String(),
            ]),
        ]);

        VendorActivity::log(
            $order->user_id,
            null,
            'order.manual_mpesa_code',
            'Buyer sent M-Pesa code ' . $validated['mpesa_code'] . ' for ' . $order->order_number . '. Check it in M-Pesa, then mark the order paid.',
            VendorOrder::class,
            $order->id,
            ['total_amount' => (int) $order->total_amount]
        );
    }

    return redirect()->route('checkout.pay', array_filter(['order' => $request->query('order')]))
        ->with('success', 'Thanks! We got your M-Pesa code and will confirm your order shortly.');
})->middleware('throttle:6,10')->name('checkout.pay.submit');

Route::post('/payments/mpesa/callback', function (Request $request) {
    $payload = $request->json()->all();

    $callback = data_get($payload, 'Body.stkCallback', []);
    $checkoutRequestId = (string) data_get($callback, 'CheckoutRequestID', '');
    $resultCode = (int) data_get($callback, 'ResultCode', -1);
    $resultDesc = (string) data_get($callback, 'ResultDesc', 'No response description');

    if ($checkoutRequestId === '') {
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Ignored: Missing checkout request ID',
        ]);
    }

    $metadataItems = collect((array) data_get($callback, 'CallbackMetadata.Item', []))->keyBy('Name');

    $receipt = data_get($metadataItems->get('MpesaReceiptNumber', []), 'Value');
    $paidAmount = (int) data_get($metadataItems->get('Amount', []), 'Value', 0);
    $phone = data_get($metadataItems->get('PhoneNumber', []), 'Value');
    $transactionDate = data_get($metadataItems->get('TransactionDate', []), 'Value');

    $orders = VendorOrder::query()
        ->where('payment_method', 'mpesa')
        ->where(function ($query) use ($checkoutRequestId) {
            $query->where('payment_reference', $checkoutRequestId)
                ->orWhere('payment_meta->checkout_request_id', $checkoutRequestId);
        })
        ->get();

    foreach ($orders as $order) {
        $meta = is_array($order->payment_meta) ? $order->payment_meta : [];

        $meta['callback'] = $payload;
        $meta['result_code'] = $resultCode;
        $meta['result_desc'] = $resultDesc;
        $meta['receipt_number'] = $receipt;
        $meta['mpesa_receipt_number'] = $receipt;
        $meta['paid_amount'] = $paidAmount;
        $meta['phone'] = $phone;
        $meta['transaction_date'] = $transactionDate;

        if ($resultCode === 0) {
            $order->update([
                'notes' => trim((string) $order->notes . ' | M-Pesa callback: ' . $resultDesc),
                'payment_meta' => $meta,
                'payment_reference' => $receipt ?: ((string) ($order->payment_reference ?: $checkoutRequestId)),
            ]);

            gtb_mark_order_paid_and_notify($order->fresh(), $payload);
        } else {
            $order->update([
                'payment_status' => 'failed',
                'status' => 'pending',
                'notes' => trim((string) $order->notes . ' | M-Pesa callback: ' . $resultDesc),
                'payment_meta' => $meta,
                'payment_reference' => (string) ($order->payment_reference ?: $checkoutRequestId),
            ]);
        }
    }

    return response()->json([
        'ResultCode' => 0,
        'ResultDesc' => 'Accepted',
    ]);
})->name('payments.mpesa.callback');

Route::post('/payments/mpesa/b2c/result', function (Request $request) {
    $payload = $request->json()->all();

    $originatorConversationId = (string) data_get($payload, 'Result.OriginatorConversationID', '');
    $conversationId = (string) data_get($payload, 'Result.ConversationID', '');
    $resultCode = (int) data_get($payload, 'Result.ResultCode', -1);
    $resultDesc = (string) data_get($payload, 'Result.ResultDesc', 'No response description');

    if ($originatorConversationId === '' && $conversationId === '') {
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Ignored: Missing conversation IDs',
        ]);
    }

    $withdrawal = VendorWithdrawalRequest::query()
        ->where(function ($query) use ($originatorConversationId, $conversationId) {
            if ($originatorConversationId !== '') {
                $query->orWhere('mpesa_originator_conversation_id', $originatorConversationId);
            }
            if ($conversationId !== '') {
                $query->orWhere('mpesa_conversation_id', $conversationId);
            }
        })
        ->first();

    if (! $withdrawal) {
        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted',
        ]);
    }

    $params = collect((array) data_get($payload, 'Result.ResultParameters.ResultParameter', []))
        ->mapWithKeys(fn ($item) => [(string) data_get($item, 'Key') => data_get($item, 'Value')]);

    $transactionReceipt = (string) ($params->get('TransactionReceipt') ?: data_get($payload, 'Result.TransactionID', ''));
    $timeline = is_array($withdrawal->status_timeline) ? $withdrawal->status_timeline : [];
    $timeline[] = [
        'status' => $resultCode === 0 ? 'approved' : 'rejected',
        'at' => now()->toISOString(),
        'reference' => $transactionReceipt !== '' ? $transactionReceipt : null,
        'conversation_id' => $conversationId !== '' ? $conversationId : null,
        'originator_conversation_id' => $originatorConversationId !== '' ? $originatorConversationId : null,
        'result_code' => $resultCode,
        'result_desc' => $resultDesc,
    ];

    if ($resultCode === 0) {
        $withdrawal->update([
            'status' => 'approved',
            'payout_reference' => $transactionReceipt !== '' ? $transactionReceipt : $withdrawal->payout_reference,
            'payout_sent_at' => $withdrawal->payout_sent_at ?: now(),
            'rejection_reason' => null,
            'mpesa_result_code' => $resultCode,
            'mpesa_result_desc' => $resultDesc,
            'status_timeline' => $timeline,
            'processed_at' => now(),
        ]);
    } else {
        $withdrawal->update([
            'status' => 'rejected',
            'rejection_reason' => 'M-Pesa B2C failed: ' . $resultDesc,
            'mpesa_result_code' => $resultCode,
            'mpesa_result_desc' => $resultDesc,
            'status_timeline' => $timeline,
            'processed_at' => now(),
        ]);
    }

    $vendor = User::query()->find($withdrawal->user_id);
    if ($vendor) {
        $vendor->notify(new VendorWithdrawalStatusNotification($withdrawal->fresh()));
    }

    return response()->json([
        'ResultCode' => 0,
        'ResultDesc' => 'Accepted',
    ]);
})->name('payments.mpesa.b2c.result');

Route::post('/payments/mpesa/b2c/timeout', function (Request $request) {
    $payload = $request->json()->all();

    $originatorConversationId = (string) data_get($payload, 'Result.OriginatorConversationID', '');
    $conversationId = (string) data_get($payload, 'Result.ConversationID', '');
    $resultDesc = (string) data_get($payload, 'Result.ResultDesc', 'Timeout callback received.');

    $withdrawal = VendorWithdrawalRequest::query()
        ->where(function ($query) use ($originatorConversationId, $conversationId) {
            if ($originatorConversationId !== '') {
                $query->orWhere('mpesa_originator_conversation_id', $originatorConversationId);
            }
            if ($conversationId !== '') {
                $query->orWhere('mpesa_conversation_id', $conversationId);
            }
        })
        ->first();

    if ($withdrawal) {
        $timeline = is_array($withdrawal->status_timeline) ? $withdrawal->status_timeline : [];
        $timeline[] = [
            'status' => 'rejected',
            'at' => now()->toISOString(),
            'reason' => 'M-Pesa B2C timeout: ' . $resultDesc,
            'conversation_id' => $conversationId !== '' ? $conversationId : null,
            'originator_conversation_id' => $originatorConversationId !== '' ? $originatorConversationId : null,
        ];

        $withdrawal->update([
            'status' => 'rejected',
            'rejection_reason' => 'M-Pesa B2C timeout: ' . $resultDesc,
            'mpesa_result_desc' => $resultDesc,
            'status_timeline' => $timeline,
            'processed_at' => now(),
        ]);

        $vendor = User::query()->find($withdrawal->user_id);
        if ($vendor) {
            $vendor->notify(new VendorWithdrawalStatusNotification($withdrawal->fresh()));
        }
    }

    return response()->json([
        'ResultCode' => 0,
        'ResultDesc' => 'Accepted',
    ]);
})->name('payments.mpesa.b2c.timeout');

Route::get('/account', function (Request $request) {
    if (! $request->user()) {
        return redirect()->guest(route('login', ['next' => 'account']));
    }

    $user = $request->user();
    $role = (string) $user->role;

    if ($role === 'superadmin') {
        return redirect()->route('superadmin.dashboard');
    }

    if ($role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($role === 'vendor') {
        if (! $user->vendor_approved_at) {
            return redirect()->route('vendor.pending');
        }

        return redirect()->route('vendor.dashboard');
    }

    if ($role === 'customer') {
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->route('customer.account');
    }

    return redirect()->route('login');
})->name('account');

// Sign in with Glad To Build (TrendSync / hub account). The page reads a token the
// hub may pass in the URL fragment; the form posts the token, which the server
// verifies with Supabase before signing the person in.
Route::get('/auth/gladtobuild', function () {
    return view('auth.gladtobuild');
})->name('gladtobuild.handoff');

Route::post('/auth/gladtobuild', function (Request $request, \App\Services\GladToBuildAuth $gtb) {
    $request->validate(['access_token' => ['required', 'string', 'max:4096']]);

    $account = $gtb->lookup((string) $request->input('access_token'));

    if (! $account) {
        return redirect()->route('login')->withErrors([
            'email' => 'Could not confirm that Glad To Build account. Check the email is confirmed and try again.',
        ]);
    }

    $user = $gtb->syncUser($account);

    if (! $user->is_active) {
        return redirect()->route('login')->withErrors([
            'email' => 'This account is deactivated. Please contact support.',
        ]);
    }

    $user->update([
        'last_login_at' => now(),
        'last_login_ip' => (string) $request->ip(),
        'last_login_user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
    ]);

    Auth::login($user, true);
    $request->session()->regenerate();

    return redirect()->route('account');
})->middleware('throttle:10,1')->name('gladtobuild.login');

Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        $socialProviders = collect(['google', 'twitter'])
            ->map(function (string $provider) {
                return [
                    'key' => $provider,
                    'label' => ucfirst($provider),
                    'enabled' => PlatformSettings::get('social_' . $provider . '_enabled', '0') === '1',
                ];
            })
            ->filter(fn (array $provider) => $provider['enabled'])
            ->values();

        return view('auth.login', [
            'socialProviders' => $socialProviders,
            'gladToBuild' => app(\App\Services\GladToBuildAuth::class)->enabled(),
        ]);
    })->name('login');

    Route::get('/register', function () {
        $socialProviders = collect(['google', 'twitter'])
            ->map(function (string $provider) {
                return [
                    'key' => $provider,
                    'label' => ucfirst($provider),
                    'enabled' => PlatformSettings::get('social_' . $provider . '_enabled', '0') === '1',
                ];
            })
            ->filter(fn (array $provider) => $provider['enabled'])
            ->values();

        return view('auth.register', [
            'socialProviders' => $socialProviders,
        ]);
    })->name('register');

    Route::get('/auth/social/{provider}/redirect', function (string $provider) {
        $provider = strtolower($provider);
        abort_unless(in_array($provider, ['google', 'twitter'], true), 404);

        if (PlatformSettings::get('social_' . $provider . '_enabled', '0') !== '1') {
            return redirect()->route('login')->withErrors([
                'email' => ucfirst($provider) . ' login is currently disabled.',
            ]);
        }

        if (! class_exists('Laravel\\Socialite\\Facades\\Socialite')) {
            return redirect()->route('login')->withErrors([
                'email' => ucfirst($provider) . ' login scaffold is enabled, but Socialite is not installed yet.',
            ]);
        }

        /** @var \Laravel\Socialite\Contracts\Factory $socialite */
        $socialite = app('Laravel\\Socialite\\Contracts\\Factory');

        return $socialite->driver($provider)->redirect();
    })->name('social.redirect');

    Route::get('/auth/social/{provider}/callback', function (Request $request, string $provider) {
        $provider = strtolower($provider);
        abort_unless(in_array($provider, ['google', 'twitter'], true), 404);

        if (PlatformSettings::get('social_' . $provider . '_enabled', '0') !== '1') {
            return redirect()->route('login')->withErrors([
                'email' => ucfirst($provider) . ' login is currently disabled.',
            ]);
        }

        if (! class_exists('Laravel\\Socialite\\Facades\\Socialite')) {
            return redirect()->route('login')->withErrors([
                'email' => ucfirst($provider) . ' login scaffold is enabled, but Socialite is not installed yet.',
            ]);
        }

        try {
            /** @var \Laravel\Socialite\Contracts\Factory $socialite */
            $socialite = app('Laravel\\Socialite\\Contracts\\Factory');
            $socialUser = $socialite->driver($provider)->user();
            $email = trim((string) ($socialUser->getEmail() ?? ''));

            if ($email === '') {
                return redirect()->route('login')->withErrors([
                    'email' => ucfirst($provider) . ' did not provide an email address. Please use regular signup/login.',
                ]);
            }

            $user = User::query()->where('email', $email)->first();

            if (! $user) {
                $user = User::query()->create([
                    'name' => (string) ($socialUser->getName() ?: 'GTB Customer'),
                    'email' => $email,
                    'role' => 'customer',
                    'email_verified_at' => now(),
                    'terms_accepted_at' => now(),
                    'terms_version' => '2026-03-08',
                    'last_login_at' => now(),
                    'last_login_ip' => (string) $request->ip(),
                    'last_login_user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
                    'password' => Hash::make(Str::random(32)),
                ]);
            }

            if (! $user->is_active) {
                return redirect()->route('login')->withErrors([
                    'email' => 'This account is deactivated. Please contact support.',
                ]);
            }

            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => (string) $request->ip(),
                'last_login_user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            ]);

            Auth::login($user, true);
            $request->session()->regenerate();

            return $user->role === 'customer' && ! $user->hasVerifiedEmail()
                ? redirect()->route('verification.notice')
                : redirect()->route('account');
        } catch (\Throwable $exception) {
            return redirect()->route('login')->withErrors([
                'email' => ucfirst($provider) . ' login failed. Check credentials and callback URL settings.',
            ]);
        }
    })->name('social.callback');

    Route::post('/register', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'terms_consent' => ['accepted'],
        ]);

        $termsVersion = '2026-03-08';

        $customer = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => 'customer',
            'terms_accepted_at' => now(),
            'terms_version' => $termsVersion,
            'last_login_at' => now(),
            'last_login_ip' => (string) $request->ip(),
            'last_login_user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($customer);
        $request->session()->regenerate();

        $guestCartLines = gtb_cart_normalize_lines((array) session('cart', []));
        $hasVariationHash = Schema::hasColumn('user_cart_items', 'variation_hash');
        $hasSelectedVariations = Schema::hasColumn('user_cart_items', 'selected_variations');

        foreach ($guestCartLines as $line) {
            $lookup = [
                'user_id' => $customer->id,
                'slug' => (string) ($line['slug'] ?? ''),
            ];

            if ($lookup['slug'] === '') {
                continue;
            }

            if ($hasVariationHash) {
                $lookup['variation_hash'] = (string) ($line['variation_hash'] ?? '');
            }

            $attributes = [
                'quantity' => max(1, (int) ($line['quantity'] ?? 1)),
            ];

            if ($hasSelectedVariations) {
                $attributes['selected_variations'] = is_array($line['selected_variations'] ?? null)
                    ? $line['selected_variations']
                    : [];
            }

            UserCartItem::query()->updateOrCreate($lookup, $attributes);
        }

        foreach (array_keys((array) session('wishlist', [])) as $slug) {
            UserWishlistItem::query()->updateOrCreate(
                ['user_id' => $customer->id, 'slug' => (string) $slug],
                ['slug' => (string) $slug]
            );
        }

        session()->forget(['cart', 'wishlist']);

        $customer->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('success', 'Account created. Please verify your email address to continue.');
    })->name('register.store');

    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    })->name('password.request');

    Route::post('/forgot-password', function (Request $request) {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink([
            'email' => $validated['email'],
        ]);

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors([
                'email' => __($status),
            ])->withInput();
        }

        return back()->with('success', __($status));
    })->name('password.email');

    Route::get('/reset-password/{token}', function (string $token, Request $request) {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    })->name('password.reset');

    Route::post('/reset-password', function (Request $request) {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $status = Password::reset(
            [
                'email' => $validated['email'],
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
                'token' => $validated['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'email' => [__($status)],
            ])->withInput();
        }

        return redirect()->route('login')->with('success', __($status));
    })->name('password.update');

    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Invalid credentials.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'This account is deactivated. Please contact support.',
            ])->onlyInput('email');
        }

        $user?->update([
            'last_login_at' => now(),
            'last_login_ip' => (string) $request->ip(),
            'last_login_user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);

        $guestCartLines = gtb_cart_normalize_lines((array) session('cart', []));
        $hasVariationHash = Schema::hasColumn('user_cart_items', 'variation_hash');
        $hasSelectedVariations = Schema::hasColumn('user_cart_items', 'selected_variations');

        foreach ($guestCartLines as $line) {
            $lookup = [
                'user_id' => $user->id,
                'slug' => (string) ($line['slug'] ?? ''),
            ];

            if ($lookup['slug'] === '') {
                continue;
            }

            if ($hasVariationHash) {
                $lookup['variation_hash'] = (string) ($line['variation_hash'] ?? '');
            }

            $attributes = [
                'quantity' => max(1, (int) ($line['quantity'] ?? 1)),
            ];

            if ($hasSelectedVariations) {
                $attributes['selected_variations'] = is_array($line['selected_variations'] ?? null)
                    ? $line['selected_variations']
                    : [];
            }

            UserCartItem::query()->updateOrCreate($lookup, $attributes);
        }

        foreach (array_keys((array) session('wishlist', [])) as $slug) {
            UserWishlistItem::query()->updateOrCreate(
                ['user_id' => $user->id, 'slug' => (string) $slug],
                ['slug' => (string) $slug]
            );
        }

        session()->forget(['cart', 'wishlist']);

        if ($user?->role === 'superadmin') {
            return redirect()->route('superadmin.dashboard');
        }

        if ($user?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->role === 'vendor') {
            if (! $user->vendor_approved_at) {
                return redirect()->route('vendor.pending');
            }

            return redirect()->intended(route('vendor.dashboard'));
        }

        if ($user?->role === 'customer' && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')->with('warning', 'Please verify your email before accessing your customer panel.');
        }

        return redirect()->route('home');
    })->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', function (Request $request) {
        if ($request->user()?->hasVerifiedEmail()) {
            return match ($request->user()?->role) {
                'customer' => redirect()->route('customer.account'),
                'vendor' => redirect()->route('vendor.profile'),
                'admin' => redirect()->route('admin.dashboard'),
                'superadmin' => redirect()->route('superadmin.dashboard'),
                default => redirect()->route('home'),
            };
        }

        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (Request $request, int $id, string $hash) {
        $user = $request->user();
        abort_unless($user && $user->id === $id, 403);

        if (! hash_equals((string) sha1($user->getEmailForVerification()), $hash)) {
            abort(403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route('customer.account')->with('success', 'Email verified successfully.');
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()?->hasVerifiedEmail()) {
            return back()->with('success', 'Your email is already verified.');
        }

        $request->user()?->sendEmailVerificationNotification();

        return back()->with('success', 'Verification link sent. Please check your email.');
    })->middleware('throttle:6,1')->name('verification.send');
});

Route::middleware(['auth', 'role:customer', 'verified'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/notifications/feed', function (Request $request) {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->map(function (DatabaseNotification $notification) {
                return [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Notification',
                    'message' => $notification->data['message'] ?? '',
                    'action_url' => $notification->data['action_url'] ?? null,
                    'action_label' => $notification->data['action_label'] ?? 'Open',
                    'read_at' => $notification->read_at?->toISOString(),
                ];
            })
            ->values();

        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'notifications' => $notifications,
        ]);
    })->name('notifications.feed');

    Route::post('/notifications/{notification}/read', function (Request $request, DatabaseNotification $notification) {
        abort_unless($notification->notifiable_id === $request->user()->id && $notification->notifiable_type === User::class, 403);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    })->name('notifications.read');

    Route::post('/notifications/read-all', function (Request $request) {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    })->name('notifications.readAll');

    Route::get('/account', function (Request $request) {
        $customerId = (int) $request->user()->id;

        $unreadSupportReplyCount = (int) DB::table('vendor_support_ticket_replies as replies')
            ->join('vendor_support_tickets as tickets', 'tickets.id', '=', 'replies.vendor_support_ticket_id')
            ->where('tickets.actor_user_id', $customerId)
            ->where('replies.sender_user_id', '!=', $customerId)
            ->where(function ($query) {
                $query->whereNull('tickets.last_customer_seen_at')
                    ->orWhereColumn('replies.created_at', '>', 'tickets.last_customer_seen_at');
            })
            ->count();

        return view('customer.account', [
            'customer' => $request->user(),
            'notifications' => $request->user()->notifications()->latest()->take(8)->get(),
            'menuCounts' => [
                'orders' => (int) VendorOrder::query()->where('customer_user_id', $customerId)->count(),
                'addresses' => (int) CustomerAddress::query()->where('user_id', $customerId)->count(),
                'payments' => (int) VendorOrder::query()
                    ->where('customer_user_id', $customerId)
                    ->whereIn('status', ['paid', 'processing', 'shipped', 'completed', 'refunded'])
                    ->count(),
                'downloads' => (int) VendorOrder::query()
                    ->where('customer_user_id', $customerId)
                    ->whereIn('status', ['paid', 'completed'])
                    ->whereNotNull('digital_download_token')
                    ->count(),
                'tickets' => (int) TicketInstance::query()->where('user_id', $customerId)->count(),
                'support_open' => (int) VendorSupportTicket::query()
                    ->where('actor_user_id', $customerId)
                    ->whereIn('status', ['open', 'pending'])
                    ->count(),
                'support_unread' => $unreadSupportReplyCount,
            ],
        ]);
    })->name('account');

    Route::put('/account', function (Request $request) {
        $customer = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $customer->id],
            'phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
        ]);

        $validated['country'] = 'Kenya';

        $customer->update($validated);

        return back()->with('success', 'Account details updated.');
    })->name('account.update');

    Route::put('/account/password', function (Request $request) {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], (string) $request->user()->password)) {
            return back()->withErrors([
                'current_password' => 'Current password is incorrect.',
            ]);
        }

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully.');
    })->name('account.password.update');

    Route::put('/account/logout-other-devices', function (Request $request) {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['current_password'], (string) $request->user()->password)) {
            return back()->withErrors([
                'current_password' => 'Current password is incorrect.',
            ]);
        }

        Auth::logoutOtherDevices($validated['current_password']);
        $request->session()->regenerate();

        return back()->with('success', 'Logged out from other devices successfully.');
    })->name('account.logoutOtherDevices');

    Route::get('/addresses', function (Request $request) {
        $addresses = CustomerAddress::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();

        return view('customer.addresses', [
            'addresses' => $addresses,
        ]);
    })->name('addresses');

    Route::post('/addresses', function (Request $request) {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (($validated['is_default'] ?? false)) {
            CustomerAddress::query()->where('user_id', $request->user()->id)->update(['is_default' => false]);
        }

        CustomerAddress::query()->create([
            'user_id' => $request->user()->id,
            'label' => $validated['label'] ?? 'Address',
            'recipient_name' => $validated['recipient_name'],
            'phone' => $validated['phone'] ?? null,
            'address_line_1' => $validated['address_line_1'],
            'address_line_2' => $validated['address_line_2'] ?? null,
            'city' => $validated['city'],
            'country' => 'Kenya',
            'is_default' => (bool) ($validated['is_default'] ?? false),
        ]);

        return back()->with('success', 'Address saved.');
    })->name('addresses.store');

    Route::post('/addresses/{address}/default', function (Request $request, CustomerAddress $address) {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 404);

        CustomerAddress::query()->where('user_id', $request->user()->id)->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Default shipping address updated.');
    })->name('addresses.default');

    Route::delete('/addresses/{address}', function (Request $request, CustomerAddress $address) {
        abort_unless((int) $address->user_id === (int) $request->user()->id, 404);

        $wasDefault = (bool) $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = CustomerAddress::query()->where('user_id', $request->user()->id)->latest('id')->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return back()->with('success', 'Address removed.');
    })->name('addresses.destroy');

    Route::get('/orders', function (Request $request) {
        $orders = VendorOrder::query()
            ->where('customer_user_id', $request->user()->id)
            ->with(['product', 'user'])
            ->latest('placed_at')
            ->latest('id')
            ->get();

        return view('customer.orders', [
            'orders' => $orders,
        ]);
        })->name('orders.index');

    Route::get('/payments', function (Request $request) {
        $payments = VendorOrder::query()
            ->where('customer_user_id', $request->user()->id)
            ->with(['product', 'user'])
            ->latest('placed_at')
            ->latest('id')
            ->get();

        return view('customer.payments', [
            'payments' => $payments,
        ]);
    })->name('payments');

    Route::get('/downloads', function (Request $request) {
        $downloads = VendorOrder::query()
            ->where('customer_user_id', $request->user()->id)
            ->whereIn('status', ['paid', 'completed'])
            ->whereNotNull('digital_download_token')
            ->with(['product', 'user'])
            ->latest('placed_at')
            ->latest('id')
            ->get();

        return view('customer.downloads', [
            'downloads' => $downloads,
        ]);
    })->name('downloads.index');

    Route::get('/tickets', function (Request $request) {
        $tickets = TicketInstance::query()
            ->with(['event', 'product', 'order'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(30);

        return view('customer.tickets', [
            'tickets' => $tickets,
        ]);
    })->name('tickets.index');

    Route::get('/downloads/{order}/{token}', function (Request $request, VendorOrder $order, string $token) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);
        abort_unless(in_array((string) $order->status, ['paid', 'completed'], true), 403);
        abort_unless(! empty($order->digital_download_token), 404);

        if (! hash_equals((string) $order->digital_download_token, (string) $token)) {
            abort(403);
        }

        if ($order->digital_download_expires_at && $order->digital_download_expires_at->isPast()) {
            return redirect()->route('customer.downloads.index')->withErrors([
                'checkout' => 'This download link has expired.',
            ]);
        }

        if ($order->digital_download_max && (int) $order->digital_download_count >= (int) $order->digital_download_max) {
            return redirect()->route('customer.downloads.index')->withErrors([
                'checkout' => 'Download limit reached for this file.',
            ]);
        }

        $order->loadMissing('product');
        $product = $order->product;

        abort_unless($product && $product->digital_file_path, 404);
        abort_unless(Storage::disk('local')->exists($product->digital_file_path), 404);

        $order->update([
            'digital_download_count' => (int) $order->digital_download_count + 1,
            'digital_download_last_at' => now(),
        ]);

        return Storage::disk('local')->download(
            $product->digital_file_path,
            $product->digital_file_name ?: ('digital-file-' . $order->order_number)
        );
    })->name('downloads.download');

    Route::get('/payments/status-feed', function (Request $request) {
        $payments = VendorOrder::query()
            ->where('customer_user_id', $request->user()->id)
            ->where('payment_method', 'mpesa')
            ->latest('id')
            ->take(100)
            ->get(['id', 'status', 'payment_status', 'payment_reference', 'updated_at']);

        return response()->json([
            'items' => $payments->map(fn (VendorOrder $order) => [
                'id' => $order->id,
                'status' => (string) $order->status,
                'payment_status' => (string) ($order->payment_status ?? 'pending'),
                'payment_reference' => (string) ($order->payment_reference ?? ''),
                'updated_at' => optional($order->updated_at)?->toISOString(),
            ])->values(),
        ]);
    })->name('payments.feed');

    Route::post('/payments/{order}/check-status', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        if ((string) $order->payment_method !== 'mpesa') {
            return back()->withErrors([
                'checkout' => 'Status checks are only available for M-Pesa orders.',
            ]);
        }

        if ((string) $order->payment_status === 'paid') {
            return back()->with('success', 'Payment already confirmed for this order.');
        }

        $meta = is_array($order->payment_meta) ? $order->payment_meta : [];
        $checkoutRequestId = (string) ($meta['checkout_request_id'] ?? $order->payment_reference ?? '');

        if ($checkoutRequestId === '') {
            return back()->withErrors([
                'checkout' => 'Unable to find the M-Pesa checkout reference for this order.',
            ]);
        }

        $result = app(MpesaDarajaService::class)->queryStkPush($checkoutRequestId);

        if (! ($result['success'] ?? false)) {
            return back()->withErrors([
                'checkout' => (string) ($result['error'] ?? 'Could not reach Safaricom at the moment. Please try again shortly.'),
            ]);
        }

        $resultCode = (int) ($result['result_code'] ?? -1);
        $resultDesc = (string) ($result['result_desc'] ?? 'No result description');

        $meta['query_response'] = $result['response'] ?? null;
        $meta['query_checked_at'] = now()->toISOString();

        if ($resultCode === 0) {
            $order->update([
                'notes' => trim((string) $order->notes . ' | M-Pesa query: ' . $resultDesc),
                'payment_meta' => $meta,
            ]);

            gtb_mark_order_paid_and_notify($order->fresh());

            return back()->with('success', 'Payment confirmed successfully.');
        }

        if (in_array($resultCode, [1, 1032, 2001], true)) {
            $order->update([
                'payment_status' => 'failed',
                'notes' => trim((string) $order->notes . ' | M-Pesa query: ' . $resultDesc),
                'payment_meta' => $meta,
            ]);

            return back()->withErrors([
                'checkout' => 'Payment was not completed: ' . $resultDesc,
            ]);
        }

        $order->update([
            'payment_status' => 'pending_confirmation',
            'notes' => trim((string) $order->notes . ' | M-Pesa query: ' . $resultDesc),
            'payment_meta' => $meta,
        ]);

        return back()->with('success', 'Payment is still pending confirmation. Please check again shortly.');
    })->name('payments.check');

    Route::get('/orders/{order}/receipt', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        $order->loadMissing(['product', 'user']);
        $html = view('customer.receipt', [
            'order' => $order,
            'customer' => $request->user(),
        ])->render();

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="receipt-' . $order->order_number . '.html"');
    })->name('orders.receipt');

    Route::get('/orders/{order}', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        $order->loadMissing(['product', 'user', 'shipment.pickupLocation']);

        $statusLabels = [
            'pending' => 'Pending',
            'paid' => 'Paid',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
        ];

        $statusFlow = ['pending', 'paid', 'processing', 'shipped', 'completed'];
        $currentStatus = (string) $order->status;
        $currentIndex = array_search($currentStatus, $statusFlow, true);

        if ($currentIndex === false) {
            $currentIndex = $currentStatus === 'refunded' ? 4 : 0;
        }

        $timeline = [];
        foreach ($statusFlow as $index => $status) {
            $state = 'pending';
            if ($index < $currentIndex) {
                $state = 'complete';
            }
            if ($index === $currentIndex && in_array($currentStatus, $statusFlow, true)) {
                $state = 'current';
            }

            $timeline[] = [
                'key' => $status,
                'label' => $statusLabels[$status],
                'state' => $state,
            ];
        }

        if (in_array($currentStatus, ['cancelled', 'refunded'], true)) {
            $timeline[] = [
                'key' => $currentStatus,
                'label' => $statusLabels[$currentStatus],
                'state' => 'current',
            ];
        }

        $shipment = $order->shipment;
        $shipmentTimeline = [];
        if ($shipment) {
            $shipmentStatusFlow = ['created', 'packed', 'dispatched', 'in_transit', 'out_for_delivery', 'delivered'];
            $shipmentStatusLabels = [
                'created' => 'Shipment Created',
                'packed' => 'Packed',
                'dispatched' => 'Dispatched',
                'in_transit' => 'In Transit',
                'out_for_delivery' => 'Out for Delivery',
                'delivered' => 'Delivered',
                'failed' => 'Delivery Failed',
                'returned' => 'Returned',
                'cancelled' => 'Shipment Cancelled',
            ];

            $shipmentStatus = (string) $shipment->status;
            $shipmentIndex = array_search($shipmentStatus, $shipmentStatusFlow, true);
            if ($shipmentIndex === false) {
                $shipmentIndex = $shipmentStatus === 'returned' ? 5 : 0;
            }

            foreach ($shipmentStatusFlow as $index => $status) {
                $state = 'pending';
                if ($index < $shipmentIndex) {
                    $state = 'complete';
                }
                if ($index === $shipmentIndex && in_array($shipmentStatus, $shipmentStatusFlow, true)) {
                    $state = 'current';
                }

                $shipmentTimeline[] = [
                    'key' => $status,
                    'label' => $shipmentStatusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)),
                    'state' => $state,
                ];
            }

            if (in_array($shipmentStatus, ['failed', 'returned', 'cancelled'], true)) {
                $shipmentTimeline[] = [
                    'key' => $shipmentStatus,
                    'label' => $shipmentStatusLabels[$shipmentStatus] ?? ucfirst(str_replace('_', ' ', $shipmentStatus)),
                    'state' => 'current',
                ];
            }
        }

        $placedAt = $order->placed_at ?: now();
        $cancelEligible = in_array($currentStatus, ['pending', 'paid', 'processing'], true) && $placedAt->greaterThanOrEqualTo(now()->subHours(24));
        $returnEligible = in_array($currentStatus, ['completed', 'shipped'], true) && $placedAt->greaterThanOrEqualTo(now()->subDays(7));
        $refundEligible = in_array($currentStatus, ['completed'], true) && $placedAt->greaterThanOrEqualTo(now()->subDays(7));

        return view('customer.order-show', [
            'order' => $order,
            'timeline' => $timeline,
            'shipment' => $shipment,
            'shipmentTimeline' => $shipmentTimeline,
            'cancelEligible' => $cancelEligible,
            'returnEligible' => $returnEligible,
            'refundEligible' => $refundEligible,
        ]);
    })->name('orders.show');

    Route::post('/orders/{order}/request/cancel', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        $placedAt = $order->placed_at ?: now();
        $currentStatus = (string) $order->status;
        $eligible = in_array($currentStatus, ['pending', 'paid', 'processing'], true) && $placedAt->greaterThanOrEqualTo(now()->subHours(24));

        if (! $eligible) {
            return back()->withErrors([
                'request_action' => 'Cancellation requests are allowed only for pending/paid/processing orders within 24 hours of placement.',
            ]);
        }

        $ticket = VendorSupportTicket::query()->create([
            'vendor_user_id' => $order->user_id,
            'actor_user_id' => $request->user()->id,
            'source' => 'order',
            'entity_id' => $order->id,
            'subject' => 'Cancellation Request · ' . $order->order_number,
            'message' => 'Customer requested order cancellation. Order #' . $order->order_number . '.',
            'status' => 'open',
            'last_customer_seen_at' => now(),
        ]);

        $vendor = User::query()->find($order->user_id);
        if ($vendor) {
            $vendor->notify(new VendorSupportTicketNotification($ticket, $order, $request->user()));
        }

        return back()->with('success', 'Cancellation request submitted.');
    })->name('orders.request.cancel');

    Route::post('/orders/{order}/request/return', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        $placedAt = $order->placed_at ?: now();
        $currentStatus = (string) $order->status;
        $eligible = in_array($currentStatus, ['completed', 'shipped'], true) && $placedAt->greaterThanOrEqualTo(now()->subDays(7));

        if (! $eligible) {
            return back()->withErrors([
                'request_action' => 'Return requests are allowed only for shipped/completed orders within 7 days.',
            ]);
        }

        $ticket = VendorSupportTicket::query()->create([
            'vendor_user_id' => $order->user_id,
            'actor_user_id' => $request->user()->id,
            'source' => 'order',
            'entity_id' => $order->id,
            'subject' => 'Return Request · ' . $order->order_number,
            'message' => 'Customer requested return for order #' . $order->order_number . '.',
            'status' => 'open',
            'last_customer_seen_at' => now(),
        ]);

        $vendor = User::query()->find($order->user_id);
        if ($vendor) {
            $vendor->notify(new VendorSupportTicketNotification($ticket, $order, $request->user()));
        }

        return back()->with('success', 'Return request submitted.');
    })->name('orders.request.return');

    Route::post('/orders/{order}/request/refund', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        $placedAt = $order->placed_at ?: now();
        $currentStatus = (string) $order->status;
        $eligible = in_array($currentStatus, ['completed'], true) && $placedAt->greaterThanOrEqualTo(now()->subDays(7));

        if (! $eligible) {
            return back()->withErrors([
                'request_action' => 'Refund requests are allowed only for completed orders within 7 days.',
            ]);
        }

        $ticket = VendorSupportTicket::query()->create([
            'vendor_user_id' => $order->user_id,
            'actor_user_id' => $request->user()->id,
            'source' => 'order',
            'entity_id' => $order->id,
            'subject' => 'Refund Request · ' . $order->order_number,
            'message' => 'Customer requested refund for order #' . $order->order_number . '.',
            'status' => 'open',
            'last_customer_seen_at' => now(),
        ]);

        $vendor = User::query()->find($order->user_id);
        if ($vendor) {
            $vendor->notify(new VendorSupportTicketNotification($ticket, $order, $request->user()));
        }

        return back()->with('success', 'Refund request submitted.');
    })->name('orders.request.refund');

    Route::get('/orders/{order}/report-issue', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        $order->loadMissing(['product', 'user']);

        $tickets = VendorSupportTicket::query()
            ->where('actor_user_id', $request->user()->id)
            ->where('source', 'order')
            ->where('entity_id', $order->id)
            ->latest('id')
            ->take(8)
            ->get();

        return view('customer.report-issue', [
            'order' => $order,
            'tickets' => $tickets,
        ]);
    })->name('support.create');

    Route::post('/orders/{order}/report-issue', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->customer_user_id === (int) $request->user()->id, 404);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket = VendorSupportTicket::query()->create([
            'vendor_user_id' => $order->user_id,
            'actor_user_id' => $request->user()->id,
            'source' => 'order',
            'entity_id' => $order->id,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'open',
            'last_customer_seen_at' => now(),
        ]);

        VendorActivity::log(
            $order->user_id,
            $request->user()->id,
            'support.ticket.created.customer',
            'Customer reported an issue for order ' . $order->order_number . '.',
            VendorSupportTicket::class,
            $ticket->id,
            [
                'source' => 'order',
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ]
        );

        $vendor = User::query()->find($order->user_id);
        if ($vendor) {
            $vendor->notify(new VendorSupportTicketNotification($ticket, $order, $request->user()));
        }

        return redirect()->route('customer.support.create', ['order' => $order->id])->with('success', 'Issue reported successfully. Our team/vendor will follow up.');
    })->name('support.store');

    Route::get('/support/inbox', function (Request $request) {
        $tickets = VendorSupportTicket::query()
            ->where('actor_user_id', $request->user()->id)
            ->with(['vendor', 'replies.sender'])
            ->latest('id')
            ->get();

        if ($tickets->isNotEmpty()) {
            VendorSupportTicket::query()
                ->whereIn('id', $tickets->pluck('id'))
                ->update(['last_customer_seen_at' => now()]);
        }

        return view('customer.support-inbox', [
            'tickets' => $tickets,
        ]);
    })->name('support.inbox');

    Route::post('/support/{ticket}/reply', function (Request $request, VendorSupportTicket $ticket) {
        abort_unless((int) $ticket->actor_user_id === (int) $request->user()->id, 404);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
        ]);

        VendorSupportTicketReply::query()->create([
            'vendor_support_ticket_id' => $ticket->id,
            'sender_user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        $updates = [
            'last_customer_seen_at' => now(),
        ];

        if ($ticket->status === 'resolved') {
            $updates['status'] = 'open';
        }

        $ticket->update($updates);

        return back()->with('success', 'Reply sent.');
    })->name('support.reply');
});

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/house-applications', function () {
        return view('superadmin.house-applications', [
            'applications' => HouseApplication::query()->latest()->paginate(30),
        ]);
    })->name('house-applications.index');

    Route::patch('/house-applications/{application}', function (Request $request, HouseApplication $application) {
        $validated = $request->validate(['status' => ['required', Rule::in(HouseApplication::STATUSES)]]);
        $application->update($validated);

        return back()->with('success', 'Application updated.');
    })->name('house-applications.update');

    Route::get('/dashboard', function () {
        $admins = User::query()->where('role', 'admin')->orderBy('name')->get();
        $vendors = User::query()->where('role', 'vendor')->orderByDesc('created_at')->get();
        $approvedVendorsCount = (int) $vendors->whereNotNull('vendor_approved_at')->count();

        $commissionMode = PlatformSettings::get('commission_mode', 'per_sale');
        $commissionValue = (float) PlatformSettings::get('commission_value', '10');
        $supportStatusNotifyThrottleMinutes = (int) PlatformSettings::get('support_status_notify_throttle_minutes', '5');

        $billableStatuses = ['paid', 'processing', 'shipped', 'completed'];

        $grossRevenueAllTime = (int) VendorOrder::query()
            ->whereIn('status', $billableStatuses)
            ->sum('total_amount');

        $grossRevenueThisMonth = (int) VendorOrder::query()
            ->whereIn('status', $billableStatuses)
            ->whereBetween('placed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total_amount');

        $ordersThisMonth = (int) VendorOrder::query()
            ->whereBetween('placed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $commissionThisMonth = $commissionMode === 'per_sale'
            ? (int) round($grossRevenueThisMonth * ($commissionValue / 100))
            : (int) round($approvedVendorsCount * $commissionValue);

        $commissionProjectionAnnual = $commissionMode === 'per_sale'
            ? (int) round($commissionThisMonth * 12)
            : (int) round($approvedVendorsCount * $commissionValue * 12);

        $monthlySeries = collect(range(5, 0))->map(function (int $offset) use ($billableStatuses, $commissionMode, $commissionValue, $approvedVendorsCount) {
            $monthStart = now()->startOfMonth()->subMonths($offset);
            $monthEnd = $monthStart->copy()->endOfMonth();

            $monthRevenue = (int) VendorOrder::query()
                ->whereIn('status', $billableStatuses)
                ->whereBetween('placed_at', [$monthStart, $monthEnd])
                ->sum('total_amount');

            $monthOrders = (int) VendorOrder::query()
                ->whereBetween('placed_at', [$monthStart, $monthEnd])
                ->count();

            $monthCommission = $commissionMode === 'per_sale'
                ? (int) round($monthRevenue * ($commissionValue / 100))
                : (int) round($approvedVendorsCount * $commissionValue);

            return [
                'label' => $monthStart->format('M'),
                'revenue' => $monthRevenue,
                'orders' => $monthOrders,
                'commission' => $monthCommission,
            ];
        })->values();

        $orderStatusCounts = VendorOrder::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusSummary = collect(['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'refunded'])
            ->map(fn (string $status) => [
                'status' => $status,
                'count' => (int) ($orderStatusCounts[$status] ?? 0),
            ])
            ->values();

        $topVendorsByRevenue = User::query()
            ->where('role', 'vendor')
            ->withSum(['vendorOrders as revenue_total' => fn ($query) => $query->whereIn('status', $billableStatuses)], 'total_amount')
            ->withCount('vendorOrders')
            ->orderByDesc('revenue_total')
            ->take(5)
            ->get();

        return view('superadmin.dashboard', [
            'admins' => $admins,
            'vendors' => $vendors,
            'commissionMode' => $commissionMode,
            'commissionValue' => $commissionValue,
            'supportStatusNotifyThrottleMinutes' => $supportStatusNotifyThrottleMinutes,
            'grossRevenueAllTime' => $grossRevenueAllTime,
            'grossRevenueThisMonth' => $grossRevenueThisMonth,
            'ordersThisMonth' => $ordersThisMonth,
            'commissionThisMonth' => $commissionThisMonth,
            'commissionProjectionAnnual' => $commissionProjectionAnnual,
            'monthlySeries' => $monthlySeries,
            'statusSummary' => $statusSummary,
            'topVendorsByRevenue' => $topVendorsByRevenue,
            'kpis' => [
                'admins' => (int) User::query()->where('role', 'admin')->count(),
                'vendors' => (int) User::query()->where('role', 'vendor')->count(),
                'customers' => (int) User::query()->where('role', 'customer')->count(),
                'orders' => (int) VendorOrder::query()->count(),
                'open_tickets' => (int) VendorSupportTicket::query()->whereIn('status', ['open', 'pending'])->count(),
            ],
        ]);
    })->name('dashboard');

    Route::get('/admins', function () {
        $admins = User::query()
            ->where('role', 'admin')
            ->orderBy('name')
            ->get();

        return view('superadmin.admins', [
            'admins' => $admins,
        ]);
    })->name('admins.index');

    Route::get('/users', function (Request $request) {
        $queryText = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', 'all');

        $users = User::query()
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where(function ($inner) use ($queryText) {
                    $inner->where('name', 'like', '%' . $queryText . '%')
                        ->orWhere('email', 'like', '%' . $queryText . '%')
                        ->orWhere('phone', 'like', '%' . $queryText . '%')
                        ->orWhere('vendor_store_name', 'like', '%' . $queryText . '%');
                });
            })
            ->when($roleFilter !== 'all', fn ($query) => $query->where('role', $roleFilter))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'filters' => [
                'q' => $queryText,
                'role' => $roleFilter,
            ],
            'isSuperadminPanel' => true,
        ]);
    })->name('users.index');

    Route::get('/users/create', function () {
        return view('admin.user-form', [
            'userRecord' => null,
            'isSuperadminPanel' => true,
        ]);
    })->name('users.create');

    Route::post('/users', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(['customer', 'vendor', 'admin', 'superadmin'])],
            'vendor_store_name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'vendor_approved' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'vendor_store_name' => $validated['role'] === 'vendor' ? ($validated['vendor_store_name'] ?? null) : null,
            'vendor_approved_at' => $validated['role'] === 'vendor' && ($validated['vendor_approved'] ?? false) ? now() : null,
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('superadmin.users.index')->with('success', 'User created successfully.');
    })->name('users.store');

    Route::get('/users/{user}/edit', function (User $user) {
        return view('admin.user-form', [
            'userRecord' => $user,
            'isSuperadminPanel' => true,
        ]);
    })->name('users.edit');

    Route::put('/users/{user}', function (Request $request, User $user) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(['customer', 'vendor', 'admin', 'superadmin'])],
            'vendor_store_name' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'vendor_approved' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ((int) $request->user()->id === (int) $user->id && $user->role === 'superadmin' && $validated['role'] !== 'superadmin') {
            return back()->withErrors([
                'role' => 'You cannot remove your own superadmin role.',
            ]);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'vendor_store_name' => $validated['role'] === 'vendor' ? ($validated['vendor_store_name'] ?? null) : null,
            'vendor_approved_at' => $validated['role'] === 'vendor' && ($validated['vendor_approved'] ?? false) ? ($user->vendor_approved_at ?: now()) : null,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('superadmin.users.index')->with('success', 'User updated successfully.');
    })->name('users.update');

    Route::post('/users/{user}/status', function (Request $request, User $user) {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ((int) $request->user()->id === (int) $user->id && ! (bool) $validated['is_active']) {
            return back()->withErrors([
                'is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        $user->update([
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('success', (bool) $validated['is_active'] ? 'User activated.' : 'User deactivated.');
    })->name('users.status.update');

    Route::get('/roles-permissions', function () {
        $admins = User::query()
            ->where('role', 'admin')
            ->orderBy('name')
            ->get();

        return view('superadmin.roles', [
            'admins' => $admins,
        ]);
    })->name('roles.index');

    Route::get('/settings', function () {
        $paymentMethodKeys = ['mpesa', 'custom'];
        $paymentMethods = collect($paymentMethodKeys)->map(function (string $key) {
            return [
                'key' => $key,
                'enabled' => PlatformSettings::get('payment_method_' . $key . '_enabled', $key === 'mpesa' ? '1' : '0') === '1',
            ];
        });

        return view('superadmin.settings', [
            'commissionMode' => PlatformSettings::get('commission_mode', 'per_sale'),
            'commissionValue' => PlatformSettings::get('commission_value', '10'),
            'supportStatusNotifyThrottleMinutes' => (int) PlatformSettings::get('support_status_notify_throttle_minutes', '5'),
            'currentTermsVersion' => PlatformSettings::get('terms_version', '2026-03-08'),
            'smtpHost' => PlatformSettings::get('smtp_host', ''),
            'smtpPort' => (int) PlatformSettings::get('smtp_port', '587'),
            'smtpEncryption' => PlatformSettings::get('smtp_encryption', 'tls'),
            'smtpUsername' => PlatformSettings::get('smtp_username', ''),
            'smtpPassword' => PlatformSettings::get('smtp_password', ''),
            'smtpFromAddress' => PlatformSettings::get('smtp_from_address', ''),
            'smtpFromName' => PlatformSettings::get('smtp_from_name', (string) config('app.name', 'GTB')),
            'smtpLastTestedAt' => PlatformSettings::get('smtp_last_tested_at'),
            'smtpLastTestedBy' => PlatformSettings::get('smtp_last_tested_by'),
            'activePaymentMethods' => $paymentMethods->where('enabled', true)->count(),
        ]);
    })->name('settings.index');

    Route::get('/pickup-locations', function () {
        $locations = PickupLocation::query()
            ->with('creator')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $cityFees = collect(gtb_shipping_city_fee_map())
            ->map(fn (int $fee, string $cityKey) => [
                'city_key' => $cityKey,
                'city' => Str::title($cityKey),
                'fee' => $fee,
            ])
            ->sortBy('city')
            ->values();

        return view('superadmin.pickup-locations', [
            'locations' => $locations,
            'cityFees' => $cityFees,
            'defaultShippingFee' => PlatformSettings::get('shipping_default_fee', ''),
        ]);
    })->name('pickup-locations.index');

    Route::post('/pickup-locations/shipping-fees', function (Request $request) {
        $validated = $request->validate([
            'default_shipping_fee' => ['nullable', 'integer', 'min:0'],
            'city_fee_rows' => ['nullable', 'array'],
            'city_fee_rows.*.city' => ['nullable', 'string', 'max:120'],
            'city_fee_rows.*.fee' => ['nullable', 'integer', 'min:0'],
        ]);

        $rows = collect($validated['city_fee_rows'] ?? [])
            ->map(function (array $row) {
                return [
                    'city' => trim((string) ($row['city'] ?? '')),
                    'fee' => isset($row['fee']) ? (int) $row['fee'] : null,
                ];
            })
            ->filter(fn (array $row) => $row['city'] !== '' && $row['fee'] !== null)
            ->values();

        $map = [];
        foreach ($rows as $row) {
            $map[gtb_normalize_city_key($row['city'])] = (int) $row['fee'];
        }

        PlatformSettings::set('shipping_city_fees_json', json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        PlatformSettings::set('shipping_default_fee', (string) ($validated['default_shipping_fee'] ?? ''));

        return back()->with('success', 'Shipping city fees updated.');
    })->name('pickup-locations.shipping-fees.update');

    Route::post('/pickup-locations', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        PickupLocation::query()->create([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'created_by_user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Pickup location saved.');
    })->name('pickup-locations.store');

    Route::put('/pickup-locations/{location}', function (Request $request, PickupLocation $location) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $location->update([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return back()->with('success', 'Pickup location updated.');
    })->name('pickup-locations.update');

    Route::delete('/pickup-locations/{location}', function (PickupLocation $location) {
        $hasLegacyVendors = VendorShippingProfile::query()
            ->where('pickup_location_id', $location->id)
            ->exists();

        $hasSelectedVendors = DB::table('vendor_shipping_profile_pickup_location')
            ->where('pickup_location_id', $location->id)
            ->exists();

        if ($hasLegacyVendors || $hasSelectedVendors) {
            return back()->withErrors([
                'pickup_location' => 'This pickup location is used by at least one vendor shipping profile and cannot be deleted.',
            ]);
        }

        $location->delete();

        return back()->with('success', 'Pickup location deleted.');
    })->name('pickup-locations.destroy');

    Route::get('/analytics', function (Request $request) {
        $range = (string) $request->query('range', '30d');
        $days = match ($range) {
            '7d' => 7,
            '90d' => 90,
            default => 30,
        };

        $from = now()->subDays($days - 1)->startOfDay();

        $summary = VendorOrder::query()
            ->whereNotNull('placed_at')
            ->where('placed_at', '>=', $from)
            ->selectRaw('COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as revenue_total')
            ->first();

        $dailyPerformance = VendorOrder::query()
            ->whereNotNull('placed_at')
            ->where('placed_at', '>=', $from)
            ->selectRaw('DATE(placed_at) as period, COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as revenue_total')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $topVendors = User::query()
            ->where('role', 'vendor')
            ->withSum(['vendorOrders as revenue_total' => fn ($query) => $query->whereNotNull('placed_at')->where('placed_at', '>=', $from)], 'total_amount')
            ->withCount(['vendorOrders as orders_count' => fn ($query) => $query->whereNotNull('placed_at')->where('placed_at', '>=', $from)])
            ->orderByDesc('revenue_total')
            ->take(8)
            ->get();

        return view('superadmin.analytics', [
            'range' => in_array($range, ['7d', '30d', '90d'], true) ? $range : '30d',
            'days' => $days,
            'kpis' => [
                'revenue' => (int) ($summary->revenue_total ?? 0),
                'orders' => (int) ($summary->orders_count ?? 0),
                'new_users' => (int) User::query()->where('created_at', '>=', $from)->count(),
                'new_vendors' => (int) User::query()->where('role', 'vendor')->where('created_at', '>=', $from)->count(),
                'pending_withdrawals' => (int) VendorWithdrawalRequest::query()->where('status', 'pending')->count(),
                'open_tickets' => (int) VendorSupportTicket::query()->whereIn('status', ['open', 'pending'])->count(),
            ],
            'dailyPerformance' => $dailyPerformance,
            'topVendors' => $topVendors,
        ]);
    })->name('analytics.index');

    Route::get('/payment-methods', function () {
        $defaultCallbackUrl = rtrim((string) config('app.url'), '/') . '/payments/mpesa/callback';
        $defaultB2cResultUrl = rtrim((string) config('app.url'), '/') . '/payments/mpesa/b2c/result';
        $defaultB2cTimeoutUrl = rtrim((string) config('app.url'), '/') . '/payments/mpesa/b2c/timeout';

        $catalog = [
            'mpesa' => ['label' => 'M-Pesa (Safaricom Daraja)', 'description' => 'STK push checkout via Safaricom Daraja API.'],
            'custom' => ['label' => PlatformSettings::get('payment_method_custom_label', 'Custom'), 'description' => 'Manual payment instructions for customers.'],
        ];

        $methods = collect($catalog)->map(function (array $meta, string $key) {
            return [
                'key' => $key,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'enabled' => PlatformSettings::get('payment_method_' . $key . '_enabled', $key === 'mpesa' ? '1' : '0') === '1',
            ];
        })->values();

        return view('superadmin.payment-methods', [
            'methods' => $methods,
            'defaultMethod' => PlatformSettings::get('payment_method_default', 'mpesa'),
            'mpesaEnvironment' => PlatformSettings::get('mpesa_environment', env('MPESA_ENVIRONMENT', 'sandbox')),
            'mpesaConsumerKey' => PlatformSettings::get('mpesa_consumer_key', env('MPESA_CONSUMER_KEY')),
            'mpesaConsumerSecret' => PlatformSettings::get('mpesa_consumer_secret', env('MPESA_CONSUMER_SECRET')),
            'mpesaShortcode' => PlatformSettings::get('mpesa_shortcode', env('MPESA_SHORTCODE')),
            'mpesaPasskey' => PlatformSettings::get('mpesa_passkey', env('MPESA_PASSKEY')),
            'mpesaCallbackUrl' => PlatformSettings::get('mpesa_callback_url', env('MPESA_CALLBACK_URL', $defaultCallbackUrl)),
            'defaultCallbackUrl' => $defaultCallbackUrl,
            'b2cEnvironment' => PlatformSettings::get('b2c_environment', env('B2C_ENVIRONMENT', 'sandbox')),
            'b2cConsumerKey' => PlatformSettings::get('b2c_consumer_key', env('B2C_CONSUMER_KEY', env('MPESA_CONSUMER_KEY'))),
            'b2cConsumerSecret' => PlatformSettings::get('b2c_consumer_secret', env('B2C_CONSUMER_SECRET', env('MPESA_CONSUMER_SECRET'))),
            'b2cShortcode' => PlatformSettings::get('b2c_shortcode', env('B2C_SHORTCODE', env('MPESA_SHORTCODE'))),
            'b2cInitiatorName' => PlatformSettings::get('b2c_initiator_name', env('B2C_INITIATOR_NAME')),
            'b2cSecurityCredential' => PlatformSettings::get('b2c_security_credential', env('B2C_SECURITY_CREDENTIAL')),
            'b2cCommandId' => PlatformSettings::get('b2c_command_id', env('B2C_COMMAND_ID', 'BusinessPayment')),
            'b2cResultUrl' => PlatformSettings::get('b2c_result_url', env('B2C_RESULT_URL', $defaultB2cResultUrl)),
            'b2cTimeoutUrl' => PlatformSettings::get('b2c_timeout_url', env('B2C_TIMEOUT_URL', $defaultB2cTimeoutUrl)),
            'defaultB2cResultUrl' => $defaultB2cResultUrl,
            'defaultB2cTimeoutUrl' => $defaultB2cTimeoutUrl,
            'stkLastTestedAt' => PlatformSettings::get('payment_test_stk_last_passed_at'),
            'stkLastTestedBy' => PlatformSettings::get('payment_test_stk_last_passed_by'),
            'b2cLastTestedAt' => PlatformSettings::get('payment_test_b2c_last_passed_at'),
            'b2cLastTestedBy' => PlatformSettings::get('payment_test_b2c_last_passed_by'),
            'customPaymentLabel' => PlatformSettings::get('payment_method_custom_label', 'Custom'),
            'customPaymentDescription' => PlatformSettings::get('payment_method_custom_description', 'Use manual payment instructions provided by the merchant.'),
            'manualMpesaNumber' => PlatformSettings::get('manual_mpesa_number', ''),
            'googleEnabled' => PlatformSettings::get('social_google_enabled', '0') === '1',
            'googleClientId' => PlatformSettings::get('social_google_client_id', ''),
            'googleClientSecret' => PlatformSettings::get('social_google_client_secret', ''),
            'googleRedirectUri' => PlatformSettings::get('social_google_redirect_uri', rtrim((string) config('app.url'), '/') . '/auth/social/google/callback'),
            'twitterEnabled' => PlatformSettings::get('social_twitter_enabled', '0') === '1',
            'twitterClientId' => PlatformSettings::get('social_twitter_client_id', ''),
            'twitterClientSecret' => PlatformSettings::get('social_twitter_client_secret', ''),
            'twitterRedirectUri' => PlatformSettings::get('social_twitter_redirect_uri', rtrim((string) config('app.url'), '/') . '/auth/social/twitter/callback'),
        ]);
    })->name('payment-methods.index');

    Route::post('/payment-methods', function (Request $request) {
        $keys = ['mpesa', 'custom'];

        $validated = $request->validate([
            'default_method' => ['required', Rule::in($keys)],
            'enabled_methods' => ['array'],
            'enabled_methods.*' => [Rule::in($keys)],
            'mpesa_environment' => ['required', Rule::in(['sandbox', 'live'])],
            'mpesa_consumer_key' => ['nullable', 'string', 'max:255'],
            'mpesa_consumer_secret' => ['nullable', 'string', 'max:255'],
            'mpesa_shortcode' => ['nullable', 'string', 'max:40'],
            'mpesa_passkey' => ['nullable', 'string', 'max:255'],
            'mpesa_callback_url' => ['nullable', 'url', 'max:500'],
            'b2c_environment' => ['required', Rule::in(['sandbox', 'live'])],
            'b2c_consumer_key' => ['nullable', 'string', 'max:255'],
            'b2c_consumer_secret' => ['nullable', 'string', 'max:255'],
            'b2c_shortcode' => ['nullable', 'string', 'max:40'],
            'b2c_initiator_name' => ['nullable', 'string', 'max:120'],
            'b2c_security_credential' => ['nullable', 'string', 'max:2000'],
            'b2c_command_id' => ['required', Rule::in(['BusinessPayment', 'SalaryPayment', 'PromotionPayment'])],
            'b2c_result_url' => ['nullable', 'url', 'max:500'],
            'b2c_timeout_url' => ['nullable', 'url', 'max:500'],
            'custom_payment_label' => ['nullable', 'string', 'max:80'],
            'custom_payment_description' => ['nullable', 'string', 'max:1000'],
            'manual_mpesa_number' => ['nullable', 'string', 'max:20', 'regex:/^\s*(\+?254|0)?\s*[17](\s?\d){8}\s*$/'],
            'social_google_enabled' => ['nullable', 'boolean'],
            'social_google_client_id' => ['nullable', 'string', 'max:255'],
            'social_google_client_secret' => ['nullable', 'string', 'max:255'],
            'social_google_redirect_uri' => ['nullable', 'url', 'max:500'],
            'social_twitter_enabled' => ['nullable', 'boolean'],
            'social_twitter_client_id' => ['nullable', 'string', 'max:255'],
            'social_twitter_client_secret' => ['nullable', 'string', 'max:255'],
            'social_twitter_redirect_uri' => ['nullable', 'url', 'max:500'],
        ]);

        $enabledMethods = collect($validated['enabled_methods'] ?? [])->values()->all();

        if (! in_array($validated['default_method'], $enabledMethods, true)) {
            return back()->withErrors([
                'default_method' => 'The default payment method must be enabled.',
            ]);
        }

        foreach ($keys as $key) {
            PlatformSettings::set('payment_method_' . $key . '_enabled', in_array($key, $enabledMethods, true) ? '1' : '0');
        }

        PlatformSettings::set('payment_method_default', $validated['default_method']);
        PlatformSettings::set('mpesa_environment', (string) $validated['mpesa_environment']);
        PlatformSettings::set('mpesa_consumer_key', (string) ($validated['mpesa_consumer_key'] ?? ''));
        PlatformSettings::set('mpesa_consumer_secret', (string) ($validated['mpesa_consumer_secret'] ?? ''));
        PlatformSettings::set('mpesa_shortcode', (string) ($validated['mpesa_shortcode'] ?? ''));
        PlatformSettings::set('mpesa_passkey', (string) ($validated['mpesa_passkey'] ?? ''));
        PlatformSettings::set('mpesa_callback_url', trim((string) ($validated['mpesa_callback_url'] ?? '')));
        PlatformSettings::set('b2c_environment', (string) $validated['b2c_environment']);
        PlatformSettings::set('b2c_consumer_key', (string) ($validated['b2c_consumer_key'] ?? ''));
        PlatformSettings::set('b2c_consumer_secret', (string) ($validated['b2c_consumer_secret'] ?? ''));
        PlatformSettings::set('b2c_shortcode', (string) ($validated['b2c_shortcode'] ?? ''));
        PlatformSettings::set('b2c_initiator_name', (string) ($validated['b2c_initiator_name'] ?? ''));
        PlatformSettings::set('b2c_security_credential', (string) ($validated['b2c_security_credential'] ?? ''));
        PlatformSettings::set('b2c_command_id', (string) $validated['b2c_command_id']);
        PlatformSettings::set('b2c_result_url', trim((string) ($validated['b2c_result_url'] ?? '')));
        PlatformSettings::set('b2c_timeout_url', trim((string) ($validated['b2c_timeout_url'] ?? '')));
        PlatformSettings::set('payment_method_custom_label', (string) ($validated['custom_payment_label'] ?? 'Custom'));
        PlatformSettings::set('payment_method_custom_description', (string) ($validated['custom_payment_description'] ?? 'Use manual payment instructions provided by the merchant.'));
        PlatformSettings::set('manual_mpesa_number', gtb_manual_mpesa_number_normalize((string) ($validated['manual_mpesa_number'] ?? '')));
        PlatformSettings::set('social_google_enabled', ($validated['social_google_enabled'] ?? false) ? '1' : '0');
        PlatformSettings::set('social_google_client_id', (string) ($validated['social_google_client_id'] ?? ''));
        PlatformSettings::set('social_google_client_secret', (string) ($validated['social_google_client_secret'] ?? ''));
        PlatformSettings::set('social_google_redirect_uri', trim((string) ($validated['social_google_redirect_uri'] ?? '')));
        PlatformSettings::set('social_twitter_enabled', ($validated['social_twitter_enabled'] ?? false) ? '1' : '0');
        PlatformSettings::set('social_twitter_client_id', (string) ($validated['social_twitter_client_id'] ?? ''));
        PlatformSettings::set('social_twitter_client_secret', (string) ($validated['social_twitter_client_secret'] ?? ''));
        PlatformSettings::set('social_twitter_redirect_uri', trim((string) ($validated['social_twitter_redirect_uri'] ?? '')));

        return back()->with('success', 'Payment methods settings updated.');
    })->name('payment-methods.update');

    Route::post('/payment-methods/test', function (Request $request) {
        $validated = $request->validate([
            'test_type' => ['required', Rule::in(['stk', 'b2c'])],
        ]);

        $mpesa = app(MpesaDarajaService::class);
        $result = $validated['test_type'] === 'b2c'
            ? $mpesa->validateB2cConfiguration()
            : $mpesa->validateStkConfiguration();

        if ((bool) ($result['success'] ?? false)) {
            $actor = $request->user();
            $actorLabel = $actor
                ? trim((string) ($actor->name ?: $actor->email ?: ('User #' . $actor->id))) . ' (' . $actor->role . ')'
                : 'System';

            PlatformSettings::set('payment_test_' . $validated['test_type'] . '_last_passed_at', now()->toISOString());
            PlatformSettings::set('payment_test_' . $validated['test_type'] . '_last_passed_by', $actorLabel);
        }

        return back()->with('payment_test_result', [
            'type' => $validated['test_type'],
            'success' => (bool) ($result['success'] ?? false),
            'message' => (string) ($result['message'] ?? 'No response.'),
            'details' => array_values((array) ($result['details'] ?? [])),
        ]);
    })->name('payment-methods.test');

    Route::get('/payment-transactions', function (Request $request) {
        $status = (string) $request->query('status', 'all');
        $reference = trim((string) $request->query('reference', ''));

        $transactions = VendorOrder::query()
            ->with(['user', 'customer', 'product'])
            ->where('payment_method', 'mpesa')
            ->when($status !== 'all', fn ($query) => $query->where('payment_status', $status))
            ->when($reference !== '', fn ($query) => $query->where(function ($inner) use ($reference) {
                $inner->where('payment_reference', 'like', '%' . $reference . '%')
                    ->orWhere('order_number', 'like', '%' . $reference . '%');
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('superadmin.payment-transactions', [
            'transactions' => $transactions,
            'filters' => [
                'status' => $status,
                'reference' => $reference,
            ],
        ]);
    })->name('payment-transactions.index');

    Route::get('/audit-center', function () {
        $activities = VendorActivityLog::query()
            ->with(['vendor', 'actor'])
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $recentSupportTickets = VendorSupportTicket::query()
            ->with(['vendor', 'actor'])
            ->latest('id')
            ->take(15)
            ->get();

        $recentWithdrawals = VendorWithdrawalRequest::query()
            ->with('user')
            ->latest('id')
            ->take(15)
            ->get();

        return view('superadmin.audit', [
            'activities' => $activities,
            'recentSupportTickets' => $recentSupportTickets,
            'recentWithdrawals' => $recentWithdrawals,
        ]);
    })->name('audit.index');

    Route::get('/withdrawals', function (Request $request) {
        $status = (string) $request->query('status', 'all');
        $range = (string) $request->query('range', 'all');

        $dateFrom = match ($range) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        $withdrawalRequests = VendorWithdrawalRequest::query()
            ->with('user')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($dateFrom, fn ($query) => $query->where('created_at', '>=', $dateFrom))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $statusCounts = VendorWithdrawalRequest::query()
            ->when($dateFrom, fn ($query) => $query->where('created_at', '>=', $dateFrom))
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('superadmin.withdrawals', [
            'withdrawalRequests' => $withdrawalRequests,
            'statusCounts' => $statusCounts,
            'currentStatus' => in_array($status, ['all', 'pending', 'processing', 'approved', 'rejected'], true) ? $status : 'all',
            'currentRange' => in_array($range, ['all', 'today', '7d', '30d'], true) ? $range : 'all',
        ]);
    })->name('withdrawals.index');

    Route::post('/withdrawals/{withdrawalRequest}/status', function (Request $request, VendorWithdrawalRequest $withdrawalRequest) {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,processing'],
            'payout_reference' => ['nullable', 'string', 'max:120'],
            'payout_sent_at' => ['nullable', 'date'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $isCustomMethod = Str::lower((string) $withdrawalRequest->payout_method) === 'custom';

        if ($validated['status'] === 'approved' && $isCustomMethod && empty($validated['payout_reference'])) {
            return back()->withErrors([
                'payout_reference' => 'Payout reference is required when approving a custom withdrawal.',
            ]);
        }

        if ($validated['status'] === 'approved' && $isCustomMethod && empty($validated['payout_sent_at'])) {
            return back()->withErrors([
                'payout_sent_at' => 'Sent time is required when approving a custom withdrawal.',
            ]);
        }

        if ($validated['status'] === 'rejected' && empty($validated['rejection_reason'])) {
            return back()->withErrors([
                'rejection_reason' => 'Rejection reason is required when rejecting a withdrawal.',
            ]);
        }

        $isMpesaMethod = Str::lower((string) $withdrawalRequest->payout_method) === 'mpesa';

        if ($validated['status'] === 'approved' && $isMpesaMethod) {
            $b2cResult = gtb_initiate_withdrawal_b2c($withdrawalRequest, 'superadmin');

            if (! ($b2cResult['success'] ?? false)) {
                return back()->withErrors([
                    'status' => (string) ($b2cResult['error'] ?? 'Unable to initiate M-Pesa B2C payout.'),
                ]);
            }

            $withdrawalRequest = $b2cResult['withdrawal'];
            $b2c = $b2cResult['b2c'];

            $vendor = User::query()->find($withdrawalRequest->user_id);
            if ($vendor) {
                $vendor->notify(new VendorWithdrawalStatusNotification($withdrawalRequest->fresh()));

                VendorActivity::log(
                    $withdrawalRequest->user_id,
                    $request->user()?->id,
                    'withdrawal.status.updated.superadmin',
                    'Withdrawal #' . $withdrawalRequest->id . ' B2C payout initiated by superadmin.',
                    VendorWithdrawalRequest::class,
                    $withdrawalRequest->id,
                    [
                        'status' => 'processing',
                        'mpesa_conversation_id' => (string) ($b2c['conversation_id'] ?? ''),
                        'mpesa_originator_conversation_id' => (string) ($b2c['originator_conversation_id'] ?? ''),
                    ]
                );
            }

            return back()->with('success', 'M-Pesa B2C payout initiated. Withdrawal moved to processing.');
        }

        $timeline = $withdrawalRequest->status_timeline ?? [];
        $timeline[] = [
            'status' => $validated['status'],
            'at' => now()->toISOString(),
            'reference' => $validated['payout_reference'] ?? null,
            'sent_at' => $validated['payout_sent_at'] ?? null,
            'reason' => $validated['rejection_reason'] ?? null,
        ];

        $withdrawalRequest->update([
            'status' => $validated['status'],
            'payout_reference' => $validated['status'] === 'approved' ? ($validated['payout_reference'] ?? null) : null,
            'payout_sent_at' => $validated['status'] === 'approved' && $isCustomMethod ? ($validated['payout_sent_at'] ?? null) : null,
            'rejection_reason' => $validated['status'] === 'rejected' ? ($validated['rejection_reason'] ?? null) : null,
            'status_timeline' => $timeline,
            'processed_at' => in_array($validated['status'], ['approved', 'rejected'], true) ? now() : null,
        ]);

        $vendor = User::query()->find($withdrawalRequest->user_id);
        if ($vendor) {
            $vendor->notify(new VendorWithdrawalStatusNotification($withdrawalRequest));

            VendorActivity::log(
                $withdrawalRequest->user_id,
                $request->user()?->id,
                'withdrawal.status.updated.superadmin',
                'Withdrawal #' . $withdrawalRequest->id . ' marked as ' . $validated['status'] . ' by superadmin.',
                VendorWithdrawalRequest::class,
                $withdrawalRequest->id,
                [
                    'status' => $validated['status'],
                    'payout_reference' => $validated['payout_reference'] ?? null,
                    'payout_sent_at' => $validated['payout_sent_at'] ?? null,
                    'rejection_reason' => $validated['rejection_reason'] ?? null,
                ]
            );
        }

        return back()->with('success', 'Withdrawal status updated.');
    })->name('withdrawals.status.update');

    Route::get('/platform-health', function () {
        $queueConnection = (string) config('queue.default', 'sync');
        $hasJobsTable = Schema::hasTable('jobs');
        $hasFailedJobsTable = Schema::hasTable('failed_jobs');

        $queuedJobsCount = $hasJobsTable ? (int) DB::table('jobs')->count() : null;
        $failedJobsCount = $hasFailedJobsTable ? (int) DB::table('failed_jobs')->count() : null;
        $recentFailedJobs = $hasFailedJobsTable
            ? DB::table('failed_jobs')->latest('id')->limit(10)->get()
            : collect();

        $lowStockProducts = VendorProduct::query()
            ->with('user')
            ->where('is_active', true)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->orderByDesc('id')
            ->take(20)
            ->get();

        $unresolvedTickets = VendorSupportTicket::query()
            ->with(['vendor', 'actor'])
            ->whereIn('status', ['open', 'pending'])
            ->latest('id')
            ->take(20)
            ->get();

        return view('superadmin.health', [
            'queueConnection' => $queueConnection,
            'hasJobsTable' => $hasJobsTable,
            'hasFailedJobsTable' => $hasFailedJobsTable,
            'queuedJobsCount' => $queuedJobsCount,
            'failedJobsCount' => $failedJobsCount,
            'recentFailedJobs' => $recentFailedJobs,
            'lowStockProducts' => $lowStockProducts,
            'unresolvedTickets' => $unresolvedTickets,
        ]);
    })->name('health.index');

    Route::post('/commission-settings', function (Request $request) {
        $validated = $request->validate([
            'commission_mode' => ['required', 'in:monthly,per_sale'],
            'commission_value' => ['required', 'numeric', 'min:0'],
        ]);

        PlatformSettings::set('commission_mode', $validated['commission_mode']);
        PlatformSettings::set('commission_value', (string) $validated['commission_value']);

        return back()->with('success', 'Commission settings updated.');
    })->name('commission.update');

    Route::post('/notification-settings', function (Request $request) {
        $validated = $request->validate([
            'support_status_notify_throttle_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        PlatformSettings::set('support_status_notify_throttle_minutes', (string) $validated['support_status_notify_throttle_minutes']);

        return back()->with('success', 'Notification settings updated.');
    })->name('notifications.update');

    Route::post('/mail-settings', function (Request $request) {
        $validated = $request->validate([
            'smtp_host' => ['required', 'string', 'max:255'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', Rule::in(['none', 'tls', 'ssl'])],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:1000'],
            'smtp_from_address' => ['required', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
        ]);

        PlatformSettings::set('smtp_host', trim((string) $validated['smtp_host']));
        PlatformSettings::set('smtp_port', (string) ((int) $validated['smtp_port']));
        PlatformSettings::set('smtp_encryption', (string) ($validated['smtp_encryption'] ?? 'none'));
        PlatformSettings::set('smtp_username', trim((string) ($validated['smtp_username'] ?? '')));
        PlatformSettings::set('smtp_password', (string) ($validated['smtp_password'] ?? ''));
        PlatformSettings::set('smtp_from_address', trim((string) $validated['smtp_from_address']));
        PlatformSettings::set('smtp_from_name', trim((string) ($validated['smtp_from_name'] ?? '')));

        return back()->with('success', 'SMTP settings updated.');
    })->name('mail-settings.update');

    Route::post('/mail-settings/test', function (Request $request) {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        $mailSetup = gtb_apply_smtp_settings_from_platform();
        if (! ($mailSetup['success'] ?? false)) {
            return back()->withErrors([
                'test_email' => (string) ($mailSetup['error'] ?? 'SMTP settings are incomplete.'),
            ]);
        }

        try {
            $subject = 'GTB SMTP Test Email';
            $html = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#222;line-height:1.6">'
                . '<h2 style="margin:0 0 12px">SMTP configuration is working</h2>'
                . '<p>This is a test email from GTB Global Settings.</p>'
                . '<p>Sent at: ' . e(now()->toDateTimeString()) . '</p>'
                . '</div>';

            Mail::html($html, function ($message) use ($validated, $subject) {
                $message->to((string) $validated['test_email']);
                $message->subject($subject);
            });

            $actor = $request->user();
            $actorLabel = $actor
                ? trim((string) ($actor->name ?: $actor->email ?: ('User #' . $actor->id))) . ' (' . $actor->role . ')'
                : 'System';

            PlatformSettings::set('smtp_last_tested_at', now()->toISOString());
            PlatformSettings::set('smtp_last_tested_by', $actorLabel);

            return back()->with('success', 'Test email sent successfully to ' . $validated['test_email'] . '.');
        } catch (\Throwable $exception) {
            return back()->withErrors([
                'test_email' => 'SMTP test failed: ' . Str::limit($exception->getMessage(), 300, ''),
            ]);
        }
    })->name('mail-settings.test');

    Route::post('/admins/{user}/permissions', function (Request $request, User $user) {
        abort_unless($user->role === 'admin', 404);

        $validated = $request->validate([
            'can_manage_commission' => ['nullable', 'boolean'],
            'can_approve_vendors' => ['nullable', 'boolean'],
        ]);

        $user->update([
            'can_manage_commission' => (bool) ($validated['can_manage_commission'] ?? false),
            'can_approve_vendors' => (bool) ($validated['can_approve_vendors'] ?? false),
        ]);

        return back()->with('success', 'Admin permissions updated.');
    })->name('admins.permissions.update');
});

Route::middleware(['auth', 'role:admin,superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();
        $vendors = User::query()->where('role', 'vendor')->orderByDesc('created_at')->get();
        $withdrawalRequests = VendorWithdrawalRequest::query()
            ->with('user')
            ->latest('id')
            ->take(20)
            ->get();

        return view('admin.dashboard', [
            'vendors' => $vendors,
            'withdrawalRequests' => $withdrawalRequests,
            'commissionMode' => PlatformSettings::get('commission_mode', 'per_sale'),
            'commissionValue' => PlatformSettings::get('commission_value', '10'),
            'supportStatusNotifyThrottleMinutes' => (int) PlatformSettings::get('support_status_notify_throttle_minutes', '5'),
            'canManageCommission' => $user->canManageCommission(),
            'canApproveVendors' => $user->canApproveVendors(),
        ]);
    })->name('dashboard');

    Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');
    Route::get('/docs/ticketing-admission-logic', function () {
        $docPath = base_path('EVENT_TICKETING_ADMISSION_LOGIC.md');

        if (! is_file($docPath)) {
            abort(404, 'Ticketing admission logic document not found.');
        }

        $markdown = (string) file_get_contents($docPath);

        return view('admin.docs.ticketing-admission-logic', [
            'docHtml' => Str::markdown($markdown),
            'docUpdatedAt' => @date('Y-m-d H:i:s', (int) @filemtime($docPath)) ?: null,
        ]);
    })->name('docs.ticketing-admission-logic');

    Route::post('/event-categories', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $name = trim((string) $validated['name']);
        $existingCategory = EventCategory::query()
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->first();

        if ($existingCategory) {
            return back()->withErrors([
                'event_category' => 'Another ticket category with this name already exists.',
            ]);
        }

        $baseSlug = Str::slug($name);
        $slug = $baseSlug !== '' ? $baseSlug : 'ticket-category';
        $suffix = 2;

        while (EventCategory::query()->where('slug', $slug)->exists()) {
            $slug = ($baseSlug !== '' ? $baseSlug : 'ticket-category') . '-' . $suffix;
            $suffix++;
        }

        EventCategory::query()->create([
            'name' => $name,
            'slug' => $slug,
        ]);

        return back()->with('success', 'Ticket category saved.');
    })->name('event-categories.store');
    Route::put('/event-categories/{category}', function (Request $request, EventCategory $category) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $name = trim((string) $validated['name']);
        $existingCategory = EventCategory::query()
            ->where('id', '!=', $category->id)
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->first();

        if ($existingCategory) {
            return back()->withErrors([
                'event_category' => 'Another ticket category with this name already exists.',
            ]);
        }

        $baseSlug = Str::slug($name);
        $slug = $baseSlug !== '' ? $baseSlug : 'ticket-category';
        $suffix = 2;

        while (EventCategory::query()->where('id', '!=', $category->id)->where('slug', $slug)->exists()) {
            $slug = ($baseSlug !== '' ? $baseSlug : 'ticket-category') . '-' . $suffix;
            $suffix++;
        }

        $category->update([
            'name' => $name,
            'slug' => $slug,
        ]);

        return back()->with('success', 'Ticket category updated.');
    })->name('event-categories.update');
    Route::delete('/event-categories/{category}', function (EventCategory $category) {
        $inUse = Event::query()->where('category_id', $category->id)->exists();

        if ($inUse) {
            return back()->withErrors([
                'event_category' => 'This category is currently used by events and cannot be deleted.',
            ]);
        }

        $category->delete();

        return back()->with('success', 'Ticket category deleted.');
    })->name('event-categories.destroy');
    Route::post('/events/{event}/approve', [AdminEventController::class, 'approve'])->name('events.approve');
    Route::post('/events/{event}/cancel', [AdminEventController::class, 'cancel'])->name('events.cancel');
    Route::get('/events/{event}/attendees', [AdminEventController::class, 'attendees'])->name('events.attendees');
    Route::get('/events/{event}/audits/export', function (Event $event) {
        $rows = TicketAuditLog::query()
            ->with(['ticket', 'actor', 'fromUser', 'toUser'])
            ->where('event_id', $event->id)
            ->orderByDesc('id')
            ->get();

        $filename = 'event-audit-' . $event->id . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Timestamp',
                'Action',
                'Ticket Code',
                'Actor Name',
                'Actor Role',
                'From User Email',
                'To User Email',
                'IP Address',
                'Meta',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    optional($row->created_at)->format('Y-m-d H:i:s'),
                    (string) $row->action,
                    (string) optional($row->ticket)->ticket_code,
                    (string) (optional($row->actor)->name ?: ''),
                    (string) ($row->actor_role ?: ''),
                    (string) (optional($row->fromUser)->email ?: ''),
                    (string) (optional($row->toUser)->email ?: ''),
                    (string) ($row->ip_address ?: ''),
                    json_encode($row->meta ?? [], JSON_UNESCAPED_UNICODE),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    })->name('events.audits.export');
    Route::post('/events/checkin', [TicketCheckinController::class, 'checkin'])->name('events.checkin');
    Route::post('/events/tickets/{ticket}/transfer', [TicketManagementController::class, 'transfer'])->name('events.tickets.transfer');
    Route::post('/events/tickets/{ticket}/revoke', [TicketManagementController::class, 'revoke'])->name('events.tickets.revoke');

    Route::post('/commission-settings', function (Request $request) {
        $validated = $request->validate([
            'commission_mode' => ['required', 'in:monthly,per_sale'],
            'commission_value' => ['required', 'numeric', 'min:0'],
        ]);

        PlatformSettings::set('commission_mode', $validated['commission_mode']);
        PlatformSettings::set('commission_value', (string) $validated['commission_value']);

        return back()->with('success', 'Commission settings updated.');
    })->middleware('feature:commission')->name('commission.update');

    Route::post('/notification-settings', function (Request $request) {
        $validated = $request->validate([
            'support_status_notify_throttle_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        PlatformSettings::set('support_status_notify_throttle_minutes', (string) $validated['support_status_notify_throttle_minutes']);

        return back()->with('success', 'Notification settings updated.');
    })->middleware('feature:commission')->name('notifications.update');

    Route::post('/vendors/{user}/approval', function (Request $request, User $user) {
        abort_unless($user->role === 'vendor', 404);

        $validated = $request->validate([
            'approved' => ['required', 'boolean'],
        ]);

        $user->update([
            'vendor_approved_at' => $validated['approved'] ? now() : null,
        ]);

        return back()->with('success', $validated['approved'] ? 'Vendor approved.' : 'Vendor approval removed.');
    })->middleware('feature:vendor-approval')->name('vendors.approval.update');

    Route::post('/withdrawals/{withdrawalRequest}/status', function (Request $request, VendorWithdrawalRequest $withdrawalRequest) {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,processing'],
            'payout_reference' => ['nullable', 'string', 'max:120'],
            'payout_sent_at' => ['nullable', 'date'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $isCustomMethod = Str::lower((string) $withdrawalRequest->payout_method) === 'custom';

        if ($validated['status'] === 'approved' && $isCustomMethod && empty($validated['payout_reference'])) {
            return back()->withErrors([
                'payout_reference' => 'Payout reference is required when approving a custom withdrawal.',
            ]);
        }

        if ($validated['status'] === 'approved' && $isCustomMethod && empty($validated['payout_sent_at'])) {
            return back()->withErrors([
                'payout_sent_at' => 'Sent time is required when approving a custom withdrawal.',
            ]);
        }

        if ($validated['status'] === 'rejected' && empty($validated['rejection_reason'])) {
            return back()->withErrors([
                'rejection_reason' => 'Rejection reason is required when rejecting a withdrawal.',
            ]);
        }

        $isMpesaMethod = Str::lower((string) $withdrawalRequest->payout_method) === 'mpesa';

        if ($validated['status'] === 'approved' && $isMpesaMethod) {
            $b2cResult = gtb_initiate_withdrawal_b2c($withdrawalRequest, 'admin');

            if (! ($b2cResult['success'] ?? false)) {
                return back()->withErrors([
                    'status' => (string) ($b2cResult['error'] ?? 'Unable to initiate M-Pesa B2C payout.'),
                ]);
            }

            $withdrawalRequest = $b2cResult['withdrawal'];
            $b2c = $b2cResult['b2c'];

            $vendor = User::query()->find($withdrawalRequest->user_id);
            if ($vendor) {
                $vendor->notify(new VendorWithdrawalStatusNotification($withdrawalRequest));

                VendorActivity::log(
                    $withdrawalRequest->user_id,
                    $request->user()?->id,
                    'withdrawal.status.updated',
                    'Withdrawal #' . $withdrawalRequest->id . ' B2C payout initiated.',
                    VendorWithdrawalRequest::class,
                    $withdrawalRequest->id,
                    [
                        'status' => 'processing',
                        'mpesa_conversation_id' => (string) ($b2c['conversation_id'] ?? ''),
                        'mpesa_originator_conversation_id' => (string) ($b2c['originator_conversation_id'] ?? ''),
                    ]
                );
            }

            return back()->with('success', 'M-Pesa B2C payout initiated. Withdrawal moved to processing.');
        }

        $timeline = $withdrawalRequest->status_timeline ?? [];
        $timeline[] = [
            'status' => $validated['status'],
            'at' => now()->toISOString(),
            'reference' => $validated['payout_reference'] ?? null,
            'sent_at' => $validated['payout_sent_at'] ?? null,
            'reason' => $validated['rejection_reason'] ?? null,
        ];

        $withdrawalRequest->update([
            'status' => $validated['status'],
            'payout_reference' => $validated['status'] === 'approved' ? ($validated['payout_reference'] ?? null) : null,
            'payout_sent_at' => $validated['status'] === 'approved' && $isCustomMethod ? ($validated['payout_sent_at'] ?? null) : null,
            'rejection_reason' => $validated['status'] === 'rejected' ? ($validated['rejection_reason'] ?? null) : null,
            'status_timeline' => $timeline,
            'processed_at' => in_array($validated['status'], ['approved', 'rejected'], true) ? now() : null,
        ]);

        $vendor = User::query()->find($withdrawalRequest->user_id);
        if ($vendor) {
            $vendor->notify(new VendorWithdrawalStatusNotification($withdrawalRequest));

            VendorActivity::log(
                $withdrawalRequest->user_id,
                $request->user()?->id,
                'withdrawal.status.updated',
                'Withdrawal #' . $withdrawalRequest->id . ' marked as ' . $validated['status'] . '.',
                VendorWithdrawalRequest::class,
                $withdrawalRequest->id,
                [
                    'status' => $validated['status'],
                    'payout_reference' => $validated['payout_reference'] ?? null,
                    'payout_sent_at' => $validated['payout_sent_at'] ?? null,
                    'rejection_reason' => $validated['rejection_reason'] ?? null,
                ]
            );
        }

        return back()->with('success', 'Withdrawal status updated.');
    })->name('withdrawals.status.update');

    Route::get('/vendors', function (Request $request) {
        $queryText = trim((string) $request->query('q', ''));
        $approval = (string) $request->query('approval', 'all');

        $vendors = User::query()
            ->where('role', 'vendor')
            ->withCount('vendorProducts')
            ->withCount('vendorOrders')
            ->withSum('vendorOrders as units_sold', 'quantity')
            ->withSum('vendorOrders as revenue_total', 'total_amount')
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where(function ($inner) use ($queryText) {
                    $inner->where('name', 'like', '%' . $queryText . '%')
                        ->orWhere('email', 'like', '%' . $queryText . '%')
                        ->orWhere('vendor_store_name', 'like', '%' . $queryText . '%')
                        ->orWhere('vendor_username', 'like', '%' . $queryText . '%');
                });
            })
            ->when($approval === 'approved', fn ($query) => $query->whereNotNull('vendor_approved_at'))
            ->when($approval === 'pending', fn ($query) => $query->whereNull('vendor_approved_at'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.vendors', [
            'vendors' => $vendors,
            'filters' => [
                'q' => $queryText,
                'approval' => $approval,
            ],
            'canApproveVendors' => $request->user()->canApproveVendors(),
        ]);
    })->name('vendors.index');

    Route::get('/vendors/{vendor}', function (User $vendor) {
        abort_unless($vendor->role === 'vendor', 404);

        $vendor->loadCount('vendorProducts')
            ->loadCount('vendorOrders')
            ->loadSum('vendorOrders as units_sold', 'quantity')
            ->loadSum('vendorOrders as revenue_total', 'total_amount');

        $statusCounts = VendorOrder::query()
            ->where('user_id', $vendor->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $products = VendorProduct::query()
            ->where('user_id', $vendor->id)
            ->withCount('orders')
            ->withSum('orders as units_sold', 'quantity')
            ->withSum('orders as revenue_total', 'total_amount')
            ->latest('id')
            ->take(12)
            ->get();

        $orders = VendorOrder::query()
            ->where('user_id', $vendor->id)
            ->with(['product', 'customer'])
            ->latest('placed_at')
            ->latest('id')
            ->take(15)
            ->get();

        return view('admin.vendor-show', [
            'vendor' => $vendor,
            'products' => $products,
            'orders' => $orders,
            'statusCounts' => $statusCounts,
        ]);
    })->name('vendors.show');

    Route::get('/users', function (Request $request) {
        $queryText = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', 'all');

        $users = User::query()
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where(function ($inner) use ($queryText) {
                    $inner->where('name', 'like', '%' . $queryText . '%')
                        ->orWhere('email', 'like', '%' . $queryText . '%')
                        ->orWhere('phone', 'like', '%' . $queryText . '%')
                        ->orWhere('vendor_store_name', 'like', '%' . $queryText . '%');
                });
            })
            ->when($roleFilter !== 'all', fn ($query) => $query->where('role', $roleFilter))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'filters' => [
                'q' => $queryText,
                'role' => $roleFilter,
            ],
            'isSuperadminPanel' => false,
        ]);
    })->name('users.index');

    Route::get('/users/create', function () {
        return view('admin.user-form', [
            'userRecord' => null,
            'isSuperadminPanel' => false,
        ]);
    })->name('users.create');

    Route::post('/users', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(['customer', 'vendor', 'admin'])],
            'vendor_store_name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'vendor_approved' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'vendor_store_name' => $validated['role'] === 'vendor' ? ($validated['vendor_store_name'] ?? null) : null,
            'vendor_approved_at' => $validated['role'] === 'vendor' && ($validated['vendor_approved'] ?? false) ? now() : null,
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    })->name('users.store');

    Route::get('/users/{user}/edit', function (Request $request, User $user) {
        if ($user->role === 'superadmin' && $request->user()->role !== 'superadmin') {
            abort(403);
        }

        return view('admin.user-form', [
            'userRecord' => $user,
            'isSuperadminPanel' => false,
        ]);
    })->name('users.edit');

    Route::put('/users/{user}', function (Request $request, User $user) {
        if ($user->role === 'superadmin' && $request->user()->role !== 'superadmin') {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in(['customer', 'vendor', 'admin'])],
            'vendor_store_name' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'vendor_approved' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'vendor_store_name' => $validated['role'] === 'vendor' ? ($validated['vendor_store_name'] ?? null) : null,
            'vendor_approved_at' => $validated['role'] === 'vendor' && ($validated['vendor_approved'] ?? false) ? ($user->vendor_approved_at ?: now()) : null,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    })->name('users.update');

    Route::post('/users/{user}/status', function (Request $request, User $user) {
        if ($user->role === 'superadmin') {
            abort(403);
        }

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ((int) $request->user()->id === (int) $user->id && ! (bool) $validated['is_active']) {
            return back()->withErrors([
                'is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        $user->update([
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('success', (bool) $validated['is_active'] ? 'User activated.' : 'User deactivated.');
    })->name('users.status.update');

    Route::get('/customers', function (Request $request) {
        $queryText = trim((string) $request->query('q', ''));
        $verification = (string) $request->query('verification', 'all');

        $customers = User::query()
            ->where('role', 'customer')
            ->withCount('customerOrders')
            ->withSum('customerOrders as spend_total', 'total_amount')
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where(function ($inner) use ($queryText) {
                    $inner->where('name', 'like', '%' . $queryText . '%')
                        ->orWhere('email', 'like', '%' . $queryText . '%')
                        ->orWhere('phone', 'like', '%' . $queryText . '%');
                });
            })
            ->when($verification === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when($verification === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.customers', [
            'customers' => $customers,
            'filters' => [
                'q' => $queryText,
                'verification' => $verification,
            ],
        ]);
    })->name('customers.index');

    Route::get('/product-categories', function () {
        $categories = ProductCategory::query()
            ->orderBy('name')
            ->get()
            ->map(function (ProductCategory $category) {
                $category->products_count = VendorProduct::query()
                    ->where('category', $category->name)
                    ->count();

                return $category;
            });

        return view('admin.product-categories', [
            'categories' => $categories,
        ]);
    })->name('product-categories.index');

    Route::post('/product-categories', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $name = trim((string) $validated['name']);

        $existingCategory = ProductCategory::query()
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->first();

        if (! $existingCategory) {
            $baseSlug = Str::slug($name);
            $slug = $baseSlug !== '' ? $baseSlug : 'category';
            $suffix = 2;

            while (ProductCategory::query()->where('slug', $slug)->exists()) {
                $slug = ($baseSlug !== '' ? $baseSlug : 'category') . '-' . $suffix;
                $suffix++;
            }

            ProductCategory::query()->create([
                'name' => $name,
                'slug' => $slug,
            ]);
        }

        return back()->with('success', 'Product category saved.');
    })->name('product-categories.store');

    Route::put('/product-categories/{category}', function (Request $request, ProductCategory $category) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $name = trim((string) $validated['name']);
        $existingCategory = ProductCategory::query()
            ->where('id', '!=', $category->id)
            ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
            ->first();

        if ($existingCategory) {
            return back()->withErrors([
                'name' => 'Another category with this name already exists.',
            ]);
        }

        $baseSlug = Str::slug($name);
        $slug = $baseSlug !== '' ? $baseSlug : 'category';
        $suffix = 2;

        while (ProductCategory::query()->where('id', '!=', $category->id)->where('slug', $slug)->exists()) {
            $slug = ($baseSlug !== '' ? $baseSlug : 'category') . '-' . $suffix;
            $suffix++;
        }

        $oldName = (string) $category->name;
        $category->update([
            'name' => $name,
            'slug' => $slug,
        ]);

        if (Str::lower($oldName) !== Str::lower($name)) {
            VendorProduct::query()
                ->whereRaw('LOWER(category) = ?', [Str::lower($oldName)])
                ->update(['category' => $name]);
        }

        return back()->with('success', 'Product category updated.');
    })->name('product-categories.update');

    Route::delete('/product-categories/{category}', function (ProductCategory $category) {
        $inUse = VendorProduct::query()->where('category', $category->name)->exists();

        if ($inUse) {
            return back()->withErrors([
                'name' => 'This category is currently used by products and cannot be deleted.',
            ]);
        }

        $category->delete();

        return back()->with('success', 'Product category deleted.');
    })->name('product-categories.destroy');

    Route::get('/pickup-locations', function () {
        $locations = PickupLocation::query()
            ->with('creator')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $cityFees = collect(gtb_shipping_city_fee_map())
            ->map(fn (int $fee, string $cityKey) => [
                'city_key' => $cityKey,
                'city' => Str::title($cityKey),
                'fee' => $fee,
            ])
            ->sortBy('city')
            ->values();

        return view('admin.pickup-locations', [
            'locations' => $locations,
            'cityFees' => $cityFees,
            'defaultShippingFee' => PlatformSettings::get('shipping_default_fee', ''),
        ]);
    })->name('pickup-locations.index');

    Route::post('/pickup-locations/shipping-fees', function (Request $request) {
        $validated = $request->validate([
            'default_shipping_fee' => ['nullable', 'integer', 'min:0'],
            'city_fee_rows' => ['nullable', 'array'],
            'city_fee_rows.*.city' => ['nullable', 'string', 'max:120'],
            'city_fee_rows.*.fee' => ['nullable', 'integer', 'min:0'],
        ]);

        $rows = collect($validated['city_fee_rows'] ?? [])
            ->map(function (array $row) {
                return [
                    'city' => trim((string) ($row['city'] ?? '')),
                    'fee' => isset($row['fee']) ? (int) $row['fee'] : null,
                ];
            })
            ->filter(fn (array $row) => $row['city'] !== '' && $row['fee'] !== null)
            ->values();

        $map = [];
        foreach ($rows as $row) {
            $map[gtb_normalize_city_key($row['city'])] = (int) $row['fee'];
        }

        PlatformSettings::set('shipping_city_fees_json', json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        PlatformSettings::set('shipping_default_fee', (string) ($validated['default_shipping_fee'] ?? ''));

        return back()->with('success', 'Shipping city fees updated.');
    })->name('pickup-locations.shipping-fees.update');

    Route::post('/pickup-locations', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        PickupLocation::query()->create([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'created_by_user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Pickup location saved.');
    })->name('pickup-locations.store');

    Route::put('/pickup-locations/{location}', function (Request $request, PickupLocation $location) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $location->update([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return back()->with('success', 'Pickup location updated.');
    })->name('pickup-locations.update');

    Route::delete('/pickup-locations/{location}', function (PickupLocation $location) {
        $hasLegacyVendors = VendorShippingProfile::query()
            ->where('pickup_location_id', $location->id)
            ->exists();

        $hasSelectedVendors = DB::table('vendor_shipping_profile_pickup_location')
            ->where('pickup_location_id', $location->id)
            ->exists();

        if ($hasLegacyVendors || $hasSelectedVendors) {
            return back()->withErrors([
                'pickup_location' => 'This pickup location is used by at least one vendor shipping profile and cannot be deleted.',
            ]);
        }

        $location->delete();

        return back()->with('success', 'Pickup location deleted.');
    })->name('pickup-locations.destroy');

    Route::get('/orders', function (Request $request) {
        $queryText = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $vendorId = (int) $request->query('vendor_id', 0);

        $orders = VendorOrder::query()
            ->with(['user', 'customer', 'product'])
            ->when($vendorId > 0, fn ($query) => $query->where('user_id', $vendorId))
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where(function ($inner) use ($queryText) {
                    $inner->where('order_number', 'like', '%' . $queryText . '%')
                        ->orWhere('customer_name', 'like', '%' . $queryText . '%')
                        ->orWhere('customer_email', 'like', '%' . $queryText . '%')
                        ->orWhereHas('user', fn ($vendorQuery) => $vendorQuery->where('vendor_store_name', 'like', '%' . $queryText . '%')->orWhere('name', 'like', '%' . $queryText . '%'));
                });
            })
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest('placed_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $statusCounts = VendorOrder::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.orders', [
            'orders' => $orders,
            'statusCounts' => $statusCounts,
            'filters' => [
                'q' => $queryText,
                'status' => $status,
                'vendor_id' => $vendorId > 0 ? $vendorId : null,
            ],
        ]);
    })->name('orders.index');

    Route::post('/orders/{order}/status', function (Request $request, VendorOrder $order) {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,paid,processing,shipped,completed,cancelled,refunded'],
        ]);

        $currentStatus = (string) $order->status;
        $nextStatus = (string) $validated['status'];

        if ($currentStatus === $nextStatus) {
            return back()->with('success', 'Order status is already set to ' . $nextStatus . '.');
        }

        $allowedTransitions = [
            'pending' => ['paid', 'processing', 'cancelled'],
            'paid' => ['processing', 'shipped', 'completed', 'cancelled'],
            'processing' => ['shipped', 'completed', 'cancelled'],
            'shipped' => ['completed', 'cancelled'],
            'completed' => ['refunded'],
            'cancelled' => [],
            'refunded' => [],
        ];

        $allowedNextStatuses = $allowedTransitions[$currentStatus] ?? [];
        if (! in_array($nextStatus, $allowedNextStatuses, true)) {
            return back()->withErrors([
                'status' => 'Invalid status transition from ' . $currentStatus . ' to ' . $nextStatus . '.',
            ]);
        }

        $product = $order->product ?: VendorProduct::query()->find($order->vendor_product_id);
        $stockDeducted = (bool) $order->stock_deducted;

        if ($currentStatus !== 'completed' && $nextStatus === 'completed') {
            if (! $product) {
                return back()->withErrors([
                    'status' => 'Cannot mark as completed because the linked product no longer exists.',
                ]);
            }

            if ($product->stock < (int) $order->quantity) {
                return back()->withErrors([
                    'status' => 'Insufficient stock to mark this order as completed.',
                ]);
            }

            $product->update([
                'stock' => max(0, (int) $product->stock - (int) $order->quantity),
            ]);

            $stockDeducted = true;
        }

        if ($currentStatus === 'completed' && $nextStatus === 'refunded' && $stockDeducted && $product) {
            $product->update([
                'stock' => (int) $product->stock + (int) $order->quantity,
            ]);

            $stockDeducted = false;
        }

        $order->update([
            'status' => $nextStatus,
            'stock_deducted' => $stockDeducted,
        ]);

        if ($currentStatus !== 'paid' && $nextStatus === 'paid') {
            gtb_mark_order_paid_and_notify($order->fresh());
        }

        if ($order->customer_user_id) {
            $customer = User::query()->find($order->customer_user_id);
            if ($customer) {
                $customer->notify(new CustomerOrderStatusUpdatedNotification($order->fresh(), $currentStatus, $nextStatus));
            }
        }

        VendorActivity::log(
            $order->user_id,
            $request->user()?->id,
            'order.status.quick_update.admin',
            'Order ' . $order->order_number . ' status changed from ' . $currentStatus . ' to ' . $nextStatus . ' from admin orders table.',
            VendorOrder::class,
            $order->id,
            [
                'from_status' => $currentStatus,
                'to_status' => $nextStatus,
                'actor_role' => $request->user()?->role,
            ]
        );

        return back()->with('success', 'Order status updated to ' . $nextStatus . '.');
    })->name('orders.status.update');

    Route::get('/support', function (Request $request) {
        $status = (string) $request->query('status', 'all');
        $source = (string) $request->query('source', 'all');

        $tickets = VendorSupportTicket::query()
            ->with(['vendor', 'actor', 'replies.sender'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($source !== 'all', fn ($query) => $query->where('source', $source))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $statusCounts = VendorSupportTicket::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.support', [
            'tickets' => $tickets,
            'statusCounts' => $statusCounts,
            'filters' => [
                'status' => $status,
                'source' => $source,
            ],
        ]);
    })->name('support.index');

    Route::post('/support/{ticket}/status', function (Request $request, VendorSupportTicket $ticket) {
        $validated = $request->validate([
            'status' => ['required', 'in:open,pending,resolved'],
        ]);

        $previousStatus = (string) $ticket->status;
        $nextStatus = (string) $validated['status'];
        $ticket->update(['status' => $nextStatus]);

        if ($previousStatus !== $nextStatus) {
            $customer = $ticket->actor;
            if ($customer && $customer->role === 'customer') {
                $throttleMinutes = max(1, min(1440, (int) PlatformSettings::get('support_status_notify_throttle_minutes', '5')));

                $throttled = $customer->notifications()
                    ->where('type', CustomerSupportTicketStatusUpdatedNotification::class)
                    ->where('data->ticket_id', $ticket->id)
                    ->where('data->to_status', $nextStatus)
                    ->where('created_at', '>=', now()->subMinutes($throttleMinutes))
                    ->exists();

                if (! $throttled) {
                    $customer->notify(new CustomerSupportTicketStatusUpdatedNotification($ticket, $previousStatus, $nextStatus));
                }
            }
        }

        return back()->with('success', 'Ticket status updated.');
    })->name('support.status.update');

    Route::get('/insights', function () {
        $topVendors = User::query()
            ->where('role', 'vendor')
            ->withCount('vendorOrders')
            ->withSum('vendorOrders as revenue_total', 'total_amount')
            ->withSum('vendorOrders as units_sold', 'quantity')
            ->orderByDesc('revenue_total')
            ->take(8)
            ->get();

        $recentActivities = VendorActivityLog::query()
            ->with(['vendor', 'actor'])
            ->latest('id')
            ->take(20)
            ->get();

        return view('admin.insights', [
            'kpis' => [
                'vendors' => (int) User::query()->where('role', 'vendor')->count(),
                'customers' => (int) User::query()->where('role', 'customer')->count(),
                'orders' => (int) VendorOrder::query()->count(),
                'revenue' => (int) VendorOrder::query()->sum('total_amount'),
                'open_tickets' => (int) VendorSupportTicket::query()->whereIn('status', ['open', 'pending'])->count(),
                'pending_withdrawals' => (int) VendorWithdrawalRequest::query()->where('status', 'pending')->count(),
            ],
            'topVendors' => $topVendors,
            'recentActivities' => $recentActivities,
        ]);
    })->name('insights.index');

    Route::get('/analytics', function (Request $request) {
        $range = (string) $request->query('range', '30d');
        $days = match ($range) {
            '7d' => 7,
            '90d' => 90,
            default => 30,
        };

        $from = now()->subDays($days - 1)->startOfDay();

        $summary = VendorOrder::query()
            ->whereNotNull('placed_at')
            ->where('placed_at', '>=', $from)
            ->selectRaw('COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as revenue_total')
            ->first();

        $dailyPerformance = VendorOrder::query()
            ->whereNotNull('placed_at')
            ->where('placed_at', '>=', $from)
            ->selectRaw('DATE(placed_at) as period, COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as revenue_total')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $paymentMethodBreakdown = \App\Models\OrderPayment::query()
            ->whereHas('order', fn ($q) => $q->whereNotNull('placed_at')->where('placed_at', '>=', $from))
            ->selectRaw("method, COUNT(*) as payments_count, COALESCE(SUM(amount), 0) as total_amount, SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count, SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count")
            ->groupBy('method')
            ->orderByDesc('total_amount')
            ->get();

        return view('admin.analytics', [
            'range' => in_array($range, ['7d', '30d', '90d'], true) ? $range : '30d',
            'days' => $days,
            'kpis' => [
                'revenue' => (int) ($summary->revenue_total ?? 0),
                'orders' => (int) ($summary->orders_count ?? 0),
                'new_customers' => (int) User::query()->where('role', 'customer')->where('created_at', '>=', $from)->count(),
                'new_vendors' => (int) User::query()->where('role', 'vendor')->where('created_at', '>=', $from)->count(),
                'open_tickets' => (int) VendorSupportTicket::query()->whereIn('status', ['open', 'pending'])->count(),
                'pending_withdrawals' => (int) VendorWithdrawalRequest::query()->where('status', 'pending')->count(),
            ],
            'dailyPerformance' => $dailyPerformance,
            'paymentMethodBreakdown' => $paymentMethodBreakdown,
            'topVendors' => User::query()
                ->where('role', 'vendor')
                ->withSum(['vendorOrders as revenue_total' => fn ($query) => $query->whereNotNull('placed_at')->where('placed_at', '>=', $from)], 'total_amount')
                ->withCount(['vendorOrders as orders_count' => fn ($query) => $query->whereNotNull('placed_at')->where('placed_at', '>=', $from)])
                ->orderByDesc('revenue_total')
                ->take(8)
                ->get(),
        ]);
    })->name('analytics.index');

    Route::get('/payment-methods', function () {
        $defaultCallbackUrl = rtrim((string) config('app.url'), '/') . '/payments/mpesa/callback';
        $defaultB2cResultUrl = rtrim((string) config('app.url'), '/') . '/payments/mpesa/b2c/result';
        $defaultB2cTimeoutUrl = rtrim((string) config('app.url'), '/') . '/payments/mpesa/b2c/timeout';

        $catalog = [
            'mpesa' => ['label' => 'M-Pesa (Safaricom Daraja)', 'description' => 'STK push checkout via Safaricom Daraja API.'],
            'custom' => ['label' => PlatformSettings::get('payment_method_custom_label', 'Custom'), 'description' => 'Manual payment instructions for customers.'],
        ];

        $methods = collect($catalog)->map(function (array $meta, string $key) {
            return [
                'key' => $key,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'enabled' => PlatformSettings::get('payment_method_' . $key . '_enabled', $key === 'mpesa' ? '1' : '0') === '1',
            ];
        })->values();

        return view('admin.payment-methods', [
            'methods' => $methods,
            'defaultMethod' => PlatformSettings::get('payment_method_default', 'mpesa'),
            'mpesaEnvironment' => PlatformSettings::get('mpesa_environment', env('MPESA_ENVIRONMENT', 'sandbox')),
            'mpesaConsumerKey' => PlatformSettings::get('mpesa_consumer_key', env('MPESA_CONSUMER_KEY')),
            'mpesaConsumerSecret' => PlatformSettings::get('mpesa_consumer_secret', env('MPESA_CONSUMER_SECRET')),
            'mpesaShortcode' => PlatformSettings::get('mpesa_shortcode', env('MPESA_SHORTCODE')),
            'mpesaPasskey' => PlatformSettings::get('mpesa_passkey', env('MPESA_PASSKEY')),
            'mpesaCallbackUrl' => PlatformSettings::get('mpesa_callback_url', env('MPESA_CALLBACK_URL', $defaultCallbackUrl)),
            'defaultCallbackUrl' => $defaultCallbackUrl,
            'b2cEnvironment' => PlatformSettings::get('b2c_environment', env('B2C_ENVIRONMENT', 'sandbox')),
            'b2cConsumerKey' => PlatformSettings::get('b2c_consumer_key', env('B2C_CONSUMER_KEY', env('MPESA_CONSUMER_KEY'))),
            'b2cConsumerSecret' => PlatformSettings::get('b2c_consumer_secret', env('B2C_CONSUMER_SECRET', env('MPESA_CONSUMER_SECRET'))),
            'b2cShortcode' => PlatformSettings::get('b2c_shortcode', env('B2C_SHORTCODE', env('MPESA_SHORTCODE'))),
            'b2cInitiatorName' => PlatformSettings::get('b2c_initiator_name', env('B2C_INITIATOR_NAME')),
            'b2cSecurityCredential' => PlatformSettings::get('b2c_security_credential', env('B2C_SECURITY_CREDENTIAL')),
            'b2cCommandId' => PlatformSettings::get('b2c_command_id', env('B2C_COMMAND_ID', 'BusinessPayment')),
            'b2cResultUrl' => PlatformSettings::get('b2c_result_url', env('B2C_RESULT_URL', $defaultB2cResultUrl)),
            'b2cTimeoutUrl' => PlatformSettings::get('b2c_timeout_url', env('B2C_TIMEOUT_URL', $defaultB2cTimeoutUrl)),
            'defaultB2cResultUrl' => $defaultB2cResultUrl,
            'defaultB2cTimeoutUrl' => $defaultB2cTimeoutUrl,
            'stkLastTestedAt' => PlatformSettings::get('payment_test_stk_last_passed_at'),
            'stkLastTestedBy' => PlatformSettings::get('payment_test_stk_last_passed_by'),
            'b2cLastTestedAt' => PlatformSettings::get('payment_test_b2c_last_passed_at'),
            'b2cLastTestedBy' => PlatformSettings::get('payment_test_b2c_last_passed_by'),
            'customPaymentLabel' => PlatformSettings::get('payment_method_custom_label', 'Custom'),
            'customPaymentDescription' => PlatformSettings::get('payment_method_custom_description', 'Use manual payment instructions provided by the merchant.'),
            'manualMpesaNumber' => PlatformSettings::get('manual_mpesa_number', ''),
            'googleEnabled' => PlatformSettings::get('social_google_enabled', '0') === '1',
            'googleClientId' => PlatformSettings::get('social_google_client_id', ''),
            'googleClientSecret' => PlatformSettings::get('social_google_client_secret', ''),
            'googleRedirectUri' => PlatformSettings::get('social_google_redirect_uri', rtrim((string) config('app.url'), '/') . '/auth/social/google/callback'),
            'twitterEnabled' => PlatformSettings::get('social_twitter_enabled', '0') === '1',
            'twitterClientId' => PlatformSettings::get('social_twitter_client_id', ''),
            'twitterClientSecret' => PlatformSettings::get('social_twitter_client_secret', ''),
            'twitterRedirectUri' => PlatformSettings::get('social_twitter_redirect_uri', rtrim((string) config('app.url'), '/') . '/auth/social/twitter/callback'),
        ]);
    })->name('payment-methods.index');

    Route::post('/payment-methods', function (Request $request) {
        $keys = ['mpesa', 'custom'];

        $validated = $request->validate([
            'default_method' => ['required', Rule::in($keys)],
            'enabled_methods' => ['array'],
            'enabled_methods.*' => [Rule::in($keys)],
            'mpesa_environment' => ['required', Rule::in(['sandbox', 'live'])],
            'mpesa_consumer_key' => ['nullable', 'string', 'max:255'],
            'mpesa_consumer_secret' => ['nullable', 'string', 'max:255'],
            'mpesa_shortcode' => ['nullable', 'string', 'max:40'],
            'mpesa_passkey' => ['nullable', 'string', 'max:255'],
            'mpesa_callback_url' => ['nullable', 'url', 'max:500'],
            'b2c_environment' => ['required', Rule::in(['sandbox', 'live'])],
            'b2c_consumer_key' => ['nullable', 'string', 'max:255'],
            'b2c_consumer_secret' => ['nullable', 'string', 'max:255'],
            'b2c_shortcode' => ['nullable', 'string', 'max:40'],
            'b2c_initiator_name' => ['nullable', 'string', 'max:120'],
            'b2c_security_credential' => ['nullable', 'string', 'max:2000'],
            'b2c_command_id' => ['required', Rule::in(['BusinessPayment', 'SalaryPayment', 'PromotionPayment'])],
            'b2c_result_url' => ['nullable', 'url', 'max:500'],
            'b2c_timeout_url' => ['nullable', 'url', 'max:500'],
            'custom_payment_label' => ['nullable', 'string', 'max:80'],
            'custom_payment_description' => ['nullable', 'string', 'max:1000'],
            'manual_mpesa_number' => ['nullable', 'string', 'max:20', 'regex:/^\s*(\+?254|0)?\s*[17](\s?\d){8}\s*$/'],
            'social_google_enabled' => ['nullable', 'boolean'],
            'social_google_client_id' => ['nullable', 'string', 'max:255'],
            'social_google_client_secret' => ['nullable', 'string', 'max:255'],
            'social_google_redirect_uri' => ['nullable', 'url', 'max:500'],
            'social_twitter_enabled' => ['nullable', 'boolean'],
            'social_twitter_client_id' => ['nullable', 'string', 'max:255'],
            'social_twitter_client_secret' => ['nullable', 'string', 'max:255'],
            'social_twitter_redirect_uri' => ['nullable', 'url', 'max:500'],
        ]);

        $enabledMethods = collect($validated['enabled_methods'] ?? [])->values()->all();

        if (! in_array($validated['default_method'], $enabledMethods, true)) {
            return back()->withErrors([
                'default_method' => 'The default payment method must be enabled.',
            ]);
        }

        foreach ($keys as $key) {
            PlatformSettings::set('payment_method_' . $key . '_enabled', in_array($key, $enabledMethods, true) ? '1' : '0');
        }

        PlatformSettings::set('payment_method_default', $validated['default_method']);
        PlatformSettings::set('mpesa_environment', (string) $validated['mpesa_environment']);
        PlatformSettings::set('mpesa_consumer_key', (string) ($validated['mpesa_consumer_key'] ?? ''));
        PlatformSettings::set('mpesa_consumer_secret', (string) ($validated['mpesa_consumer_secret'] ?? ''));
        PlatformSettings::set('mpesa_shortcode', (string) ($validated['mpesa_shortcode'] ?? ''));
        PlatformSettings::set('mpesa_passkey', (string) ($validated['mpesa_passkey'] ?? ''));
        PlatformSettings::set('mpesa_callback_url', trim((string) ($validated['mpesa_callback_url'] ?? '')));
        PlatformSettings::set('b2c_environment', (string) $validated['b2c_environment']);
        PlatformSettings::set('b2c_consumer_key', (string) ($validated['b2c_consumer_key'] ?? ''));
        PlatformSettings::set('b2c_consumer_secret', (string) ($validated['b2c_consumer_secret'] ?? ''));
        PlatformSettings::set('b2c_shortcode', (string) ($validated['b2c_shortcode'] ?? ''));
        PlatformSettings::set('b2c_initiator_name', (string) ($validated['b2c_initiator_name'] ?? ''));
        PlatformSettings::set('b2c_security_credential', (string) ($validated['b2c_security_credential'] ?? ''));
        PlatformSettings::set('b2c_command_id', (string) $validated['b2c_command_id']);
        PlatformSettings::set('b2c_result_url', trim((string) ($validated['b2c_result_url'] ?? '')));
        PlatformSettings::set('b2c_timeout_url', trim((string) ($validated['b2c_timeout_url'] ?? '')));
        PlatformSettings::set('payment_method_custom_label', (string) ($validated['custom_payment_label'] ?? 'Custom'));
        PlatformSettings::set('payment_method_custom_description', (string) ($validated['custom_payment_description'] ?? 'Use manual payment instructions provided by the merchant.'));
        PlatformSettings::set('manual_mpesa_number', gtb_manual_mpesa_number_normalize((string) ($validated['manual_mpesa_number'] ?? '')));
        PlatformSettings::set('social_google_enabled', ($validated['social_google_enabled'] ?? false) ? '1' : '0');
        PlatformSettings::set('social_google_client_id', (string) ($validated['social_google_client_id'] ?? ''));
        PlatformSettings::set('social_google_client_secret', (string) ($validated['social_google_client_secret'] ?? ''));
        PlatformSettings::set('social_google_redirect_uri', trim((string) ($validated['social_google_redirect_uri'] ?? '')));
        PlatformSettings::set('social_twitter_enabled', ($validated['social_twitter_enabled'] ?? false) ? '1' : '0');
        PlatformSettings::set('social_twitter_client_id', (string) ($validated['social_twitter_client_id'] ?? ''));
        PlatformSettings::set('social_twitter_client_secret', (string) ($validated['social_twitter_client_secret'] ?? ''));
        PlatformSettings::set('social_twitter_redirect_uri', trim((string) ($validated['social_twitter_redirect_uri'] ?? '')));

        return back()->with('success', 'Payment methods settings updated.');
    })->name('payment-methods.update');

    Route::post('/payment-methods/test', function (Request $request) {
        $validated = $request->validate([
            'test_type' => ['required', Rule::in(['stk', 'b2c'])],
        ]);

        $mpesa = app(MpesaDarajaService::class);
        $result = $validated['test_type'] === 'b2c'
            ? $mpesa->validateB2cConfiguration()
            : $mpesa->validateStkConfiguration();

        if ((bool) ($result['success'] ?? false)) {
            $actor = $request->user();
            $actorLabel = $actor
                ? trim((string) ($actor->name ?: $actor->email ?: ('User #' . $actor->id))) . ' (' . $actor->role . ')'
                : 'System';

            PlatformSettings::set('payment_test_' . $validated['test_type'] . '_last_passed_at', now()->toISOString());
            PlatformSettings::set('payment_test_' . $validated['test_type'] . '_last_passed_by', $actorLabel);
        }

        return back()->with('payment_test_result', [
            'type' => $validated['test_type'],
            'success' => (bool) ($result['success'] ?? false),
            'message' => (string) ($result['message'] ?? 'No response.'),
            'details' => array_values((array) ($result['details'] ?? [])),
        ]);
    })->name('payment-methods.test');

    Route::get('/payment-transactions', function (Request $request) {
        $status = (string) $request->query('status', 'all');
        $reference = trim((string) $request->query('reference', ''));

        $transactions = VendorOrder::query()
            ->with(['user', 'customer', 'product'])
            ->where('payment_method', 'mpesa')
            ->when($status !== 'all', fn ($query) => $query->where('payment_status', $status))
            ->when($reference !== '', fn ($query) => $query->where(function ($inner) use ($reference) {
                $inner->where('payment_reference', 'like', '%' . $reference . '%')
                    ->orWhere('order_number', 'like', '%' . $reference . '%');
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.payment-transactions', [
            'transactions' => $transactions,
            'filters' => [
                'status' => $status,
                'reference' => $reference,
            ],
        ]);
    })->name('payment-transactions.index');

    Route::get('/email-campaigns', function (Request $request) {
        $subscriberStatus = (string) $request->query('subscriber_status', 'all');
        $templateRows = json_decode((string) PlatformSettings::get('email_campaign_templates', '[]'), true);
        $templates = collect(is_array($templateRows) ? $templateRows : [])
            ->filter(fn ($item) => is_array($item) && ! empty($item['id']) && ! empty($item['name']))
            ->map(function (array $item) {
                $item['category'] = trim((string) ($item['category'] ?? 'general'));
                if ($item['category'] === '') {
                    $item['category'] = 'general';
                }
                return $item;
            })
            ->values();

        $subscribers = NewsletterSubscriber::query()
            ->when(in_array($subscriberStatus, ['active', 'unsubscribed'], true), fn ($query) => $query->where('status', $subscriberStatus))
            ->latest('id')
            ->paginate(20, ['*'], 'subscribers_page')
            ->withQueryString();

        $campaigns = EmailCampaign::query()
            ->with('creator')
            ->latest('id')
            ->paginate(15, ['*'], 'campaigns_page')
            ->withQueryString();

        return view('admin.email-campaigns', [
            'subscribers' => $subscribers,
            'campaigns' => $campaigns,
            'templates' => $templates,
            'subscriberStatus' => in_array($subscriberStatus, ['all', 'active', 'unsubscribed'], true) ? $subscriberStatus : 'all',
            'stats' => [
                'total_subscribers' => (int) NewsletterSubscriber::query()->count(),
                'active_subscribers' => (int) NewsletterSubscriber::query()->where('status', 'active')->count(),
                'sent_campaigns' => (int) EmailCampaign::query()->where('status', 'sent')->count(),
            ],
        ]);
    })->name('email-campaigns.index');

    Route::post('/email-campaigns/templates', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(['general', 'product-launch', 'promo', 'event'])],
            'builder_title' => ['nullable', 'string', 'max:180'],
            'builder_intro' => ['nullable', 'string', 'max:2000'],
            'builder_body' => ['nullable', 'string', 'max:15000'],
            'builder_image_url' => ['nullable', 'url', 'max:2000'],
            'builder_button_text' => ['nullable', 'string', 'max:80'],
            'builder_button_url' => ['nullable', 'url', 'max:2000'],
            'builder_footer_note' => ['nullable', 'string', 'max:2000'],
            'advanced_html' => ['nullable', 'string', 'max:20000'],
        ]);

        $existing = json_decode((string) PlatformSettings::get('email_campaign_templates', '[]'), true);
        $templates = collect(is_array($existing) ? $existing : []);

        $template = [
            'id' => (string) Str::uuid(),
            'name' => trim((string) $validated['name']),
            'category' => trim((string) ($validated['category'] ?? 'general')),
            'builder_title' => trim((string) ($validated['builder_title'] ?? '')),
            'builder_intro' => trim((string) ($validated['builder_intro'] ?? '')),
            'builder_body' => trim((string) ($validated['builder_body'] ?? '')),
            'builder_image_url' => trim((string) ($validated['builder_image_url'] ?? '')),
            'builder_button_text' => trim((string) ($validated['builder_button_text'] ?? '')),
            'builder_button_url' => trim((string) ($validated['builder_button_url'] ?? '')),
            'builder_footer_note' => trim((string) ($validated['builder_footer_note'] ?? '')),
            'advanced_html' => trim((string) ($validated['advanced_html'] ?? '')),
            'created_at' => now()->toISOString(),
        ];

        $templates->prepend($template);
        $templates = $templates->take(50)->values();

        PlatformSettings::set('email_campaign_templates', json_encode($templates->all(), JSON_UNESCAPED_UNICODE));

        return back()
            ->with('success', 'Template saved.')
            ->with('saved_template_id', (string) $template['id']);
    })->name('email-campaigns.templates.store');

    Route::post('/email-campaigns/templates/{templateId}/update', function (Request $request, string $templateId) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(['general', 'product-launch', 'promo', 'event'])],
            'builder_title' => ['nullable', 'string', 'max:180'],
            'builder_intro' => ['nullable', 'string', 'max:2000'],
            'builder_body' => ['nullable', 'string', 'max:15000'],
            'builder_image_url' => ['nullable', 'url', 'max:2000'],
            'builder_button_text' => ['nullable', 'string', 'max:80'],
            'builder_button_url' => ['nullable', 'url', 'max:2000'],
            'builder_footer_note' => ['nullable', 'string', 'max:2000'],
            'advanced_html' => ['nullable', 'string', 'max:20000'],
        ]);

        $existing = json_decode((string) PlatformSettings::get('email_campaign_templates', '[]'), true);
        $templates = collect(is_array($existing) ? $existing : []);

        $updated = false;
        $templates = $templates->map(function ($item) use ($templateId, $validated, &$updated) {
            if (! is_array($item) || (string) ($item['id'] ?? '') !== $templateId) {
                return $item;
            }

            $updated = true;

            return array_merge($item, [
                'name' => trim((string) $validated['name']),
                'category' => trim((string) ($validated['category'] ?? 'general')),
                'builder_title' => trim((string) ($validated['builder_title'] ?? '')),
                'builder_intro' => trim((string) ($validated['builder_intro'] ?? '')),
                'builder_body' => trim((string) ($validated['builder_body'] ?? '')),
                'builder_image_url' => trim((string) ($validated['builder_image_url'] ?? '')),
                'builder_button_text' => trim((string) ($validated['builder_button_text'] ?? '')),
                'builder_button_url' => trim((string) ($validated['builder_button_url'] ?? '')),
                'builder_footer_note' => trim((string) ($validated['builder_footer_note'] ?? '')),
                'advanced_html' => trim((string) ($validated['advanced_html'] ?? '')),
                'updated_at' => now()->toISOString(),
            ]);
        })->values();

        if (! $updated) {
            return back()->withErrors([
                'name' => 'Template not found or already removed.',
            ]);
        }

        PlatformSettings::set('email_campaign_templates', json_encode($templates->all(), JSON_UNESCAPED_UNICODE));

        return back()
            ->with('success', 'Template updated.')
            ->with('saved_template_id', $templateId);
    })->name('email-campaigns.templates.update');

    Route::post('/email-campaigns/templates/{templateId}/delete', function (string $templateId) {
        $existing = json_decode((string) PlatformSettings::get('email_campaign_templates', '[]'), true);
        $templates = collect(is_array($existing) ? $existing : [])
            ->reject(fn ($item) => is_array($item) && (string) ($item['id'] ?? '') === $templateId)
            ->values();

        PlatformSettings::set('email_campaign_templates', json_encode($templates->all(), JSON_UNESCAPED_UNICODE));

        return back()->with('success', 'Template deleted.');
    })->name('email-campaigns.templates.delete');

    Route::post('/email-campaigns/{campaign}/send', function (EmailCampaign $campaign) {
        if ((string) $campaign->status === 'sending') {
            return back()->with('warning', 'This campaign is currently being sent.');
        }

        $campaign->update([
            'status' => 'sending',
            'last_error' => null,
        ]);

        $result = gtb_send_email_campaign($campaign->fresh());

        if (! ($result['success'] ?? false)) {
            return back()->withErrors([
                'subject' => (string) ($result['error'] ?? 'Campaign sending failed.'),
            ]);
        }

        return back()->with('success', 'Campaign sent. Delivered to ' . number_format((int) ($result['sent_count'] ?? 0)) . ' subscribers.');
    })->name('email-campaigns.send');

    Route::post('/email-campaigns', function (Request $request) {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'content' => ['nullable', 'string', 'max:20000'],
            'builder_title' => ['nullable', 'string', 'max:180'],
            'builder_intro' => ['nullable', 'string', 'max:2000'],
            'builder_body' => ['nullable', 'string', 'max:15000'],
            'builder_image_url' => ['nullable', 'url', 'max:2000'],
            'builder_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'builder_button_text' => ['nullable', 'string', 'max:80'],
            'builder_button_url' => ['nullable', 'url', 'max:2000'],
            'builder_footer_note' => ['nullable', 'string', 'max:2000'],
            'send_now' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('builder_image')) {
            $storedPath = $request->file('builder_image')->store('campaigns', 'public');
            $validated['builder_image_url'] = url(Storage::url($storedPath));
        }

        $content = trim((string) ($validated['content'] ?? ''));
        if ($content === '') {
            $content = gtb_build_campaign_html($validated);
        }

        if ($content === '') {
            return back()->withErrors([
                'content' => 'Add campaign body content using the basic editor.',
            ])->withInput();
        }

        $sendNow = (bool) ($validated['send_now'] ?? false);

        $campaign = EmailCampaign::query()->create([
            'user_id' => $request->user()?->id,
            'subject' => trim((string) $validated['subject']),
            'content' => $content,
            'status' => $sendNow ? 'sending' : 'draft',
        ]);

        if (! $sendNow) {
            return back()->with('success', 'Campaign draft saved.');
        }

        $result = gtb_send_email_campaign($campaign);
        if (! ($result['success'] ?? false)) {
            return back()->withErrors([
                'subject' => (string) ($result['error'] ?? 'Campaign sending failed.'),
            ]);
        }

        if ((string) ($result['status'] ?? '') === 'failed') {
            return back()->with('warning', 'Campaign created, but sending failed. Check mail configuration and campaign logs.');
        }

        return back()->with('success', 'Campaign sent. Delivered to ' . number_format((int) ($result['sent_count'] ?? 0)) . ' subscribers.');
    })->name('email-campaigns.store');
});

Route::middleware(['auth', 'role:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/pending-approval', function () {
        return view('vendor.pending-approval');
    })->name('pending');
});

Route::middleware(['auth', 'role:vendor', 'vendor.approved'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        return view('vendor.dashboard', [
            'stats' => VendorDashboard::stats($user),
            'topProducts' => VendorDashboard::topProducts($user),
            'revenueSeries' => VendorDashboard::revenueSeries($user, 7),
            'recentOrders' => VendorDashboard::orders($user)->take(7),
            'salesRows' => VendorDashboard::salesRows($user),
            'recentActivity' => VendorActivityLog::query()->where('vendor_user_id', $user->id)->latest('id')->take(8)->get(),
            'openSupportTickets' => VendorSupportTicket::query()->where('vendor_user_id', $user->id)->where('status', 'open')->count(),
        ]);
    })->name('dashboard');

    Route::get('/products', function (Request $request) {
        $queryText = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $category = $request->query('category');

        $products = VendorProduct::query()
            ->where('user_id', $request->user()->id)
            ->withCount('orders')
            ->withMax('orders as last_ordered_at', 'placed_at')
            ->withSum('orders as revenue_total', 'total_amount')
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where(function ($inner) use ($queryText) {
                    $inner->where('name', 'like', '%' . $queryText . '%')
                        ->orWhere('description', 'like', '%' . $queryText . '%');
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($category, fn ($query) => $query->where('category', $category))
            ->latest()
            ->get();

        $categories = ProductCategory::query()
            ->orderBy('name')
            ->pluck('name')
            ->values();

        return view('vendor.products', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'q' => $queryText,
                'status' => (string) $status,
                'category' => (string) $category,
            ],
        ]);
    })->name('products');

    Route::get('/products/export', function (Request $request) {
        $vendorId = $request->user()->id;
        $rows = VendorProduct::query()
            ->where('user_id', $vendorId)
            ->orderBy('name')
            ->get();

        $filename = 'vendor-products-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Category', 'Price', 'Stock', 'Status', 'Created At']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->name,
                    $row->category,
                    $row->price,
                    $row->stock,
                    $row->is_active ? 'active' : 'inactive',
                    optional($row->created_at)->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    })->name('products.export');

    Route::get('/products/create', function (Request $request) {
        $categories = ProductCategory::query()->orderBy('name')->get();
        $events = Event::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['approved', 'pending', 'draft'])
            ->orderByDesc('start_at')
            ->get();

        return view('vendor.product-form', [
            'product' => null,
            'categories' => $categories,
            'events' => $events,
        ]);
    })->name('products.create');

    Route::post('/products', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'category' => ['nullable', 'string', 'max:120'],
            'product_type' => ['required', Rule::in(['physical', 'digital', 'both', 'event_ticket'])],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'ticket_group_size' => ['nullable', 'integer', 'min:2', 'max:1000'],
            'ticket_max_per_order' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'ticket_code_prefix' => ['nullable', 'string', 'max:20'],
            'main_image' => ['nullable', 'image', 'max:5120'],
            'gallery_images' => ['nullable', 'array', 'max:8'],
            'gallery_images.*' => ['image', 'max:5120'],
            'digital_file' => ['nullable', 'file', 'max:204800'],
            'download_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'download_expiry_hours' => ['nullable', 'integer', 'min:1', 'max:4320'],
            'variation_titles' => ['nullable', 'array'],
            'variation_titles.*' => ['nullable', 'string', 'max:80'],
            'variation_items' => ['nullable', 'array'],
            'variation_items.*' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $resolvedCategory = '';
        if (! empty($validated['category_id'])) {
            $selectedCategory = ProductCategory::query()->find((int) $validated['category_id']);
            $resolvedCategory = (string) ($selectedCategory?->name ?? '');
        }

        if ($resolvedCategory === '') {
            $resolvedCategory = trim((string) ($validated['category'] ?? ''));
        }

        if ((string) $validated['product_type'] === 'event_ticket' && $resolvedCategory === '') {
            $resolvedCategory = 'Event Tickets';
        }

        if ($resolvedCategory === '') {
            return back()->withErrors([
                'category' => 'Please select an existing category or enter a new one.',
            ])->withInput();
        }

        gtb_find_or_create_product_category($resolvedCategory);

        $resolvedEventId = null;
        if ((string) $validated['product_type'] === 'event_ticket') {
            $resolvedEventId = (int) ($validated['event_id'] ?? 0);
            $event = Event::query()
                ->where('id', $resolvedEventId)
                ->where('user_id', $request->user()->id)
                ->first();

            if (! $event) {
                return back()->withErrors([
                    'event_id' => 'Select one of your events for ticket products.',
                ])->withInput();
            }
        }

        if (in_array($validated['product_type'], ['digital', 'both'], true) && ! $request->hasFile('digital_file')) {
            return back()->withErrors([
                'digital_file' => 'Digital file upload is required for digital products.',
            ])->withInput();
        }

        $mainImagePath = null;
        if ($request->hasFile('main_image')) {
            $stored = $request->file('main_image')->store('vendor-products/images', 'public');
            $mainImagePath = 'storage/' . $stored;
        }

        $galleryPaths = [];
        foreach ((array) $request->file('gallery_images', []) as $galleryImage) {
            if (! $galleryImage) {
                continue;
            }
            $stored = $galleryImage->store('vendor-products/gallery', 'public');
            $galleryPaths[] = 'storage/' . $stored;
        }

        $digitalFilePath = null;
        $digitalFileName = null;
        $digitalFileMime = null;
        $digitalFileSize = null;
        if ($request->hasFile('digital_file')) {
            $file = $request->file('digital_file');
            $stored = $file->store('private/vendor-products/digital', 'local');
            $digitalFilePath = $stored;
            $digitalFileName = $file->getClientOriginalName();
            $digitalFileMime = $file->getMimeType();
            $digitalFileSize = $file->getSize();
        }

        $variationOptions = collect($validated['variation_titles'] ?? [])->map(function ($title, $index) use ($validated) {
            $title = trim((string) $title);
            $itemsRaw = (string) (($validated['variation_items'][$index] ?? ''));
            $items = collect(explode(',', $itemsRaw))
                ->map(fn ($item) => trim((string) $item))
                ->filter()
                ->values()
                ->all();

            if ($title === '' || empty($items)) {
                return null;
            }

            return [
                'title' => $title,
                'items' => $items,
            ];
        })->filter()->values()->all();

        VendorProduct::query()->create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'category' => $resolvedCategory,
            'event_id' => $resolvedEventId,
            'product_type' => $validated['product_type'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'ticket_group_size' => (string) $validated['product_type'] === 'event_ticket' ? ($validated['ticket_group_size'] ?? null) : null,
            'ticket_max_per_order' => (string) $validated['product_type'] === 'event_ticket' ? ($validated['ticket_max_per_order'] ?? 10) : null,
            'ticket_code_prefix' => (string) $validated['product_type'] === 'event_ticket' ? strtoupper(trim((string) ($validated['ticket_code_prefix'] ?? 'GTB'))) : null,
            'image_path' => $mainImagePath,
            'other_images' => $galleryPaths,
            'variation_options' => $variationOptions,
            'digital_file_path' => $digitalFilePath,
            'digital_file_name' => $digitalFileName,
            'digital_file_mime' => $digitalFileMime,
            'digital_file_size' => $digitalFileSize,
            'download_limit' => $validated['download_limit'] ?? 10,
            'download_expiry_hours' => $validated['download_expiry_hours'] ?? 72,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return redirect()->route('vendor.products')->with('success', 'Product created.');
    })->name('products.store');

    Route::get('/products/{product}/edit', function (Request $request, VendorProduct $product) {
        abort_unless($product->user_id === $request->user()->id, 403);

        $categories = ProductCategory::query()->orderBy('name')->get();
        $events = Event::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['approved', 'pending', 'draft'])
            ->orderByDesc('start_at')
            ->get();

        return view('vendor.product-form', [
            'product' => $product,
            'categories' => $categories,
            'events' => $events,
        ]);
    })->name('products.edit');

    Route::put('/products/{product}', function (Request $request, VendorProduct $product) {
        abort_unless($product->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'category' => ['nullable', 'string', 'max:120'],
            'product_type' => ['required', Rule::in(['physical', 'digital', 'both', 'event_ticket'])],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'ticket_group_size' => ['nullable', 'integer', 'min:2', 'max:1000'],
            'ticket_max_per_order' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'ticket_code_prefix' => ['nullable', 'string', 'max:20'],
            'main_image' => ['nullable', 'image', 'max:5120'],
            'gallery_images' => ['nullable', 'array', 'max:8'],
            'gallery_images.*' => ['image', 'max:5120'],
            'digital_file' => ['nullable', 'file', 'max:204800'],
            'download_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'download_expiry_hours' => ['nullable', 'integer', 'min:1', 'max:4320'],
            'variation_titles' => ['nullable', 'array'],
            'variation_titles.*' => ['nullable', 'string', 'max:80'],
            'variation_items' => ['nullable', 'array'],
            'variation_items.*' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $resolvedCategory = '';
        if (! empty($validated['category_id'])) {
            $selectedCategory = ProductCategory::query()->find((int) $validated['category_id']);
            $resolvedCategory = (string) ($selectedCategory?->name ?? '');
        }

        if ($resolvedCategory === '') {
            $resolvedCategory = trim((string) ($validated['category'] ?? ''));
        }

        if ((string) $validated['product_type'] === 'event_ticket' && $resolvedCategory === '') {
            $resolvedCategory = 'Event Tickets';
        }

        if ($resolvedCategory === '') {
            return back()->withErrors([
                'category' => 'Please select an existing category or enter a new one.',
            ])->withInput();
        }

        gtb_find_or_create_product_category($resolvedCategory);

        $resolvedEventId = null;
        if ((string) $validated['product_type'] === 'event_ticket') {
            $resolvedEventId = (int) ($validated['event_id'] ?? 0);
            $event = Event::query()
                ->where('id', $resolvedEventId)
                ->where('user_id', $request->user()->id)
                ->first();

            if (! $event) {
                return back()->withErrors([
                    'event_id' => 'Select one of your events for ticket products.',
                ])->withInput();
            }
        }

        if (in_array($validated['product_type'], ['digital', 'both'], true) && ! $request->hasFile('digital_file') && ! $product->digital_file_path) {
            return back()->withErrors([
                'digital_file' => 'Digital file upload is required for digital products.',
            ])->withInput();
        }

        $mainImagePath = $product->image_path;
        if ($request->hasFile('main_image')) {
            $stored = $request->file('main_image')->store('vendor-products/images', 'public');
            $mainImagePath = 'storage/' . $stored;
        }

        $galleryPaths = is_array($product->other_images) ? $product->other_images : [];
        if ($request->hasFile('gallery_images')) {
            $galleryPaths = [];
            foreach ((array) $request->file('gallery_images', []) as $galleryImage) {
                if (! $galleryImage) {
                    continue;
                }
                $stored = $galleryImage->store('vendor-products/gallery', 'public');
                $galleryPaths[] = 'storage/' . $stored;
            }
        }

        $digitalFilePath = $product->digital_file_path;
        $digitalFileName = $product->digital_file_name;
        $digitalFileMime = $product->digital_file_mime;
        $digitalFileSize = $product->digital_file_size;

        if ($request->hasFile('digital_file')) {
            $file = $request->file('digital_file');
            $stored = $file->store('private/vendor-products/digital', 'local');
            $digitalFilePath = $stored;
            $digitalFileName = $file->getClientOriginalName();
            $digitalFileMime = $file->getMimeType();
            $digitalFileSize = $file->getSize();
        }

        $variationOptions = collect($validated['variation_titles'] ?? [])->map(function ($title, $index) use ($validated) {
            $title = trim((string) $title);
            $itemsRaw = (string) (($validated['variation_items'][$index] ?? ''));
            $items = collect(explode(',', $itemsRaw))
                ->map(fn ($item) => trim((string) $item))
                ->filter()
                ->values()
                ->all();

            if ($title === '' || empty($items)) {
                return null;
            }

            return [
                'title' => $title,
                'items' => $items,
            ];
        })->filter()->values()->all();

        $product->update([
            'name' => $validated['name'],
            'category' => $resolvedCategory,
            'event_id' => $resolvedEventId,
            'product_type' => $validated['product_type'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'ticket_group_size' => (string) $validated['product_type'] === 'event_ticket' ? ($validated['ticket_group_size'] ?? null) : null,
            'ticket_max_per_order' => (string) $validated['product_type'] === 'event_ticket' ? ($validated['ticket_max_per_order'] ?? 10) : null,
            'ticket_code_prefix' => (string) $validated['product_type'] === 'event_ticket' ? strtoupper(trim((string) ($validated['ticket_code_prefix'] ?? 'GTB'))) : null,
            'image_path' => $mainImagePath,
            'other_images' => $galleryPaths,
            'variation_options' => $variationOptions,
            'digital_file_path' => $digitalFilePath,
            'digital_file_name' => $digitalFileName,
            'digital_file_mime' => $digitalFileMime,
            'digital_file_size' => $digitalFileSize,
            'download_limit' => $validated['download_limit'] ?? $product->download_limit ?? 10,
            'download_expiry_hours' => $validated['download_expiry_hours'] ?? $product->download_expiry_hours ?? 72,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return redirect()->route('vendor.products')->with('success', 'Product updated.');
    })->name('products.update');

    Route::delete('/products/{product}', function (Request $request, VendorProduct $product) {
        abort_unless($product->user_id === $request->user()->id, 403);

        $product->delete();

        return redirect()->route('vendor.products')->with('success', 'Product deleted.');
    })->name('products.destroy');

    Route::get('/events', [VendorEventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [VendorEventController::class, 'create'])->name('events.create');
    Route::post('/events', [VendorEventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [VendorEventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [VendorEventController::class, 'update'])->name('events.update');
    Route::get('/events/{event}/attendees', [VendorEventController::class, 'attendees'])->name('events.attendees');
    Route::get('/events/{event}/audits/export', function (Request $request, Event $event) {
        abort_unless((int) $event->user_id === (int) $request->user()->id, 403);

        $rows = TicketAuditLog::query()
            ->with(['ticket', 'actor', 'fromUser', 'toUser'])
            ->where('event_id', $event->id)
            ->orderByDesc('id')
            ->get();

        $filename = 'vendor-event-audit-' . $event->id . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Timestamp',
                'Action',
                'Ticket Code',
                'Actor Name',
                'Actor Role',
                'From User Email',
                'To User Email',
                'IP Address',
                'Meta',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    optional($row->created_at)->format('Y-m-d H:i:s'),
                    (string) $row->action,
                    (string) optional($row->ticket)->ticket_code,
                    (string) (optional($row->actor)->name ?: ''),
                    (string) ($row->actor_role ?: ''),
                    (string) (optional($row->fromUser)->email ?: ''),
                    (string) (optional($row->toUser)->email ?: ''),
                    (string) ($row->ip_address ?: ''),
                    json_encode($row->meta ?? [], JSON_UNESCAPED_UNICODE),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    })->name('events.audits.export');
    Route::post('/events/checkin', [TicketCheckinController::class, 'checkin'])->name('events.checkin');
    Route::post('/events/tickets/{ticket}/transfer', [TicketManagementController::class, 'transfer'])->name('events.tickets.transfer');
    Route::post('/events/tickets/{ticket}/revoke', [TicketManagementController::class, 'revoke'])->name('events.tickets.revoke');

    Route::get('/orders', function (Request $request) {
        $status = $request->query('status');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $productId = $request->query('product_id');
        $queryText = trim((string) $request->query('q', ''));

        $orders = VendorOrder::query()
            ->where('user_id', $request->user()->id)
            ->with('product')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($fromDate, fn ($query) => $query->whereDate('placed_at', '>=', $fromDate))
            ->when($toDate, fn ($query) => $query->whereDate('placed_at', '<=', $toDate))
            ->when($productId, fn ($query) => $query->where('vendor_product_id', $productId))
            ->when($queryText !== '', function ($query) use ($queryText) {
                $query->where(function ($inner) use ($queryText) {
                    $inner->where('order_number', 'like', '%' . $queryText . '%')
                        ->orWhere('customer_name', 'like', '%' . $queryText . '%')
                        ->orWhere('customer_email', 'like', '%' . $queryText . '%');
                });
            })
            ->latest('placed_at')
            ->latest('id')
            ->get();

        $productsForFilter = VendorProduct::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('vendor.orders', [
            'orders' => $orders,
            'currentStatus' => $status,
            'productsForFilter' => $productsForFilter,
            'filters' => [
                'from_date' => (string) $fromDate,
                'to_date' => (string) $toDate,
                'product_id' => (string) $productId,
                'q' => $queryText,
            ],
        ]);
    })->name('orders');

    Route::post('/orders/{order}/status', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,paid,processing,shipped,completed,cancelled,refunded'],
        ]);

        $currentStatus = (string) $order->status;
        $nextStatus = (string) $validated['status'];

        if ($currentStatus === $nextStatus) {
            return back()->with('success', 'Order status is already set to ' . $nextStatus . '.');
        }

        $allowedTransitions = [
            'pending' => ['paid', 'processing', 'cancelled'],
            'paid' => ['processing', 'shipped', 'completed', 'cancelled'],
            'processing' => ['shipped', 'completed', 'cancelled'],
            'shipped' => ['completed', 'cancelled'],
            'completed' => ['refunded'],
            'cancelled' => [],
            'refunded' => [],
        ];

        $allowedNextStatuses = $allowedTransitions[$currentStatus] ?? [];
        if (! in_array($nextStatus, $allowedNextStatuses, true)) {
            return back()->withErrors([
                'status' => 'Invalid status transition from ' . $currentStatus . ' to ' . $nextStatus . '.',
            ]);
        }

        $product = $order->product ?: VendorProduct::query()->find($order->vendor_product_id);
        $stockDeducted = (bool) $order->stock_deducted;

        if ($currentStatus !== 'completed' && $nextStatus === 'completed') {
            if (! $product) {
                return back()->withErrors([
                    'status' => 'Cannot mark as completed because the linked product no longer exists.',
                ]);
            }

            if ($product->stock < (int) $order->quantity) {
                return back()->withErrors([
                    'status' => 'Insufficient stock to mark this order as completed.',
                ]);
            }

            $product->update([
                'stock' => max(0, (int) $product->stock - (int) $order->quantity),
            ]);

            $stockDeducted = true;
        }

        if ($currentStatus === 'completed' && $nextStatus === 'refunded' && $stockDeducted && $product) {
            $product->update([
                'stock' => (int) $product->stock + (int) $order->quantity,
            ]);

            $stockDeducted = false;
        }

        $order->update([
            'status' => $nextStatus,
            'stock_deducted' => $stockDeducted,
        ]);

        if ($currentStatus !== 'paid' && $nextStatus === 'paid') {
            gtb_mark_order_paid_and_notify($order->fresh());
        }

        if ($order->customer_user_id) {
            $customer = User::query()->find($order->customer_user_id);
            if ($customer) {
                $customer->notify(new CustomerOrderStatusUpdatedNotification($order->fresh(), $currentStatus, $nextStatus));
            }
        }

        VendorActivity::log(
            $request->user()->id,
            $request->user()->id,
            'order.status.quick_update',
            'Order ' . $order->order_number . ' status changed from ' . $currentStatus . ' to ' . $nextStatus . ' from orders table.',
            VendorOrder::class,
            $order->id,
            [
                'from_status' => $currentStatus,
                'to_status' => $nextStatus,
            ]
        );

        return back()->with('success', 'Order status updated to ' . $nextStatus . '.');
    })->name('orders.status.update');

    Route::get('/orders/export', function (Request $request) {
        $rows = VendorOrder::query()
            ->where('user_id', $request->user()->id)
            ->with('product')
            ->latest('placed_at')
            ->get();

        $filename = 'vendor-orders-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Order Number', 'Product', 'Customer', 'Email', 'Quantity', 'Amount', 'Status', 'Placed At']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->order_number,
                    optional($row->product)->name,
                    $row->customer_name,
                    $row->customer_email,
                    $row->quantity,
                    $row->total_amount,
                    $row->status,
                    optional($row->placed_at)->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    })->name('orders.export');

    Route::get('/shipping', function (Request $request) {
        $vendor = $request->user();

        $shippingProfile = VendorShippingProfile::query()->with('selectedPickupLocations')->firstOrCreate(
            ['user_id' => $vendor->id],
            ['use_custom_pickup' => false]
        );

        $pickupLocations = PickupLocation::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $orders = VendorOrder::query()
            ->where('user_id', $vendor->id)
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->with(['product', 'shipment'])
            ->latest('placed_at')
            ->latest('id')
            ->get();

        $shipments = OrderShipment::query()
            ->where('user_id', $vendor->id)
            ->with(['order.product'])
            ->latest('id')
            ->get();

        return view('vendor.shipping', [
            'shippingProfile' => $shippingProfile,
            'pickupLocations' => $pickupLocations,
            'selectedPickupLocationIds' => $shippingProfile->selectedPickupLocations->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'orders' => $orders,
            'shipments' => $shipments,
            'shipmentStatuses' => ['created', 'packed', 'dispatched', 'in_transit', 'out_for_delivery', 'delivered', 'failed', 'returned', 'cancelled'],
        ]);
    })->name('shipping.index');

    Route::post('/shipping/profile', function (Request $request) {
        $validated = $request->validate([
            'use_custom_pickup' => ['nullable', 'boolean'],
            'pickup_location_ids' => ['nullable', 'array'],
            'pickup_location_ids.*' => ['integer', 'exists:pickup_locations,id'],
            'custom_pickup_name' => ['nullable', 'string', 'max:255'],
            'custom_contact_phone' => ['nullable', 'string', 'max:40'],
            'custom_address_line_1' => ['nullable', 'string', 'max:255'],
            'custom_address_line_2' => ['nullable', 'string', 'max:255'],
            'custom_city' => ['nullable', 'string', 'max:120'],
            'custom_state' => ['nullable', 'string', 'max:120'],
            'custom_country' => ['nullable', 'string', 'max:120'],
            'custom_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'custom_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'custom_instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        $useCustomPickup = (bool) ($validated['use_custom_pickup'] ?? false);
        $selectedPickupIds = collect((array) ($validated['pickup_location_ids'] ?? []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if (! $useCustomPickup && $selectedPickupIds->isEmpty()) {
            return back()->withErrors([
                'pickup_location_ids' => 'Select at least one managed pickup location or switch to custom pickup.',
            ]);
        }

        if ($useCustomPickup && empty($validated['custom_address_line_1'])) {
            return back()->withErrors([
                'custom_address_line_1' => 'Custom pickup address is required when using own pickup location.',
            ]);
        }

        $shippingProfile = VendorShippingProfile::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [
            'pickup_location_id' => $useCustomPickup ? null : $selectedPickupIds->first(),
                'use_custom_pickup' => $useCustomPickup,
                'custom_pickup_name' => $useCustomPickup ? ($validated['custom_pickup_name'] ?? null) : null,
                'custom_contact_phone' => $useCustomPickup ? ($validated['custom_contact_phone'] ?? null) : null,
                'custom_address_line_1' => $useCustomPickup ? ($validated['custom_address_line_1'] ?? null) : null,
                'custom_address_line_2' => $useCustomPickup ? ($validated['custom_address_line_2'] ?? null) : null,
                'custom_city' => $useCustomPickup ? ($validated['custom_city'] ?? null) : null,
                'custom_state' => $useCustomPickup ? ($validated['custom_state'] ?? null) : null,
                'custom_country' => $useCustomPickup ? ($validated['custom_country'] ?? null) : null,
                'custom_latitude' => $useCustomPickup ? ($validated['custom_latitude'] ?? null) : null,
                'custom_longitude' => $useCustomPickup ? ($validated['custom_longitude'] ?? null) : null,
                'custom_instructions' => $useCustomPickup ? ($validated['custom_instructions'] ?? null) : null,
            ]
        );

        $shippingProfile->selectedPickupLocations()->sync($useCustomPickup ? [] : $selectedPickupIds->all());

        return back()->with('success', 'Shipping pickup settings updated.');
    })->name('shipping.profile.update');

    Route::post('/shipping/orders/{order}/create', function (Request $request, VendorOrder $order) {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        if (in_array((string) $order->status, ['pending', 'cancelled', 'refunded'], true)) {
            return back()->withErrors([
                'shipment' => 'Only active paid/processing/shipped/completed orders can have shipments.',
            ]);
        }

        if (OrderShipment::query()->where('vendor_order_id', $order->id)->exists()) {
            return back()->withErrors([
                'shipment' => 'A shipment already exists for this order.',
            ]);
        }

        $validated = $request->validate([
            'courier_name' => ['nullable', 'string', 'max:255'],
            'courier_phone' => ['nullable', 'string', 'max:40'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'estimated_delivery_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $shippingProfile = VendorShippingProfile::query()
            ->with(['pickupLocation', 'selectedPickupLocations'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $shippingProfile) {
            return back()->withErrors([
                'shipment' => 'Configure shipping pickup settings first before creating a shipment.',
            ]);
        }

        $legacyPickupLocation = $shippingProfile->pickupLocation;
        $managedPickupLocations = $shippingProfile->selectedPickupLocations
            ->where('is_active', true)
            ->values();

        if ($managedPickupLocations->isEmpty() && $legacyPickupLocation && (bool) $legacyPickupLocation->is_active) {
            $managedPickupLocations = collect([$legacyPickupLocation]);
        }

        $preferredPickupLabel = trim((string) (($order->selected_variations['Pickup Location'] ?? null)));
        $customPickupLabel = trim((string) ($shippingProfile->custom_pickup_name ?: ($request->user()->vendor_store_name ?: $request->user()->name)));

        $selectedManagedPickup = null;
        if ($preferredPickupLabel !== '') {
            $selectedManagedPickup = $managedPickupLocations
                ->first(fn (PickupLocation $location) => Str::lower((string) $location->name) === Str::lower($preferredPickupLabel));
        }

        $usesCustomPickup = false;
        $pickupLocation = null;

        if ($selectedManagedPickup) {
            $pickupLocation = $selectedManagedPickup;
        } elseif ((bool) $shippingProfile->use_custom_pickup) {
            $usesCustomPickup = true;
        } elseif ($managedPickupLocations->isNotEmpty()) {
            $pickupLocation = $managedPickupLocations->first();
        }

        if (! $usesCustomPickup && ! $pickupLocation) {
            return back()->withErrors([
                'shipment' => 'No valid pickup location was found. Update your pickup settings first.',
            ]);
        }

        $pickupName = $usesCustomPickup
            ? $customPickupLabel
            : $pickupLocation->name;

        $statusTimeline = [[
            'status' => 'created',
            'at' => now()->toISOString(),
            'by' => (int) $request->user()->id,
            'note' => 'Shipment created from vendor panel.',
        ]];

        $shipment = OrderShipment::query()->create([
            'user_id' => $request->user()->id,
            'customer_user_id' => $order->customer_user_id,
            'vendor_order_id' => $order->id,
            'pickup_location_id' => $usesCustomPickup ? null : $pickupLocation?->id,
            'uses_custom_pickup' => $usesCustomPickup,
            'pickup_name' => $pickupName,
            'pickup_phone' => $usesCustomPickup ? $shippingProfile->custom_contact_phone : $pickupLocation?->contact_phone,
            'pickup_address_line_1' => $usesCustomPickup ? $shippingProfile->custom_address_line_1 : $pickupLocation?->address_line_1,
            'pickup_address_line_2' => $usesCustomPickup ? $shippingProfile->custom_address_line_2 : $pickupLocation?->address_line_2,
            'pickup_city' => $usesCustomPickup ? $shippingProfile->custom_city : $pickupLocation?->city,
            'pickup_state' => $usesCustomPickup ? $shippingProfile->custom_state : $pickupLocation?->state,
            'pickup_country' => $usesCustomPickup ? $shippingProfile->custom_country : $pickupLocation?->country,
            'pickup_latitude' => $usesCustomPickup ? $shippingProfile->custom_latitude : $pickupLocation?->latitude,
            'pickup_longitude' => $usesCustomPickup ? $shippingProfile->custom_longitude : $pickupLocation?->longitude,
            'pickup_instructions' => $usesCustomPickup ? $shippingProfile->custom_instructions : $pickupLocation?->instructions,
            'delivery_name' => $order->customer_name,
            'delivery_phone' => null,
            'delivery_address_line_1' => null,
            'delivery_address_line_2' => null,
            'delivery_city' => null,
            'delivery_state' => null,
            'delivery_country' => null,
            'courier_name' => $validated['courier_name'] ?? null,
            'courier_phone' => $validated['courier_phone'] ?? null,
            'tracking_number' => $validated['tracking_number'] ?? null,
            'status' => 'created',
            'notes' => $validated['notes'] ?? null,
            'estimated_delivery_at' => $validated['estimated_delivery_at'] ?? null,
            'status_timeline' => $statusTimeline,
        ]);

        if ($order->customer_user_id) {
            $customer = User::query()->find($order->customer_user_id);
            if ($customer) {
                $shipment->loadMissing('order');
                $customer->notify(new CustomerShipmentStatusUpdatedNotification($shipment, 'pending', 'created'));
                $shipment->update([
                    'last_customer_notified_at' => now(),
                    'last_customer_notified_status' => 'created',
                ]);
            }
        }

        return back()->with('success', 'Shipment created for order ' . $order->order_number . '.');
    })->name('shipping.create');

    Route::put('/shipping/{shipment}', function (Request $request, OrderShipment $shipment) {
        abort_unless((int) $shipment->user_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['created', 'packed', 'dispatched', 'in_transit', 'out_for_delivery', 'delivered', 'failed', 'returned', 'cancelled'])],
            'current_location' => ['nullable', 'string', 'max:255'],
            'courier_name' => ['nullable', 'string', 'max:255'],
            'courier_phone' => ['nullable', 'string', 'max:40'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'estimated_delivery_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousShipmentStatus = (string) $shipment->status;
        $nextShipmentStatus = (string) $validated['status'];
        $statusTimeline = is_array($shipment->status_timeline) ? $shipment->status_timeline : [];

        if ($previousShipmentStatus !== $nextShipmentStatus) {
            $statusTimeline[] = [
                'status' => $nextShipmentStatus,
                'at' => now()->toISOString(),
                'by' => (int) $request->user()->id,
                'note' => trim((string) ($validated['notes'] ?? '')),
            ];
        }

        $shipment->update([
            'status' => $nextShipmentStatus,
            'current_location' => $validated['current_location'] ?? null,
            'courier_name' => $validated['courier_name'] ?? null,
            'courier_phone' => $validated['courier_phone'] ?? null,
            'tracking_number' => $validated['tracking_number'] ?? null,
            'estimated_delivery_at' => $validated['estimated_delivery_at'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status_timeline' => $statusTimeline,
            'dispatched_at' => in_array($nextShipmentStatus, ['dispatched', 'in_transit', 'out_for_delivery', 'delivered'], true)
                ? ($shipment->dispatched_at ?: now())
                : null,
            'delivered_at' => $nextShipmentStatus === 'delivered' ? now() : null,
        ]);

        $order = VendorOrder::query()->with('product')->find($shipment->vendor_order_id);
        if ($order) {
            $currentOrderStatus = (string) $order->status;

            if (in_array($nextShipmentStatus, ['dispatched', 'in_transit', 'out_for_delivery'], true) && in_array($currentOrderStatus, ['pending', 'paid', 'processing'], true)) {
                $order->update(['status' => 'shipped']);

                if ($order->customer_user_id) {
                    $customer = User::query()->find($order->customer_user_id);
                    if ($customer) {
                        $customer->notify(new CustomerOrderStatusUpdatedNotification($order->fresh(), $currentOrderStatus, 'shipped'));
                    }
                }
            }

            if ($nextShipmentStatus === 'delivered' && ! in_array((string) $order->status, ['completed', 'cancelled', 'refunded'], true)) {
                $product = $order->product;
                $stockDeducted = (bool) $order->stock_deducted;

                if (! $stockDeducted && $product) {
                    if ($product->stock < (int) $order->quantity) {
                        return back()->withErrors([
                            'shipment' => 'Shipment marked delivered, but order cannot be completed due to insufficient stock.',
                        ]);
                    }

                    $product->update([
                        'stock' => max(0, (int) $product->stock - (int) $order->quantity),
                    ]);
                    $stockDeducted = true;
                }

                $fromOrderStatus = (string) $order->status;
                $order->update([
                    'status' => 'completed',
                    'stock_deducted' => $stockDeducted,
                ]);

                if ($order->customer_user_id) {
                    $customer = User::query()->find($order->customer_user_id);
                    if ($customer) {
                        $customer->notify(new CustomerOrderStatusUpdatedNotification($order->fresh(), $fromOrderStatus, 'completed'));
                    }
                }
            }
        }

        if ($previousShipmentStatus !== $nextShipmentStatus && $shipment->customer_user_id) {
            $customer = User::query()->find($shipment->customer_user_id);
            if ($customer) {
                $shipment->loadMissing('order');
                $customer->notify(new CustomerShipmentStatusUpdatedNotification($shipment, $previousShipmentStatus, $nextShipmentStatus));
                $shipment->update([
                    'last_customer_notified_at' => now(),
                    'last_customer_notified_status' => $nextShipmentStatus,
                ]);
            }
        }

        return back()->with('success', 'Shipment updated to ' . str_replace('_', ' ', $nextShipmentStatus) . '.');
    })->name('shipping.update');

    Route::get('/profile', function (Request $request) {
        return view('vendor.profile', [
            'vendor' => $request->user(),
        ]);
    })->name('profile');

    Route::put('/profile', function (Request $request) {
        $vendor = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'vendor_store_name' => ['required', 'string', 'max:255'],
            'vendor_username' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9._]+$/'],
            'phone' => ['nullable', 'string', 'max:40'],
            'vendor_shop_location' => ['nullable', 'string', 'max:255'],
            'vendor_shop_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'vendor_shop_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'vendor_tagline' => ['nullable', 'string', 'max:255'],
            'vendor_bio' => ['nullable', 'string', 'max:2000'],
            'vendor_instagram' => ['nullable', 'string', 'max:255'],
            'vendor_whatsapp' => ['nullable', 'string', 'max:255'],
            'vendor_website' => ['nullable', 'url', 'max:255'],
            'vendor_profile_image_file' => ['nullable', 'image', 'max:4096'],
            'vendor_cover_image_file' => ['nullable', 'image', 'max:6144'],
        ]);

        $updates = [
            'name' => $validated['name'],
            'vendor_store_name' => $validated['vendor_store_name'],
            'vendor_username' => isset($validated['vendor_username']) && $validated['vendor_username'] !== ''
                ? ltrim(strtolower($validated['vendor_username']), '@')
                : null,
            'phone' => $validated['phone'] ?? null,
            'vendor_shop_location' => $validated['vendor_shop_location'] ?? null,
            'vendor_shop_latitude' => $validated['vendor_shop_latitude'] ?? null,
            'vendor_shop_longitude' => $validated['vendor_shop_longitude'] ?? null,
            'address_line_1' => $validated['address_line_1'] ?? null,
            'address_line_2' => $validated['address_line_2'] ?? null,
            'city' => $validated['city'] ?? null,
            'country' => $validated['country'] ?? null,
            'vendor_tagline' => $validated['vendor_tagline'] ?? null,
            'vendor_bio' => $validated['vendor_bio'] ?? null,
            'vendor_instagram' => $validated['vendor_instagram'] ?? null,
            'vendor_whatsapp' => $validated['vendor_whatsapp'] ?? null,
            'vendor_website' => $validated['vendor_website'] ?? null,
        ];

        if ($request->hasFile('vendor_profile_image_file')) {
            if ($vendor->vendor_profile_image && str_starts_with($vendor->vendor_profile_image, 'storage/')) {
                Storage::disk('public')->delete(str_replace('storage/', '', $vendor->vendor_profile_image));
            }

            $profilePath = $request->file('vendor_profile_image_file')->store('vendors/profile', 'public');
            $updates['vendor_profile_image'] = 'storage/' . $profilePath;
        }

        if ($request->hasFile('vendor_cover_image_file')) {
            if ($vendor->vendor_cover_image && str_starts_with($vendor->vendor_cover_image, 'storage/')) {
                Storage::disk('public')->delete(str_replace('storage/', '', $vendor->vendor_cover_image));
            }

            $coverPath = $request->file('vendor_cover_image_file')->store('vendors/cover', 'public');
            $updates['vendor_cover_image'] = 'storage/' . $coverPath;
        }

        $vendor->update($updates);

        VendorActivity::log(
            $vendor->id,
            $vendor->id,
            'profile.updated',
            'Vendor profile settings were updated.',
            User::class,
            $vendor->id,
            [
                'updated_fields' => array_keys($updates),
            ]
        );

        return back()->with('success', 'Vendor profile updated successfully.');
    })->name('profile.update');

    Route::get('/settings', function (Request $request) {
        return redirect()->route('vendor.profile');
    })->name('settings');

    Route::put('/settings', function () {
        return redirect()->route('vendor.profile');
    })->name('settings.update');

    Route::get('/orders/create', function (Request $request) {
        $products = VendorProduct::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name', 'price']);

        return view('vendor.order-form', [
            'order' => null,
            'products' => $products,
        ]);
    })->name('orders.create');

    Route::post('/orders', function (Request $request) {
        $validated = $request->validate([
            'vendor_product_id' => ['required', 'integer', 'exists:vendor_products,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:pending,paid,processing,shipped,completed,cancelled,refunded'],
            'placed_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['status'] === 'refunded') {
            return back()->withErrors([
                'status' => 'New orders cannot start as refunded. Create the order first, then update status through valid transitions.',
            ])->withInput();
        }

        $product = VendorProduct::query()->findOrFail($validated['vendor_product_id']);
        abort_unless($product->user_id === $request->user()->id, 403);

        $stockDeducted = false;
        if ($validated['status'] === 'completed') {
            if ($product->stock < $validated['quantity']) {
                return back()->withErrors([
                    'quantity' => 'Insufficient stock to create this order as completed.',
                ])->withInput();
            }

            $product->update([
                'stock' => max(0, $product->stock - $validated['quantity']),
            ]);
            $stockDeducted = true;
        }

        $order = VendorOrder::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'order_number' => 'ORD-' . strtoupper(Str::random(8)),
            'total_amount' => $validated['quantity'] * $validated['unit_price'],
            'stock_deducted' => $stockDeducted,
        ]);

        app(EventTicketService::class)->issueForOrder($order);

        if ((string) $order->status === 'paid') {
            gtb_mark_order_paid_and_notify($order);
        }

        VendorActivity::log(
            $request->user()->id,
            $request->user()->id,
            'order.created.manual',
            'Order ' . $order->order_number . ' was created from vendor panel.',
            VendorOrder::class,
            $order->id,
            [
                'status' => $order->status,
                'stock_deducted' => $stockDeducted,
            ]
        );

        return redirect()->route('vendor.orders')->with('success', 'Order created.');
    })->name('orders.store');

    Route::get('/orders/{order}/edit', function (Request $request, VendorOrder $order) {
        abort_unless($order->user_id === $request->user()->id, 403);

        $products = VendorProduct::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name', 'price']);

        return view('vendor.order-form', [
            'order' => $order,
            'products' => $products,
        ]);
    })->name('orders.edit');

    Route::put('/orders/{order}', function (Request $request, VendorOrder $order) {
        abort_unless($order->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'vendor_product_id' => ['required', 'integer', 'exists:vendor_products,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:pending,paid,processing,shipped,completed,cancelled,refunded'],
            'placed_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = VendorProduct::query()->findOrFail($validated['vendor_product_id']);
        abort_unless($product->user_id === $request->user()->id, 403);

        $currentStatus = (string) $order->status;
        $nextStatus = (string) $validated['status'];

        if (in_array($currentStatus, ['completed', 'refunded'], true) && (
            (int) $order->quantity !== (int) $validated['quantity']
            || (int) $order->vendor_product_id !== (int) $validated['vendor_product_id']
        )) {
            return back()->withErrors([
                'quantity' => 'Cannot change product or quantity after an order reaches completed/refunded state.',
            ])->withInput();
        }

        $allowedTransitions = [
            'pending' => ['paid', 'processing', 'cancelled'],
            'paid' => ['processing', 'shipped', 'completed', 'cancelled'],
            'processing' => ['shipped', 'completed', 'cancelled'],
            'shipped' => ['completed', 'cancelled'],
            'completed' => ['refunded'],
            'cancelled' => [],
            'refunded' => [],
        ];

        if ($currentStatus !== $nextStatus) {
            $allowedNextStatuses = $allowedTransitions[$currentStatus] ?? [];

            if (! in_array($nextStatus, $allowedNextStatuses, true)) {
                return back()->withErrors([
                    'status' => 'Invalid status transition from ' . $currentStatus . ' to ' . $nextStatus . '.',
                ])->withInput();
            }
        }

        $stockDeducted = (bool) $order->stock_deducted;
        if ($currentStatus !== 'completed' && $nextStatus === 'completed') {
            if ($product->stock < (int) $validated['quantity']) {
                return back()->withErrors([
                    'quantity' => 'Insufficient stock to mark this order as completed.',
                ])->withInput();
            }

            $product->update([
                'stock' => max(0, $product->stock - (int) $validated['quantity']),
            ]);
            $stockDeducted = true;
        }

        if ($currentStatus === 'completed' && $nextStatus === 'refunded' && $stockDeducted) {
            $product->update([
                'stock' => (int) $product->stock + (int) $order->quantity,
            ]);
            $stockDeducted = false;
        }

        $order->update([
            ...$validated,
            'total_amount' => $validated['quantity'] * $validated['unit_price'],
            'stock_deducted' => $stockDeducted,
        ]);

        if ($currentStatus !== 'paid' && $nextStatus === 'paid') {
            gtb_mark_order_paid_and_notify($order->fresh());
        }

        if ($currentStatus !== $nextStatus && $order->customer_user_id) {
            $customer = User::query()->find($order->customer_user_id);
            if ($customer) {
                $customer->notify(new CustomerOrderStatusUpdatedNotification($order, $currentStatus, $nextStatus));
            }
        }

        VendorActivity::log(
            $request->user()->id,
            $request->user()->id,
            'order.updated',
            'Order ' . $order->order_number . ' updated from ' . $currentStatus . ' to ' . $nextStatus . '.',
            VendorOrder::class,
            $order->id,
            [
                'from_status' => $currentStatus,
                'to_status' => $nextStatus,
                'stock_deducted' => $stockDeducted,
            ]
        );

        return redirect()->route('vendor.orders')->with('success', 'Order updated.');
    })->name('orders.update');

    Route::delete('/orders/{order}', function (Request $request, VendorOrder $order) {
        abort_unless($order->user_id === $request->user()->id, 403);

        VendorActivity::log(
            $request->user()->id,
            $request->user()->id,
            'order.deleted',
            'Order ' . $order->order_number . ' was deleted.',
            VendorOrder::class,
            $order->id,
            [
                'status' => $order->status,
            ]
        );

        $order->delete();

        return redirect()->route('vendor.orders')->with('success', 'Order deleted.');
    })->name('orders.destroy');

    Route::get('/sales', function (Request $request) {
        return view('vendor.sales', [
            'salesRows' => VendorDashboard::salesRows($request->user()),
            'stats' => VendorDashboard::stats($request->user()),
            'revenueSeries' => VendorDashboard::revenueSeries($request->user(), 14),
        ]);
    })->name('sales');

    Route::get('/wallet', function (Request $request) {
        $vendor = $request->user();

        $totalEarnings = $vendor->totalEarnings();
        $onHoldAmount = $vendor->walletOnHoldAmount();
        $totalReserved = $vendor->totalWithdrawnOrPending();
        $availableBalance = $vendor->availableWalletBalance();

        $withdrawalRequests = VendorWithdrawalRequest::query()
            ->where('user_id', $vendor->id)
            ->latest('id')
            ->take(12)
            ->get();

        return view('vendor.wallet', [
            'vendor' => $vendor,
            'totalEarnings' => $totalEarnings,
            'onHoldAmount' => $onHoldAmount,
            'totalReserved' => $totalReserved,
            'availableBalance' => $availableBalance,
            'holdDays' => User::WALLET_HOLD_DAYS,
            'withdrawalRequests' => $withdrawalRequests,
        ]);
    })->name('wallet');

    Route::put('/wallet/payout-settings', function (Request $request) {
        $validated = $request->validate([
            'vendor_payout_method' => ['required', 'in:custom,mpesa,bank,paypal'],
            'vendor_payout_phone' => ['required', 'string', 'max:40'],
        ]);

        $request->user()->update($validated);

        VendorActivity::log(
            $request->user()->id,
            $request->user()->id,
            'wallet.payout.updated',
            'Payout method details updated.',
            User::class,
            $request->user()->id,
            [
                'vendor_payout_method' => $validated['vendor_payout_method'],
            ]
        );

        return back()->with('success', 'Payout settings updated.');
    })->name('wallet.payout.update');

    Route::post('/wallet/withdrawals', function (Request $request) {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $vendor = $request->user();

        if (! $vendor->vendor_payout_method || ! $vendor->vendor_payout_phone) {
            return back()->withErrors([
                'amount' => 'Set payout method and phone number before requesting a withdrawal.',
            ]);
        }

        try {
            $withdrawal = DB::transaction(function () use ($vendor, $validated) {
                $lockedVendor = User::query()->whereKey($vendor->id)->lockForUpdate()->firstOrFail();
                $availableBalance = $lockedVendor->availableWalletBalance();

                if ($validated['amount'] > $availableBalance) {
                    throw new \RuntimeException('Requested amount exceeds your available balance.');
                }

                return VendorWithdrawalRequest::query()->create([
                    'user_id' => $lockedVendor->id,
                    'amount' => $validated['amount'],
                    'payout_method' => $lockedVendor->vendor_payout_method,
                    'payout_phone' => $lockedVendor->vendor_payout_phone,
                    'status' => 'pending',
                    'status_timeline' => [
                        [
                            'status' => 'pending',
                            'at' => now()->toISOString(),
                            'reference' => null,
                            'reason' => null,
                        ],
                    ],
                    'note' => $validated['note'] ?? null,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors([
                'amount' => $e->getMessage(),
            ])->withInput();
        }

        VendorActivity::log(
            $vendor->id,
            $vendor->id,
            'wallet.withdrawal.requested',
            'Withdrawal request submitted for Ksh ' . number_format($withdrawal->amount) . '.',
            VendorWithdrawalRequest::class,
            $withdrawal->id,
            [
                'amount' => $withdrawal->amount,
                'status' => $withdrawal->status,
            ]
        );

        $isMpesaMethod = Str::lower((string) $withdrawal->payout_method) === 'mpesa';
        if ($isMpesaMethod) {
            $b2cResult = gtb_initiate_withdrawal_b2c($withdrawal, 'vendor_auto');

            if ($b2cResult['success'] ?? false) {
                $withdrawal = $b2cResult['withdrawal'];
                $b2c = $b2cResult['b2c'];

                VendorActivity::log(
                    $vendor->id,
                    $vendor->id,
                    'wallet.withdrawal.processing',
                    'Automatic M-Pesa B2C payout initiated for withdrawal #' . $withdrawal->id . '.',
                    VendorWithdrawalRequest::class,
                    $withdrawal->id,
                    [
                        'status' => 'processing',
                        'mpesa_conversation_id' => (string) ($b2c['conversation_id'] ?? ''),
                        'mpesa_originator_conversation_id' => (string) ($b2c['originator_conversation_id'] ?? ''),
                    ]
                );

                return back()->with('success', 'Withdrawal submitted and automatic M-Pesa payout started.');
            }

            $timeline = is_array($withdrawal->status_timeline) ? $withdrawal->status_timeline : [];
            $timeline[] = [
                'status' => 'pending',
                'at' => now()->toISOString(),
                'reason' => 'Automatic B2C initiation failed: ' . (string) ($b2cResult['error'] ?? 'Unknown error'),
            ];

            $withdrawal->update([
                'status_timeline' => $timeline,
                'mpesa_result_desc' => (string) ($b2cResult['error'] ?? ''),
            ]);

            VendorActivity::log(
                $vendor->id,
                $vendor->id,
                'wallet.withdrawal.pending',
                'Withdrawal #' . $withdrawal->id . ' remains pending after automatic B2C initiation failed.',
                VendorWithdrawalRequest::class,
                $withdrawal->id,
                [
                    'status' => 'pending',
                    'error' => (string) ($b2cResult['error'] ?? 'Unknown error'),
                ]
            );

            return back()->with('warning', 'Withdrawal submitted, but automatic payout could not start. Admin will process it manually.');
        }

        return back()->with('success', 'Withdrawal request submitted.');
    })->name('wallet.withdrawals.store');

    Route::get('/wallet/withdrawals/export', function (Request $request) {
        $rows = VendorWithdrawalRequest::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        $filename = 'vendor-withdrawals-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Amount', 'Method', 'Phone', 'Status', 'Reference', 'Rejection Reason']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    optional($row->created_at)->format('Y-m-d H:i:s'),
                    $row->amount,
                    $row->payout_method,
                    $row->payout_phone,
                    $row->status,
                    $row->payout_reference,
                    $row->rejection_reason,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    })->name('wallet.withdrawals.export');

    Route::get('/sales/export', function (Request $request) {
        $rows = VendorDashboard::salesRows($request->user());
        $filename = 'vendor-sales-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Product', 'Category', 'Orders', 'Units', 'Revenue']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['product_name'],
                    $row['category'],
                    $row['orders'],
                    $row['units'],
                    $row['revenue'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    })->name('sales.export');

    Route::get('/support', function (Request $request) {
        $scope = (string) $request->query('scope', 'all');

        $tickets = VendorSupportTicket::query()
            ->where('vendor_user_id', $request->user()->id)
            ->with(['actor', 'replies.sender'])
            ->when($scope === 'customer', function ($query) {
                $query->whereHas('actor', fn ($actorQuery) => $actorQuery->where('role', 'customer'));
            })
            ->when($scope === 'internal', function ($query) {
                $query->where(function ($inner) {
                    $inner->whereNull('actor_user_id')
                        ->orWhereHas('actor', fn ($actorQuery) => $actorQuery->where('role', '!=', 'customer'));
                });
            })
            ->latest('id')
            ->get();

        return view('vendor.support', [
            'tickets' => $tickets,
            'source' => (string) $request->query('source', 'general'),
            'entityId' => (string) $request->query('entity_id', ''),
            'scope' => in_array($scope, ['all', 'customer', 'internal'], true) ? $scope : 'all',
        ]);
    })->name('support');

    Route::post('/support', function (Request $request) {
        $validated = $request->validate([
            'source' => ['required', 'in:general,order,withdrawal'],
            'entity_id' => ['nullable', 'integer', 'min:1'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket = VendorSupportTicket::query()->create([
            'vendor_user_id' => $request->user()->id,
            'actor_user_id' => $request->user()->id,
            'source' => $validated['source'],
            'entity_id' => $validated['entity_id'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'open',
        ]);

        VendorActivity::log(
            $request->user()->id,
            $request->user()->id,
            'support.ticket.created',
            'Support ticket #' . $ticket->id . ' created.',
            VendorSupportTicket::class,
            $ticket->id,
            [
                'source' => $ticket->source,
                'entity_id' => $ticket->entity_id,
            ]
        );

        return redirect()->route('vendor.support')->with('success', 'Support ticket submitted.');
    })->name('support.store');

    Route::post('/support/{ticket}/status', function (Request $request, VendorSupportTicket $ticket) {
        abort_unless((int) $ticket->vendor_user_id === (int) $request->user()->id, 404);

        $throttleMinutes = max(1, min(1440, (int) PlatformSettings::get('support_status_notify_throttle_minutes', '5')));

        $validated = $request->validate([
            'status' => ['required', 'in:open,pending,resolved'],
        ]);

        $previousStatus = (string) $ticket->status;
        $nextStatus = (string) $validated['status'];

        $ticket->update([
            'status' => $nextStatus,
        ]);

        if ($previousStatus !== $nextStatus) {
            $customer = $ticket->actor;
            if ($customer && $customer->role === 'customer') {
                $throttled = $customer->notifications()
                    ->where('type', CustomerSupportTicketStatusUpdatedNotification::class)
                    ->where('data->ticket_id', $ticket->id)
                    ->where('data->to_status', $nextStatus)
                    ->where('created_at', '>=', now()->subMinutes($throttleMinutes))
                    ->exists();

                if (! $throttled) {
                    $customer->notify(new CustomerSupportTicketStatusUpdatedNotification($ticket, $previousStatus, $nextStatus));
                }
            }
        }

        return back()->with('success', 'Ticket status updated.');
    })->name('support.status.update');

    Route::post('/support/{ticket}/reply', function (Request $request, VendorSupportTicket $ticket) {
        abort_unless((int) $ticket->vendor_user_id === (int) $request->user()->id, 404);

        $throttleMinutes = max(1, min(1440, (int) PlatformSettings::get('support_status_notify_throttle_minutes', '5')));

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
        ]);

        VendorSupportTicketReply::query()->create([
            'vendor_support_ticket_id' => $ticket->id,
            'sender_user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        $customer = $ticket->actor;
        if ($customer && $customer->role === 'customer') {
            $customer->notify(new CustomerSupportReplyNotification($ticket, $request->user()));
        }

        if ($ticket->status === 'resolved') {
            $previousStatus = (string) $ticket->status;
            $ticket->update(['status' => 'pending']);

            $customer = $ticket->actor;
            if ($customer && $customer->role === 'customer') {
                $throttled = $customer->notifications()
                    ->where('type', CustomerSupportTicketStatusUpdatedNotification::class)
                    ->where('data->ticket_id', $ticket->id)
                    ->where('data->to_status', 'pending')
                    ->where('created_at', '>=', now()->subMinutes($throttleMinutes))
                    ->exists();

                if (! $throttled) {
                    $customer->notify(new CustomerSupportTicketStatusUpdatedNotification($ticket, $previousStatus, 'pending'));
                }
            }
        }

        return back()->with('success', 'Reply posted.');
    })->name('support.reply');

    Route::get('/activity', function (Request $request) {
        $activities = VendorActivityLog::query()
            ->where('vendor_user_id', $request->user()->id)
            ->latest('id')
            ->paginate(30);

        return view('vendor.activity', [
            'activities' => $activities,
        ]);
    })->name('activity');

    Route::get('/notifications/feed', function (Request $request) {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->map(function (DatabaseNotification $notification) {
                return [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Notification',
                    'message' => $notification->data['message'] ?? '',
                    'action_url' => $notification->data['action_url'] ?? null,
                    'action_label' => $notification->data['action_label'] ?? 'Open',
                    'read_at' => $notification->read_at?->toISOString(),
                ];
            })
            ->values();

        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'notifications' => $notifications,
        ]);
    })->name('notifications.feed');

    Route::post('/notifications/{notification}/read', function (Request $request, DatabaseNotification $notification) {
        abort_unless($notification->notifiable_id === $request->user()->id && $notification->notifiable_type === User::class, 403);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        return back();
    })->name('notifications.read');

    Route::post('/notifications/read-all', function (Request $request) {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back();
    })->name('notifications.readAll');
});

Route::get('/vendor-register', function () {
    $pickupLocations = PickupLocation::query()
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    return view('vendor-register', [
        'pickupLocations' => $pickupLocations,
    ]);
})->name('vendor.register');

Route::post('/vendor-register', function (Request $request) {
    $existingUser = $request->user();

    if ($existingUser && ! in_array((string) $existingUser->role, ['customer', 'vendor'], true)) {
        return back()->withErrors([
            'vendor_register' => 'This account role cannot submit a vendor registration form.',
        ]);
    }

    if ($existingUser && $existingUser->role === 'vendor' && $existingUser->vendor_approved_at) {
        return redirect()->route('vendor.dashboard')->with('success', 'Your vendor account is already active.');
    }

    $rules = [
        'name' => ['required', 'string', 'max:255'],
        'vendor_store_name' => ['required', 'string', 'max:255'],
        'phone' => ['nullable', 'string', 'max:40'],
        'vendor_shop_location' => ['required', 'string', 'max:255'],
        'address_line_1' => ['nullable', 'string', 'max:255'],
        'address_line_2' => ['nullable', 'string', 'max:255'],
        'city' => ['nullable', 'string', 'max:120'],
        'country' => ['nullable', 'string', 'max:120'],
        'vendor_tagline' => ['nullable', 'string', 'max:255'],
        'vendor_bio' => ['nullable', 'string', 'max:2000'],
        'vendor_whatsapp' => ['nullable', 'string', 'max:255'],
        'vendor_instagram' => ['nullable', 'string', 'max:255'],
        'vendor_website' => ['nullable', 'url', 'max:255'],
        'use_custom_pickup' => ['nullable', 'boolean'],
        'pickup_location_ids' => ['nullable', 'array'],
        'pickup_location_ids.*' => ['integer', 'exists:pickup_locations,id'],
        'custom_pickup_name' => ['nullable', 'string', 'max:255'],
        'custom_contact_phone' => ['nullable', 'string', 'max:40'],
        'custom_address_line_1' => ['nullable', 'string', 'max:255'],
        'custom_address_line_2' => ['nullable', 'string', 'max:255'],
        'custom_city' => ['nullable', 'string', 'max:120'],
        'custom_state' => ['nullable', 'string', 'max:120'],
        'custom_country' => ['nullable', 'string', 'max:120'],
        'custom_latitude' => ['nullable', 'numeric', 'between:-90,90'],
        'custom_longitude' => ['nullable', 'numeric', 'between:-180,180'],
        'custom_instructions' => ['nullable', 'string', 'max:2000'],
        'terms_consent' => ['accepted'],
    ];

    if ($existingUser) {
        $rules['email'] = ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existingUser->id)];
    } else {
        $rules['email'] = ['required', 'email', 'max:255', 'unique:users,email'];
        $rules['password'] = ['required', 'string', 'min:6', 'confirmed'];
    }

    $validated = $request->validate($rules);
    $termsVersion = '2026-03-08';
    $useCustomPickup = (bool) ($validated['use_custom_pickup'] ?? false);
    $selectedPickupIds = collect((array) ($validated['pickup_location_ids'] ?? []))
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->unique()
        ->values();

    if (! $useCustomPickup && $selectedPickupIds->isEmpty()) {
        return back()->withErrors([
            'pickup_location_ids' => 'Choose at least one managed pickup location or switch to custom pickup.',
        ])->withInput();
    }

    if ($useCustomPickup && empty($validated['custom_address_line_1'])) {
        return back()->withErrors([
            'custom_address_line_1' => 'Custom pickup address is required when using own pickup setup.',
        ])->withInput();
    }

    if ($existingUser) {
        $existingUser->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address_line_1' => $validated['address_line_1'] ?? null,
            'address_line_2' => $validated['address_line_2'] ?? null,
            'city' => $validated['city'] ?? null,
            'country' => $validated['country'] ?? null,
            'role' => 'vendor',
            'vendor_approved_at' => null,
            'vendor_store_name' => $validated['vendor_store_name'],
            'vendor_shop_location' => $validated['vendor_shop_location'],
            'vendor_tagline' => $validated['vendor_tagline'] ?? null,
            'vendor_bio' => $validated['vendor_bio'] ?? null,
            'vendor_whatsapp' => $validated['vendor_whatsapp'] ?? null,
            'vendor_instagram' => $validated['vendor_instagram'] ?? null,
            'vendor_website' => $validated['vendor_website'] ?? null,
            'terms_accepted_at' => now(),
            'terms_version' => $termsVersion,
            'last_login_at' => now(),
            'last_login_ip' => (string) $request->ip(),
            'last_login_user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);

        $vendor = $existingUser;
    } else {
        $vendor = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address_line_1' => $validated['address_line_1'] ?? null,
            'address_line_2' => $validated['address_line_2'] ?? null,
            'city' => $validated['city'] ?? null,
            'country' => $validated['country'] ?? null,
            'password' => Hash::make((string) $validated['password']),
            'role' => 'vendor',
            'vendor_approved_at' => null,
            'vendor_store_name' => $validated['vendor_store_name'],
            'vendor_shop_location' => $validated['vendor_shop_location'],
            'vendor_tagline' => $validated['vendor_tagline'] ?? null,
            'vendor_bio' => $validated['vendor_bio'] ?? null,
            'vendor_whatsapp' => $validated['vendor_whatsapp'] ?? null,
            'vendor_instagram' => $validated['vendor_instagram'] ?? null,
            'vendor_website' => $validated['vendor_website'] ?? null,
            'terms_accepted_at' => now(),
            'terms_version' => $termsVersion,
            'last_login_at' => now(),
            'last_login_ip' => (string) $request->ip(),
            'last_login_user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);

        Auth::login($vendor);
        $request->session()->regenerate();
    }

    $shippingProfile = VendorShippingProfile::query()->updateOrCreate(
        ['user_id' => $vendor->id],
        [
            'pickup_location_id' => $useCustomPickup ? null : $selectedPickupIds->first(),
            'use_custom_pickup' => $useCustomPickup,
            'custom_pickup_name' => $useCustomPickup ? ($validated['custom_pickup_name'] ?? null) : null,
            'custom_contact_phone' => $useCustomPickup ? ($validated['custom_contact_phone'] ?? null) : null,
            'custom_address_line_1' => $useCustomPickup ? ($validated['custom_address_line_1'] ?? null) : null,
            'custom_address_line_2' => $useCustomPickup ? ($validated['custom_address_line_2'] ?? null) : null,
            'custom_city' => $useCustomPickup ? ($validated['custom_city'] ?? null) : null,
            'custom_state' => $useCustomPickup ? ($validated['custom_state'] ?? null) : null,
            'custom_country' => $useCustomPickup ? ($validated['custom_country'] ?? null) : null,
            'custom_latitude' => $useCustomPickup ? ($validated['custom_latitude'] ?? null) : null,
            'custom_longitude' => $useCustomPickup ? ($validated['custom_longitude'] ?? null) : null,
            'custom_instructions' => $useCustomPickup ? ($validated['custom_instructions'] ?? null) : null,
        ]
    );

    $shippingProfile->selectedPickupLocations()->sync($useCustomPickup ? [] : $selectedPickupIds->all());

    if (! $vendor->hasVerifiedEmail()) {
        $vendor->sendEmailVerificationNotification();
    }

    return redirect()
        ->route('vendor.pending')
        ->with('success', 'Vendor registration submitted. Please verify your email and wait for approval.');
})->name('vendor.register.store');

// Uploads are saved as "storage/<path>" and shown with asset(). When uploads live in
// Supabase Storage (PUBLIC_FILES_DRIVER=s3), send those old-style links to the bucket.
if (config('filesystems.disks.public.driver') === 's3') {
    Route::get('/storage/{path}', function (string $path) {
        abort_if(str_contains($path, '..'), 404);

        return redirect()->away(Storage::disk('public')->url($path), 301);
    })->where('path', '.*')->name('storage.public-redirect');
}
