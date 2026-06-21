<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Order\Livewire\CreateOrder;
use Modules\Order\Livewire\ViewOrder;

/*
 * Order module storefront routes.
 *
 * Web middleware is applied by RouteServiceProvider. Routes render Livewire components
 * directly — no controller indirection needed for simple full-page Livewire components.
 *
 * The create route selects products (via the ProductCatalog contract), captures customer
 * info, and places an order. The view route shows status + snapshotted items.
 */
Route::get('orders/create', CreateOrder::class)->name('order.create');
Route::get('orders/{orderId}', ViewOrder::class)->name('order.view');
