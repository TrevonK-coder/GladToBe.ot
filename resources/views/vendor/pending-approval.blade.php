@extends('layouts.app')

@section('title', 'GTB Vendor | Approval Pending')

@section('content')
<section class="mx-auto w-[95%] max-w-2xl py-16">
    <div class="rounded-2xl border border-[#2f2618] bg-[#101010] p-6 md:p-8 text-center">
        <p class="inline-flex rounded-full border border-[#D4AF37]/40 bg-[#1c150c]/80 px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] text-[#E8D39B]">Approval Pending</p>
        <h1 class="mt-4 text-2xl font-bold text-white">Your vendor account is under review</h1>
        <p class="mt-3 text-sm text-[#BFAE84]">A superadmin or authorized admin needs to approve your vendor account before you can access the vendor dashboard.</p>

        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('home') }}" class="lux-btn-secondary px-5 py-2 text-sm">Back to home</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="lux-btn-primary px-5 py-2 text-sm">Logout</button>
            </form>
        </div>
    </div>
</section>
@endsection
