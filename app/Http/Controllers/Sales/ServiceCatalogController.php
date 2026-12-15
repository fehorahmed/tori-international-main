<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\ServiceCatalogItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceCatalogController extends Controller
{
    public function index(Request $request)
    {
        $services = ServiceCatalogItem::visibleTo($request->user())
            ->with('branch')->orderBy('name')->paginate(25);

        return view('sales.service_catalog.index', compact('services'));
    }

    public function store(Request $request)
    {
        $branchId = $request->user()->activeConcernId();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', $this->uniqueName($branchId)],
        ]);

        ServiceCatalogItem::create($data + [
            'sister_concern_id' => $branchId,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Service added.');
    }

    public function update(Request $request, ServiceCatalogItem $serviceCatalog)
    {
        abort_unless((int) $serviceCatalog->sister_concern_id === (int) $request->user()->activeConcernId(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', $this->uniqueName($serviceCatalog->sister_concern_id)->ignore($serviceCatalog)],
            'is_active' => 'required|boolean',
        ]);
        $serviceCatalog->update($data);

        return back()->with('success', 'Service updated.');
    }

    private function uniqueName(int $branchId)
    {
        return Rule::unique('service_catalog_items', 'name')->where('sister_concern_id', $branchId);
    }
}
