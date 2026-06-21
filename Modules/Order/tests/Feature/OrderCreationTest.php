<?php

declare(strict_types=1);

use Livewire\Livewire;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Livewire\CreateOrder;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderItem;
use Modules\Order\Services\OrderService;
use Modules\Order\Tests\Fakes\InMemoryProductCatalog;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;
use Modules\Shared\Exceptions\ProductNotFoundException;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/*
 * OrderCreationTest
 *
 * All tests run against the InMemoryProductCatalog fake — ZERO Catalog module code
 * is loaded. This is the headline proof of decoupling (see ADR-0002 and PLAN.md).
 *
 * Coverage:
 *  - Basic order creation + snapshot correctness
 *  - Server-side total computation (never trusting client prices)
 *  - Stock decrement on confirm (inside a DB transaction)
 *  - Rollback on insufficient stock (order stays pending)
 *  - Unknown product throws ProductNotFoundException
 *  - Livewire CreateOrder component renders and places order
 */

beforeEach(function (): void {
    // Bind the FAKE implementation — no Catalog code involved
    $this->fake = new InMemoryProductCatalog;
    $this->fake->addProduct(new ProductData(id: 1, name: 'Widget A', priceCents: 1000, stockQuantity: 10));
    $this->fake->addProduct(new ProductData(id: 2, name: 'Gadget B', priceCents: 2500, stockQuantity: 5));

    app()->instance(ProductCatalog::class, $this->fake);
});

it('creates an order with correct customer info and status pending', function (): void {
    $service = app(OrderService::class);

    $order = $service->createOrder(
        customerName: 'Alice Smith',
        customerEmail: 'alice@example.com',
        cart: [1 => 2],
    );

    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->customer_name)->toBe('Alice Smith')
        ->and($order->customer_email)->toBe('alice@example.com')
        ->and($order->status)->toBe(OrderStatus::Pending);
});

it('stores a product snapshot with the order item', function (): void {
    $service = app(OrderService::class);

    $order = $service->createOrder(
        customerName: 'Bob Jones',
        customerEmail: 'bob@example.com',
        cart: [1 => 3],
    );

    expect($order->items)->toHaveCount(1);

    $item = $order->items->first();
    assert($item instanceof OrderItem);

    // Snapshot fields captured from the contract DTO — no Catalog model touched
    expect($item->product_id)->toBe(1)
        ->and($item->product_name)->toBe('Widget A')
        ->and($item->unit_price)->toBe(1000)
        ->and($item->quantity)->toBe(3);
});

it('computes total server-side from contract prices (not client-supplied)', function (): void {
    $service = app(OrderService::class);

    // Cart: 2 × Widget A (1000¢) + 1 × Gadget B (2500¢) = 4500¢
    $order = $service->createOrder(
        customerName: 'Carol King',
        customerEmail: 'carol@example.com',
        cart: [1 => 2, 2 => 1],
    );

    expect($order->total_amount)->toBe(4500);
});

it('persists the order and items in the database', function (): void {
    $service = app(OrderService::class);

    $order = $service->createOrder(
        customerName: 'Dave Lee',
        customerEmail: 'dave@example.com',
        cart: [2 => 2],
    );

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'customer_name' => 'Dave Lee',
        'customer_email' => 'dave@example.com',
        'total_amount' => 5000, // 2 × 2500
        'status' => 'pending',
    ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => 2,
        'product_name' => 'Gadget B',
        'unit_price' => 2500,
        'quantity' => 2,
    ]);
});

it('decrements stock on confirm and transitions status to confirmed', function (): void {
    $service = app(OrderService::class);

    $order = $service->createOrder(
        customerName: 'Eve Chen',
        customerEmail: 'eve@example.com',
        cart: [1 => 3], // 3 units of Widget A (stock: 10)
    );

    expect($this->fake->currentStock(1))->toBe(10); // not decremented yet (still pending)

    $service->confirmOrder($order);

    expect($order->status)->toBe(OrderStatus::Confirmed)
        ->and($this->fake->currentStock(1))->toBe(7); // 10 - 3 = 7
});

it('rolls back the order status if stock is insufficient on confirm', function (): void {
    $service = app(OrderService::class);

    // Request 20 units of Widget A (only 10 in stock)
    $order = $service->createOrder(
        customerName: 'Frank Wu',
        customerEmail: 'frank@example.com',
        cart: [1 => 20],
    );

    expect(fn () => $service->confirmOrder($order))
        ->toThrow(ProductOutOfStockException::class);

    // Order must remain pending after the failed confirm
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Pending);

    // Stock must be unchanged (transaction rolled back)
    expect($this->fake->currentStock(1))->toBe(10);
});

it('throws ProductNotFoundException when creating order with unknown product', function (): void {
    $service = app(OrderService::class);

    expect(fn () => $service->createOrder(
        customerName: 'Ghost User',
        customerEmail: 'ghost@example.com',
        cart: [999 => 1], // product 999 does not exist
    ))->toThrow(ProductNotFoundException::class);
});

it('confirms multi-item orders and decrements each product stock', function (): void {
    $service = app(OrderService::class);

    $order = $service->createOrder(
        customerName: 'Hannah Park',
        customerEmail: 'hannah@example.com',
        cart: [1 => 2, 2 => 1],
    );

    $service->confirmOrder($order);

    expect($this->fake->currentStock(1))->toBe(8)  // 10 - 2
        ->and($this->fake->currentStock(2))->toBe(4); // 5 - 1
});

it('renders the CreateOrder Livewire component', function (): void {
    Livewire::test(CreateOrder::class)
        ->assertStatus(200)
        ->assertSeeHtml('Place an Order');
});

it('places an order via the CreateOrder Livewire component', function (): void {
    Livewire::test(CreateOrder::class)
        ->set('customerName', 'Livewire User')
        ->set('customerEmail', 'lw@example.com')
        ->call('addToCart', 1)
        ->call('placeOrder')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('orders', [
        'customer_name' => 'Livewire User',
        'customer_email' => 'lw@example.com',
    ]);
});

it('shows validation errors when placing order without customer info', function (): void {
    Livewire::test(CreateOrder::class)
        ->call('addToCart', 1)
        ->call('placeOrder')
        ->assertHasErrors(['customerName', 'customerEmail']);
});
