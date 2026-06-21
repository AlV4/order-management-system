<?php

declare(strict_types=1);

namespace Modules\Catalog\Services;

use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Product;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;
use Modules\Shared\Exceptions\ProductNotFoundException;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/**
 * Implements the Shared ProductCatalog contract for the Catalog module.
 *
 * This is the ONLY place Catalog Eloquent models are mapped to Shared DTOs.
 * All callers (including Order) receive ProductData, never an Eloquent model.
 * See ADR-0002 for the boundary rationale.
 */
final class CatalogProductService implements ProductCatalog
{
    /**
     * Return all in-stock products as DTOs.
     *
     * "Available" means stock_quantity > 0. Products with zero stock are still
     * stored in the catalog (for admin visibility) but not shown to the storefront.
     *
     * @return list<ProductData>
     */
    public function listAvailable(): array
    {
        return Product::query()
            ->where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): ProductData => $this->toDto($product))
            ->values()
            ->all();
    }

    /**
     * Find a single product by its ID, regardless of stock.
     *
     * @throws ProductNotFoundException
     */
    public function findById(int $id): ProductData
    {
        $product = Product::query()->find($id);

        if ($product === null) {
            throw ProductNotFoundException::forId($id);
        }

        return $this->toDto($product);
    }

    /**
     * Decrement stock inside an existing DB transaction.
     *
     * Uses SELECT … FOR UPDATE (row-level lock) to prevent concurrent overselling.
     * Callers are responsible for wrapping in DB::transaction(); this method
     * participates in the caller's transaction — it does not open a new one.
     *
     * @throws ProductNotFoundException
     * @throws ProductOutOfStockException
     */
    public function decrementStock(int $productId, int $quantity): void
    {
        // lockForUpdate() issues SELECT … FOR UPDATE, blocking concurrent writes
        // to the same row until the surrounding transaction commits or rolls back.
        $product = Product::query()
            ->lockForUpdate()
            ->find($productId);

        if ($product === null) {
            throw ProductNotFoundException::forId($productId);
        }

        if ($product->stock_quantity < $quantity) {
            throw ProductOutOfStockException::forProduct($productId, $quantity, $product->stock_quantity);
        }

        $product->decrement('stock_quantity', $quantity);
    }

    /**
     * Map a Product Eloquent model to the shared ProductData DTO.
     *
     * Centralised here so the mapping logic has a single home inside Catalog.
     * The price field is stored as price_cents and exposed as priceCents
     * on the DTO — no unit conversion needed, just a rename for the contract.
     */
    private function toDto(Product $product): ProductData
    {
        return new ProductData(
            id: $product->id,
            name: $product->name,
            priceCents: $product->price_cents,
            stockQuantity: $product->stock_quantity,
        );
    }
}
