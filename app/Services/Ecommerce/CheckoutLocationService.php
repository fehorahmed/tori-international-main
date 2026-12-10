<?php

namespace App\Services\Ecommerce;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutLocationService
{
    public function resolve(array $input): array
    {
        $data = Validator::make($input, [
            'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')->where('ecommerce_active', 1)],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')->where('ecommerce_active', 1)->where('division_id', $input['division_id'] ?? 0)],
            'upazila_id' => ['required', 'integer', Rule::exists('upazilas', 'id')->where('ecommerce_active', 1)->where('district_id', $input['district_id'] ?? 0)],
            'union_id' => ['nullable', 'integer', 'prohibits:pourashava_id', Rule::exists('unions', 'id')->where('upazila_id', $input['upazila_id'] ?? 0)],
            'pourashava_id' => ['nullable', 'integer', 'prohibits:union_id,village_id', Rule::exists('pourashavas', 'id')->where('ecommerce_active', 1)->where('district_id', $input['district_id'] ?? 0)],
            'village_id' => ['nullable', 'integer', Rule::exists('villages', 'id')->where('union_id', $input['union_id'] ?? 0)],
        ])->validate();
        $table = !empty($data['pourashava_id']) ? 'pourashavas' : 'upazilas';
        $id = $data[$table === 'pourashavas' ? 'pourashava_id' : 'upazila_id'];
        $charge = DB::table($table)->where('id', $id)->value('delivery_charge');
        if ($charge === null) throw ValidationException::withMessages(['location' => 'Delivery is not yet available for this location.']);
        return [$data, (string) $charge];
    }
}
