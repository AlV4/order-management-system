<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Livewire;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\IllegalStatusTransitionException;
use Modules\Order\Filament\Resources\OrderResource;
use Modules\Order\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Order\Livewire\ViewOrder as ViewOrderComponent;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use Modules\Order\Tests\Fakes\InMemoryProductCatalog;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/*
 * OrderManagementTest
 *
 * Tests: status workflow guard, illegal transition rejection, full lifecycle,
 * Filament admin resource listing, Filament action execution, and Livewire view.
 *
 * All run against the InMemoryProductCatalog fake — ZERO Catalog code loaded.
 */

beforeEach(function (): void {
    $this->fake = new InMemoryProductCatalog;
    $this->fake->addProduct(new ProductData(id: 1, name: 'Widget A', priceCents: 1000, stockQuantity: 20));
    $this->fake->addProduct(new ProductData(id: 2, name: 'Gadget B', priceCents: 2500, stockQuantity: 10));

    app()->instance(ProductCatalog::class, $this->fake);

    // Create an admin user for Filament tests
    $this->adminUser = User::factory()->create();
});

// ---------------------------------------------------------------------------
// Status workflow — guard
// ---------------------------------------------------------------------------

it('allows the full status lifecycle: pending → confirmed → shipped → delivered', function (): void {
    $service = app(OrderService::class);

    $order = $service->createOrder('Alice', 'alice@example.com', [1 => 1]);
    expect($order->status)->toBe(OrderStatus::Pending);

    $service->confirmOrder($order);
    expect($order->status)->toBe(OrderStatus::Confirmed);

    $service->shipOrder($order);
    expect($order->status)->toBe(OrderStatus::Shipped);

    $service->deliverOrder($order);
    expect($order->status)->toBe(OrderStatus::Delivered);
});

it('rejects skipping from pending to shipped', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Bob', 'bob@example.com', [1 => 1]);

    expect(fn () => $service->shipOrder($order))
        ->toThrow(IllegalStatusTransitionException::class);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Pending);
});

it('rejects skipping from pending to delivered', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Carol', 'carol@example.com', [1 => 1]);

    expect(fn () => $service->deliverOrder($order))
        ->toThrow(IllegalStatusTransitionException::class);
});

it('rejects reversing from confirmed to pending', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Dave', 'dave@example.com', [1 => 1]);
    $service->confirmOrder($order);

    // Force a "reverse" by calling transition directly
    expect(fn () => $order->transition(OrderStatus::Pending))
        ->toThrow(IllegalStatusTransitionException::class);
});

it('rejects confirming an already-confirmed order', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Eve', 'eve@example.com', [1 => 1]);
    $service->confirmOrder($order);

    // A second confirm attempt should throw; confirmed → confirmed is illegal
    expect(fn () => $order->transition(OrderStatus::Confirmed))
        ->toThrow(IllegalStatusTransitionException::class);
});

it('rejects transitioning a delivered order', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Frank', 'frank@example.com', [1 => 1]);
    $service->confirmOrder($order);
    $service->shipOrder($order);
    $service->deliverOrder($order);

    // Delivered is terminal
    expect(fn () => $order->transition(OrderStatus::Delivered))
        ->toThrow(IllegalStatusTransitionException::class);
});

// ---------------------------------------------------------------------------
// Stock consistency
// ---------------------------------------------------------------------------

it('does not decrement stock for pending orders', function (): void {
    $service = app(OrderService::class);

    $service->createOrder('Gina', 'gina@example.com', [1 => 3]);

    // Stock still intact — no decrement until confirm
    expect($this->fake->currentStock(1))->toBe(20);
});

it('rolls back status and stock when confirm fails due to insufficient stock', function (): void {
    $service = app(OrderService::class);

    // Order 25 units (only 20 in stock)
    $order = $service->createOrder('Hans', 'hans@example.com', [1 => 25]);

    expect(fn () => $service->confirmOrder($order))
        ->toThrow(ProductOutOfStockException::class);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Pending);
    expect($this->fake->currentStock(1))->toBe(20); // unchanged
});

// ---------------------------------------------------------------------------
// Livewire view component
// ---------------------------------------------------------------------------

it('renders the ViewOrder Livewire component with order details', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Ivy', 'ivy@example.com', [1 => 2]);

    Livewire::test(ViewOrderComponent::class, ['orderId' => $order->id])
        ->assertStatus(200)
        ->assertSee("Order #{$order->id}")
        ->assertSee('Widget A')
        ->assertSee('Pending');
});

it('shows snapshotted product name even when product hypothetically changes', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Jack', 'jack@example.com', [1 => 1]);

    // The snapshot is stored in the DB; the view reads from order_items, not catalog
    $order->items->first()->update(['product_name' => 'Widget A (archived)']);

    Livewire::test(ViewOrderComponent::class, ['orderId' => $order->id])
        ->assertSee('Widget A (archived)');
});

// ---------------------------------------------------------------------------
// Filament admin resource
// ---------------------------------------------------------------------------

it('renders the Filament ListOrders page for an authenticated admin', function (): void {
    $service = app(OrderService::class);
    $service->createOrder('Karen', 'karen@example.com', [1 => 1]);

    $this->actingAs($this->adminUser)
        ->get(OrderResource::getUrl('index'))
        ->assertOk();
});

it('renders the Filament ViewOrder page for a specific order', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Leo', 'leo@example.com', [2 => 1]);

    $this->actingAs($this->adminUser)
        ->get(OrderResource::getUrl('view', ['record' => $order]))
        ->assertOk();
});

it('confirms an order via the Filament table action', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Mia', 'mia@example.com', [1 => 1]);

    Livewire::actingAs($this->adminUser)
        ->test(ListOrders::class)
        ->callTableAction('confirm', $order)
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Confirmed);
});

it('ships a confirmed order via the Filament table action', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Nick', 'nick@example.com', [1 => 1]);
    $service->confirmOrder($order);

    Livewire::actingAs($this->adminUser)
        ->test(ListOrders::class)
        ->callTableAction('ship', $order)
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Shipped);
});

it('delivers a shipped order via the Filament table action', function (): void {
    $service = app(OrderService::class);
    $order = $service->createOrder('Olivia', 'olivia@example.com', [1 => 1]);
    $service->confirmOrder($order);
    $service->shipOrder($order);

    Livewire::actingAs($this->adminUser)
        ->test(ListOrders::class)
        ->callTableAction('deliver', $order)
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Delivered);
});
