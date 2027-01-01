<div class="col-12 col-md-3 form-group">
    <label for="product">Product / Item</label>
    <select id="product" name="product" class="form-control select2">
        <option value="">All Products</option>
        @foreach($products as $product)
            <option value="{{ $product->id }}" @selected((string) request('product') === (string) $product->id)>
                {{ $product->name }}{{ $product->code ? ' — '.$product->code : '' }}
            </option>
        @endforeach
    </select>
    @error('product')<div class="text-danger">{{ $message }}</div>@enderror
</div>
