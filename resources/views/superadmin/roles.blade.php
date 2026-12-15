@extends('layouts.app')

@section('title', 'GTB Superadmin | Roles & Permissions')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('superadmin.partials.nav', [
        'title' => 'Roles & Permissions',
        'subtitle' => 'Control delegated powers for admin operations.',
        'active' => 'roles',
    ])

    <div class="overflow-x-auto rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                    <th class="px-3 py-3">Admin</th>
                    <th class="px-3 py-3">Commission Control</th>
                    <th class="px-3 py-3">Vendor Approval</th>
                    <th class="px-3 py-3">Update</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($admins as $admin)
                    <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                        <td class="px-3 py-3">
                            <p class="font-semibold">{{ $admin->name }}</p>
                            <p class="text-xs text-[#A19690]">{{ $admin->email }}</p>
                        </td>
                        <td class="px-3 py-3">{{ $admin->can_manage_commission ? 'Yes' : 'No' }}</td>
                        <td class="px-3 py-3">{{ $admin->can_approve_vendors ? 'Yes' : 'No' }}</td>
                        <td class="px-3 py-3">
                            <form action="{{ route('superadmin.admins.permissions.update', $admin) }}" method="POST" class="flex flex-wrap items-center gap-3">
                                @csrf
                                <label class="inline-flex items-center gap-1 text-xs text-[#C4B9B0]"><input type="hidden" name="can_manage_commission" value="0"><input type="checkbox" name="can_manage_commission" value="1" @checked($admin->can_manage_commission) class="accent-[#E74F98]">Commission</label>
                                <label class="inline-flex items-center gap-1 text-xs text-[#C4B9B0]"><input type="hidden" name="can_approve_vendors" value="0"><input type="checkbox" name="can_approve_vendors" value="1" @checked($admin->can_approve_vendors) class="accent-[#E74F98]">Approval</label>
                                <button class="rounded-lg border border-[#E74F98]/40 bg-[#161116] px-3 py-1 text-xs text-[#CEC0B3]">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-3 py-6 text-center text-[#A89C91]">No admins found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
