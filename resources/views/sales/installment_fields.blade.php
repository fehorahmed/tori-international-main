<div class="border rounded p-3 mt-3">
    <div class="custom-control custom-checkbox">
        <input class="custom-control-input" type="checkbox" name="installments" id="installments" value="1" @checked(old('installments'))>
        <label class="custom-control-label" for="installments">Set up an installment plan</label>
    </div>
    @error('installments')
        <div class="text-danger">{{ $message }}</div>
    @enderror
    <fieldset id="installment-fields" class="mt-3 pb-3" @disabled(!old('installments')) @if(!old('installments')) hidden @endif>
        <div class="form-row">
            <div class="form-group col-md-3">
                <label for="installment_frequency">Schedule</label>
                <select class="form-control" id="installment_frequency" name="installment_frequency" required>
                    <option value="weekly" @selected(old('installment_frequency') === 'weekly')>Weekly</option>
                    <option value="monthly" @selected(old('installment_frequency') === 'monthly')>Monthly</option>
                </select>
                @error('installment_frequency') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="form-group col-md-3">
                <label for="installment_first_date">First Due Date</label>
                <input class="form-control" type="date" name="installment_first_date" id="installment_first_date" value="{{ old('installment_first_date') }}" required>
                @error('installment_first_date') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="form-group col-md-3">
                <label for="installment_count">Number of Installments</label>
                <input class="form-control" type="number" min="1" max="120" step="1" name="installment_count" id="installment_count" value="{{ old('installment_count') }}" required>
                @error('installment_count') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
            <div class="form-group col-md-3">
                <label for="installment_charge_rate">One-time Charge (%)</label>
                <input class="form-control" type="number" min="0" max="100" step="0.01" name="installment_charge_rate" id="installment_charge_rate" value="{{ old('installment_charge_rate', 0) }}" required>
                @error('installment_charge_rate') <small class="text-danger">{{ $message }}</small> @enderror
            </div>
        </div>
        <div class="custom-control custom-checkbox">
            <input class="custom-control-input" type="checkbox" name="apply_installment_advance" id="apply_installment_advance" value="1" @checked(old('apply_installment_advance'))>
            <label class="custom-control-label" for="apply_installment_advance">Apply Customer Advance</label>
        </div>
        <div class="form-group mt-2 mb-0" id="installment-advance-field" @if(!old('apply_installment_advance')) hidden @endif>
            <label for="installment_advance">Advance to Apply</label>
            <input class="form-control col-md-3" type="number" min="0.01" step="0.01" name="installment_advance" id="installment_advance" value="{{ old('installment_advance') }}" required @disabled(!old('apply_installment_advance'))>
            @error('installment_advance') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </fieldset>
</div>
