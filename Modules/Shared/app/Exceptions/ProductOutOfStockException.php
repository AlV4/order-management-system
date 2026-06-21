<?php

declare(strict_types=1);

namespace Modules\Shared\Exceptions;

use RuntimeException;

final class ProductOutOfStockException extends RuntimeException
{
    public static function forProduct(int $productId, int $requested, int $available): self
    {
        return new self(
            "Product [{$productId}] has only {$available} units in stock; {$requested} requested."
        );
    }
}
