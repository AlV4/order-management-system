<?php

declare(strict_types=1);

namespace Modules\Shared\Exceptions;

use RuntimeException;

final class ProductNotFoundException extends RuntimeException
{
    public static function forId(int $id): self
    {
        return new self("Product [${$id}] not found.");
    }
}
