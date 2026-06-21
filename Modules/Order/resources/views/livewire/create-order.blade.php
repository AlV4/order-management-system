<div class="max-w-2xl mx-auto p-4">
    <h1 class="text-2xl font-bold mb-6">Place an Order</h1>

    @if ($successMessage)
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ $successMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Product listing --}}
    <div class="mb-6">
        <h2 class="text-lg font-semibold mb-3">Available Products</h2>

        @forelse ($this->products as $product)
            <div class="flex items-center justify-between border rounded p-3 mb-2">
                <div>
                    <span class="font-medium">{{ $product->name }}</span>
                    <span class="text-gray-600 ml-2">${{ number_format($product->priceCents / 100, 2) }}</span>
                    <span class="text-sm text-gray-500 ml-2">({{ $product->stockQuantity }} in stock)</span>
                </div>
                <div class="flex items-center gap-2">
                    @if (isset($cart[$product->id]) && $cart[$product->id] > 0)
                        <button wire:click="removeFromCart({{ $product->id }})"
                                class="px-2 py-1 bg-gray-200 rounded">−</button>
                        <span class="w-6 text-center">{{ $cart[$product->id] }}</span>
                    @endif
                    <button wire:click="addToCart({{ $product->id }})"
                            class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700">
                        Add
                    </button>
                </div>
            </div>
        @empty
            <p class="text-gray-500">No products available.</p>
        @endforelse
    </div>

    {{-- Cart total --}}
    @if (!empty($cart))
        <div class="mb-4 p-3 bg-gray-50 rounded">
            <strong>Cart Total:</strong>
            ${{ number_format($this->cartTotalCents / 100, 2) }}
        </div>
    @endif

    {{-- Customer info form --}}
    <form wire:submit="placeOrder">
        <div class="mb-4">
            <label class="block text-sm font-medium mb-1" for="customerName">Full Name</label>
            <input id="customerName"
                   wire:model="customerName"
                   type="text"
                   class="w-full border rounded px-3 py-2 @error('customerName') border-red-500 @enderror"
                   placeholder="Your full name" />
            @error('customerName')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1" for="customerEmail">Email</label>
            <input id="customerEmail"
                   wire:model="customerEmail"
                   type="email"
                   class="w-full border rounded px-3 py-2 @error('customerEmail') border-red-500 @enderror"
                   placeholder="your@email.com" />
            @error('customerEmail')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700 disabled:opacity-50"
                @if (empty($cart)) disabled @endif>
            Place Order
        </button>
    </form>
</div>
