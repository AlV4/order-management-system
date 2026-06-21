<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Livewire\ProductBrowser;

/*
 * Catalog public storefront routes.
 *
 * No authentication required — these are public product-browsing pages.
 * ProductBrowser is a full-page Livewire 3 component (used directly as a route target).
 *
 * Using /products rather than / to avoid conflicting with the main app welcome route.
 */
Route::get('products', ProductBrowser::class)->name('catalog.index');
