@extends('layouts.app')

@section('title', 'GTB Superadmin | Admins')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('superadmin.partials.nav', [
        'title' => 'Admin Accounts',
        'subtitle' => 'Review all admin users and quickly adjust capabilities.',
        'active' => 'admins',
    ])

    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($admins as $admin)
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
                <p class="text-sm font-semibold text-[#E3DAD2]">{{ $admin->name }}</p>
                <p class="mt-1 text-xs text-[#A19690]">{{ $admin->email }}</p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="rounded-full border border-[#281F28] bg-[#111111] px-3 py-1 text-[11px] text-[#C4B9B0]">Commission: {{ $admin->can_manage_commission ? 'Enabled' : 'Disabled' }}</span>
                    <span class="rounded-full border border-[#281F28] bg-[#111111] px-3 py-1 text-[11px] text-[#C4B9B0]">Vendor Approval: {{ $admin->can_approve_vendors ? 'Enabled' : 'Disabled' }}</span>
                </div>

                <form action="{{ route('superadmin.admins.permissions.update', $admin) }}" method="POST" class="mt-4 grid gap-3">
                    @csrf
                    <label class="inline-flex items-center gap-2 text-sm text-[#C4B9B0]">
                        <input type="hidden" name="can_manage_commission" value="0">
                        <input type="checkbox" name="can_manage_commission" value="1" @checked($admin->can_manage_commission) class="accent-[#E74F98]">
                        Can manage commission and notification settings
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-[#C4B9B0]">
                        <input type="hidden" name="can_approve_vendors" value="0">
                        <input type="checkbox" name="can_approve_vendors" value="1" @checked($admin->can_approve_vendors) class="accent-[#E74F98]">
                        Can approve or unapprove vendors
                    </label>
                    <button class="lux-btn-primary rounded-lg px-4 py-2 text-sm w-fit">Save Permissions</button>
                </form>
            </div>
        @empty
            <div class="md:col-span-2 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-6 text-center text-sm text-[#A89C91]">No admin accounts found.</div>
        @endforelse
    </div>
</section>
@endsection
