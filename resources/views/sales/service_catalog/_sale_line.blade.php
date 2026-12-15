<div class="form-row align-items-end sale-service-line">
    <div class="form-group col-md-4">
        <label for="service-{{ $key }}">Service</label>
        @if($saved)
            <input type="hidden" name="service_items[{{ $key }}][id]" value="{{ $saved->id }}">
        @endif
        <select id="service-{{ $key }}" class="form-control sale-service-select" name="service_items[{{ $key }}][service_catalog_item_id]" required>
            <option value="">Select Service</option>
            @if($saved && !$serviceCatalog->contains('id', $saved->service_catalog_item_id))
                <option value="{{ $saved->service_catalog_item_id }}" @selected(($line['service_catalog_item_id'] ?? null) == $saved->service_catalog_item_id)>
                    {{ $saved->service_name }} (Existing)
                </option>
            @endif
            @foreach($serviceCatalog as $service)
                <option value="{{ $service->id }}" @selected(($line['service_catalog_item_id'] ?? null) == $service->id)>
                    {{ $saved && $saved->service_catalog_item_id == $service->id ? $saved->service_name : $service->name }}{{ $showBranch ? ' — '.$service->branch->name : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-2">
        <label for="service-quantity-{{ $key }}">Quantity</label>
        <input id="service-quantity-{{ $key }}" class="form-control sale-service-quantity" type="number"
               name="service_items[{{ $key }}][quantity]" value="{{ $line['quantity'] ?? 1 }}"
               min="0.01" max="999999.99" step="0.01" required>
    </div>
    <div class="form-group col-md-2">
        <label for="service-price-{{ $key }}">Sale Price</label>
        <input id="service-price-{{ $key }}" class="form-control sale-service-price" type="number"
               name="service_items[{{ $key }}][unit_sale_price]" value="{{ $line['unit_sale_price'] ?? '' }}"
               min="0" max="9999999999.99" step="0.01" required>
    </div>
    <div class="form-group col-md-2">
        <label for="service-total-{{ $key }}">Total</label>
        <output id="service-total-{{ $key }}" class="form-control sale-service-total">0.00</output>
    </div>
    <div class="form-group col-md-2">
        <button type="button" class="btn btn-sm btn-outline-danger remove-sale-service">Remove</button>
    </div>
</div>
