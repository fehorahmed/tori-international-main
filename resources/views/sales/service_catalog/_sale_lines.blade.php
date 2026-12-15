@php
    $savedServices = ($invoice ?? null)?->serviceItems->keyBy('id') ?? collect();
    $serviceLines = (array) old('service_items', $savedServices->values()->toArray());
    $showBranch = auth()->user()->active_sister_concern?->is_head_office;
@endphp
<div class="mb-3" id="sale-services">
    <div class="d-flex align-items-center mb-2">
        <h5 class="mb-0 mr-3">Services</h5>
        <button type="button" class="btn btn-sm btn-outline-primary" id="add-sale-service" @disabled($serviceCatalog->isEmpty())>
            <i class="fa fa-plus"></i> Add Service
        </button>
        @if($serviceCatalog->isEmpty())
            <a class="ml-2" href="{{ route('service-catalog.index') }}">Open Service List</a>
        @endif
    </div>
    @foreach(collect($errors->get('service_items.*'))->flatten()->merge($errors->get('service_items'))->unique() as $error)
        <div class="text-danger">{{ $error }}</div>
    @endforeach
    <div id="sale-service-lines">
        @foreach(array_values($serviceLines) as $key => $line)
            @include('sales.service_catalog._sale_line', ['saved' => $savedServices->get($line['id'] ?? null)])
        @endforeach
    </div>
    <template id="sale-service-template">
        @include('sales.service_catalog._sale_line', ['key' => '__INDEX__', 'line' => [], 'saved' => null])
    </template>
</div>
