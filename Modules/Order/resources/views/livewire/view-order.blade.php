<div class="max-w-2xl mx-auto p-4">
    <h1 class="text-2xl font-bold mb-2">Order #{{ $order->id }}</h1>

    <div class="mb-4">
        <span class="inline-block px-3 py-1 rounded-full text-sm font-medium
            {{ $order->status->value === 'pending'   ? 'bg-yellow-100 text-yellow-800' : '' }}
            {{ $order->status->value === 'confirmed' ? 'bg-blue-100 text-blue-800'   : '' }}
            {{ $order->status->value === 'shipped'   ? 'bg-purple-100 text-purple-800' : '' }}
            {{ $order->status->value === 'delivered' ? 'bg-green-100 text-green-800' : '' }}
        ">
            {{ $order->status->label() }}
        </span>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-2 text-sm">
        <div><span class="font-medium">Customer:</span> {{ $order->customer_name }}</div>
        <div><span class="font-medium">Email:</span> {{ $order->customer_email }}</div>
        <div><span class="font-medium">Total:</span> {{ $order->formattedTotal() }}</div>
        <div><span class="font-medium">Placed:</span> {{ $order->created_at->format('d M Y H:i') }}</div>
    </div>

    <h2 class="text-lg font-semibold mb-2">Items (Snapshot)</h2>
    <table class="w-full text-sm border-collapse">
        <thead>
            <tr class="bg-gray-100">
                <th class="border px-3 py-2 text-left">Product</th>
                <th class="border px-3 py-2 text-right">Unit Price</th>
                <th class="border px-3 py-2 text-right">Qty</th>
                <th class="border px-3 py-2 text-right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td class="border px-3 py-2">{{ $item->product_name }}</td>
                    <td class="border px-3 py-2 text-right">{{ $item->formattedUnitPrice() }}</td>
                    <td class="border px-3 py-2 text-right">{{ $item->quantity }}</td>
                    <td class="border px-3 py-2 text-right">
                        ${{ number_format($item->lineTotalCents() / 100, 2) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-semibold bg-gray-50">
                <td colspan="3" class="border px-3 py-2 text-right">Total</td>
                <td class="border px-3 py-2 text-right">{{ $order->formattedTotal() }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="mt-4">
        <a href="{{ route('order.create') }}" class="text-blue-600 hover:underline">Place another order</a>
    </div>
</div>
