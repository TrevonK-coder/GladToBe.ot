@extends('layouts.app')

@section('title', 'Your Cart | GTB')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @if (count($items) === 0)
        <div class="rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-8 text-center">
            <h2 class="text-2xl font-semibold text-[#F0E4BC]">Your cart is empty</h2>
            <p class="mt-2 text-sm text-[#BCAA82]">Browse the shop and add products you love.</p>
            <a href="{{ route('shop') }}" class="lux-btn-primary mt-6">Go to Shop</a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8">
                @foreach ($items as $item)
                    <article class="rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-4 md:p-5">
                        <div class="grid items-center gap-4 md:grid-cols-12">
                            <a href="{{ $item['url'] }}" class="md:col-span-2">
                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="h-24 w-full rounded-md border border-[#2f2618] object-cover">
                            </a>

                            <div class="md:col-span-5">
                                <a href="{{ $item['url'] }}" class="text-lg font-semibold text-[#F3E7BD] transition hover:text-[#F5D98D]">{{ $item['name'] }}</a>
                                <p class="mt-1 text-xs text-[#A7956C]">
                                    By
                                    @if (!empty($item['vendor_profile_url']))
                                        <a href="{{ $item['vendor_profile_url'] }}" class="text-[#BDAA7D] transition hover:text-[#E5CF92]">{{ $item['vendor'] }}</a>
                                    @else
                                        {{ $item['vendor'] }}
                                    @endif
                                    • {{ $item['category'] }}
                                </p>
                                @if(!empty($item['selected_variations']))
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach($item['selected_variations'] as $variationTitle => $variationValue)
                                            <span class="rounded border border-[#3a2f1c] bg-[#111111] px-2 py-0.5 text-[11px] text-[#DCCDA5]">{{ $variationTitle }}: {{ $variationValue }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                <p class="mt-2 text-sm font-semibold text-[#E7C76A]">Ksh {{ number_format($item['price']) }}</p>
                            </div>

                            <div class="md:col-span-3">
                                <form method="POST" action="{{ route('cart.update') }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="cart_key" value="{{ $item['cart_key'] }}">
                                    <input type="number" name="quantity" min="1" max="20" value="{{ $item['quantity'] }}" class="h-9 w-20 rounded-md border border-[#3a2f1c] bg-[#111111] px-2 text-sm text-[#E8D8AD]">
                                    <button class="rounded-md border border-[#D4AF37]/40 bg-[#1a150d] px-3 py-2 text-xs font-semibold text-[#EFD792]">Update</button>
                                </form>
                            </div>

                            <div class="md:col-span-2 md:text-right">
                                <p class="text-sm font-bold text-[#F0D98F]">Ksh {{ number_format($item['line_total']) }}</p>
                                <form method="POST" action="{{ route('cart.remove') }}" class="mt-2 inline-block">
                                    @csrf
                                    <input type="hidden" name="cart_key" value="{{ $item['cart_key'] }}">
                                    <button class="text-xs text-[#D77D7D] transition hover:text-[#ff9d9d]">Remove</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <aside class="lg:col-span-4">
                <div class="rounded-xl border border-[#2f2618] bg-[#0d0d0d] p-5"
                    x-data="{
                        lockedMethod: @js(old('payment_method', $defaultPaymentMethod)),
                        allowSwitch: false,
                        hasPhysicalItems: @js($hasPhysicalItems),
                        subtotal: @js((int) $subtotal),
                        fulfillmentMethod: @js(old('fulfillment_method', $fulfillmentMethod)),
                        deliveryCity: @js(old('delivery_city', $cityForCheckout)),
                        shippingFeeByCity: @js($shippingFeeByCity),
                        defaultShippingFee: @js($defaultShippingFee),
                        selectedPickupLocationId: @js((int) old('pickup_location_id', 0)),
                        eligiblePickupLocations: @js(($eligiblePickupLocations ?? $matchingPickupLocations)->map(fn ($location) => ['id' => (int) $location->id, 'name' => (string) $location->name, 'city' => (string) ($location->city ?? '')])->values()),
                        normalizeCity(value) {
                            return String(value || '').trim().toLowerCase();
                        },
                        formatMoney(value) {
                            return new Intl.NumberFormat('en-KE').format(Number(value || 0));
                        },
                        get shippingPreview() {
                            if (!this.hasPhysicalItems) {
                                return 0;
                            }
                            if (this.fulfillmentMethod !== 'delivery') {
                                return 0;
                            }
                            const cityKey = this.normalizeCity(this.deliveryCity);
                            if (cityKey && Object.prototype.hasOwnProperty.call(this.shippingFeeByCity, cityKey)) {
                                return Number(this.shippingFeeByCity[cityKey]);
                            }
                            if (this.defaultShippingFee !== null && this.defaultShippingFee !== '' && !Number.isNaN(Number(this.defaultShippingFee))) {
                                return Number(this.defaultShippingFee);
                            }
                            return null;
                        },
                        get totalPreview() {
                            return this.subtotal + (this.shippingPreview === null ? 0 : Number(this.shippingPreview));
                        },
                        get filteredPickupLocations() {
                            const cityKey = this.normalizeCity(this.deliveryCity);
                            if (!cityKey) {
                                return this.eligiblePickupLocations;
                            }
                            return this.eligiblePickupLocations.filter((location) => this.normalizeCity(location.city) === cityKey);
                        }
                    }">
                    <h2 class="text-xl font-semibold text-[#F3E8C1]">Order Summary</h2>

                    @error('checkout')
                        <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-3 py-2 text-xs text-[#F2B9B9]">{{ $message }}</div>
                    @enderror

                    <div class="mt-4 space-y-3 text-sm text-[#CBB98E]">
                        <div class="flex items-center justify-between">
                            <span>Subtotal</span>
                            <span>Ksh {{ number_format($subtotal) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Shipping @if($hasPhysicalItems)(city based)@endif</span>
                            <span x-show="shippingPreview !== null" x-text="`Ksh ${formatMoney(shippingPreview)}`">Ksh {{ number_format($shipping) }}</span>
                            <span x-show="shippingPreview === null" class="text-[#F2B9B9]">Not Configured</span>
                        </div>
                        @if ($hasPhysicalItems)
                            <p class="text-[11px] text-[#9f8f67]">Delivery fee is determined by city settings. Pickup and digital/ticket-only carts have zero shipping.</p>
                            <p x-show="fulfillmentMethod === 'delivery' && shippingPreview === null" class="text-[11px] text-[#F2B9B9]">No fee is configured for this city and no default fallback is set yet.</p>
                        @endif
                        <div class="border-t border-[#2f2618] pt-3">
                            <div class="flex items-center justify-between text-base font-bold text-[#F0D98F]">
                                <span>Total</span>
                                <span x-text="`Ksh ${formatMoney(totalPreview)}`">Ksh {{ number_format($total) }}</span>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('checkout.store') }}" method="POST" class="mt-6 space-y-3">
                        @csrf
                        @guest
                            <div class="rounded-lg border border-[#2f2618] bg-[#111111] px-3 py-2 text-xs text-[#C9B684]">
                                Have an account? <a href="{{ route('login') }}" class="text-[#E8D39B] hover:text-[#F3E2B6]">Sign in</a> or <a href="{{ route('register') }}" class="text-[#E8D39B] hover:text-[#F3E2B6]">create one</a> to track your orders.
                            </div>
                        @endguest
                        <div>
                            <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Customer Name</label>
                            <input name="customer_name" required value="{{ old('customer_name', auth()->check() ? auth()->user()->name : '') }}" class="h-10 w-full rounded-md border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#E8D8AD]">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Customer Email (Optional)</label>
                            <input type="email" name="customer_email" value="{{ old('customer_email', auth()->check() ? auth()->user()->email : '') }}" class="h-10 w-full rounded-md border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#E8D8AD]">
                        </div>
                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <label class="block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">Payment Method</label>
                                <button type="button" x-show="lockedMethod && !allowSwitch" @click="allowSwitch = true" class="text-[11px] text-[#E8D39B] underline">Switch method</button>
                            </div>
                            <div class="space-y-2">
                                @foreach ($availablePaymentMethods as $method)
                                    <label class="block cursor-pointer rounded-md border px-3 py-2 transition"
                                        :class="(lockedMethod === '{{ $method['key'] }}' || !lockedMethod)
                                            ? 'border-[#D4AF37]/40 bg-[#1a150d]'
                                            : (allowSwitch ? 'border-[#3a2f1c] bg-[#111111]' : 'border-[#2f2618] bg-[#0f0f0f] opacity-45')">
                                        <div class="flex items-start gap-2">
                                            <input type="radio"
                                                name="payment_method"
                                                value="{{ $method['key'] }}"
                                                @checked(old('payment_method', $defaultPaymentMethod) === $method['key'])
                                                @click="lockedMethod='{{ $method['key'] }}'; allowSwitch=false"
                                                :disabled="!allowSwitch && lockedMethod && lockedMethod !== '{{ $method['key'] }}'"
                                                class="mt-0.5 accent-[#D4AF37]">
                                            <span>
                                                <span class="block text-sm font-semibold text-[#E8D39B]">{{ $method['name'] }}</span>
                                                <span class="mt-0.5 block text-xs text-[#BCAA82]">{{ $method['description'] }}</span>
                                            </span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('payment_method')
                                <p class="mt-1 text-xs text-[#F2B9B9]">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($hasPhysicalItems)
                            <div class="rounded-md border border-[#2f2618] bg-[#111111] p-3">
                                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#D2BF95]">Fulfillment For Physical Products</p>
                                <p class="mt-1 text-[11px] text-[#BCAA82]">
                                    @if ($physicalVendorCount > 1)
                                        Multi-vendor cart detected. Pickup choices are limited to admin pickup locations that match your city.
                                    @else
                                        Choose pickup or delivery. Pickup options are filtered by your selected city.
                                    @endif
                                </p>

                                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                    <label class="rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-3 py-2 text-xs text-[#D8C79C]">
                                        <input type="radio" name="fulfillment_method" value="delivery" x-model="fulfillmentMethod" @checked(old('fulfillment_method', $fulfillmentMethod) === 'delivery') class="mr-2 accent-[#D4AF37]">
                                        Delivery
                                    </label>
                                    <label class="rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-3 py-2 text-xs text-[#D8C79C]">
                                        <input type="radio" name="fulfillment_method" value="pickup" x-model="fulfillmentMethod" @checked(old('fulfillment_method', $fulfillmentMethod) === 'pickup') class="mr-2 accent-[#D4AF37]">
                                        Pickup
                                    </label>
                                </div>
                                @error('fulfillment_method')
                                    <p class="mt-1 text-xs text-[#F2B9B9]">{{ $message }}</p>
                                @enderror

                                @auth
                                    <div class="mt-3">
                                        <label class="mb-1 block text-xs uppercase tracking-[0.14em] text-[#CDBB92]">Address From Your Account</label>
                                        <select name="address_id" class="h-10 w-full rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-3 text-xs text-[#E8D8AD]">
                                            <option value="">Use default address</option>
                                            @foreach ($customerAddresses as $address)
                                                <option value="{{ $address->id }}" @selected((int) old('address_id', $selectedAddressId) === (int) $address->id)>
                                                    {{ $address->label ?: 'Address' }} - {{ $address->address_line_1 }}, {{ $address->city }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('address_id')
                                            <p class="mt-1 text-xs text-[#F2B9B9]">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endauth

                                @guest
                                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                        <input name="delivery_address_line_1" value="{{ old('delivery_address_line_1') }}" placeholder="Delivery address line 1" class="h-9 rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-3 text-xs text-[#E8D8AD] sm:col-span-2">
                                        <input name="delivery_address_line_2" value="{{ old('delivery_address_line_2') }}" placeholder="Delivery address line 2 (optional)" class="h-9 rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-3 text-xs text-[#E8D8AD] sm:col-span-2">
                                    </div>
                                @endguest

                                <div class="mt-3">
                                    <label class="mb-1 block text-xs uppercase tracking-[0.14em] text-[#CDBB92]">City (Used For Shipping Fee + Pickup Matching)</label>
                                    <input name="delivery_city" x-model="deliveryCity" value="{{ old('delivery_city', $cityForCheckout) }}" placeholder="e.g. Nairobi" class="h-9 w-full rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-3 text-xs text-[#E8D8AD]">
                                    @error('delivery_city')
                                        <p class="mt-1 text-xs text-[#F2B9B9]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="mt-3">
                                    <label class="mb-1 block text-xs uppercase tracking-[0.14em] text-[#CDBB92]">Pickup Location (For Pickup Mode)</label>
                                    <select name="pickup_location_id" x-model="selectedPickupLocationId" class="h-10 w-full rounded-md border border-[#3a2f1c] bg-[#0f0f0f] px-3 text-xs text-[#E8D8AD]">
                                        <option value="0">Select pickup location</option>
                                        <template x-for="pickupLocation in filteredPickupLocations" :key="pickupLocation.id">
                                            <option :value="pickupLocation.id" x-text="`${pickupLocation.name} - ${pickupLocation.city || 'No city'}`"></option>
                                        </template>
                                    </select>
                                    <p x-show="filteredPickupLocations.length === 0" class="mt-1 text-[11px] text-[#BCAA82]">No pickup locations matched your selected city yet.</p>
                                    @error('pickup_location_id')
                                        <p class="mt-1 text-xs text-[#F2B9B9]">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endif
                        <div x-show="!lockedMethod || lockedMethod === 'mpesa'" x-cloak>
                            <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#CDBB92]">M-Pesa Phone (for MPESA)</label>
                            <input type="text" name="mpesa_phone" value="{{ old('mpesa_phone', auth()->check() ? auth()->user()->phone : '') }}" placeholder="07XXXXXXXX or 2547XXXXXXXX" class="h-10 w-full rounded-md border border-[#3a2f1c] bg-[#111111] px-3 text-sm text-[#E8D8AD]">
                            @error('mpesa_phone')
                                <p class="mt-1 text-xs text-[#F2B9B9]">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="rounded-md border border-[#2f2618] bg-[#111111] px-3 py-2 text-xs text-[#CDBB92]">
                            <p class="font-semibold text-[#E8D39B]">{{ $customPaymentName }}</p>
                            <p class="mt-1">{{ $customPaymentDescription }}</p>
                        </div>
                        <label class="flex items-start gap-2 rounded-md border border-[#2f2618] bg-[#111111] px-3 py-2 text-xs text-[#CDBB92]">
                            <input type="checkbox" name="terms_consent" value="1" @checked(old('terms_consent')) class="mt-0.5 accent-[#D4AF37]">
                            <span>
                                I agree to the
                                <a href="{{ route('legal.terms') }}" target="_blank" class="text-[#E8D39B] underline">Terms of Service</a>
                                and
                                <a href="{{ route('legal.privacy') }}" target="_blank" class="text-[#E8D39B] underline">Privacy Policy</a>,
                                and consent to processing my order details.
                            </span>
                        </label>
                        @error('terms_consent')
                            <p class="-mt-2 text-xs text-[#F2B9B9]">{{ $message }}</p>
                        @enderror
                        <button class="lux-btn-primary w-full">Proceed to Checkout</button>
                    </form>
                    <a href="{{ route('shop') }}" class="mt-3 inline-flex w-full items-center justify-center rounded-md border border-[#3a2f1c] px-4 py-2 text-sm text-[#D4C39A] transition hover:border-[#D4AF37]/40">Continue Shopping</a>
                </div>
            </aside>
        </div>
    @endif
</section>
@endsection
