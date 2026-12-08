<?php

namespace App\Http\Controllers\CardManagement;

use App\Http\Controllers\Controller;
use App\Models\MembershipAgent;
use App\Models\MembershipAgentTransaction;
use App\Models\Supplier;
use App\Services\Membership\KycEligibilityService;
use App\Services\Membership\RecipientService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgentController extends Controller
{
    private function admin(): void
    {
        abort_unless(auth()->user()->role === 'Admin', 403);
    }

    public function index(Request $r)
    {
        $this->admin();
        if ($r->ajax()) {
            $r->validate(['search.value' => 'nullable|string|max:100']);
            $q = MembershipAgent::select('membership_agents.*')->with('customer')->whereHas('customer', fn ($c) => $c->where('origin_sister_concern_id', auth()->user()->activeConcernId()));

            return \Yajra\DataTables\Facades\DataTables::eloquent($q)
                ->filter(function ($q) use ($r) {
                    $search = trim((string) $r->input('search.value', ''));
                    if ($search !== '') {
                        $q->where(function ($q) use ($search) {
                            $q->where('membership_agents.agent_code', 'like', '%'.$search.'%')
                                ->orWhere('membership_agents.status', 'like', '%'.$search.'%')
                                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$search.'%')
                                    ->orWhere('mobile_no', 'like', '%'.$search.'%')
                                    ->orWhere('member_no', 'like', '%'.$search.'%'));
                        });
                    }
                })
                ->addColumn('member_name', fn ($agent) => $agent->customer?->name)
                ->addColumn('member_no', fn ($agent) => $agent->customer?->member_no)
                ->addColumn('mobile_no', fn ($agent) => $agent->customer?->mobile_no)
                ->addColumn('action', fn ($agent) => view('card_management.agents.actions', compact('agent'))->render())
                ->removeColumn('customer')
                ->rawColumns(['action'])
                ->toJson();
        }
        $r->validate(['search' => 'nullable|string|max:100']);

        return view('card_management.agents.index');
    }

    public function create()
    {
        $this->admin();
        $divisions = \App\Models\Division::orderBy('name')->get();
        $groups = \App\Models\ShomriddhiAdvance\ShomriddhiGroup::where('status', 1)->orderBy('code')->get();
        return view('shomriddhi_advance.members.create', compact('divisions', 'groups'))->with('creatingAgent', true);
    }

    private function editableAgent(int $id): MembershipAgent
    {
        $this->admin();
        $agent = MembershipAgent::with('customer')->findOrFail($id);
        abort_unless($agent->customer && $agent->customer->type === 'Agent', 404);
        abort_unless($agent->customer->origin_sister_concern_id == auth()->user()->activeConcernId(), 403);
        return $agent;
    }

    public function edit(int $id)
    {
        $agent = $this->editableAgent($id);
        $divisions = \App\Models\Division::orderBy('name')->get();
        return view('card_management.agents.edit', compact('agent', 'divisions'));
    }

    public function update(Request $request, int $id)
    {
        $agent = $this->editableAgent($id);
        $customer = $agent->customer;
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'mobile_no' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('suppliers')->ignore($customer->id)],
            'email' => ['nullable', 'email', 'max:255', \Illuminate\Validation\Rule::unique('suppliers')->ignore($customer->id)],
            'father_name' => 'nullable|string|max:255', 'mother_name' => 'nullable|string|max:255',
            'spouse_name' => 'nullable|string|max:255', 'nid_number' => 'nullable|string|max:255',
            'shop_name' => 'nullable|string|max:255', 'trade_licence' => 'nullable|string|max:255',
            'business_division' => 'nullable|required_with:business_district,business_upazila,business_union,business_village|integer|exists:divisions,id',
            'business_district' => ['nullable', 'required_with:business_upazila,business_union,business_village', 'integer', \Illuminate\Validation\Rule::exists('districts', 'id')->where('division_id', $request->business_division)],
            'business_upazila' => ['nullable', 'required_with:business_union,business_village', 'integer', \Illuminate\Validation\Rule::exists('upazilas', 'id')->where('district_id', $request->business_district)],
            'business_union' => ['nullable', 'regex:/^(union|pourashava)_[0-9]+$/'],
            'business_village' => 'nullable|integer', 'business_address' => 'nullable|string|max:1000',
            'trade_licence_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $union = null;
        if ($request->filled('business_union')) {
            [$kind, $unionId] = explode('_', $request->business_union, 2);
            $union = $kind === 'union' ? \App\Models\Union::where('upazila_id', $request->business_upazila)->find($unionId)
                : \App\Models\Pourashava::where('district_id', $request->business_district)->find($unionId);
            if (!$union) throw ValidationException::withMessages(['business_union' => 'Select a valid union or pourashava.']);
        }
        $village = $request->filled('business_village') && $union && $kind === 'union'
            ? \App\Models\Village::where('union_id', $union->id)->find($request->business_village) : null;
        if ($request->filled('business_village') && !$village) throw ValidationException::withMessages(['business_village' => 'Select a valid village.']);
        $data['business_division'] = $request->filled('business_division') ? \App\Models\Division::findOrFail($request->business_division)->name : null;
        $data['business_district'] = $request->filled('business_district') ? \App\Models\District::findOrFail($request->business_district)->name : null;
        $data['business_upazila'] = $request->filled('business_upazila') ? \App\Models\Upazila::findOrFail($request->business_upazila)->name : null;
        $data['business_union'] = $union?->name;
        $data['business_village'] = $village?->name;
        unset($data['trade_licence_document']);
        $newDocument = null;
        try {
            if ($request->hasFile('trade_licence_document')) {
                $newDocument = $request->file('trade_licence_document')->store('agent-trade-licences', 'local');
                $data['trade_licence_document'] = $newDocument;
            }
            $oldDocument = $customer->trade_licence_document;
            DB::transaction(function () use ($customer, $data) {
                $customer->update($data);
                \App\Models\Account\AccountHead::where('supplier_id', $customer->id)->where('head_type', 'primary')->update(['name' => $customer->name.'(Client)']);
            });
            if ($newDocument && $oldDocument) \Illuminate\Support\Facades\Storage::disk('local')->delete($oldDocument);
        } catch (\Throwable $e) {
            if ($newDocument) \Illuminate\Support\Facades\Storage::disk('local')->delete($newDocument);
            throw $e;
        }
        return redirect()->route('card-management.agents.index')->with('success', 'Agent updated successfully.');
    }

    public function status(Request $r, int $id)
    {
        $this->admin();
        $r->validate(['status' => 'required|in:Active,Suspended,Removed']);
        $a = MembershipAgent::findOrFail($id);
        if ($a->customer?->type === 'Agent' && $r->status === 'Removed') {
            throw ValidationException::withMessages(['status' => 'Independent agents cannot be converted to members. Suspend the agent instead.']);
        }
        DB::transaction(function () use ($a, $r) {
            $member = Supplier::whereKey($a->customer_id)->lockForUpdate()->firstOrFail();
            abort_unless($member->origin_sister_concern_id == auth()->user()->activeConcernId(), 403);
            $a = MembershipAgent::whereKey($a->id)->lockForUpdate()->firstOrFail();
            abort_if($a->status === 'Removed' && $r->status === 'Suspended', 422, 'Make this member an agent before suspending.');
            if ($r->status === 'Active') {
                abort_unless($member->status == 1, 422);
                KycEligibilityService::ensureApproved($member);
                if (! $member->shomriddhiAccount || $member->shomriddhiAccount->status !== 'Active') {
                    throw ValidationException::withMessages([
                        'savings_account' => 'This agent needs an active Shomriddhi savings account before activation. Create or activate the account, then try again.',
                    ]);
                }
            }
            $a->update(['status' => $r->status] + ($r->status === 'Active' ? ['approved_by' => auth()->id(), 'approved_at' => now()] : []));
        }, 3);

        return back()->with('success', $r->status === 'Removed' ? 'Agent returned to regular member. Balance and history are unchanged.' : 'Agent status updated.');
    }

    public function tradeLicence(int $id)
    {
        $this->admin();
        $agent = MembershipAgent::with('customer')->findOrFail($id);
        abort_unless($agent->customer?->origin_sister_concern_id == auth()->user()->activeConcernId(), 403);
        $path = $agent->customer->trade_licence_document;
        abort_unless($path && \Illuminate\Support\Facades\Storage::disk('local')->exists($path), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->download($path);
    }

    public function qr(int $id)
    {
        $this->admin();
        $agent = MembershipAgent::with('customer')->findOrFail($id);
        abort_unless($agent->customer?->origin_sister_concern_id == auth()->user()->activeConcernId(), 403);
        abort_if($agent->status === 'Removed', 404);
        $writer = new Writer(new ImageRenderer(new RendererStyle(320), new SvgImageBackEnd));

        return response($writer->writeString($agent->agent_code), 200)->header('Content-Type', 'image/svg+xml')->header('Cache-Control', 'private, no-store');
    }

    public function transactions(Request $r)
    {
        $this->admin();
        $rules = ['type' => 'nullable|in:agent_cashin,agent_cashout', 'start_date' => 'nullable|date_format:Y-m-d', 'end_date' => 'nullable|date_format:Y-m-d',
            'agent_id' => 'nullable|integer|min:1', 'customer_id' => 'nullable|integer|min:1'];
        if ($r->filled('start_date')) {
            $rules['end_date'] .= '|after_or_equal:start_date';
        }
        if ($r->ajax()) {
            $rules['search.value'] = 'nullable|string|max:100';
        }
        $d = $r->validate($rules);
        $q = MembershipAgentTransaction::select('membership_agent_transactions.*')->with(['agent.customer', 'customer'])
            ->whereHas('agent.customer', fn ($c) => $c->where('origin_sister_concern_id', auth()->user()->activeConcernId()));
        if (! $r->ajax()) {
            // Include suspended/removed agents so their historical transactions remain filterable.
            $agents = MembershipAgent::with('customer')->whereHas('customer', fn ($c) => $c->where('origin_sister_concern_id', auth()->user()->activeConcernId()))
                ->orderBy('agent_code')->get();
            $customers = Supplier::withTrashed()->whereIn('id', (clone $q)->select('membership_agent_transactions.customer_id'))
                ->orderBy('name')->get(['id', 'name', 'member_no', 'mobile_no']);
            return view('card_management.agents.transactions', compact('agents', 'customers'));
        }
        if ($r->filled('agent_id')) {
            $q->where('membership_agent_transactions.agent_id', $r->integer('agent_id'));
        }
        if ($r->filled('customer_id')) {
            $q->where('membership_agent_transactions.customer_id', $r->integer('customer_id'));
        }
        if ($r->filled('type')) {
            $q->where('membership_agent_transactions.type', $d['type']);
        }
        if ($r->filled('start_date')) {
            $q->whereDate('completed_at', '>=', $d['start_date']);
        }
        if ($r->filled('end_date')) {
            $q->whereDate('completed_at', '<=', $d['end_date']);
        }

        return \Yajra\DataTables\Facades\DataTables::eloquent($q)
            ->filter(function ($q) use ($r) {
                $search = trim((string) $r->input('search.value', ''));
                if ($search !== '') {
                    $q->where(function ($q) use ($search) {
                        $q->where('reference', 'like', '%'.$search.'%')->orWhere('status', 'like', '%'.$search.'%')
                            ->orWhereHas('agent', fn ($a) => $a->where('agent_code', 'like', '%'.$search.'%'))
                            ->orWhereHas('agent.customer', fn ($c) => $c->where('name', 'like', '%'.$search.'%')->orWhere('member_no', 'like', '%'.$search.'%')->orWhere('mobile_no', 'like', '%'.$search.'%'))
                            ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$search.'%')->orWhere('member_no', 'like', '%'.$search.'%')->orWhere('mobile_no', 'like', '%'.$search.'%'));
                    });
                }
            })
            ->addColumn('type_label', fn ($record) => $record->type === 'agent_cashin' ? 'Member Cash-in' : 'Agent Cash-out')
            ->addColumn('agent_label', fn ($record) => ($record->agent?->customer?->name ?? '—').' / '.($record->agent?->agent_code ?? '—'))
            ->addColumn('customer_label', fn ($record) => ($record->customer?->name ?? '—').' / '.($record->customer?->member_no ?? '—'))
            ->only(['id', 'completed_at', 'reference', 'type_label', 'agent_label', 'customer_label', 'amount', 'customer_charge', 'agent_commission', 'status'])
            ->toJson();
    }
}
