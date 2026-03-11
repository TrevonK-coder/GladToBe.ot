@props([
    'name',
    'price',
    'image',
    'rating' => 4.8,
    'vendor' => 'GTB Store',
])

<article class="lux-card group overflow-hidden p-2">
    <div class="overflow-hidden rounded-lg border border-[#3a2f1c]">
        <img src="{{ $image }}" alt="{{ $name }}" class="h-56 w-full object-cover transition duration-500 group-hover:scale-110">
    </div>

    <div class="space-y-3 p-2 pt-4">
        <h3 class="text-lg font-semibold text-[#F9EFD0]">{{ $name }}</h3>

        <div class="flex items-center justify-between">
            <p class="text-xl font-bold text-[#E5C66A]">{{ $price }}</p>
            <p class="text-sm text-[#D6C58E]">★ {{ $rating }}</p>
        </div>

        <p class="text-sm text-[#B8A87B]">Vendor: {{ $vendor }}</p>

        <button class="lux-btn-primary w-full py-2.5 text-sm">Add to Cart</button>
    </div>
</article>