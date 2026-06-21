<?php

declare(strict_types=1);

namespace Modules\Shared\Contracts;

use Modules\Shared\Data\ProductData;
use Modules\Shared\Exceptions\ProductNotFoundException;
use Modules\Shared\Exceptions\ProductOutOfStockException;

/**
 * Contract between Order and Catalog.
 *
 * Order depends ONLY on this interface (and ProductData).
 * Catalog provides the implementation; Order never names the concrete class.
 * This is the Dependency Inversion Principle applied to inter-module reads.
 * See ADR-0002 for the rationale and alternatives considered.
 */
interface ProductCatalog
{
    /**
     * Return all available products as DTOs.
     *
     * @return list<ProductData>
     */
    public function listAvailable(): array;

    /**
     * Find a single product by its ID.
     *
     * @throws ProductNotFoundException if the product does not exist.
     */
    public function findById(int $id): ProductData;

    /**
     * Decrement the stock for the given product by $quantity.
     *
     * Must be called inside a DB transaction.
     * Should use a row-level lock to prevent race conditions.
     * Throws ProductOutOfStockException if insufficient stock remains.
     *
     * @throws ProductNotFoundException if the product does not exist.
     * @throws ProductOutOfStockException if stock < $quantity.
     */
    public function decrementStock(int $productId, int $quantity): void;
}
