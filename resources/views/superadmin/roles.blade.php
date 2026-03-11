@extends('layouts.app')

@section('title', 'GTB Superadmin | Roles & Permissions')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('superadmin.partials.nav', [
        'title' => 'Roles & Permissions',
        'subtitle' => 'Control delegated powers for admin operations.',
        'active' => 'roles',
    ])

    <div class="overflow-x-auto rounded-xl border border-[#2f2618] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                    <th class="px-3 py-3">Admin</th>
                    <th class="px-3 py-3">Commission Control</th>
                    <th class="px-3 py-3">Vendor Approval</th>
                    <th class="px-3 py-3">Update</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($admins as $admin)
                    <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                        <td class="px-3 py-3">
                            <p class="font-semibold">{{ $admin->name }}</p>
                            <p class="text-xs text-[#B8A679]">{{ $admin->email }}</p>
                        </td>
                        <td class="px-3 py-3">{{ $admin->can_manage_commission ? 'Yes' : 'No' }}</td>
                        <td class="px-3 py-3">{{ $admin->can_approve_vendors ? 'Yes' : 'No' }}</td>
                        <td class="px-3 py-3">
                            <form action="{{ route('superadmin.admins.permissions.update', $admin) }}" method="POST" class="flex flex-wrap items-center gap-3">
                                @csrf
                                <label class="inline-flex items-center gap-1 text-xs text-[#D8C79C]"><input type="hidden" name="can_manage_commission" value="0"><input type="checkbox" name="can_manage_commission" value="1" @checked($admin->can_manage_commission) class="accent-[#D4AF37]">Commission</label>
                                <label class="inline-flex items-center gap-1 text-xs text-[#D8C79C]"><input type="hidden" name="can_approve_vendors" value="0"><input type="checkbox" name="can_approve_vendors" value="1" @checked($admin->can_approve_vendors) class="accent-[#D4AF37]">Approval</label>
                                <button class="rounded-lg border border-[#D4AF37]/40 bg-[#1a150d] px-3 py-1 text-xs text-[#EFD792]">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-3 py-6 text-center text-[#BCA97D]">No admins found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
