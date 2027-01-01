@if($plan->outstandingMinor() > 0 && $installmentPaymentModes->isNotEmpty())
    @can('sales_payment_receive')
        <form method="POST" action="{{ route('sales.installments.collect', $sale) }}" class="border rounded p-3 my-3">
            @csrf
            <input type="hidden" name="receipt_key" value="{{ old('receipt_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <h5>Collect Installment</h5>
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="installment-payment-amount">Received Amount</label>
                    <input class="form-control" id="installment-payment-amount" type="number" name="amount" step="0.01" min="0.01"
                           max="{{ $plan->outstandingMinor() / 100 }}" value="{{ old('amount') }}" required>
                </div>
                <div class="form-group col-md-3">
                    <label for="installment-payment-method">Payment Method</label>
                    <select class="form-control" id="installment-payment-method" name="payment_head" required>
                        <option value="">Select payment method</option>
                        @foreach($installmentPaymentModes as $head)
                            <option value="{{ $head->id }}" @selected(old('payment_head') == $head->id)>{{ $head->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="installment-payment-date">Receipt Date</label>
                    <input class="form-control" type="date" id="installment-payment-date" name="received_on"
                           value="{{ old('received_on', \Carbon\Carbon::parse(\App\Support\ApplicationDate::today())->toDateString()) }}" required>
                </div>
                <div class="form-group col-md-3">
                    <label for="installment-payment-notes">Notes (optional)</label>
                    <input class="form-control" id="installment-payment-notes" name="notes" value="{{ old('notes') }}" maxlength="255">
                </div>
            </div>
            @if($errors->any())
                <ul class="text-danger">
                    @foreach($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
            <button type="submit" class="btn btn-primary">Receive Payment</button>
        </form>
    @endcan
@endif

@if($plan->receipts->isNotEmpty())
    <h5>Installment Receipts</h5>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead>
                <tr><th>Receipt</th><th>Date</th><th class="text-right">Principal</th><th class="text-right">Charge</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
                @foreach($plan->receipts->sortByDesc('id') as $receipt)
                    <tr>
                        <td>
                            @can('receipt_voucher')
                                <a href="{{ route('voucher.details', $receipt->voucher_id) }}">{{ $receipt->voucher->voucher_no }}</a>
                            @else
                                {{ $receipt->voucher->voucher_no }}
                            @endcan
                        </td>
                        <td>{{ \Carbon\Carbon::parse($receipt->voucher->date)->format('d-m-Y') }}</td>
                        <td class="text-right">{{ number_format($receipt->principal_minor / 100, 2) }}</td>
                        <td class="text-right">{{ number_format($receipt->charge_minor / 100, 2) }}</td>
                        <td class="text-right">{{ number_format(($receipt->principal_minor + $receipt->charge_minor) / 100, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
