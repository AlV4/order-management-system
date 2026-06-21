<?php

declare(strict_types=1);

namespace Modules\Order\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Order\Models\Order;

/**
 * Livewire component for viewing a single order.
 *
 * Renders the order's status and its snapshotted items.
 * The snapshot means this view works even if the catalog has changed or is absent.
 */
class ViewOrder extends Component
{
    #[Locked]
    public int $orderId;

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
    }

    public function render(): View
    {
        $order = Order::with('items')->findOrFail($this->orderId);

        return view('order::livewire.view-order', [
            'order' => $order,
        ])->layout('order::components.layouts.master');
    }
}
