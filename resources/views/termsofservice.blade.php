@extends('layouts.app')

@section('title', 'GTB | Terms of Service')

@section('content')
<section class="mx-auto w-[95%] max-w-4xl py-12">
    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-6 md:p-8">
        <h1 class="text-3xl font-bold text-[#E2D9D1]">Terms of Service</h1>
        <p class="mt-2 text-sm text-[#A89C91]">Effective date: {{ now()->format('F j, Y') }}</p>

        <div class="mt-6 space-y-5 text-sm leading-7 text-[#C5BAB1]">
            <p>These Terms govern your use of GTB (Glad To Be). By creating an account, shopping, or selling on the platform, you agree to these Terms.</p>

            <div>
                <h2 class="text-lg font-semibold text-[#D4C7BB]">Accounts</h2>
                <p>You are responsible for account security and for providing accurate information.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#D4C7BB]">Orders and Payments</h2>
                <p>Orders are processed according to vendor and platform policies. Payment confirmation may be required before fulfillment.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#D4C7BB]">Vendor Responsibilities</h2>
                <p>Vendors must provide lawful products, accurate listings, and fulfill obligations under marketplace rules.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#D4C7BB]">Acceptable Use</h2>
                <p>Users may not abuse the platform, violate laws, interfere with operations, or submit fraudulent content or transactions.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#D4C7BB]">Changes</h2>
                <p>We may update these Terms from time to time. Continued use of GTB after updates means you accept the updated Terms.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#D4C7BB]">Contact</h2>
                <p>For questions about these Terms, reach out through GTB support channels.</p>
            </div>
        </div>
    </div>
</section>
@endsection
