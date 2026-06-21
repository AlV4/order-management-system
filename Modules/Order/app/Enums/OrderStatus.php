<?php

declare(strict_types=1);

namespace Modules\Order\Enums;

/**
 * Order status workflow enum.
 *
 * Allowed transitions (guarded — see canTransitionTo()):
 *   pending → confirmed → shipped → delivered
 *
 * ADR breadcrumb: a PHP-backed enum is idiomatic Laravel 12 for status fields.
 * Casting via Eloquent $casts uses the enum class. Transitions are guarded here
 * (domain logic) rather than in the controller/action, so the guard cannot be bypassed.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';

    /**
     * Return the only status this status may transition to, or null if terminal.
     */
    public function nextStatus(): ?self
    {
        return match ($this) {
            self::Pending => self::Confirmed,
            self::Confirmed => self::Shipped,
            self::Shipped => self::Delivered,
            self::Delivered => null,
        };
    }

    /**
     * Guard: is a transition to $target allowed from this status?
     *
     * Only the one legal "next" step is permitted; no skipping, no reversing.
     */
    public function canTransitionTo(self $target): bool
    {
        return $this->nextStatus() === $target;
    }

    /** Human-readable label for UI display. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
        };
    }

    /** Filament badge color for status column. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Shipped => 'primary',
            self::Delivered => 'success',
        };
    }
}
