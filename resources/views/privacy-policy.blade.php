@extends('layouts.app')

@section('title', 'GTB | Privacy Policy')

@section('content')
<section class="mx-auto w-[95%] max-w-4xl py-12">
    <div class="rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-6 md:p-8">
        <h1 class="text-3xl font-bold text-[#F5E7BE]">Privacy Policy</h1>
        <p class="mt-2 text-sm text-[#BCA97D]">Effective date: {{ now()->format('F j, Y') }}</p>

        <div class="mt-6 space-y-5 text-sm leading-7 text-[#D7C79F]">
            <p>GTB (Glad To Be) respects your privacy. This policy explains what information we collect, how we use it, and your rights.</p>

            <div>
                <h2 class="text-lg font-semibold text-[#EEDAA1]">Information We Collect</h2>
                <p>We may collect your name, email, phone number, account details, order data, shipping information, and communication preferences.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#EEDAA1]">How We Use Information</h2>
                <p>We use your information to provide marketplace services, process orders, support vendors/customers, send transactional updates, and improve platform performance.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#EEDAA1]">Marketing Communications</h2>
                <p>If you subscribe to our newsletter, we may send promotional messages about products, campaigns, and platform updates. You can unsubscribe at any time.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#EEDAA1]">Data Sharing</h2>
                <p>We share necessary information with trusted service providers and participating vendors to fulfill orders and operate the platform. We do not sell personal data.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#EEDAA1]">Your Rights</h2>
                <p>You can request access, correction, or deletion of your personal data by contacting support.</p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-[#EEDAA1]">Contact</h2>
                <p>For privacy questions, contact us through the GTB support channels listed on the platform.</p>
            </div>
        </div>
    </div>
</section>
@endsection
