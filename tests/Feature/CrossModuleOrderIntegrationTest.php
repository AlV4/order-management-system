<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\CatalogProductService;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderItem;
use Modules\Order\Services\OrderService;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/*
 * CrossModuleOrderIntegrationTest — app-level integration test.
 *
 * This is the ONLY test file that intentionally wires BOTH the Catalog module
 * (real DB-backed CatalogProductService) and the Order module together through
 * the service container. It proves that the full end-to-end loop works with the
 * production binding — no fakes here.
 *
 * By contrast, Modules/Order/tests/ uses InMemoryProductCatalog exclusively,
 * proving that Order never needs Catalog internals (boundary law, ADR-0002).
 * The two suites together demonstrate: isolation + real integration = genuine DIP.
 *
 * Coverage this file provides:
 *   - Cross-module: order works with products (real Catalog provider)
 *   - Data consistency: snapshot survives catalog price/name change
 *   - Stock decrement against the real Postgres rows (lockForUpdate path)
 *   - Out-of-stock rollback with real DB transaction
 *   - Multi-item orders with real stock decrements
 */

uses(RefreshDatabase::class);

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Create a real Catalog product with deterministic values.
 */
function makeProduct(string $name, int $priceCents, int $stock): Product
{
    $category = Category::factory()->create();

    return Product::factory()->create([
        'category_id' => $category->id,
        'name' => $name,
        'price_cents' => $priceCents,
        'stock_quantity' => $stock,
    ]);
}

// ---------------------------------------------------------------------------
// Core cross-module integration
// ---------------------------------------------------------------------------

it('creates an order with a correct snapshot from the real Catalog product', function (): void {
    // Arrange: seed a real Catalog product
    $product = makeProduct('Real Widget', priceCents: 2500, stock: 10);

    // Act: place order through OrderService — the container resolves the REAL CatalogProductService
    $service = app(OrderService::class);
    $order = $service->createOrder(
        customerName: 'Alice Real',
        customerEmail: 'alice@real.test',
        cart: [$product->id => 2],
    );

    // Assert: order persisted
    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->customer_name)->toBe('Alice Real')
        ->and($order->status)->toBe(OrderStatus::Pending);

    // Assert: snapshot captured name and price from Catalog DB row
    expect($order->items)->toHaveCount(1);
    $item = $order->items->first();
    assert($item instanceof OrderItem);

    expect($item->product_id)->toBe($product->id)
        ->and($item->product_name)->toBe('Real Widget')
        ->and($item->unit_price)->toBe(2500)
        ->and($item->quantity)->toBe(2);
});

it('computes the correct total from real Catalog prices', function (): void {
    $productA = makeProduct('Widget A', priceCents: 1000, stock: 20);
    $productB = makeProduct('Gadget B', priceCents: 3000, stock: 20);

    $service = app(OrderService::class);

    // 3 × 1000 + 2 × 3000 = 3000 + 6000 = 9000 ¢
    $order = $service->createOrder(
        customerName: 'Bob Real',
        customerEmail: 'bob@real.test',
        cart: [$productA->id => 3, $productB->id => 2],
    );

    expect($order->total_amount)->toBe(9000);
});

it('decrements real Catalog stock when an order is confirmed', function (): void {
    $product = makeProduct('Stocky', priceCents: 500, stock: 15);

    $service = app(OrderService::class);
    $order = $service->createOrder(
        customerName: 'Carol Real',
        customerEmail: 'carol@real.test',
        cart: [$product->id => 4],
    );

    // Stock untouched at pending stage
    expect($product->fresh()->stock_quantity)->toBe(15);

    $service->confirmOrder($order);

    // Stock decremented in the real Postgres row
    expect($product->fresh()->stock_quantity)->toBe(11); // 15 - 4
    expect($order->status)->toBe(OrderStatus::Confirmed);
});

it('decrements stock for each product in a multi-item order', function (): void {
    $productA = makeProduct('Alpha', priceCents: 1000, stock: 10);
    $productB = makeProduct('Beta', priceCents: 2000, stock: 8);

    $service = app(OrderService::class);
    $order = $service->createOrder(
        customerName: 'Dave Real',
        customerEmail: 'dave@real.test',
        cart: [$productA->id => 3, $productB->id => 2],
    );

    $service->confirmOrder($order);

    expect($productA->fresh()->stock_quantity)->toBe(7)  // 10 - 3
        ->and($productB->fresh()->stock_quantity)->toBe(6); // 8 - 2
});

it('rolls back the DB transaction when stock is insufficient on confirm', function (): void {
    $product = makeProduct('Scarce', priceCents: 800, stock: 5);

    $service = app(OrderService::class);
    $order = $service->createOrder(
        customerName: 'Eve Real',
        customerEmail: 'eve@real.test',
        cart: [$product->id => 10], // 10 requested, only 5 in stock
    );

    expect(fn () => $service->confirmOrder($order))
        ->toThrow(ProductOutOfStockException::class);

    // Order remains pending after the failed transaction
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Pending);

    // Real stock row is unchanged — transaction rolled back
    expect($product->fresh()->stock_quantity)->toBe(5);
});

it('persists the order and items in the database with correct values', function (): void {
    $product = makeProduct('DB Widget', priceCents: 7500, stock: 20);

    $service = app(OrderService::class);
    $order = $service->createOrder(
        customerName: 'Frank Real',
        customerEmail: 'frank@real.test',
        cart: [$product->id => 2],
    );

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'customer_name' => 'Frank Real',
        'customer_email' => 'frank@real.test',
        'total_amount' => 15000, // 2 × 7500
        'status' => 'pending',
    ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => 'DB Widget',
        'unit_price' => 7500,
        'quantity' => 2,
    ]);
});

// ---------------------------------------------------------------------------
// Snapshot integrity: order survives catalog changes (the historical record test)
// ---------------------------------------------------------------------------

it('order snapshot preserves the original price after the Catalog product price changes', function (): void {
    // Arrange: create a real product at a known price
    $product = makeProduct('Mutable Widget', priceCents: 5000, stock: 10);

    $service = app(OrderService::class);
    $order = $service->createOrder(
        customerName: 'Grace Snap',
        customerEmail: 'grace@snap.test',
        cart: [$product->id => 1],
    );

    // Verify snapshot captured the ORIGINAL price
    $item = $order->items->first();
    assert($item instanceof OrderItem);
    expect($item->unit_price)->toBe(5000);
    expect($order->total_amount)->toBe(5000);

    // Act: change the Catalog product's price (simulating a later price update)
    $product->update(['price_cents' => 9999]);

    // Assert: the order item snapshot is unchanged — historical record intact
    $item->refresh();
    expect($item->unit_price)->toBe(5000)
        ->and($item->product_name)->toBe('Mutable Widget');

    // The order total also reflects the original snapshot price
    $order->refresh();
    expect($order->total_amount)->toBe(5000);
});

it('order snapshot preserves the original product name after the Catalog product is renamed', function (): void {
    $product = makeProduct('Original Name', priceCents: 3000, stock: 10);

    $service = app(OrderService::class);
    $order = $service->createOrder(
        customerName: 'Hank Snap',
        customerEmail: 'hank@snap.test',
        cart: [$product->id => 2],
    );

    $item = $order->items->first();
    assert($item instanceof OrderItem);
    expect($item->product_name)->toBe('Original Name');

    // Rename the product in Catalog
    $product->update(['name' => 'Completely Different Name']);

    // The snapshot in order_items is unaffected
    $item->refresh();
    expect($item->product_name)->toBe('Original Name');
});

// ---------------------------------------------------------------------------
// Contract binding proof: the real binding is active (no fake swapped in)
// ---------------------------------------------------------------------------

it('the real CatalogProductService is bound in the container for these tests', function (): void {
    // Verify the production binding is in effect for this test suite.
    // (Order module tests swap this for a fake; here we do NOT — this is the differentiator.)
    $catalog = app(ProductCatalog::class);

    expect($catalog)->toBeInstanceOf(CatalogProductService::class);
});
