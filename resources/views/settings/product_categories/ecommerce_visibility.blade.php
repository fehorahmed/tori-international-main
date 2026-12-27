<div class="form-group row">
    <label for="show_in_ecommerce" class="col-sm-2 col-form-label">Show in Ecommerce</label>
    <div class="col-sm-10">
        @php($showInEcommerce = old('show_in_ecommerce', $product_category->show_in_ecommerce ?? true))
        <select name="show_in_ecommerce" id="show_in_ecommerce" class="form-control @error('show_in_ecommerce') is-invalid @enderror">
            <option value="1" @selected($showInEcommerce)>On</option>
            <option value="0" @selected(! $showInEcommerce)>Off</option>
        </select>
        <small class="form-text text-muted">Only active categories set to On appear in the storefront.</small>
        @error('show_in_ecommerce')
            <span class="invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
</div>
