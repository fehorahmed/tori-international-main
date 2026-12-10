<?php
namespace App\Http\Controllers\Ecommerce\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutLocationController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['level' => 'required|in:divisions,districts,upazilas,areas,villages', 'parent' => 'nullable|integer|min:1']);
        $level = $data['level']; $parent = $data['parent'] ?? 0;
        if ($level === 'divisions') return response()->json(DB::table('divisions')->where('ecommerce_active', 1)->orderBy('name')->get(['id', 'name']));
        if ($level === 'districts') return response()->json(DB::table('districts')->where('division_id', $parent)->where('ecommerce_active', 1)->orderBy('name')->get(['id', 'name']));
        if ($level === 'upazilas') return response()->json(DB::table('upazilas')->where('district_id', $parent)->where('ecommerce_active', 1)->orderBy('name')->get(['id', 'name', 'delivery_charge']));
        if ($level === 'villages') return response()->json(DB::table('villages')->where('union_id', $parent)->orderBy('name')->get(['id', 'name']));
        $upazila = DB::table('upazilas')->where('id', $parent)->where('ecommerce_active', 1)->first();
        abort_unless($upazila, 422);
        $unions = DB::table('unions')->where('upazila_id', $parent)->orderBy('name')->get(['id', 'name'])->map(fn ($row) => ['value' => 'union_'.$row->id, 'name' => $row->name.' (Union)']);
        $towns = DB::table('pourashavas')->where('district_id', $upazila->district_id)->where('ecommerce_active', 1)->orderBy('name')->get(['id', 'name', 'delivery_charge'])->map(fn ($row) => ['value' => 'pourashava_'.$row->id, 'name' => $row->name.' (Pourashava)', 'delivery_charge' => $row->delivery_charge]);
        return response()->json($unions->concat($towns)->values());
    }
}
