@extends('layouts.app')

@section('title', 'GTB Admin | Product Categories')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Product Categories',
        'subtitle' => 'Create and maintain categories vendors can use while creating products.',
        'active' => 'product-categories',
    ])

    <div class="mb-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
        <form method="POST" action="{{ route('admin.product-categories.store') }}" class="grid gap-2 md:grid-cols-12">
            @csrf
            <input name="name" value="{{ old('name') }}" placeholder="Add a category name" class="h-9 rounded-lg border border-[#312531] bg-[#111111] px-3 text-xs text-[#EDE7E2] md:col-span-9" required>
            <button class="lux-btn-primary rounded-lg px-4 py-2 text-xs md:col-span-3">Save Category</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl border border-[#281F28] bg-[#0f0f0f]">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                    <th class="px-3 py-3">Category</th>
                    <th class="px-3 py-3">Slug</th>
                    <th class="px-3 py-3">Products Using It</th>
                    <th class="px-3 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                        <td class="px-3 py-3 font-semibold">{{ $category->name }}</td>
                        <td class="px-3 py-3 text-xs text-[#A19690]">{{ $category->slug }}</td>
                        <td class="px-3 py-3">{{ number_format((int) $category->products_count) }}</td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.product-categories.update', $category) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="name" value="{{ $category->name }}" class="h-8 w-40 rounded border border-[#312531] bg-[#111111] px-2 text-xs text-[#EDE7E2]" required>
                                    <button type="submit" class="rounded-lg border border-[#E74F98]/40 bg-[#161116] px-3 py-1.5 text-xs font-semibold text-[#CEC0B3]">Edit</button>
                                </form>

                                <form method="POST" action="{{ route('admin.product-categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-lg border px-3 py-1.5 text-xs font-semibold {{ (int) $category->products_count === 0 ? 'border-[#E74F98]/40 bg-[#161116] text-[#CEC0B3]' : 'cursor-not-allowed border-[#564D49]/35 bg-[#171317] text-[#6E6560]' }}"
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
                        <td colspan="4" class="px-3 py-6 text-center text-[#A89C91]">No categories created yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
