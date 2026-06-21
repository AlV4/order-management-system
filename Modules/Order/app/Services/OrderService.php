<?php

declare(strict_types=1);

namespace Modules\Order\Services;

use Illuminate\Support\Facades\DB;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\IllegalStatusTransitionException;
use Modules\Order\Models\Order;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Exceptions\ProductNotFoundException;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/**
 * OrderService — the only place Order code reaches the ProductCatalog contract.
 *
 * Design decisions (ADR-0002):
 * 1. Product data comes ONLY from the injected ProductCatalog interface — never
 *    from Catalog models, never from client-supplied prices.
 * 2. Totals are computed server-side from the contract's price data (integer cents).
 * 3. On confirm, stock is decremented inside a single DB transaction wrapping the
 *    status write. If any item is out of stock, the whole transaction rolls back and
 *    the order stays "pending". This gives synchronous consistency without events.
 * 4. Snapshot (product_name, unit_price) is captured at creation time so orders are
 *    historical and survive later catalog changes.
 */
final class OrderService
{
    public function __construct(
        private readonly ProductCatalog $catalog,
    ) {}

    /**
     * Create a new order from a cart of [product_id => quantity] pairs.
     *
     * Fetches live product data from the contract, computes the server-side total,
     * and stores the snapshot. Returns the persisted Order.
     *
     * @param  array<int, int>  $cart  product_id => quantity
     *
     * @throws ProductNotFoundException if any product_id is not found.
     */
    public function createOrder(
        string $customerName,
        string $customerEmail,
        array $cart,
    ): Order {
        $totalCents = 0;

        // Resolve all products via the contract and snapshot them
        $items = [];
        foreach ($cart as $productId => $quantity) {
            $product = $this->catalog->findById($productId);
            $lineCents = $product->priceCents * $quantity;
            $totalCents += $lineCents;

            $items[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->priceCents,
                'quantity' => $quantity,
            ];
        }

        $order = Order::create([
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'total_amount' => $totalCents,
            'status' => OrderStatus::Pending,
        ]);

        $order->items()->createMany($items);

        return $order->load('items');
    }

    /**
     * Confirm an order: decrement stock for each item and transition status.
     *
     * Transaction boundary: all stock decrements + the status write happen in a single
     * DB transaction. If any ProductOutOfStockException is thrown, the transaction rolls
     * back and the order remains "pending". This is the synchronous stock-consistency
     * mechanism described in ADR-0002.
     *
     * @throws ProductOutOfStockException if any item has insufficient stock (order stays pending).
     * @throws IllegalStatusTransitionException if order is not pending.
     */
    public function confirmOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            // Load items if not already eager-loaded
            $order->load('items');

            foreach ($order->items as $item) {
                // decrementStock is called inside this transaction; implementation
                // should use row-level locking (SELECT FOR UPDATE) to prevent races.
                $this->catalog->decrementStock($item->product_id, $item->quantity);
            }

            // transition() enforces the guard (pending → confirmed only)
            $order->transition(OrderStatus::Confirmed);
        });
    }

    /**
     * Ship a confirmed order.
     *
     * @throws IllegalStatusTransitionException if order is not confirmed.
     */
    public function shipOrder(Order $order): void
    {
        $order->transition(OrderStatus::Shipped);
    }

    /**
     * Mark an order as delivered.
     *
     * @throws IllegalStatusTransitionException if order is not shipped.
     */
    public function deliverOrder(Order $order): void
    {
        $order->transition(OrderStatus::Delivered);
    }
}
