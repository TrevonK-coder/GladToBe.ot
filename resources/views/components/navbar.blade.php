@php
    $searchProducts = array_map(
        fn ($product) => [
            'name' => $product['name'],
            'price' => number_format($product['price']),
            'image' => $product['image'],
            'url' => route('product.show', ['slug' => $product['slug']]),
        ],
        \App\Support\MarketplaceCatalog::allProducts()
    );

    $guestCart = (array) session('cart', []);
    $guestCartCount = collect($guestCart)->sum(function ($item) {
        if (is_array($item) && array_key_exists('quantity', $item)) {
            return max(1, (int) $item['quantity']);
        }

        return max(1, (int) $item);
    });

    $cartCount = auth()->check()
        ? (int) \App\Models\UserCartItem::query()->where('user_id', auth()->id())->sum('quantity')
        : (int) $guestCartCount;
    $wishlistCount = auth()->check()
        ? (int) \App\Models\UserWishlistItem::query()->where('user_id', auth()->id())->count()
        : count(session('wishlist', []));
    $isVendorArea = request()->routeIs('vendor.*') && auth()->check() && auth()->user()->role === 'vendor';
    $isApprovedVendor = $isVendorArea && ! is_null(auth()->user()->vendor_approved_at);
    $isAdminArea = request()->routeIs('admin.*') && auth()->check() && in_array(auth()->user()->role, ['admin', 'superadmin'], true);
    $isSuperAdminArea = request()->routeIs('superadmin.*') && auth()->check() && auth()->user()->role === 'superadmin';
    $isCustomer = auth()->check() && auth()->user()->role === 'customer' && ! $isVendorArea;

    $vendorLinks = $isApprovedVendor
        ? [
            ['label' => 'Dashboard', 'url' => route('vendor.dashboard'), 'active' => request()->routeIs('vendor.dashboard')],
            ['label' => 'Products', 'url' => route('vendor.products'), 'active' => request()->routeIs('vendor.products*')],
            ['label' => 'Events', 'url' => route('vendor.events.index'), 'active' => request()->routeIs('vendor.events*')],
            ['label' => 'Orders', 'url' => route('vendor.orders'), 'active' => request()->routeIs('vendor.orders*')],
            ['label' => 'Shipping', 'url' => route('vendor.shipping.index'), 'active' => request()->routeIs('vendor.shipping*')],
            ['label' => 'Sales', 'url' => route('vendor.sales'), 'active' => request()->routeIs('vendor.sales')],
            ['label' => 'Wallet', 'url' => route('vendor.wallet'), 'active' => request()->routeIs('vendor.wallet*')],
            ['label' => 'Profile', 'url' => route('vendor.profile'), 'active' => request()->routeIs('vendor.profile*')],
            ['label' => 'Support', 'url' => route('vendor.support'), 'active' => request()->routeIs('vendor.support*')],
            ['label' => 'Activity', 'url' => route('vendor.activity'), 'active' => request()->routeIs('vendor.activity')],
        ]
        : [
            ['label' => 'Pending Approval', 'url' => route('vendor.pending'), 'active' => request()->routeIs('vendor.pending')],
        ];

    $adminLinks = [
        ['label' => 'Dashboard', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
        [
            'label' => 'Users',
            'url' => route('admin.users.index'),
            'active' => request()->routeIs('admin.users.*') || request()->routeIs('admin.vendors.*') || request()->routeIs('admin.customers.*'),
            'children' => [
                ['label' => 'Vendors', 'url' => route('admin.vendors.index')],
                ['label' => 'Customers', 'url' => route('admin.customers.index')],
            ],
        ],
        ['label' => 'Orders', 'url' => route('admin.orders.index'), 'active' => request()->routeIs('admin.orders.*')],
        ['label' => 'Events', 'url' => route('admin.events.index'), 'active' => request()->routeIs('admin.events.*')],
        ['label' => 'Insights', 'url' => route('admin.insights.index'), 'active' => request()->routeIs('admin.insights.*')],
        [
            'label' => 'Settings',
            'url' => route('admin.payment-methods.index'),
            'active' => request()->routeIs('admin.payment-methods.*') || request()->routeIs('admin.pickup-locations.*'),
            'children' => [
                ['label' => 'Pickup Locations', 'url' => route('admin.pickup-locations.index')],
                ['label' => 'Payment Methods', 'url' => route('admin.payment-methods.index')],
            ],
        ],
        ['label' => 'Payments', 'url' => route('admin.payment-transactions.index'), 'active' => request()->routeIs('admin.payment-transactions.*')],
        ['label' => 'Support', 'url' => route('admin.support.index'), 'active' => request()->routeIs('admin.support.*')],
    ];

    $superAdminLinks = [
        ['label' => 'Dashboard', 'url' => route('superadmin.dashboard'), 'active' => request()->routeIs('superadmin.dashboard')],
        [
            'label' => 'Users',
            'url' => route('superadmin.users.index'),
            'active' => request()->routeIs('superadmin.users.*') || request()->routeIs('superadmin.admins.*') || request()->routeIs('superadmin.roles.*'),
            'children' => [
                ['label' => 'Admins', 'url' => route('superadmin.admins.index')],
                ['label' => 'Roles', 'url' => route('superadmin.roles.index')],
            ],
        ],
        [
            'label' => 'Settings',
            'url' => route('superadmin.settings.index'),
            'active' => request()->routeIs('superadmin.settings.*') || request()->routeIs('superadmin.payment-methods.*') || request()->routeIs('admin.pickup-locations.*'),
            'children' => [
                ['label' => 'Pickup Locations', 'url' => route('admin.pickup-locations.index')],
                ['label' => 'Payment Methods', 'url' => route('superadmin.payment-methods.index')],
            ],
        ],
        [
            'label' => 'Payments',
            'url' => route('superadmin.payment-transactions.index'),
            'active' => request()->routeIs('superadmin.payment-transactions.*') || request()->routeIs('superadmin.withdrawals.*'),
            'children' => [
                ['label' => 'Withdrawals', 'url' => route('superadmin.withdrawals.index')],
            ],
        ],
        [
            'label' => 'Audit',
            'url' => route('superadmin.audit.index'),
            'active' => request()->routeIs('superadmin.audit.*') || request()->routeIs('superadmin.health.*'),
            'children' => [
                ['label' => 'Health', 'url' => route('superadmin.health.index')],
                ['label' => 'House applications', 'url' => route('superadmin.house-applications.index')],
            ],
        ],
        ['label' => 'Events', 'url' => route('admin.events.index'), 'active' => request()->routeIs('admin.events.*')],
    ];

    $vendorMobileGroups = $isApprovedVendor
        ? [
            [
                'label' => 'Overview',
                'links' => [
                    ['label' => 'Dashboard', 'url' => route('vendor.dashboard'), 'active' => request()->routeIs('vendor.dashboard')],
                    ['label' => 'Activity', 'url' => route('vendor.activity'), 'active' => request()->routeIs('vendor.activity')],
                    ['label' => 'Profile', 'url' => route('vendor.profile'), 'active' => request()->routeIs('vendor.profile*')],
                ],
            ],
            [
                'label' => 'Store Ops',
                'links' => [
                    ['label' => 'Products', 'url' => route('vendor.products'), 'active' => request()->routeIs('vendor.products*')],
                    ['label' => 'Events', 'url' => route('vendor.events.index'), 'active' => request()->routeIs('vendor.events*')],
                    ['label' => 'Orders', 'url' => route('vendor.orders'), 'active' => request()->routeIs('vendor.orders*')],
                    ['label' => 'Shipping', 'url' => route('vendor.shipping.index'), 'active' => request()->routeIs('vendor.shipping*')],
                ],
            ],
            [
                'label' => 'Finance & Help',
                'links' => [
                    ['label' => 'Sales', 'url' => route('vendor.sales'), 'active' => request()->routeIs('vendor.sales')],
                    ['label' => 'Wallet', 'url' => route('vendor.wallet'), 'active' => request()->routeIs('vendor.wallet*')],
                    ['label' => 'Support', 'url' => route('vendor.support'), 'active' => request()->routeIs('vendor.support*')],
                ],
            ],
        ]
        : [
            [
                'label' => 'Vendor',
                'links' => [
                    ['label' => 'Pending Approval', 'url' => route('vendor.pending'), 'active' => request()->routeIs('vendor.pending')],
                ],
            ],
        ];

    $adminMobileGroups = [
        [
            'label' => 'Overview',
            'links' => [
                ['label' => 'Dashboard', 'url' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
                ['label' => 'Insights', 'url' => route('admin.insights.index'), 'active' => request()->routeIs('admin.insights.*')],
                ['label' => 'Events', 'url' => route('admin.events.index'), 'active' => request()->routeIs('admin.events.*')],
            ],
        ],
        [
            'label' => 'People',
            'links' => [
                ['label' => 'Users', 'url' => route('admin.users.index'), 'active' => request()->routeIs('admin.users.*')],
                ['label' => 'Vendors', 'url' => route('admin.vendors.index'), 'active' => request()->routeIs('admin.vendors.*')],
                ['label' => 'Customers', 'url' => route('admin.customers.index'), 'active' => request()->routeIs('admin.customers.*')],
            ],
        ],
        [
            'label' => 'Settings',
            'links' => [
                ['label' => 'Pickup Locations', 'url' => route('admin.pickup-locations.index'), 'active' => request()->routeIs('admin.pickup-locations.*')],
                ['label' => 'Payment Methods', 'url' => route('admin.payment-methods.index'), 'active' => request()->routeIs('admin.payment-methods.*')],
            ],
        ],
        [
            'label' => 'Operations',
            'links' => [
                ['label' => 'Orders', 'url' => route('admin.orders.index'), 'active' => request()->routeIs('admin.orders.*')],
                ['label' => 'Support', 'url' => route('admin.support.index'), 'active' => request()->routeIs('admin.support.*')],
                ['label' => 'Payments', 'url' => route('admin.payment-transactions.index'), 'active' => request()->routeIs('admin.payment-transactions.*')],
            ],
        ],
    ];

    $superAdminMobileGroups = [
        [
            'label' => 'Control Center',
            'links' => [
                ['label' => 'Dashboard', 'url' => route('superadmin.dashboard'), 'active' => request()->routeIs('superadmin.dashboard')],
                ['label' => 'Audit', 'url' => route('superadmin.audit.index'), 'active' => request()->routeIs('superadmin.audit.*')],
                ['label' => 'Health', 'url' => route('superadmin.health.index'), 'active' => request()->routeIs('superadmin.health.*')],
                ['label' => 'House applications', 'url' => route('superadmin.house-applications.index'), 'active' => request()->routeIs('superadmin.house-applications.*')],
            ],
        ],
        [
            'label' => 'Users',
            'links' => [
                ['label' => 'Users', 'url' => route('superadmin.users.index'), 'active' => request()->routeIs('superadmin.users.*')],
                ['label' => 'Admins', 'url' => route('superadmin.admins.index'), 'active' => request()->routeIs('superadmin.admins.*')],
                ['label' => 'Roles', 'url' => route('superadmin.roles.index'), 'active' => request()->routeIs('superadmin.roles.*')],
            ],
        ],
        [
            'label' => 'Settings',
            'links' => [
                ['label' => 'Global Settings', 'url' => route('superadmin.settings.index'), 'active' => request()->routeIs('superadmin.settings.*')],
                ['label' => 'Pickup Locations', 'url' => route('admin.pickup-locations.index'), 'active' => request()->routeIs('admin.pickup-locations.*')],
                ['label' => 'Payment Methods', 'url' => route('superadmin.payment-methods.index'), 'active' => request()->routeIs('superadmin.payment-methods.*')],
            ],
        ],
        [
            'label' => 'Payments',
            'links' => [
                ['label' => 'Payments', 'url' => route('superadmin.payment-transactions.index'), 'active' => request()->routeIs('superadmin.payment-transactions.*')],
                ['label' => 'Withdrawals', 'url' => route('superadmin.withdrawals.index'), 'active' => request()->routeIs('superadmin.withdrawals.*')],
            ],
        ],
        [
            'label' => 'Commerce',
            'links' => [
                ['label' => 'Events', 'url' => route('admin.events.index'), 'active' => request()->routeIs('admin.events.*')],
            ],
        ],
    ];

    $vendorUnreadNotificationsCount = $isApprovedVendor ? auth()->user()->unreadNotifications()->count() : 0;
    $vendorNotifications = $isApprovedVendor
        ? auth()->user()->notifications()->latest()->limit(8)->get()
        : collect();
    $vendorNotificationsPayload = $vendorNotifications->map(function ($notification) {
        return [
            'id' => $notification->id,
            'title' => $notification->data['title'] ?? 'Notification',
            'message' => $notification->data['message'] ?? '',
            'action_url' => $notification->data['action_url'] ?? null,
            'action_label' => $notification->data['action_label'] ?? 'Open',
            'read_at' => $notification->read_at?->toISOString(),
        ];
    })->values();
    $vendorNotificationFeedUrl = $isApprovedVendor ? route('vendor.notifications.feed') : null;
    $vendorNotificationReadUrlTemplate = $isApprovedVendor ? route('vendor.notifications.read', ['notification' => '__ID__']) : null;
    $vendorNotificationReadAllUrl = $isApprovedVendor ? route('vendor.notifications.readAll') : null;

    $customerUnreadNotificationsCount = $isCustomer ? auth()->user()->unreadNotifications()->count() : 0;
    $customerNotifications = $isCustomer
        ? auth()->user()->notifications()->latest()->limit(8)->get()
        : collect();
    $customerNotificationsPayload = $customerNotifications->map(function ($notification) {
        return [
            'id' => $notification->id,
            'title' => $notification->data['title'] ?? 'Notification',
            'message' => $notification->data['message'] ?? '',
            'action_url' => $notification->data['action_url'] ?? null,
            'action_label' => $notification->data['action_label'] ?? 'Open',
            'read_at' => $notification->read_at?->toISOString(),
        ];
    })->values();
    $customerNotificationFeedUrl = $isCustomer ? route('customer.notifications.feed') : null;
    $customerNotificationReadUrlTemplate = $isCustomer ? route('customer.notifications.read', ['notification' => '__ID__']) : null;
    $customerNotificationReadAllUrl = $isCustomer ? route('customer.notifications.readAll') : null;

    $links = [
        ['label' => 'Home', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Shop', 'url' => route('shop'), 'active' => request()->routeIs('shop')],
        ['label' => 'Events', 'url' => route('events.index'), 'active' => request()->routeIs('events.*')],
        ['label' => 'Houses', 'url' => route('houses'), 'active' => request()->routeIs('houses', 'vendors.*')],
    ];

    if ($isCustomer) {
        $links[] = [
            'label' => 'Orders',
            'url' => route('customer.orders.index'),
            'active' => request()->routeIs('customer.orders*') || request()->routeIs('customer.downloads*') || request()->routeIs('customer.tickets*'),
        ];
    }
@endphp

<header
    x-data="{
        mobileOpen: false,
        scrolled: false,
        cartCount: {{ (int) $cartCount }},
        wishlistCount: {{ (int) $wishlistCount }},
        cartBump: false,
        cartBumpTimeout: null,
        badgeGlow: false,
        badgeGlowTimeout: null,
        searchQuery: '{{ request('q', '') }}',
        searchOpen: false,
        products: @js($searchProducts),
        vendorNotificationOpen: false,
        vendorNotificationUnreadCount: {{ (int) $vendorUnreadNotificationsCount }},
        vendorNotificationItems: @js($vendorNotificationsPayload),
        vendorNotificationPollingEnabled: @js($isApprovedVendor),
        vendorNotificationFeedUrl: @js($vendorNotificationFeedUrl),
        vendorNotificationReadUrlTemplate: @js($vendorNotificationReadUrlTemplate),
        vendorNotificationReadAllUrl: @js($vendorNotificationReadAllUrl),
        vendorNotificationTimer: null,
        vendorFreshNotificationIds: {},
        vendorFreshNotificationTimers: {},
        customerNotificationOpen: false,
        customerNotificationUnreadCount: {{ (int) $customerUnreadNotificationsCount }},
        customerNotificationItems: @js($customerNotificationsPayload),
        customerNotificationPollingEnabled: @js($isCustomer),
        customerNotificationFeedUrl: @js($customerNotificationFeedUrl),
        customerNotificationReadUrlTemplate: @js($customerNotificationReadUrlTemplate),
        customerNotificationReadAllUrl: @js($customerNotificationReadAllUrl),
        customerNotificationTimer: null,
        customerFreshNotificationIds: {},
        customerFreshNotificationTimers: {},
        csrfToken: '{{ csrf_token() }}',
        filteredSearch() {
            const query = this.searchQuery.trim().toLowerCase();
            if (!query) {
                return [];
            }

            return this.products
                .filter((product) => product.name.toLowerCase().includes(query))
                .slice(0, 6);
        },
        initVendorNotificationPolling() {
            if (!this.vendorNotificationPollingEnabled || !this.vendorNotificationFeedUrl) {
                return;
            }

            this.refreshVendorNotifications();
            this.vendorNotificationTimer = setInterval(() => {
                this.refreshVendorNotifications();
            }, 8000);
        },
        initCustomerNotificationPolling() {
            if (!this.customerNotificationPollingEnabled || !this.customerNotificationFeedUrl) {
                return;
            }

            this.refreshCustomerNotifications();
            this.customerNotificationTimer = setInterval(() => {
                this.refreshCustomerNotifications();
            }, 8000);
        },
        async refreshVendorNotifications() {
            if (!this.vendorNotificationFeedUrl) {
                return;
            }

            try {
                const response = await fetch(this.vendorNotificationFeedUrl, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                const incomingItems = Array.isArray(payload.notifications) ? payload.notifications : [];
                this.markFreshNotifications(incomingItems);
                this.vendorNotificationUnreadCount = Number(payload.unread_count || 0);
                this.vendorNotificationItems = incomingItems;
            } catch (error) {
            }
        },
        markFreshNotifications(incomingItems) {
            const existingIds = new Set(this.vendorNotificationItems.map((item) => item.id));

            incomingItems.forEach((item) => {
                if (!existingIds.has(item.id)) {
                    this.vendorFreshNotificationIds[item.id] = true;
                    this.scheduleFreshNotificationClear(item.id);
                }
            });
        },
        scheduleFreshNotificationClear(notificationId) {
            if (this.vendorFreshNotificationTimers[notificationId]) {
                clearTimeout(this.vendorFreshNotificationTimers[notificationId]);
            }

            this.vendorFreshNotificationTimers[notificationId] = setTimeout(() => {
                delete this.vendorFreshNotificationIds[notificationId];
                delete this.vendorFreshNotificationTimers[notificationId];
            }, 4200);
        },
        isFreshNotification(notificationId) {
            return !!this.vendorFreshNotificationIds[notificationId];
        },
        async markNotificationRead(notificationId) {
            if (!this.vendorNotificationReadUrlTemplate) {
                return;
            }

            const url = this.vendorNotificationReadUrlTemplate.replace('__ID__', notificationId);

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                if (!response.ok) {
                    return;
                }

                const item = this.vendorNotificationItems.find((entry) => entry.id === notificationId);
                if (item && !item.read_at) {
                    item.read_at = new Date().toISOString();
                }

                delete this.vendorFreshNotificationIds[notificationId];
                if (this.vendorFreshNotificationTimers[notificationId]) {
                    clearTimeout(this.vendorFreshNotificationTimers[notificationId]);
                    delete this.vendorFreshNotificationTimers[notificationId];
                }

                this.vendorNotificationUnreadCount = Math.max(0, this.vendorNotificationUnreadCount - 1);
            } catch (error) {
            }
        },
        async markAllNotificationsRead() {
            if (!this.vendorNotificationReadAllUrl) {
                return;
            }

            try {
                const response = await fetch(this.vendorNotificationReadAllUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                if (!response.ok) {
                    return;
                }

                this.vendorNotificationUnreadCount = 0;
                this.vendorNotificationItems = this.vendorNotificationItems.map((item) => ({
                    ...item,
                    read_at: item.read_at || new Date().toISOString(),
                }));
            } catch (error) {
            }
        },
        async refreshCustomerNotifications() {
            if (!this.customerNotificationFeedUrl) {
                return;
            }

            try {
                const response = await fetch(this.customerNotificationFeedUrl, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                const incomingItems = Array.isArray(payload.notifications) ? payload.notifications : [];
                this.markFreshCustomerNotifications(incomingItems);
                this.customerNotificationUnreadCount = Number(payload.unread_count || 0);
                this.customerNotificationItems = incomingItems;
            } catch (error) {
            }
        },
        markFreshCustomerNotifications(incomingItems) {
            const existingIds = new Set(this.customerNotificationItems.map((item) => item.id));

            incomingItems.forEach((item) => {
                if (!existingIds.has(item.id)) {
                    this.customerFreshNotificationIds[item.id] = true;
                    this.scheduleFreshCustomerNotificationClear(item.id);
                }
            });
        },
        scheduleFreshCustomerNotificationClear(notificationId) {
            if (this.customerFreshNotificationTimers[notificationId]) {
                clearTimeout(this.customerFreshNotificationTimers[notificationId]);
            }

            this.customerFreshNotificationTimers[notificationId] = setTimeout(() => {
                delete this.customerFreshNotificationIds[notificationId];
                delete this.customerFreshNotificationTimers[notificationId];
            }, 4200);
        },
        isFreshCustomerNotification(notificationId) {
            return !!this.customerFreshNotificationIds[notificationId];
        },
        async markCustomerNotificationRead(notificationId) {
            if (!this.customerNotificationReadUrlTemplate) {
                return;
            }

            const url = this.customerNotificationReadUrlTemplate.replace('__ID__', notificationId);

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                if (!response.ok) {
                    return;
                }

                const item = this.customerNotificationItems.find((entry) => entry.id === notificationId);
                if (item && !item.read_at) {
                    item.read_at = new Date().toISOString();
                }

                delete this.customerFreshNotificationIds[notificationId];
                if (this.customerFreshNotificationTimers[notificationId]) {
                    clearTimeout(this.customerFreshNotificationTimers[notificationId]);
                    delete this.customerFreshNotificationTimers[notificationId];
                }

                this.customerNotificationUnreadCount = Math.max(0, this.customerNotificationUnreadCount - 1);
            } catch (error) {
            }
        },
        async markAllCustomerNotificationsRead() {
            if (!this.customerNotificationReadAllUrl) {
                return;
            }

            try {
                const response = await fetch(this.customerNotificationReadAllUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });

                if (!response.ok) {
                    return;
                }

                this.customerNotificationUnreadCount = 0;
                this.customerNotificationItems = this.customerNotificationItems.map((item) => ({
                    ...item,
                    read_at: item.read_at || new Date().toISOString(),
                }));
            } catch (error) {
            }
        }
    }"
    x-init="initVendorNotificationPolling(); initCustomerNotificationPolling()"
    @scroll.window="scrolled = window.scrollY > 10"
    @wishlist-updated.window="wishlistCount = $event.detail.count"
    @cart-updated.window="
        cartCount = $event.detail.count;
        cartBump = true;
        if (cartBumpTimeout) {
            clearTimeout(cartBumpTimeout);
        }
        cartBumpTimeout = setTimeout(() => cartBump = false, 340);

        badgeGlow = true;
        if (badgeGlowTimeout) {
            clearTimeout(badgeGlowTimeout);
        }
        badgeGlowTimeout = setTimeout(() => badgeGlow = false, 430);
    "
    class="fixed inset-x-0 top-0 z-50"
>
    <nav class="mx-auto mt-3 w-[95%] max-w-7xl rounded-2xl border border-[#E74F98]/30 px-4 py-3 transition-[background-color,box-shadow] duration-300 md:px-6 lg:backdrop-blur-xl" :class="scrolled ? 'bg-[#090909] shadow-[0_12px_40px_rgba(0,0,0,0.55)] lg:bg-[#090909]/90' : 'bg-[#121212] lg:bg-[#121212]/65'">
        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-2.5" aria-label="Glad To Be home">
                <img src="{{ asset('img/logo-sm.png') }}" alt="" width="36" height="36" class="h-9 w-9 rounded-xl bg-white object-contain p-1 shadow-[0_0_24px_rgba(234,97,163,0.35)] transition group-hover:rotate-[-6deg]">
                <span class="blackletter text-[1.65rem] leading-none text-[#F5F1EA]">Glad <span class="text-[#EA61A3]">To</span> Be</span>
            </a>

            <ul class="hidden items-center gap-5 lg:flex">
                @foreach ($isVendorArea ? $vendorLinks : ($isSuperAdminArea ? $superAdminLinks : ($isAdminArea ? $adminLinks : $links)) as $link)
                    <li class="group relative">
                        <a href="{{ $link['url'] }}" class="text-sm font-medium transition {{ $link['active'] ? 'text-[#F5B3D3]' : 'text-[#CCC5BE] hover:text-[#CDBEB1]' }}">{{ $link['label'] }}</a>
                        @if (!empty($link['children']))
                            <div class="pointer-events-none absolute left-1/2 top-full z-50 mt-2 w-max -translate-x-1/2 rounded-xl border border-[#312531] bg-[#0f0f0f]/95 p-2 opacity-0 shadow-xl transition group-hover:pointer-events-auto group-hover:opacity-100">
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($link['children'] as $child)
                                        <a href="{{ $child['url'] }}" class="rounded-full border border-[#312531] bg-[#111111] px-3 py-1 text-xs text-[#BAAFA5] transition hover:border-[#E74F98]/50 hover:text-[#CFC1B4]">{{ $child['label'] }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="relative hidden w-full max-w-md xl:block" @if($isVendorArea || $isAdminArea || $isSuperAdminArea) style="display: none;" @endif>
                <form action="{{ route('shop') }}" method="GET" @submit="searchOpen = false">
                    <input
                        type="text"
                        name="q"
                        x-model="searchQuery"
                        @focus="searchOpen = true"
                        @click.away="searchOpen = false"
                        placeholder="Search products..."
                        class="h-10 w-full rounded-full border border-[#312531] bg-[#101010]/90 px-4 text-sm text-[#E1D8D1] placeholder:text-[#8B817C] focus:border-[#E74F98]/55 focus:outline-none"
                    >
                </form>

                <div x-show="searchOpen && filteredSearch().length > 0" x-transition class="absolute left-0 right-0 top-12 z-50 rounded-xl border border-[#312531] bg-[#0f0f0f] p-2 shadow-xl">
                    <template x-for="item in filteredSearch()" :key="item.url">
                        <a :href="item.url" class="flex items-center gap-3 rounded-lg p-2 transition hover:bg-[#151015]">
                            <img :src="item.image" :alt="item.name" class="h-10 w-10 rounded-md object-cover">
                            <div class="min-w-0">
                                <p class="truncate text-sm text-[#E3DAD2]" x-text="item.name"></p>
                                <p class="text-xs text-[#B3A9A0]" x-text="`Ksh ${item.price}`"></p>
                            </div>
                        </a>
                    </template>
                </div>
            </div>

            <div class="hidden items-center gap-2 lg:flex" @if($isVendorArea || $isAdminArea || $isSuperAdminArea) style="display: none;" @endif>
                @if ($isCustomer)
                    <div class="relative">
                        <button @click="customerNotificationOpen = !customerNotificationOpen" type="button" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Notifications">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082a23.848 23.848 0 0 1 5.454 1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 1 0-12 0v.75a8.967 8.967 0 0 1-2.312 6.142 23.826 23.826 0 0 1 5.454-1.31m5.715 0a24.255 24.255 0 0 0-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                            <span x-show="customerNotificationUnreadCount > 0" x-text="customerNotificationUnreadCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white"></span>
                        </button>

                        <div x-show="customerNotificationOpen" @click.away="customerNotificationOpen = false" x-transition class="absolute right-0 z-50 mt-2 w-[22rem] rounded-xl border border-[#312531] bg-[#0f0f0f] p-3 shadow-xl">
                            <div class="mb-2 flex items-center justify-between">
                                <p class="text-sm font-semibold text-[#E2D9D2]">Notifications</p>
                                <button x-show="customerNotificationUnreadCount > 0" @click.prevent="markAllCustomerNotificationsRead()" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]">Mark all read</button>
                            </div>

                            <div class="max-h-80 space-y-2 overflow-y-auto pr-1">
                                <template x-for="item in customerNotificationItems" :key="item.id">
                                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3 transition" :class="isFreshCustomerNotification(item.id) ? 'ring-1 ring-[#E74F98]/50 bg-[#141014] animate-pulse' : ''">
                                        <p class="text-xs font-semibold text-[#E3DAD2]" x-text="item.title"></p>
                                        <p class="mt-1 text-xs text-[#A19690]" x-text="item.message"></p>
                                        <div class="mt-2 flex items-center justify-between gap-2">
                                            <a x-show="item.action_url" :href="item.action_url" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]" x-text="item.action_label || 'Open'"></a>
                                            <template x-if="!item.action_url">
                                                <span></span>
                                            </template>
                                            <button x-show="!item.read_at" @click.prevent="markCustomerNotificationRead(item.id)" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]">Mark read</button>
                                            <template x-if="item.read_at">
                                                <span class="text-[11px] text-[#706763]">Read</span>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="customerNotificationItems.length === 0">
                                    <p class="rounded-lg border border-[#281F28] bg-[#111111] px-3 py-4 text-center text-xs text-[#A89C91]">No notifications yet.</p>
                                </template>
                            </div>
                        </div>
                    </div>
                @endif

                <a href="{{ route('wishlist.index') }}" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Wishlist">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 20.25-1.45-1.32C5.4 14.26 2.25 11.39 2.25 7.88 2.25 5 4.5 2.75 7.38 2.75c1.63 0 3.2.76 4.22 1.95a5.57 5.57 0 0 1 4.22-1.95c2.88 0 5.13 2.25 5.13 5.13 0 3.51-3.15 6.38-8.3 11.05L12 20.25Z"/></svg>
                    <span x-show="wishlistCount > 0" x-text="wishlistCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white"></span>
                </a>
                <a href="{{ route('cart.index') }}" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" :class="cartBump ? 'cart-bump' : ''" aria-label="Cart">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2m0 0L7 13h10l2-8H5.4M7 13l-1.2 4.2A1 1 0 0 0 6.8 19H19M9 21a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>
                    <span x-show="cartCount > 0" x-text="cartCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white" :class="badgeGlow ? 'cart-badge-glow' : ''"></span>
                </a>
                <a href="{{ route('account') }}" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="User account">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6.75a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"/></svg>
                </a>
                @auth
                    <form action="{{ route('logout') }}" method="POST" class="group relative">
                        @csrf
                        <button type="submit" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Logout" title="Logout">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3.25v8.5"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7.45 5.95a6.75 6.75 0 1 0 9.1 0"/></svg>
                        </button>
                        <span class="pointer-events-none absolute left-1/2 top-full z-20 mt-2 -translate-x-1/2 rounded-md border border-[#312531] bg-[#0f0f0f] px-2 py-1 text-[11px] text-[#C4B9B0] opacity-0 transition group-hover:opacity-100">Logout</span>
                    </form>
                @endauth
                <a href="{{ route('vendor.register') }}" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Vendor dashboard">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 20.25h16.5M6.75 17.25V6.75m5.25 10.5v-7.5m5.25 7.5V3.75"/></svg>
                </a>
            </div>

            @if ($isVendorArea)
                <div class="hidden items-center gap-2 lg:flex">
                    @if ($isApprovedVendor)
                        <div class="relative">
                            <button @click="vendorNotificationOpen = !vendorNotificationOpen" type="button" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Notifications">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082a23.848 23.848 0 0 1 5.454 1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 1 0-12 0v.75a8.967 8.967 0 0 1-2.312 6.142 23.826 23.826 0 0 1 5.454-1.31m5.715 0a24.255 24.255 0 0 0-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                                <span x-show="vendorNotificationUnreadCount > 0" x-text="vendorNotificationUnreadCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white"></span>
                            </button>

                            <div x-show="vendorNotificationOpen" @click.away="vendorNotificationOpen = false" x-transition class="absolute right-0 z-50 mt-2 w-[22rem] rounded-xl border border-[#312531] bg-[#0f0f0f] p-3 shadow-xl">
                                <div class="mb-2 flex items-center justify-between">
                                    <p class="text-sm font-semibold text-[#E2D9D2]">Notifications</p>
                                    <button x-show="vendorNotificationUnreadCount > 0" @click.prevent="markAllNotificationsRead()" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]">Mark all read</button>
                                </div>

                                <div class="max-h-80 space-y-2 overflow-y-auto pr-1">
                                    <template x-for="item in vendorNotificationItems" :key="item.id">
                                        <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3 transition" :class="isFreshNotification(item.id) ? 'ring-1 ring-[#E74F98]/50 bg-[#141014] animate-pulse' : ''">
                                            <p class="text-xs font-semibold text-[#E3DAD2]" x-text="item.title"></p>
                                            <p class="mt-1 text-xs text-[#A19690]" x-text="item.message"></p>
                                            <div class="mt-2 flex items-center justify-between gap-2">
                                                <a x-show="item.action_url" :href="item.action_url" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]" x-text="item.action_label || 'Open'"></a>
                                                <template x-if="!item.action_url">
                                                    <span></span>
                                                </template>
                                                <button x-show="!item.read_at" @click.prevent="markNotificationRead(item.id)" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]">Mark read</button>
                                                <template x-if="item.read_at">
                                                    <span class="text-[11px] text-[#706763]">Read</span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="vendorNotificationItems.length === 0">
                                        <p class="rounded-lg border border-[#281F28] bg-[#111111] px-3 py-4 text-center text-xs text-[#A89C91]">No notifications yet.</p>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @endif

                    <a href="{{ route('vendors.show', ['slug' => auth()->user()->vendorProfileSlug()]) }}" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Public preview">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12S5.25 5.25 12 5.25 21.75 12 21.75 12 18.75 18.75 12 18.75 2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="3" stroke-width="1.8"/></svg>
                    </a>

                    <a href="{{ route('shop') }}" class="lux-btn-secondary px-4 py-2 text-sm">Shop</a>

                    <form action="{{ route('logout') }}" method="POST" class="group relative">
                        @csrf
                        <button type="submit" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Logout" title="Logout">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3.25v8.5"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7.45 5.95a6.75 6.75 0 1 0 9.1 0"/></svg>
                        </button>
                        <span class="pointer-events-none absolute left-1/2 top-full z-20 mt-2 -translate-x-1/2 rounded-md border border-[#312531] bg-[#0f0f0f] px-2 py-1 text-[11px] text-[#C4B9B0] opacity-0 transition group-hover:opacity-100">Logout</span>
                    </form>
                </div>
            @endif

            <div class="hidden items-center gap-2 xl:flex">
                @auth
                    @if (auth()->user()->role === 'superadmin')
                        <a href="{{ route('superadmin.dashboard') }}" class="{{ request()->routeIs('superadmin.*') ? 'lux-btn-primary' : 'lux-btn-secondary' }} px-5 py-2 text-sm">Superadmin</a>
                    @elseif (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.*') ? 'lux-btn-primary' : 'lux-btn-secondary' }} px-5 py-2 text-sm">Admin Dashboard</a>
                    @elseif (auth()->user()->role === 'vendor')
                        @if (! $isVendorArea)
                            <a href="{{ route('vendor.dashboard') }}" class="{{ request()->routeIs('vendor.*') ? 'lux-btn-primary' : 'lux-btn-secondary' }} px-5 py-2 text-sm">Vendor Dashboard</a>
                        @endif
                    @endif
                    @if (! $isVendorArea)
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="lux-btn-secondary px-5 py-2 text-sm">Logout</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="lux-btn-secondary whitespace-nowrap px-5 py-2 text-sm">Login</a>
                    <a href="{{ route('vendor.register') }}" class="{{ request()->routeIs('vendor.register') ? 'lux-btn-primary' : 'lux-btn-secondary' }} whitespace-nowrap px-5 py-2 text-sm">Sell with us</a>
                @endauth
            </div>

            <div class="flex items-center gap-2 lg:hidden" @if($isVendorArea || $isAdminArea || $isSuperAdminArea) style="display: none;" @endif>
                @if ($isCustomer)
                    <div class="relative">
                        <button @click="customerNotificationOpen = !customerNotificationOpen" type="button" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Notifications">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082a23.848 23.848 0 0 1 5.454 1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 1 0-12 0v.75a8.967 8.967 0 0 1-2.312 6.142 23.826 23.826 0 0 1 5.454-1.31m5.715 0a24.255 24.255 0 0 0-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                            <span x-show="customerNotificationUnreadCount > 0" x-text="customerNotificationUnreadCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white"></span>
                        </button>

                        <div x-show="customerNotificationOpen" @click.away="customerNotificationOpen = false" x-transition class="absolute right-0 z-50 mt-2 w-[20rem] rounded-xl border border-[#312531] bg-[#0f0f0f] p-3 shadow-xl">
                            <div class="mb-2 flex items-center justify-between">
                                <p class="text-sm font-semibold text-[#E2D9D2]">Notifications</p>
                                <button x-show="customerNotificationUnreadCount > 0" @click.prevent="markAllCustomerNotificationsRead()" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]">Mark all read</button>
                            </div>

                            <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                                <template x-for="item in customerNotificationItems" :key="item.id">
                                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3 transition" :class="isFreshCustomerNotification(item.id) ? 'ring-1 ring-[#E74F98]/50 bg-[#141014] animate-pulse' : ''">
                                        <p class="text-xs font-semibold text-[#E3DAD2]" x-text="item.title"></p>
                                        <p class="mt-1 text-xs text-[#A19690]" x-text="item.message"></p>
                                        <div class="mt-2 flex items-center justify-between gap-2">
                                            <a x-show="item.action_url" :href="item.action_url" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]" x-text="item.action_label || 'Open'"></a>
                                            <template x-if="!item.action_url">
                                                <span></span>
                                            </template>
                                            <button x-show="!item.read_at" @click.prevent="markCustomerNotificationRead(item.id)" class="text-xs text-[#E74F98] hover:text-[#E2D9D2]">Mark read</button>
                                            <template x-if="item.read_at">
                                                <span class="text-[11px] text-[#706763]">Read</span>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="customerNotificationItems.length === 0">
                                    <p class="rounded-lg border border-[#281F28] bg-[#111111] px-3 py-4 text-center text-xs text-[#A89C91]">No notifications yet.</p>
                                </template>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($isCustomer)
                <a href="{{ route('wishlist.index') }}" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Wishlist">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 20.25-1.45-1.32C5.4 14.26 2.25 11.39 2.25 7.88 2.25 5 4.5 2.75 7.38 2.75c1.63 0 3.2.76 4.22 1.95a5.57 5.57 0 0 1 4.22-1.95c2.88 0 5.13 2.25 5.13 5.13 0 3.51-3.15 6.38-8.3 11.05L12 20.25Z"/></svg>
                    <span x-show="wishlistCount > 0" x-text="wishlistCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white"></span>
                </a>
                <a href="{{ route('cart.index') }}" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" :class="cartBump ? 'cart-bump' : ''" aria-label="Cart">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2m0 0L7 13h10l2-8H5.4M7 13l-1.2 4.2A1 1 0 0 0 6.8 19H19M9 21a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>
                    <span x-show="cartCount > 0" x-text="cartCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white" :class="badgeGlow ? 'cart-badge-glow' : ''"></span>
                </a>
                @else
                <button type="button" @click="mobileOpen = true; $nextTick(() => $refs.mobileSearch && $refs.mobileSearch.focus())" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:text-white" aria-label="Search">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>
                </button>
                @endif
                @auth
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Logout" title="Logout">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3.25v8.5"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7.45 5.95a6.75 6.75 0 1 0 9.1 0"/></svg>
                        </button>
                    </form>
                @endauth
                <button @click="mobileOpen = !mobileOpen" class="rounded-lg border border-[#E74F98]/30 p-2 text-[#F5B3D3]" aria-label="Open menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>

            @if ($isVendorArea)
                <div class="flex items-center gap-2 lg:hidden">
                    @if ($isApprovedVendor)
                        <a href="{{ route('vendor.dashboard') }}" class="relative rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Notifications">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082a23.848 23.848 0 0 1 5.454 1.31A8.967 8.967 0 0 1 18 9.75V9a6 6 0 1 0-12 0v.75a8.967 8.967 0 0 1-2.312 6.142 23.826 23.826 0 0 1 5.454-1.31m5.715 0a24.255 24.255 0 0 0-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                            <span x-show="vendorNotificationUnreadCount > 0" x-text="vendorNotificationUnreadCount" class="absolute -right-2 -top-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#B22222] px-1 text-[10px] font-bold text-white"></span>
                        </a>
                    @endif
                    <button @click="mobileOpen = !mobileOpen" class="rounded-lg border border-[#E74F98]/30 p-2 text-[#F5B3D3]" aria-label="Open vendor menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>
            @elseif ($isAdminArea || $isSuperAdminArea)
                <div class="flex items-center gap-2 lg:hidden">
                    @auth
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-full border border-[#E74F98]/30 p-2 text-[#CFC2B6] transition hover:border-[#B22222] hover:text-white" aria-label="Logout" title="Logout">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3.25v8.5"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7.45 5.95a6.75 6.75 0 1 0 9.1 0"/></svg>
                            </button>
                        </form>
                    @endauth
                    <button @click="mobileOpen = !mobileOpen" class="rounded-lg border border-[#E74F98]/30 p-2 text-[#F5B3D3]" aria-label="Open admin menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>
            @endif
        </div>

        <div x-show="mobileOpen" x-transition class="mt-4 space-y-4 rounded-2xl border border-[#E74F98]/20 bg-[#0f0f0f]/95 p-4 lg:hidden">
            <form action="{{ route('shop') }}" method="GET" @if($isVendorArea || $isAdminArea || $isSuperAdminArea) style="display: none;" @endif>
                <input x-ref="mobileSearch" type="text" name="q" placeholder="Search merch, drops, events..." class="h-11 w-full rounded-full border border-[#312531] bg-[#101010]/90 px-4 text-sm text-[#E1D8D1] placeholder:text-[#8B817C] focus:border-[#E74F98]/55 focus:outline-none">
            </form>

            @if ($isVendorArea)
                @foreach ($vendorMobileGroups as $group)
                    <details class="rounded-xl border border-[#312531] bg-[#111111]/70" @if (collect($group['links'])->contains(fn ($link) => $link['active'])) open @endif>
                        <summary class="cursor-pointer list-none px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#C4B9B0]">{{ $group['label'] }}</summary>
                        <div class="space-y-2 px-3 pb-3 pt-1">
                            @foreach ($group['links'] as $link)
                                <a href="{{ $link['url'] }}" class="block rounded-lg px-2 py-1.5 text-sm transition {{ $link['active'] ? 'bg-[#231A23] text-[#CFC1B4]' : 'text-[#CCC5BE] hover:bg-[#151015] hover:text-[#CDBEB1]' }}">{{ $link['label'] }}</a>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            @elseif ($isSuperAdminArea)
                @foreach ($superAdminMobileGroups as $group)
                    <details class="rounded-xl border border-[#312531] bg-[#111111]/70" @if (collect($group['links'])->contains(fn ($link) => $link['active'])) open @endif>
                        <summary class="cursor-pointer list-none px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#C4B9B0]">{{ $group['label'] }}</summary>
                        <div class="space-y-2 px-3 pb-3 pt-1">
                            @foreach ($group['links'] as $link)
                                <a href="{{ $link['url'] }}" class="block rounded-lg px-2 py-1.5 text-sm transition {{ $link['active'] ? 'bg-[#231A23] text-[#CFC1B4]' : 'text-[#CCC5BE] hover:bg-[#151015] hover:text-[#CDBEB1]' }}">{{ $link['label'] }}</a>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            @elseif ($isAdminArea)
                @foreach ($adminMobileGroups as $group)
                    <details class="rounded-xl border border-[#312531] bg-[#111111]/70" @if (collect($group['links'])->contains(fn ($link) => $link['active'])) open @endif>
                        <summary class="cursor-pointer list-none px-3 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-[#C4B9B0]">{{ $group['label'] }}</summary>
                        <div class="space-y-2 px-3 pb-3 pt-1">
                            @foreach ($group['links'] as $link)
                                <a href="{{ $link['url'] }}" class="block rounded-lg px-2 py-1.5 text-sm transition {{ $link['active'] ? 'bg-[#231A23] text-[#CFC1B4]' : 'text-[#CCC5BE] hover:bg-[#151015] hover:text-[#CDBEB1]' }}">{{ $link['label'] }}</a>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            @else
                @foreach ($links as $link)
                    @if ($isCustomer && in_array($link['label'], ['Shop', 'Events', 'Orders'], true))
                        @continue
                    @endif
                    <a href="{{ $link['url'] }}" class="block text-sm font-medium transition {{ $link['active'] ? 'text-[#F5B3D3]' : 'text-[#CCC5BE] hover:text-[#CDBEB1]' }}">{{ $link['label'] }}</a>
                @endforeach
            @endif

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3" @if($isVendorArea || $isAdminArea || $isSuperAdminArea) style="display: none;" @endif>
                <a href="{{ route('wishlist.index') }}" class="rounded-lg border border-[#E74F98]/30 p-2 text-center text-[#CFC2B6]">Wishlist (<span x-text="wishlistCount"></span>)</a>
                <a href="{{ route('cart.index') }}" class="rounded-lg border border-[#E74F98]/30 p-2 text-center text-[#CFC2B6]">Cart (<span x-text="cartCount"></span>)</a>
                @if (! $isCustomer)
                    <a href="{{ route('account') }}" class="rounded-lg border border-[#E74F98]/30 p-2 text-[#CFC2B6] text-center">Account</a>
                @endif
            </div>

            @if ($isVendorArea)
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <a href="{{ route('shop') }}" class="lux-btn-secondary py-2 text-sm">Back to Shop</a>
                    @if ($isApprovedVendor)
                        <a href="{{ route('vendors.show', ['slug' => auth()->user()->vendorProfileSlug()]) }}" class="lux-btn-secondary py-2 text-sm">Public Preview</a>
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                @auth
                    @if (auth()->user()->role === 'superadmin')
                        <a href="{{ route('superadmin.dashboard') }}" class="lux-btn-primary py-2 text-sm">Superadmin</a>
                    @elseif (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="lux-btn-primary py-2 text-sm">Admin Dashboard</a>
                    @elseif (auth()->user()->role === 'vendor')
                        <a href="{{ route('vendor.dashboard') }}" class="lux-btn-primary py-2 text-sm">Vendor Dashboard</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="sm:col-span-1">
                        @csrf
                        <button type="submit" class="lux-btn-secondary w-full py-2 text-sm">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="lux-btn-secondary py-2 text-sm">Login</a>
                    <a href="{{ route('vendor.register') }}" class="lux-btn-primary py-2 text-sm">Become a Vendor</a>
                @endauth
            </div>
        </div>

    </nav>

    @if (! $isCustomer && ! $isVendorArea && ! $isAdminArea && ! $isSuperAdminArea && ! request()->routeIs('vendor.*', 'admin.*', 'superadmin.*'))
        @php
            $tabs = [
                ['label' => 'Home', 'url' => route('home'), 'active' => request()->routeIs('home'), 'icon' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.25v-6h-5.5v6H4a1 1 0 0 1-1-1v-9.5Z'],
                ['label' => 'Shop', 'url' => route('shop'), 'active' => request()->routeIs('shop', 'product.show', 'watch'), 'icon' => 'M4.5 7.5h15l-1.4 9.25a1.5 1.5 0 0 1-1.48 1.25H7.38a1.5 1.5 0 0 1-1.48-1.25L4.5 7.5Zm3-2.25a1.5 1.5 0 0 1 3 0m3 0a1.5 1.5 0 1 1 3 0'],
                ['label' => 'Events', 'url' => route('events.index'), 'active' => request()->routeIs('events.*'), 'icon' => 'M4 8.25A2.25 2.25 0 0 1 6.25 6h11.5A2.25 2.25 0 0 1 20 8.25v2.5a2.5 2.5 0 0 0 0 5v2a2.25 2.25 0 0 1-2.25 2.25H6.25A2.25 2.25 0 0 1 4 17.75v-2a2.5 2.5 0 0 0 0-5v-2.5Z'],
                ['label' => 'Saved', 'url' => route('wishlist.index'), 'active' => request()->routeIs('wishlist.*'), 'icon' => 'm12 20.25-1.45-1.32C5.4 14.26 2.25 11.39 2.25 7.88 2.25 5 4.5 2.75 7.38 2.75c1.63 0 3.2.76 4.22 1.95a5.57 5.57 0 0 1 4.22-1.95c2.88 0 5.13 2.25 5.13 5.13 0 3.51-3.15 6.38-8.3 11.05L12 20.25Z', 'count' => 'wishlistCount'],
                ['label' => 'Bag', 'url' => route('cart.index'), 'active' => request()->routeIs('cart.*', 'checkout*'), 'icon' => 'M6 7h12l-1 13H7L6 7Zm3 0V5.5a3 3 0 0 1 6 0V7', 'count' => 'cartCount'],
            ];
        @endphp
        <nav class="fixed inset-x-0 bottom-0 z-50 border-t border-white/10 bg-[#0B0A0C]/[0.97] px-2 pb-[max(env(safe-area-inset-bottom),0.4rem)] pt-1.5 lg:hidden" aria-label="Shop navigation">
            <div class="mx-auto grid max-w-md grid-cols-5">
                @foreach ($tabs as $tab)
                    <a href="{{ $tab['url'] }}" class="relative flex flex-col items-center gap-1 rounded-xl py-1.5 text-[10px] font-bold uppercase tracking-[0.14em] transition {{ $tab['active'] ? 'text-[#F5F1EA]' : 'text-[#8B807B] active:text-[#F5F1EA]' }}" @if (($tab['count'] ?? null) === 'cartCount') :class="cartBump ? 'cart-bump' : ''" @endif>
                        @if ($tab['active'])
                            <span class="absolute -top-1.5 h-[3px] w-8 rounded-full bg-[#EA61A3] shadow-[0_0_14px_rgba(234,97,163,0.9)]"></span>
                        @endif
                        <span class="relative">
                            <svg class="h-[22px] w-[22px]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $tab['icon'] }}"/></svg>
                            @isset($tab['count'])
                                <span x-show="{{ $tab['count'] }} > 0" x-text="{{ $tab['count'] }}" class="absolute -right-2.5 -top-1.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#EA61A3] px-1 text-[9px] font-extrabold text-[#0B0A0C]" @if ($tab['count'] === 'cartCount') :class="badgeGlow ? 'cart-badge-glow' : ''" @endif></span>
                            @endisset
                        </span>
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </div>
        </nav>
    @endif
    @if ($isCustomer)
        <div class="fixed bottom-[max(env(safe-area-inset-bottom),0px)] left-1/2 z-50 w-[94%] max-w-sm -translate-x-1/2 rounded-2xl border border-[#E74F98]/35 bg-[#0b0b0b]/[0.97] px-3 py-2 shadow-[0_18px_60px_rgba(0,0,0,0.62)] lg:hidden" x-data="{ ordersOpen: false }">
            <div x-show="ordersOpen" x-transition class="absolute bottom-16 left-0 right-0 rounded-2xl border border-[#E74F98]/35 bg-[#0b0b0b]/95 p-3 shadow-[0_12px_40px_rgba(0,0,0,0.55)]">
                <p class="mb-2 text-[10px] uppercase tracking-[0.2em] text-[#A89C91]">Orders</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('customer.orders.index') }}" @click="ordersOpen = false" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0] hover:border-[#E74F98]/50 hover:text-[#CFC1B4]">Orders</a>
                    <a href="{{ route('customer.downloads.index') }}" @click="ordersOpen = false" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0] hover:border-[#E74F98]/50 hover:text-[#CFC1B4]">Downloads</a>
                    <a href="{{ route('customer.tickets.index') }}" @click="ordersOpen = false" class="rounded-full border border-[#312531] px-3 py-1 text-xs text-[#C4B9B0] hover:border-[#E74F98]/50 hover:text-[#CFC1B4]">Tickets</a>
                </div>
            </div>

            <div class="grid grid-cols-4 gap-1">
                <a href="{{ route('events.index') }}" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition {{ request()->routeIs('events.*') ? 'bg-[#231A23] text-[#CFC1B4] ring-1 ring-[#E74F98]/50 shadow-[0_0_18px_rgba(231,79,152,0.35)]' : 'text-[#A89C91] hover:bg-[#151015]' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8.25A2.25 2.25 0 0 1 6.25 6h11.5A2.25 2.25 0 0 1 20 8.25v2.5a2.5 2.5 0 0 0 0 5v2a2.25 2.25 0 0 1-2.25 2.25H6.25A2.25 2.25 0 0 1 4 17.75v-2a2.5 2.5 0 0 0 0-5v-2.5Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 9.5v5m6-5v5"/></svg>
                    Events
                </a>

                <a href="{{ route('shop') }}" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition {{ request()->routeIs('shop') ? 'bg-[#231A23] text-[#CFC1B4] ring-1 ring-[#E74F98]/50 shadow-[0_0_18px_rgba(231,79,152,0.35)]' : 'text-[#A89C91] hover:bg-[#151015]' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.5 7.5h15l-1.4 9.25a1.5 1.5 0 0 1-1.48 1.25H7.38a1.5 1.5 0 0 1-1.48-1.25L4.5 7.5Zm3-2.25a1.5 1.5 0 0 1 3 0m3 0a1.5 1.5 0 1 1 3 0"/></svg>
                    Shop
                </a>

                <button type="button" @click="ordersOpen = !ordersOpen" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition" :class="ordersOpen || {{ request()->routeIs('customer.orders*') || request()->routeIs('customer.downloads*') || request()->routeIs('customer.tickets*') ? 'true' : 'false' }} ? 'bg-[#231A23] text-[#CFC1B4] ring-1 ring-[#E74F98]/50 shadow-[0_0_18px_rgba(231,79,152,0.35)]' : 'text-[#A89C91] hover:bg-[#151015]'">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7.5h18M4.5 6h15A1.5 1.5 0 0 1 21 7.5v9A1.5 1.5 0 0 1 19.5 18h-15A1.5 1.5 0 0 1 3 16.5v-9A1.5 1.5 0 0 1 4.5 6Zm10.75 8.5h2.25"/></svg>
                    Orders
                </button>

                <a href="{{ route('account') }}" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] uppercase tracking-[0.12em] transition {{ request()->routeIs('account') || request()->routeIs('customer.account*') ? 'bg-[#231A23] text-[#CFC1B4] ring-1 ring-[#E74F98]/50 shadow-[0_0_18px_rgba(231,79,152,0.35)]' : 'text-[#A89C91] hover:bg-[#151015]' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6.75a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"/></svg>
                    Profile
                </a>
            </div>
        </div>
    @endif
</header>