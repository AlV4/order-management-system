<?php

declare(strict_types=1);

namespace Modules\Shared\Data;

/**
 * Immutable data-transfer object for a catalog product.
 *
 * Why a DTO? Order must never reference Catalog Eloquent models.
 * Catalog maps its model to this; Order receives only this.
 * Price is stored as integer cents to avoid float drift (see ADR-0002).
 */
final class ProductData
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        /** Price in integer cents (e.g. 1999 = $19.99). */
        public readonly int $priceCents,
        public readonly int $stockQuantity,
    ) {}
}
