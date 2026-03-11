@extends('layouts.app')

@section('title', $isSuperadminPanel ? 'GTB Superadmin | Users' : 'GTB Admin | Users')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @if ($isSuperadminPanel)
        @include('superadmin.partials.nav', [
            'title' => 'User Management',
            'subtitle' => 'View all users, and create or edit accounts across roles.',
            'active' => 'users',
        ])
    @else
        @include('admin.partials.nav', [
            'title' => 'User Management',
            'subtitle' => 'View all users, and create or edit accounts across roles.',
            'active' => 'users',
        ])
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
        <form method="GET" action="{{ $isSuperadminPanel ? route('superadmin.users.index') : route('admin.users.index') }}" class="grid flex-1 gap-2 md:grid-cols-12">
            <input name="q" list="admin-user-search-suggestions" oninput="clearTimeout(this._ds); this._ds=setTimeout(() => this.form.submit(), 500)" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, email, phone, store" class="h-9 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#F7EFD8] md:col-span-8">
            <datalist id="admin-user-search-suggestions">
                @foreach ($users as $suggestionUser)
                    <option value="{{ $suggestionUser->name }}"></option>
                    <option value="{{ $suggestionUser->email }}"></option>
                    @if($suggestionUser->phone)
                        <option value="{{ $suggestionUser->phone }}"></option>
                    @endif
                    @if($suggestionUser->vendor_store_name)
                        <option value="{{ $suggestionUser->vendor_store_name }}"></option>
                    @endif
                @endforeach
            </datalist>
            <select name="role" onchange="this.form.submit()" class="h-9 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#F7EFD8] md:col-span-4">
                <option value="all" @selected(($filters['role'] ?? 'all') === 'all')>All roles</option>
                @foreach (['customer', 'vendor', 'admin', 'superadmin'] as $role)
                    @if (! $isSuperadminPanel && $role === 'superadmin')
                        @continue
                    @endif
                    <option value="{{ $role }}" @selected(($filters['role'] ?? 'all') === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
        </form>

        <a href="{{ $isSuperadminPanel ? route('superadmin.users.create') : route('admin.users.create') }}" class="lux-btn-secondary rounded-lg px-4 py-2 text-sm">Create New User</a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-[#2f2618] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                    <th class="px-3 py-3">User</th>
                    <th class="px-3 py-3">Role</th>
                    <th class="px-3 py-3">Verification</th>
                    <th class="px-3 py-3">Created</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                        <td class="px-3 py-3">
                            <p class="font-semibold">{{ $user->name }}</p>
                            <p class="text-xs text-[#B8A679]">{{ $user->email }} @if($user->phone)· {{ $user->phone }}@endif</p>
                        </td>
                        <td class="px-3 py-3 uppercase">{{ $user->role }}</td>
                        <td class="px-3 py-3">{{ $user->email_verified_at ? 'Verified' : 'Unverified' }}</td>
                        <td class="px-3 py-3 text-xs text-[#B8A679]">{{ optional($user->created_at)->format('d M Y H:i') }}</td>
                        <td class="px-3 py-3">
                            @if($user->is_active)
                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Active</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">Inactive</span>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @if (! $isSuperadminPanel && $user->role === 'superadmin')
                                <span class="text-xs text-[#9f8f67]">Restricted</span>
                            @else
                                <a href="{{ $isSuperadminPanel ? route('superadmin.users.edit', $user) : route('admin.users.edit', $user) }}" class="rounded-lg border border-[#D4AF37]/40 bg-[#1a150d] px-3 py-1 text-xs text-[#EFD792]">Edit</a>
                                   <div class="flex flex-wrap items-center gap-2">
                                       @if((int) auth()->id() !== (int) $user->id)
                                           <form method="POST" action="{{ route($isSuperadminPanel ? 'superadmin.users.status.update' : 'admin.users.status.update', $user) }}" class="inline">
                                               @csrf
                                               <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                               <button type="submit" class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-medium {{ $user->is_active ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' }}">
                                                   {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                               </button>
                                           </form>
                                       @endif
                                   </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-6 text-center text-[#BCA97D]">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</section>
@endsection
