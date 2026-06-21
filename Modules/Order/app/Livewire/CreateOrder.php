<?php

declare(strict_types=1);

namespace Modules\Order\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Order\Services\OrderService;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;
use Modules\Shared\Exceptions\ProductNotFoundException;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/**
 * Livewire component for placing a new order.
 *
 * Products are loaded from the ProductCatalog contract — never from Catalog models.
 * Totals are computed server-side from contract data. Client-supplied prices are
 * never trusted (see OrderService::createOrder which re-fetches via the contract).
 *
 * Cart: $cart is an array of [product_id => quantity]. The user can add/remove items;
 * the computed total reflects the current cart state derived from contract prices.
 */
class CreateOrder extends Component
{
    /** @var array<int, int> product_id => quantity */
    public array $cart = [];

    public string $customerName = '';

    public string $customerEmail = '';

    public string $successMessage = '';

    public string $errorMessage = '';

    /**
     * Available products from the catalog contract.
     *
     * @return list<ProductData>
     */
    #[Computed]
    public function products(): array
    {
        return app(ProductCatalog::class)->listAvailable();
    }

    /**
     * Cart total in cents, computed server-side from contract prices.
     * The UI may display this, but OrderService re-derives the total on submit.
     */
    #[Computed]
    public function cartTotalCents(): int
    {
        if (empty($this->cart)) {
            return 0;
        }

        $catalog = app(ProductCatalog::class);
        $total = 0;

        foreach ($this->cart as $productId => $quantity) {
            if ($quantity <= 0) {
                continue;
            }

            try {
                $product = $catalog->findById((int) $productId);
                $total += $product->priceCents * $quantity;
            } catch (ProductNotFoundException) {
                // Product no longer available — skip it in preview total
            }
        }

        return $total;
    }

    public function addToCart(int $productId): void
    {
        $this->cart[$productId] = ($this->cart[$productId] ?? 0) + 1;
    }

    public function removeFromCart(int $productId): void
    {
        if (isset($this->cart[$productId]) && $this->cart[$productId] > 1) {
            $this->cart[$productId]--;
        } else {
            unset($this->cart[$productId]);
        }
    }

    public function placeOrder(OrderService $orderService): void
    {
        $this->validate([
            'customerName' => 'required|string|max:255',
            'customerEmail' => 'required|email|max:255',
        ]);

        // Filter out zero-quantity entries
        $cart = array_filter(
            $this->cart,
            fn (int $qty): bool => $qty > 0
        );

        if (empty($cart)) {
            $this->errorMessage = 'Your cart is empty.';

            return;
        }

        try {
            $order = $orderService->createOrder(
                customerName: $this->customerName,
                customerEmail: $this->customerEmail,
                cart: $cart,
            );

            $this->successMessage = "Order #{$order->id} placed successfully!";
            $this->errorMessage = '';
            $this->cart = [];
            $this->customerName = '';
            $this->customerEmail = '';
        } catch (ProductNotFoundException $e) {
            $this->errorMessage = 'One or more products could not be found: ' . $e->getMessage();
        } catch (ProductOutOfStockException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(): View
    {
        return view('order::livewire.create-order')
            ->layout('order::components.layouts.master');
    }
}
