@extends('layouts.app')
@section('title', 'Edit Agent')
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">Edit Agent — {{ $agent->agent_code }}</h3></div><div class="card-body">
@if($errors->any())<div class="alert alert-danger">Please check the highlighted information.</div>@endif
<form action="{{ route('card-management.agents.update', $agent->id) }}" method="post" enctype="multipart/form-data">@csrf @method('PUT')
<h5>Personal Information</h5><div class="row">
@foreach(['name'=>'Name','mobile_no'=>'Mobile Number','email'=>'Email','father_name'=>'Father Name','mother_name'=>'Mother Name','spouse_name'=>'Spouse Name','nid_number'=>'NID Number'] as $key => $label)
<div class="col-md-6"><div class="form-group"><label for="{{ $key }}">{{ $label }} @if(in_array($key,['name','mobile_no']))<span class="text-danger">*</span>@endif</label><input id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $agent->customer->$key) }}" class="form-control" maxlength="255" @if(in_array($key,['name','mobile_no'])) required @endif>@error($key)<span class="text-danger">{{ $message }}</span>@enderror</div></div>
@endforeach
</div><h5 class="mt-3">Business Information</h5><div class="row">
@foreach(['shop_name'=>'Shop Name','trade_licence'=>'Trade Licence Number'] as $key => $label)
<div class="col-md-6"><div class="form-group"><label>{{ $label }}</label><input name="{{ $key }}" value="{{ old($key, $agent->customer->$key) }}" class="form-control" maxlength="255">@error($key)<span class="text-danger">{{ $message }}</span>@enderror</div></div>
@endforeach
<div class="col-md-12"><div class="form-group"><label>Replace Trade Licence Document (PDF, JPG, PNG; max 5 MB)</label><input type="file" name="trade_licence_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">@if($agent->customer->trade_licence_document)<a href="{{ route('card-management.agents.trade-licence',$agent->id) }}">Download current document</a>@endif @error('trade_licence_document')<span class="text-danger">{{ $message }}</span>@enderror</div></div>
</div><h5 class="mt-3">Business Address Information</h5><div class="row">
@foreach(['business_division'=>'Division','business_district'=>'District','business_upazila'=>'Upazila','business_union'=>'Pourashava/Union','business_village'=>'Village/Road'] as $key => $label)
<div class="col-md-6"><div class="form-group"><label for="{{ $key }}">{{ $label }}</label><select name="{{ $key }}" id="{{ $key }}" class="form-control"><option value="">Select {{ $label }}</option>@if($key === 'business_division') @foreach($divisions as $division)<option value="{{ $division->id }}" @selected(old($key) ? old($key) == $division->id : $agent->customer->business_division === $division->name)>{{ $division->name }}</option>@endforeach @endif</select>@error($key)<span class="text-danger">{{ $message }}</span>@enderror</div></div>
@endforeach
<div class="col-md-12"><label>Detailed Business Address</label><textarea name="business_address" class="form-control" maxlength="1000">{{ old('business_address', $agent->customer->business_address) }}</textarea>@error('business_address')<span class="text-danger">{{ $message }}</span>@enderror</div></div>
<div class="mt-3"><button class="btn btn-primary">Save Changes</button> <a class="btn btn-secondary" href="{{ route('card-management.agents.index') }}">Cancel</a></div></form></div></div>
@endsection
@section('script')
<script>
$(function(){
 const saved = @json(old());
 const names = {business_district: @json($agent->customer->business_district), business_upazila: @json($agent->customer->business_upazila), business_union: @json($agent->customer->business_union), business_village: @json($agent->customer->business_village)};
 let initializing = true;
 const clear = ids => ids.forEach(id => $(id).find('option:not(:first)').remove());
 async function add(id, url, data, key, prefix = '') {
   const rows = await $.get(url, data); rows.forEach(x => $(id).append(new Option(x.name, prefix+x.id)));
   if (initializing) {const wanted = saved[key]; if (wanted) $(id).val(wanted); else if (names[key]) {const opt = [...$(id)[0].options].find(o => o.text === names[key] || o.text.startsWith(names[key]+' (')); if(opt) $(id).val(opt.value);}}
 }
 async function villages(){clear(['#business_village']);let v=$('#business_union').val();if(v && v.startsWith('union_')) await add('#business_village', @json(route('get_villages')), {unionId:v.slice(6)}, 'business_village');}
 async function unions(){clear(['#business_union','#business_village']);if($('#business_upazila').val()){await add('#business_union', @json(route('get_pourashavas')), {districtId:$('#business_district').val()}, 'business_union', 'pourashava_'); await add('#business_union', @json(route('get_unions')), {upazilaId:$('#business_upazila').val()}, 'business_union', 'union_');await villages();}}
 async function upazilas(){clear(['#business_upazila','#business_union','#business_village']);if($('#business_district').val()){await add('#business_upazila', @json(route('get_upazilas')), {districtId:$('#business_district').val()}, 'business_upazila');await unions();}}
 async function districts(){clear(['#business_district','#business_upazila','#business_union','#business_village']);if($('#business_division').val()){await add('#business_district', @json(route('get_districts')), {divisionId:$('#business_division').val()}, 'business_district');await upazilas();}}
 $('#business_division').on('change',districts);$('#business_district').on('change',upazilas);$('#business_upazila').on('change',unions);$('#business_union').on('change',villages);
 districts().then(()=>{initializing=false;}).catch(()=>{initializing=false;alert('Unable to load business address options.');});
});
</script>
@endsection
