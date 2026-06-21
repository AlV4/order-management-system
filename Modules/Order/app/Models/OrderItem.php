<?php

declare(strict_types=1);

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * OrderItem model — stores a product snapshot at order time.
 *
 * product_id is a plain integer (no FK to catalog tables — ADR-0002).
 * product_name and unit_price are captured at order creation so the order record
 * is a reliable historical document that survives later catalog changes.
 *
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property string $product_name
 * @property int $unit_price
 * @property int $quantity
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Order $order
 */
class OrderItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'unit_price',
        'quantity',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Line total in cents.
     */
    public function lineTotalCents(): int
    {
        return $this->unit_price * $this->quantity;
    }

    /**
     * Formatted unit price for display.
     */
    public function formattedUnitPrice(): string
    {
        return '$' . number_format($this->unit_price / 100, 2);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'unit_price' => 'integer',
            'quantity' => 'integer',
        ];
    }
}
