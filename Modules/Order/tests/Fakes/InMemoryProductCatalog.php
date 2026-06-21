<?php

declare(strict_types=1);

namespace Modules\Order\Tests\Fakes;

use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;
use Modules\Shared\Exceptions\ProductNotFoundException;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/**
 * In-memory fake implementation of the ProductCatalog contract.
 *
 * Used exclusively in Order module tests to prove that the Order module is fully
 * operational with ZERO Catalog code loaded. This is the headline proof of decoupling.
 *
 * The fake tracks stock mutations so that decrementStock() assertions work correctly
 * in tests (e.g. stock goes from 10 to 9 after confirming an order of qty 1).
 *
 * ADR breadcrumb: "Swap a real provider for a fake without touching Order" is the
 * cleanest demonstration of Dependency Inversion — see ADR-0002 and INTERVIEW-PREP.
 */
final class InMemoryProductCatalog implements ProductCatalog
{
    /** @var array<int, ProductData> */
    private array $products = [];

    /** @var array<int, int> product_id => current stock */
    private array $stock = [];

    /**
     * Seed a product into the fake catalog.
     */
    public function addProduct(ProductData $product): self
    {
        $this->products[$product->id] = $product;
        $this->stock[$product->id] = $product->stockQuantity;

        return $this;
    }

    /** @return list<ProductData> */
    public function listAvailable(): array
    {
        return array_values(array_filter(
            $this->products,
            fn (ProductData $p): bool => $this->stock[$p->id] > 0,
        ));
    }

    public function findById(int $id): ProductData
    {
        if (! isset($this->products[$id])) {
            throw new ProductNotFoundException("Product [{$id}] not found.");
        }

        // Return a fresh DTO reflecting current stock
        $p = $this->products[$id];

        return new ProductData(
            id: $p->id,
            name: $p->name,
            priceCents: $p->priceCents,
            stockQuantity: $this->stock[$id],
        );
    }

    public function decrementStock(int $productId, int $quantity): void
    {
        if (! isset($this->products[$productId])) {
            throw new ProductNotFoundException("Product [{$productId}] not found.");
        }

        $available = $this->stock[$productId];

        if ($available < $quantity) {
            throw ProductOutOfStockException::forProduct($productId, $quantity, $available);
        }

        $this->stock[$productId] -= $quantity;
    }

    /**
     * Read current stock for a product (test-assertion helper).
     */
    public function currentStock(int $productId): int
    {
        return $this->stock[$productId] ?? 0;
    }
}
