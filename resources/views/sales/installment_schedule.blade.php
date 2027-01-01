<h5 class="mt-4">Installment Plan · {{ ucfirst($plan->frequency) }}</h5>
<div class="mb-2">
    Principal financed: <strong>৳{{ number_format($plan->principal_minor / 100, 2) }}</strong>
    · One-time charge: <strong>৳{{ number_format($plan->charge_minor / 100, 2) }}</strong>
    · Total scheduled: <strong>৳{{ number_format(($plan->principal_minor + $plan->charge_minor) / 100, 2) }}</strong>
    · Total outstanding: <strong>৳{{ number_format($plan->outstandingMinor() / 100, 2) }}</strong>
</div>
<table class="table table-sm table-bordered">
    <thead>
        <tr>
            <th>#</th><th>Due Date</th><th class="text-right">Amount</th>
            <th class="text-right">Received</th><th class="text-right">Balance</th><th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($plan->schedule() as $row)
            <tr>
                <td>{{ $row['number'] }}</td>
                <td>{{ $row['date']->format('d-m-Y') }}</td>
                <td class="text-right">{{ number_format($row['amount'] / 100, 2) }}</td>
                <td class="text-right">{{ number_format($row['paid'] / 100, 2) }}</td>
                <td class="text-right">{{ number_format($row['balance'] / 100, 2) }}</td>
                <td @class(['text-danger' => $row['status'] === 'Overdue'])>{{ $row['status'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
