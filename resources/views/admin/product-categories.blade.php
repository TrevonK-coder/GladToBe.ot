@extends('layouts.app')

@section('title', 'GTB Admin | Product Categories')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Product Categories',
        'subtitle' => 'Create and maintain categories vendors can use while creating products.',
        'active' => 'product-categories',
    ])

    <div class="mb-5 rounded-xl border border-[#2f2618] bg-[#0f0f0f] p-4">
        <form method="POST" action="{{ route('admin.product-categories.store') }}" class="grid gap-2 md:grid-cols-12">
            @csrf
            <input name="name" value="{{ old('name') }}" placeholder="Add a category name" class="h-9 rounded-lg border border-[#3a2f1c] bg-[#111111] px-3 text-xs text-[#F7EFD8] md:col-span-9" required>
            <button class="lux-btn-primary rounded-lg px-4 py-2 text-xs md:col-span-3">Save Category</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl border border-[#2f2618] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#2f2618] text-left text-xs uppercase tracking-[0.14em] text-[#9f8f67]">
                    <th class="px-3 py-3">Category</th>
                    <th class="px-3 py-3">Slug</th>
                    <th class="px-3 py-3">Products Using It</th>
                    <th class="px-3 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr class="border-b border-[#1f1a12] text-[#E7D8B0]">
                        <td class="px-3 py-3 font-semibold">{{ $category->name }}</td>
                        <td class="px-3 py-3 text-xs text-[#B8A679]">{{ $category->slug }}</td>
                        <td class="px-3 py-3">{{ number_format((int) $category->products_count) }}</td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.product-categories.update', $category) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="name" value="{{ $category->name }}" class="h-8 w-40 rounded border border-[#3a2f1c] bg-[#111111] px-2 text-xs text-[#F7EFD8]" required>
                                    <button type="submit" class="rounded-lg border border-[#D4AF37]/40 bg-[#1a150d] px-3 py-1.5 text-xs font-semibold text-[#EFD792]">Edit</button>
                                </form>

                                <form method="POST" action="{{ route('admin.product-categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-lg border px-3 py-1.5 text-xs font-semibold {{ (int) $category->products_count === 0 ? 'border-[#D4AF37]/40 bg-[#1a150d] text-[#EFD792]' : 'cursor-not-allowed border-[#6a5b35]/35 bg-[#1a1710] text-[#7e7150]' }}"
                                        @disabled((int) $category->products_count > 0)
                                        title="{{ (int) $category->products_count > 0 ? 'Cannot delete while products are using this category.' : 'Delete this category.' }}"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-3 py-6 text-center text-[#BCA97D]">No categories created yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
