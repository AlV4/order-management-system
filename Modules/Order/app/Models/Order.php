<?php

declare(strict_types=1);

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\IllegalStatusTransitionException;

/**
 * Order model.
 *
 * Columns:
 *   - customer_name: string
 *   - customer_email: string
 *   - total_amount: unsigned int (cents)
 *   - status: OrderStatus enum (cast)
 *
 * Status transitions are guarded via transition() which enforces the
 * OrderStatus::canTransitionTo() rule. This keeps the guard in the domain model,
 * not in controllers or Filament actions, so it cannot be bypassed.
 *
 * @property int $id
 * @property string $customer_name
 * @property string $customer_email
 * @property int $total_amount
 * @property OrderStatus $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, OrderItem> $items
 */
class Order extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'customer_name',
        'customer_email',
        'total_amount',
        'status',
    ];

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Attempt a guarded status transition.
     *
     * @throws IllegalStatusTransitionException if the transition is not allowed.
     */
    public function transition(OrderStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw IllegalStatusTransitionException::make($this->status, $target);
        }

        $this->status = $target;
        $this->save();
    }

    /**
     * Formatted total for display (e.g. "$19.99").
     */
    public function formattedTotal(): string
    {
        return '$' . number_format($this->total_amount / 100, 2);
    }

    /** @return array<string, string|class-string> */
    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'status' => OrderStatus::class,
        ];
    }
}
