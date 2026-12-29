<x-mail::message>
# Your Addis Eats order update

Selam {{ $order->user?->name ?? 'there' }},

{{ $opening }}

**Order #{{ $order->id }}**  
Delivery area: {{ $order->area }}

<x-mail::table>
| Dish | Qty | Amount |
|:-----|:---:|-------:|
@foreach ($order->items as $item)
| {{ $item->dish?->name ?? 'Dish' }} | {{ $item->quantity }} | {{ number_format(($item->unit_price * $item->quantity) / 100, 2) }} ETB |
@endforeach
</x-mail::table>

**Total: {{ number_format($order->total / 100, 2) }} ETB**

<x-mail::button :url="$trackingUrl">
Track your order
</x-mail::button>

Thank you for choosing Addis Eats.

Regards,  
Addis Eats Support
</x-mail::message>
