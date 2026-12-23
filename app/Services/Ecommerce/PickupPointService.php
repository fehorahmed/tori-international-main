<?php

namespace App\Services\Ecommerce;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PickupPointService
{
    public function available(int $upazilaId): array
    {
        return $this->activeAgents($upazilaId)->orderBy('s.name')->orderBy('a.id')->get()
            ->filter(fn ($point) => filled($point->business_address))
            ->map($this->details(...))->values()->all();
    }

    public function resolve(int $id, int $upazilaId): array
    {
        $point = $this->activeAgents($upazilaId)->where('a.id', $id)->first();
        if (! $point || blank($point->business_address)) {
            throw ValidationException::withMessages(['pickup_point_id' => 'This pickup point is not available in the selected upazila. Select another point or choose courier delivery.']);
        }

        return $this->details($point);
    }

    private function activeAgents(int $upazilaId): Builder
    {
        return DB::table('membership_agents as a')->join('suppliers as s', 's.id', '=', 'a.customer_id')
            ->where('a.status', 'Active')->where('s.status', 1)->whereNull('s.deleted_at')
            ->whereNotNull('s.business_address')
            // Agent profiles store the business location names, not the checkout IDs.
            ->whereExists(function (Builder $location) use ($upazilaId) {
                $location->selectRaw('1')->from('upazilas as u')
                    ->join('districts as d', 'd.id', '=', 'u.district_id')
                    ->join('divisions as v', 'v.id', '=', 'd.division_id')
                    ->where('u.id', $upazilaId)
                    ->whereColumn('u.name', 's.business_upazila')
                    ->whereColumn('d.name', 's.business_district')
                    ->whereColumn('v.name', 's.business_division');
            })
            ->select('a.id', 's.name', 's.business_address', 's.business_village', 's.business_union',
                's.business_upazila', 's.business_district', 's.business_division');
    }

    private function details(object $point): array
    {
        $address = collect([
            $point->business_address, $point->business_village, $point->business_union,
            $point->business_upazila, $point->business_district, $point->business_division,
        ])->filter(fn ($part) => filled($part))->map(fn ($part) => trim($part))->implode(', ');

        return ['id' => (int) $point->id, 'name' => $point->name, 'address' => $address];
    }
}
