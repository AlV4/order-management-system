<?php

declare(strict_types=1);

use Livewire\Livewire;
use Modules\Catalog\Livewire\ProductBrowser;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;

/*
 * ProductDisplayTest — public storefront product browsing.
 *
 * Tests the ProductBrowser Livewire component, which depends on the ProductCatalog
 * contract. We test with both the real implementation (integration) and a fake
 * binding (proving the component is decoupled from Catalog models).
 */

// ─── Real contract / integration ──────────────────────────────────────────────

it('shows available (in-stock) products on the storefront', function (): void {
    $category = Category::factory()->create();
    $inStock = Product::factory()->inStock()->create(['category_id' => $category->id]);
    Product::factory()->outOfStock()->create(['category_id' => $category->id]);

    Livewire::test(ProductBrowser::class)
        ->assertOk()
        ->assertSee($inStock->name);
});

it('does not show out-of-stock products on the storefront', function (): void {
    $category = Category::factory()->create();
    $outOfStock = Product::factory()->outOfStock()->create([
        'category_id' => $category->id,
        'name' => 'Unavailable Widget',
    ]);

    Livewire::test(ProductBrowser::class)
        ->assertOk()
        ->assertDontSee($outOfStock->name);
});

it('displays the formatted price on the storefront', function (): void {
    $category = Category::factory()->create();
    Product::factory()->inStock()->create([
        'category_id' => $category->id,
        'name' => 'Priced Widget',
        'price_cents' => 4999, // $49.99
    ]);

    Livewire::test(ProductBrowser::class)
        ->assertOk()
        ->assertSee('49.99'); // formatted display value
});

it('shows a no-products message when none are available', function (): void {
    // No products seeded — empty state should be shown
    Livewire::test(ProductBrowser::class)
        ->assertOk()
        ->assertSee('No products are currently available');
});

// ─── Fake contract binding ────────────────────────────────────────────────────

it('renders products from a fake ProductCatalog binding', function (): void {
    // Swap the real binding for a test double: proves ProductBrowser is decoupled
    // from Catalog Eloquent models — it only depends on the contract (ADR-0002).
    $fakeProduct = new ProductData(
        id: 99,
        name: 'Fake Product From Contract',
        priceCents: 7500,
        stockQuantity: 3,
    );

    $fakeCatalog = new class($fakeProduct) implements ProductCatalog
    {
        public function __construct(private readonly ProductData $product) {}

        /** @return list<ProductData> */
        public function listAvailable(): array
        {
            return [$this->product];
        }

        public function findById(int $id): ProductData
        {
            return $this->product;
        }

        public function decrementStock(int $productId, int $quantity): void {}
    };

    app()->instance(ProductCatalog::class, $fakeCatalog);

    Livewire::test(ProductBrowser::class)
        ->assertOk()
        ->assertSee('Fake Product From Contract')
        ->assertSee('75.00'); // 7500 cents formatted as $75.00
});

// ─── Route smoke test ─────────────────────────────────────────────────────────

it('serves the storefront product list at the root route', function (): void {
    $category = Category::factory()->create();
    Product::factory()->inStock()->create([
        'category_id' => $category->id,
        'name' => 'Visible Product',
    ]);

    $this->get('/products')->assertOk()->assertSee('Visible Product');
});
