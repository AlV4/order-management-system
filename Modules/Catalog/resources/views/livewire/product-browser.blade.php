<div>
    <h1 class="text-2xl font-bold mb-6">Available Products</h1>

    @if (count($this->products) === 0)
        <p class="text-gray-500">No products are currently available. Check back soon!</p>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($this->products as $product)
                <div class="bg-white rounded-lg shadow p-5 flex flex-col" data-product-id="{{ $product->id }}">
                    <h2 class="text-lg font-semibold mb-1">{{ $product->name }}</h2>

                    <p class="text-2xl font-bold text-indigo-600 my-3">
                        ${{ number_format($product->priceCents / 100, 2) }}
                    </p>

                    <p class="text-sm text-gray-500 mt-auto">
                        {{ $product->stockQuantity }} in stock
                    </p>
                </div>
            @endforeach
        </div>
    @endif
</div>
