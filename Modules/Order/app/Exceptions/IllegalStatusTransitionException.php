<?php

declare(strict_types=1);

namespace Modules\Order\Exceptions;

use Modules\Order\Enums\OrderStatus;
use RuntimeException;

/**
 * Thrown when an Order status transition is attempted that violates the workflow.
 *
 * The allowed workflow is: pending → confirmed → shipped → delivered.
 * Any other transition (skipping steps, reversing) throws this exception.
 * See OrderStatus::canTransitionTo() for the guard logic.
 */
final class IllegalStatusTransitionException extends RuntimeException
{
    public static function make(OrderStatus $from, OrderStatus $to): self
    {
        return new self(
            "Cannot transition order status from [{$from->value}] to [{$to->value}]."
        );
    }
}
