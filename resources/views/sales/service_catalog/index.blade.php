@extends('layouts.app')
@section('title', 'Service List')

@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Service List</h3></div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            @can('sales_create')
                <form method="POST" action="{{ route('service-catalog.store') }}" class="form-inline mb-3">
                    @csrf
                    <label class="mr-2" for="new-service-name">Service name</label>
                    <input class="form-control mr-2" id="new-service-name" name="name" maxlength="150" required>
                    <button class="btn btn-primary">Add Service</button>
                </form>
            @endcan
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead><tr><th>Service</th><th>Branch</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($services as $service)
                            @php
                                $canEdit = auth()->user()->can('sales_edit')
                                    && (int) $service->sister_concern_id === (int) auth()->user()->activeConcernId();
                                $formId = 'catalog-service-'.$service->id;
                            @endphp
                            <tr>
                                <td>
                                    @if($canEdit)
                                        <input form="{{ $formId }}" class="form-control" aria-label="Service name"
                                               name="name" value="{{ $service->name }}" maxlength="150" required>
                                    @else
                                        {{ $service->name }}
                                    @endif
                                </td>
                                <td>{{ $service->branch->name }}</td>
                                <td>
                                    @if($canEdit)
                                        <select form="{{ $formId }}" class="form-control" aria-label="Status" name="is_active">
                                            <option value="1" @selected($service->is_active)>Active</option>
                                            <option value="0" @selected(!$service->is_active)>Inactive</option>
                                        </select>
                                    @else
                                        {{ $service->is_active ? 'Active' : 'Inactive' }}
                                    @endif
                                </td>
                                <td>
                                    @if($canEdit)
                                        <form id="{{ $formId }}" method="POST" action="{{ route('service-catalog.update', $service) }}">
                                            @csrf
                                            @method('PUT')
                                            <button class="btn btn-sm btn-outline-primary">Save</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No services found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $services->links() }}
        </div>
    </div>
@endsection
