@props([
    'name',
    'logo',
    'rating' => 4.9,
    'products' => 120,
])

<article class="lux-card p-5">
    <div class="flex items-center gap-4">
        <img src="{{ $logo }}" alt="{{ $name }}" class="h-14 w-14 rounded-lg border border-[#312531] object-cover">
        <div>
            <h3 class="text-lg font-bold text-[#E2D9D1]">{{ $name }}</h3>
            <p class="text-sm text-[#B5AAA0]">★ {{ $rating }} rating</p>
        </div>
    </div>

    <div class="mt-5 flex items-center justify-between">
        <p class="text-sm text-[#B5AAA0]">{{ $products }} products</p>
        <button class="lux-btn-secondary px-4 py-2 text-sm">Visit Store</button>
    </div>
</article>