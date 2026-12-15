@extends('layouts.app')

@section('title', 'GTB Customer | Account')

@section('content')
@php
    $menuCounts = $menuCounts ?? [
        'orders' => 0,
        'addresses' => 0,
        'payments' => 0,
        'downloads' => 0,
        'support_open' => 0,
        'support_unread' => 0,
    ];

    $kenyanLocations = [
        'Nairobi, Nairobi County', 'Kasarani, Nairobi County', 'Kahawa Sukari, Nairobi County', 'Kahawa Wendani, Nairobi County', 'Kahawa West, Nairobi County', 'Githurai 44, Nairobi County', 'Githurai 45, Nairobi County', 'Roysambu, Nairobi County', 'Zimmerman, Nairobi County', 'Mwiki, Nairobi County', 'Ruai, Nairobi County', 'Utawala, Nairobi County', 'Donholm, Nairobi County', 'South B, Nairobi County', 'South C, Nairobi County', 'Kileleshwa, Nairobi County', 'Kilimani, Nairobi County', 'Westlands, Nairobi County', 'Embakasi, Nairobi County', 'Lang\'ata, Nairobi County', 'Kibra, Nairobi County',
        'Mombasa, Mombasa County', 'Likoni, Mombasa County', 'Nyali, Mombasa County',
        'Kisumu, Kisumu County', 'Maseno, Kisumu County',
        'Nakuru, Nakuru County', 'Naivasha, Nakuru County', 'Molo, Nakuru County',
        'Eldoret, Uasin Gishu County', 'Turbo, Uasin Gishu County',
        'Thika, Kiambu County', 'Ruiru, Kiambu County', 'Kikuyu, Kiambu County', 'Kiambu, Kiambu County',
        'Machakos, Machakos County', 'Mavoko, Machakos County', 'Kangundo, Machakos County',
        'Kitui, Kitui County', 'Mwingi, Kitui County',
        'Kajiado, Kajiado County', 'Ngong, Kajiado County', 'Ongata Rongai, Kajiado County',
        'Nyeri, Nyeri County', 'Karatina, Nyeri County',
        'Murang\'a, Murang\'a County',
        'Meru, Meru County', 'Maua, Meru County',
        'Embu, Embu County',
        'Kerugoya, Kirinyaga County',
        'Nanyuki, Laikipia County',
        'Isiolo, Isiolo County',
        'Garissa, Garissa County',
        'Wajir, Wajir County',
        'Mandera, Mandera County',
        'Marsabit, Marsabit County',
        'Lodwar, Turkana County',
        'Kapenguria, West Pokot County',
        'Kitale, Trans Nzoia County',
        'Iten, Elgeyo Marakwet County',
        'Kabarnet, Baringo County',
        'Maralal, Samburu County',
        'Rumuruti, Laikipia County',
        'Ol Kalou, Nyandarua County',
        'Gilgil, Nakuru County',
        'Narok, Narok County',
        'Bomet, Bomet County',
        'Kericho, Kericho County',
        'Sotik, Bomet County',
        'Kisii, Kisii County', 'Ogembo, Kisii County',
        'Nyamira, Nyamira County',
        'Homa Bay, Homa Bay County', 'Oyugis, Homa Bay County',
        'Migori, Migori County', 'Rongo, Migori County',
        'Siaya, Siaya County', 'Ugunja, Siaya County',
        'Busia, Busia County', 'Malaba, Busia County',
        'Bungoma, Bungoma County', 'Webuye, Bungoma County',
        'Kakamega, Kakamega County', 'Mumias, Kakamega County',
        'Vihiga, Vihiga County',
        'Kilifi, Kilifi County', 'Malindi, Kilifi County',
        'Kwale, Kwale County', 'Ukunda, Kwale County',
        'Tana River, Tana River County',
        'Lamu, Lamu County',
        'Taita Taveta, Taita Taveta County', 'Voi, Taita Taveta County',
        'Makueni, Makueni County', 'Wote, Makueni County',
        'Taveta, Taita Taveta County',
    ];
@endphp

<section class="mx-auto w-[95%] max-w-6xl py-10">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-white">My Account</h1>
            <p class="mt-1 text-sm text-[#A89C91]">Manage your profile, address, and password.</p>
        </div>
        <div class="w-full rounded-xl border border-[#281F28] bg-[#0f0f0f] p-2 md:w-auto">
            <div class="grid grid-cols-1 gap-2 md:grid-cols-4">
                <div class="rounded-lg border border-[#312531] bg-[#111111] px-3 py-2">
                    <div class="flex items-center justify-between text-xs text-[#D0C3B8]">
                        <a href="{{ route('customer.orders.index') }}" class="transition hover:text-[#DED4CB]">Orders</a>
                        <span class="rounded-full border border-[#3E2F3E] bg-[#141014] px-2 py-0.5 text-[10px]">{{ $menuCounts['orders'] }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2 text-[11px]">
                        <a href="{{ route('customer.downloads.index') }}" class="rounded-full border border-[#3E2F3E] px-2 py-0.5 text-[#BAAFA5] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">
                            Downloads ({{ $menuCounts['downloads'] }})
                        </a>
                        <a href="{{ route('customer.tickets.index') }}" class="rounded-full border border-[#3E2F3E] px-2 py-0.5 text-[#BAAFA5] transition hover:border-[#E74F98]/45 hover:text-[#DED4CB]">
                            Tickets
                        </a>
                    </div>
                </div>
                <a href="{{ route('customer.addresses') }}" class="flex items-center justify-between rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-xs text-[#D0C3B8] transition hover:border-[#E74F98]/45">
                    <span>Addresses</span>
                    <span class="rounded-full border border-[#3E2F3E] bg-[#141014] px-2 py-0.5 text-[10px]">{{ $menuCounts['addresses'] }}</span>
                </a>
                <a href="{{ route('customer.payments') }}" class="flex items-center justify-between rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-xs text-[#D0C3B8] transition hover:border-[#E74F98]/45">
                    <span>Payments</span>
                    <span class="rounded-full border border-[#3E2F3E] bg-[#141014] px-2 py-0.5 text-[10px]">{{ $menuCounts['payments'] }}</span>
                </a>
                <a href="{{ route('customer.support.inbox') }}" class="flex items-center justify-between rounded-lg border border-[#312531] bg-[#111111] px-3 py-2 text-xs text-[#D0C3B8] transition hover:border-[#E74F98]/45">
                    <span>Support</span>
                    <span class="flex items-center gap-1">
                        @if (($menuCounts['support_unread'] ?? 0) > 0)
                            <span class="rounded-full border border-[#B36A6A]/40 bg-[#2a1414] px-2 py-0.5 text-[10px] text-[#F2B9B9]">{{ $menuCounts['support_unread'] }}</span>
                        @endif
                        <span class="rounded-full border border-[#3E2F3E] bg-[#141014] px-2 py-0.5 text-[10px]">{{ $menuCounts['support_open'] }}</span>
                    </span>
                </a>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-4 py-3 text-sm text-[#F2B9B9]">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Profile & Address</h2>
            <form action="{{ route('customer.account.update') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Name</label>
                    <input name="name" required value="{{ old('name', $customer->name) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Email</label>
                    <input type="email" name="email" required value="{{ old('email', $customer->email) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Phone</label>
                    <input name="phone" value="{{ old('phone', $customer->phone) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Address Line 1</label>
                    <input name="address_line_1" value="{{ old('address_line_1', $customer->address_line_1) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Address Line 2</label>
                    <input name="address_line_2" value="{{ old('address_line_2', $customer->address_line_2) }}" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">City</label>
                        <div class="relative" x-data="{
                            open: false,
                            cityQuery: @js(old('city', $customer->city)),
                            locations: @js($kenyanLocations),
                            filteredLocations() {
                                const query = (this.cityQuery || '').trim().toLowerCase();
                                if (query.length === 0) {
                                    return this.locations.slice(0, 10);
                                }
                                return this.locations.filter((item) => item.toLowerCase().includes(query)).slice(0, 10);
                            },
                            selectLocation(location) {
                                this.cityQuery = location;
                                this.open = false;
                            }
                        }">
                            <input
                                name="city"
                                x-model="cityQuery"
                                @focus="open = true"
                                @input="open = true"
                                @keydown.escape="open = false"
                                @click.away="open = false"
                                autocomplete="off"
                                placeholder="Start typing town, estate, or county..."
                                class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]"
                            >

                            <div x-show="open" x-transition class="absolute left-0 right-0 z-20 mt-1 max-h-52 overflow-y-auto rounded-lg border border-[#312531] bg-[#0f0f0f] p-1 shadow-xl">
                                <template x-if="filteredLocations().length > 0">
                                    <div>
                                        <template x-for="location in filteredLocations()" :key="location">
                                            <button type="button" @click="selectLocation(location)" class="block w-full rounded-md px-2 py-1.5 text-left text-xs text-[#C4B9B0] transition hover:bg-[#151015] hover:text-[#D3C6BA]" x-text="location"></button>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="filteredLocations().length === 0">
                                    <p class="px-2 py-2 text-xs text-[#8B807B]">No matching locations found.</p>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Country</label>
                        <select name="country" class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                            <option value="Kenya" @selected(old('country', $customer->country ?: 'Kenya') === 'Kenya')>Kenya</option>
                        </select>
                    </div>
                </div>
                <button class="lux-btn-primary rounded-lg px-4 py-2 text-sm">Save Details</button>
            </form>
        </div>

        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5" x-data="{ showPassword: false }">
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Change Password</h2>
            <form action="{{ route('customer.account.password.update') }}" method="POST" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Current Password</label>
                    <input :type="showPassword ? 'text' : 'password'" name="current_password" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">New Password</label>
                    <input :type="showPassword ? 'text' : 'password'" name="password" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Confirm New Password</label>
                    <input :type="showPassword ? 'text' : 'password'" name="password_confirmation" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <label class="flex items-center gap-2 text-sm text-[#ACA197]">
                    <input type="checkbox" @change="showPassword = !showPassword" class="accent-[#E74F98]">
                    Show password fields
                </label>
                <button class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Update Password</button>
            </form>

            <div class="mt-5 border-t border-[#281F28] pt-4">
                <h3 class="text-sm font-semibold text-[#E2D9D2]">Session & Devices</h3>
                <div class="mt-2 rounded-lg border border-[#281F28] bg-[#111111] px-3 py-2 text-xs text-[#ACA197]">
                    <p>Last login: {{ $customer->last_login_at ? $customer->last_login_at->timezone(config('app.timezone'))->format('M d, Y h:i A') : 'Not available yet' }}</p>
                    @if ($customer->last_login_at)
                        <p class="mt-1 text-[11px] text-[#8B807B]">{{ $customer->last_login_at->diffForHumans() }}</p>
                    @endif
                    <p class="mt-1">IP: {{ $customer->last_login_ip ?: 'Unknown' }}</p>
                    <p class="mt-1 truncate">Device: {{ $customer->last_login_user_agent ?: 'Unknown browser/device' }}</p>
                </div>

                <form action="{{ route('customer.account.logoutOtherDevices') }}" method="POST" class="mt-3 space-y-2">
                    @csrf
                    @method('PUT')
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Confirm current password to log out other devices</label>
                    <input type="password" name="current_password" required class="h-11 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                    <button class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Log Out Other Devices</button>
                </form>
            </div>
        </div>
    </div>

    <div class="mt-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <h2 class="text-lg font-semibold text-[#E2D9D2]">Notifications</h2>
        <p class="mt-1 text-sm text-[#A89C91]">Order lifecycle updates appear here and are also sent to your email.</p>

        <div class="mt-4 space-y-3">
            @forelse (($notifications ?? collect()) as $notification)
                <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-[#E3DAD2]">{{ $notification->data['title'] ?? 'Notification' }}</p>
                        <span class="text-[11px] text-[#7E7570]">{{ optional($notification->created_at)->diffForHumans() }}</span>
                    </div>
                    <p class="mt-1 text-xs text-[#A89C91]">{{ $notification->data['message'] ?? '' }}</p>
                    @if (!empty($notification->data['action_url']))
                        <a href="{{ $notification->data['action_url'] }}" class="mt-2 inline-flex text-xs text-[#CFC1B4] hover:text-[#DED4CB]">{{ $notification->data['action_label'] ?? 'Open' }} →</a>
                    @endif
                </div>
            @empty
                <p class="text-sm text-[#A89C91]">No notifications yet.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
