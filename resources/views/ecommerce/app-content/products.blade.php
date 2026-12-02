@extends('layouts.app')
@section('title', 'Member App Products')
@section('content')
<div class="card">
    <div class="card-header"><h3 class="card-title">Products shown in Tori Member App</h3></div>
    <div class="card-body">
        @can('ecommerce_product_create')
        <form method="POST" action="{{ route('membership-app.products.save') }}" class="form-row align-items-end mb-4">
            @csrf
            <div class="form-group col-md-7"><label>Product</label>
                <select class="form-control select2" name="product_id" required>
                    <option value="">Select a published product</option>
                    @foreach($availableProducts as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ $product->code }})</option>@endforeach
                </select>
                @error('product_id')<small class="text-danger">{{ $message }}</small>@enderror
            </div>
            <div class="form-group col-md-2"><label>Position</label><input type="number" min="0" class="form-control" name="sort_order" value="0"></div>
            <div class="form-group col-md-2"><label>Status</label><select class="form-control" name="status"><option value="1">Active</option><option value="0">Inactive</option></select></div>
            <div class="form-group col-md-1"><button class="btn btn-primary">Add</button></div>
        </form>
        @if($availableProducts->isEmpty())<p class="text-muted">No more published products are available to add.</p>@endif
        @endcan
        <div class="table-responsive"><table class="table table-bordered table-hover align-middle"><thead><tr><th>Product</th><th>Price</th><th style="width:150px">Position</th><th style="width:150px">Status</th><th style="width:190px">Action</th></tr></thead><tbody>
        @forelse($appProducts as $item)
            <tr>
                <td>{{ $item->product?->name ?? 'Product unavailable' }}</td>
                <td>{{ $item->product?->selling_price }}</td>
                <td>
                    @can('ecommerce_product_edit')
                        <input form="app-product-{{ $item->id }}" type="number" min="0" name="sort_order" value="{{ $item->sort_order }}" class="form-control form-control-sm">
                    @else
                        {{ $item->sort_order }}
                    @endcan
                </td>
                <td>
                    @can('ecommerce_product_edit')
                        <select form="app-product-{{ $item->id }}" name="status" class="form-control form-control-sm">
                            <option value="1" @selected($item->status)>Active</option>
                            <option value="0" @selected(!$item->status)>Inactive</option>
                        </select>
                    @else
                        {{ $item->status ? 'Active' : 'Inactive' }}
                    @endcan
                </td>
                <td class="text-nowrap">
                    @can('ecommerce_product_edit')
                        <form id="app-product-{{ $item->id }}" method="POST" action="{{ route('membership-app.products.update', $item) }}">@csrf @method('PUT')</form>
                        <button form="app-product-{{ $item->id }}" class="btn btn-sm btn-primary">Save</button>
                    @endcan
                    @can('ecommerce_product_delete')
                        <form method="POST" action="{{ route('membership-app.products.delete', $item) }}" class="d-inline" onsubmit="return confirm('Remove this product from the app?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Remove</button></form>
                    @endcan
                </td>
            </tr>
        @empty<tr><td colspan="5" class="text-center">No app products selected yet.</td></tr>@endforelse
        </tbody></table></div>
    </div>
</div>
@endsection
