<!doctype html><html lang="en"><head><meta charset="utf-8"><title>{{ $order['order_no'] }}</title><style>body{font:16px sans-serif;max-width:900px;margin:32px auto}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:10px;text-align:left}@media print{button{display:none}}</style></head><body>
<h1>Order Receipt</h1><p>{{ $order['order_no'] }} / {{ $order['date'] }}</p><p>{{ $order['billing_name'] }}<br>{{ $order['billing_mobile_no'] }}</p>
@if($order['pickup_point'])
<p><strong>Pickup Point:</strong> {{ $order['pickup_point']['name'] }}<br>{{ $order['pickup_point']['address'] }}</p>
@else
<p><strong>Courier Delivery:</strong> {{ $order['billing_address'] }}</p>
@endif
<table><thead><tr><th>Package / Product</th><th>Quantity</th><th>Unit price</th><th>Discount</th><th>Total</th></tr></thead><tbody>@foreach($order['products'] as $line)<tr><td>{{ $line['name'] }}<ul>@foreach($line['components'] as $part)<li>{{ $part['name'] }} × {{ $part['quantity'] }}</li>@endforeach</ul></td><td>{{ $line['quantity'] }}</td><td>{{ $line['unit_price'] }}</td><td>{{ $line['discount_total'] ?? '0.00' }}</td><td>{{ $line['line_total'] }}</td></tr>@endforeach</tbody></table>
<p>Products: Tk {{ $order['sub_total'] }} / Discount: Tk {{ $order['discount'] }} / Delivery: Tk {{ $order['shipping_charge'] }} / Total: Tk {{ $order['total'] }}</p><p>Payment: {{ $order['payment_method'] === 'points' ? 'Membership Points' : ($order['payment_method'] === 'membership' ? 'Membership Account Balance' : 'Cash on Delivery') }} / Paid: Tk {{ $order['paid'] }} / Due: Tk {{ $order['due'] }}</p><button onclick="print()">Print receipt</button>
</body></html>

@if($order['point_payment'] ?? null)<p>Points paid: {{ $order['point_payment']->points }} / Rate: Tk {{ $order['point_payment']->point_value }}</p>@endif
