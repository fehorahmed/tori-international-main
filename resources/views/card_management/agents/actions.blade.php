@if($agent->customer?->type === 'Agent')
<a class="btn btn-sm btn-outline-primary mb-1" href="{{ route('card-management.agents.edit', $agent->id) }}">Edit</a>
<details class="mb-1"><summary class="btn btn-sm btn-outline-info">Business Details</summary>
<div class="text-left p-2">
    <div><strong>Shop:</strong> {{ $agent->customer->shop_name ?: '—' }}</div>
    <div><strong>Trade Licence:</strong> {{ $agent->customer->trade_licence ?: '—' }} @if($agent->customer->trade_licence_document)<a href="{{ route('card-management.agents.trade-licence', $agent->id) }}">Download document</a>@endif</div>
    <div><strong>Business Address:</strong> {{ collect([$agent->customer->business_address, $agent->customer->business_village, $agent->customer->business_union, $agent->customer->business_upazila, $agent->customer->business_district, $agent->customer->business_division])->filter()->implode(', ') ?: '—' }}</div>
</div></details>
@endif
@if($agent->status !== 'Removed')
<a class="btn btn-sm btn-outline-secondary mb-1" target="_blank" rel="noopener" href="{{ route('card-management.agents.qr', $agent->id) }}">View / Print QR</a>
@endif
<form method="post" action="{{ route('card-management.agents.status', $agent->id) }}" class="d-inline agent-confirm-form" data-agent-action="{{ $agent->status === 'Active' ? 'suspend' : ($agent->status === 'Removed' ? 'restore' : 'activate') }}" data-agent-code="{{ $agent->agent_code }}">
    @csrf
    <input type="hidden" name="status" value="{{ $agent->status === 'Active' ? 'Suspended' : 'Active' }}">
    <button class="btn btn-sm btn-outline-primary mb-1">{{ $agent->status === 'Active' ? 'Suspend' : ($agent->status === 'Removed' ? 'Make Agent Again' : 'Activate') }}</button>
</form>
@if($agent->status !== 'Removed' && $agent->customer?->type !== 'Agent')
<form method="post" action="{{ route('card-management.agents.status', $agent->id) }}" class="d-inline agent-confirm-form" data-agent-action="remove" data-agent-code="{{ $agent->agent_code }}">
    @csrf
    <input type="hidden" name="status" value="Removed">
    <button class="btn btn-sm btn-outline-danger mb-1">Make Regular Member</button>
</form>
@endif
