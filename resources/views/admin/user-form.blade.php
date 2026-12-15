@extends('layouts.app')

@section('title', $isSuperadminPanel ? 'GTB Superadmin | User Form' : 'GTB Admin | User Form')

@section('content')
@php
    $isEdit = !is_null($userRecord);
    $action = $isSuperadminPanel
        ? ($isEdit ? route('superadmin.users.update', $userRecord) : route('superadmin.users.store'))
        : ($isEdit ? route('admin.users.update', $userRecord) : route('admin.users.store'));

    $roles = $isSuperadminPanel
        ? ['customer', 'vendor', 'admin', 'superadmin']
        : ['customer', 'vendor', 'admin'];
@endphp

<section class="mx-auto w-[95%] max-w-4xl py-10">
    @if ($isSuperadminPanel)
        @include('superadmin.partials.nav', [
            'title' => $isEdit ? 'Edit User' : 'Create User',
            'subtitle' => 'Manage account profile, role, and security credentials.',
            'active' => 'users',
        ])
    @else
        @include('admin.partials.nav', [
            'title' => $isEdit ? 'Edit User' : 'Create User',
            'subtitle' => 'Manage account profile, role, and security credentials.',
            'active' => 'users',
        ])
    @endif

    <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
        <form action="{{ $action }}" method="POST" class="space-y-4" x-data="{ role: '{{ old('role', $userRecord->role ?? 'customer') }}' }">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Full Name</label>
                    <input name="name" required value="{{ old('name', $userRecord->name ?? '') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Email</label>
                    <input type="email" name="email" required value="{{ old('email', $userRecord->email ?? '') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Account Status</label>
                    <select name="is_active" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-400 focus:outline-none">
                        <option value="1" {{ (int) old('is_active', $user->is_active ?? true) === 1 ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ (int) old('is_active', $user->is_active ?? true) === 0 ? 'selected' : '' }}>Inactive</option>
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Inactive users cannot sign in.</p>
                </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Phone</label>
                    <input name="phone" value="{{ old('phone', $userRecord->phone ?? '') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Role</label>
                    <select name="role" x-model="role" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', $userRecord->role ?? 'customer') === $role)>{{ ucfirst($role) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div x-show="role === 'vendor'" x-transition>
                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Vendor Store Name</label>
                <input name="vendor_store_name" value="{{ old('vendor_store_name', $userRecord->vendor_store_name ?? '') }}" class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                <label class="mt-2 inline-flex items-center gap-2 text-sm text-[#C4B9B0]">
                    <input type="checkbox" name="vendor_approved" value="1" @checked(old('vendor_approved', !empty($userRecord?->vendor_approved_at))) class="accent-[#E74F98]">
                    Mark vendor as approved
                </label>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">{{ $isEdit ? 'New Password (optional)' : 'Password' }}</label>
                    <input type="password" name="password" {{ $isEdit ? '' : 'required' }} class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Confirm Password</label>
                    <input type="password" name="password_confirmation" {{ $isEdit ? '' : 'required' }} class="h-10 w-full rounded-lg border border-[#312531] bg-[#111111] px-3 text-sm text-[#EDE7E2]">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button class="lux-btn-primary rounded-lg px-5 py-2 text-sm">{{ $isEdit ? 'Update User' : 'Create User' }}</button>
                <a href="{{ $isSuperadminPanel ? route('superadmin.users.index') : route('admin.users.index') }}" class="lux-btn-secondary rounded-lg px-5 py-2 text-sm">Back to Users</a>
            </div>
        </form>
    </div>
</section>
@endsection
