@if(!$row->trashed())
    @if($row->status === 'Pending')
        @can('shomriddhi_advance_transaction_approve')
        <button class="btn btn-xs btn-success btn-approve mr-1" data-id="{{ $row->id }}" data-customer="{{ $row->customer?->name ?? 'N/A' }}" data-type="{{ ucfirst($row->type) }}" data-amount="{{ number_format($row->amount, 2) }}"><i class="fa fa-check"></i> Approve</button>
        @endcan
        @can('shomriddhi_advance_transaction_reject')
        <button class="btn btn-xs btn-danger btn-reject" data-id="{{ $row->id }}"><i class="fa fa-times"></i> Reject</button>
        @endcan
    @elseif($row->status === 'Approved')
        @can('shomriddhi_advance_transaction_delete')
        <button class="btn btn-xs btn-danger btn-delete" data-id="{{ $row->id }}"><i class="fa fa-trash"></i> Delete</button>
        @endcan
    @endif
@endif
