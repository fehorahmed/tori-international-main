@extends('layouts.app')
@section('title', !empty($creatingAgent) ? 'Agent Create' : 'Member Create')
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-default">
                <div class="card-header">
                    <h3 class="card-title">{{ !empty($creatingAgent) ? 'Agent Information' : 'Member Information' }}</h3>
                </div>
                <form enctype="multipart/form-data" action="{{ route(!empty($creatingAgent) ? 'card-management.agents.store' : 'shomriddhi-advance.members.store') }}" class="form-horizontal" method="post">
                    @csrf
                    <div class="card-body">
                        <h6 class="mt-2 mb-4 border-bottom pb-2 font-weight-bold text-primary">
                            <i class="fas fa-user-circle mr-2"></i>Personal Information
                        </h6>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group {{ $errors->has('shomriddhi_group_id') ? 'has-error' :'' }}">
                                    <label for="shomriddhi_group_id">Select Group <span class="text-danger">*</span></label>
                                    <select name="shomriddhi_group_id" id="shomriddhi_group_id" class="form-control select2">
                                        <option value="">Select Group</option>
                                        @foreach($groups as $group)
                                            <option {{ old('shomriddhi_group_id') == $group->id ? 'selected' : '' }} value="{{ $group->id }}">{{ $group->code }} - {{ $group->name_en }}</option>
                                        @endforeach
                                    </select>
                                    @error('shomriddhi_group_id')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('name') ? 'has-error' :'' }}">
                                    <label for="name">Name <span class="text-danger">*</span></label>
                                    <input type="text" value="{{ old('name') }}" name="name" class="form-control" id="name" placeholder="Enter Name">
                                    @error('name')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('mobile_no') ? 'has-error' :'' }}">
                                    <label for="mobile_no">Mobile No. <span class="text-danger">*</span></label>
                                    <input type="text" value="{{ old('mobile_no') }}" name="mobile_no" class="form-control" id="mobile_no" placeholder="Enter Mobile No.">
                                    @error('mobile_no')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('email') ? 'has-error' :'' }}">
                                    <label for="email">Email</label>
                                    <input type="email" value="{{ old('email') }}" name="email" class="form-control" id="email" placeholder="Enter Email">
                                    @error('email')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nid_number') ? 'has-error' :'' }}">
                                    <label for="nid_number">NID Number</label>
                                    <input type="text" value="{{ old('nid_number') }}" name="nid_number" class="form-control" id="nid_number" placeholder="Enter NID Number">
                                    @error('nid_number')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('father_name') ? 'has-error' :'' }}">
                                    <label for="father_name">Father Name</label>
                                    <input type="text" value="{{ old('father_name') }}" name="father_name" class="form-control" id="father_name" placeholder="Enter Father Name">
                                    @error('father_name')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('mother_name') ? 'has-error' :'' }}">
                                    <label for="mother_name">Mother Name</label>
                                    <input type="text" value="{{ old('mother_name') }}" name="mother_name" class="form-control" id="mother_name" placeholder="Enter Mother Name">
                                    @error('mother_name')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('spouse_name') ? 'has-error' :'' }}">
                                    <label for="spouse_name">Spouse Name</label>
                                    <input type="text" value="{{ old('spouse_name') }}" name="spouse_name" class="form-control" id="spouse_name" placeholder="Enter Spouse Name">
                                    @error('spouse_name')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('gender') ? 'has-error' :'' }}">
                                    <label for="gender">Gender</label>
                                    <select name="gender" id="gender" class="form-control">
                                        <option value="">Select Gender</option>
                                        <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                                        <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                                        <option value="Other" {{ old('gender') == 'Other' ? 'selected' : '' }}>Other</option>
                                    </select>
                                    @error('gender')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('dob') ? 'has-error' :'' }}">
                                    <label for="dob">Date of Birth</label>
                                    <input type="text" value="{{ old('dob') }}" name="dob" class="form-control date-picker" id="dob" placeholder="DD-MM-YYYY">
                                    @error('dob')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('blood_group') ? 'has-error' :'' }}">
                                    <label for="blood_group">Blood Group</label>
                                    <select name="blood_group" id="blood_group" class="form-control">
                                        <option value="">Select Blood Group</option>
                                        <option value="A+" {{ old('blood_group') == 'A+' ? 'selected' : '' }}>A+</option>
                                        <option value="A-" {{ old('blood_group') == 'A-' ? 'selected' : '' }}>A-</option>
                                        <option value="B+" {{ old('blood_group') == 'B+' ? 'selected' : '' }}>B+</option>
                                        <option value="B-" {{ old('blood_group') == 'B-' ? 'selected' : '' }}>B-</option>
                                        <option value="AB+" {{ old('blood_group') == 'AB+' ? 'selected' : '' }}>AB+</option>
                                        <option value="AB-" {{ old('blood_group') == 'AB-' ? 'selected' : '' }}>AB-</option>
                                        <option value="O+" {{ old('blood_group') == 'O+' ? 'selected' : '' }}>O+</option>
                                        <option value="O-" {{ old('blood_group') == 'O-' ? 'selected' : '' }}>O-</option>
                                    </select>
                                    @error('blood_group')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <h6 class="mt-4 mb-4 border-bottom pb-2 font-weight-bold text-info">
                            <i class="fas fa-map-marker-alt mr-2"></i>Address Information
                        </h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('division') ? 'has-error' :'' }}">
                                    <label for="division">Division <span class="text-danger">*</span></label>
                                    <select name="division" id="division" class="form-control select2">
                                        <option value="">Select Division</option>
                                        @foreach($divisions as $division)
                                            <option {{ old('division') == $division->id ? 'selected' : '' }} value="{{ $division->id }}">{{ $division->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('division')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('district') ? 'has-error' :'' }}">
                                    <label for="district">District <span class="text-danger">*</span></label>
                                    <select name="district" id="district" class="form-control select2">
                                        <option value="">Select District</option>
                                    </select>
                                    @error('district')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('upazila') ? 'has-error' :'' }}">
                                    <label for="upazila">Upazila <span class="text-danger">*</span></label>
                                    <select name="upazila" id="upazila" class="form-control select2">
                                        <option value="">Select Upazila</option>
                                    </select>
                                    @error('upazila')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('union') ? 'has-error' :'' }}">
                                    <label for="union">Pourashava/Union</label>
                                    <select name="union" id="union" class="form-control select2">
                                        <option value="">Select Pourashava/Union</option>
                                    </select>
                                    @error('union')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('village_id') ? 'has-error' :'' }}">
                                    <label for="village_id">Village/Road</label>
                                    <select name="village_id" id="village_id" class="form-control select2" data-selected="{{ old('village_id') }}">
                                        <option value="">Select Village</option>
                                    </select>
                                    @error('village_id')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('image') ? 'has-error' :'' }}">
                                    <label for="image">Member Image</label>
                                    <input type="file" name="image" class="form-control" id="image">
                                    @error('image')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        @if(!empty($creatingAgent))
                        <h6 class="mt-4 mb-4 border-bottom pb-2 font-weight-bold text-info"><i class="fas fa-store mr-2"></i>Business Information</h6>
                        <div class="row">
                            @foreach(['shop_name' => 'Shop Name', 'trade_licence' => 'Trade Licence Number'] as $key => $label)
                            <div class="col-md-6"><div class="form-group"><label for="{{ $key }}">{{ $label }}</label><input type="text" name="{{ $key }}" id="{{ $key }}" value="{{ old($key) }}" class="form-control" maxlength="255">@error($key)<span class="text-danger">{{ $message }}</span>@enderror</div></div>
                            @endforeach
                        </div>
                        <h6 class="mt-4 mb-4 border-bottom pb-2 font-weight-bold text-info"><i class="fas fa-map-marker-alt mr-2"></i>Business Address Information</h6>
                        <div class="row">
                            @foreach(['business_division' => 'Division', 'business_district' => 'District', 'business_upazila' => 'Upazila', 'business_union' => 'Pourashava/Union', 'business_village' => 'Village/Road'] as $key => $label)
                            <div class="col-md-6"><div class="form-group"><label for="{{ $key }}">{{ $label }}</label><select name="{{ $key }}" id="{{ $key }}" class="form-control select2"><option value="">Select {{ $label }}</option>@if($key === 'business_division') @foreach($divisions as $division)<option value="{{ $division->id }}" @selected(old($key) == $division->id)>{{ $division->name }}</option>@endforeach @endif</select>@error($key)<span class="text-danger">{{ $message }}</span>@enderror</div></div>
                            @endforeach
                            <div class="col-md-12"><div class="form-group"><label for="trade_licence_document">Trade Licence Document (PDF, JPG, PNG; max 5 MB)</label><input type="file" name="trade_licence_document" id="trade_licence_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">@error('trade_licence_document')<span class="text-danger">{{ $message }}</span>@enderror</div></div>
                            <div class="col-md-12"><div class="form-group"><label for="business_address">Detailed Business Address</label><textarea name="business_address" id="business_address" class="form-control" maxlength="1000">{{ old('business_address') }}</textarea>@error('business_address')<span class="text-danger">{{ $message }}</span>@enderror</div></div>
                        </div>
                        @endif

                        <h6 class="mt-4 mb-4 border-bottom pb-2 font-weight-bold text-warning">
                            <i class="fas fa-users mr-2"></i>Nominee Information
                        </h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_name') ? 'has-error' :'' }}">
                                    <label for="nominee_name">Nominee Name</label>
                                    <input type="text" value="{{ old('nominee_name') }}" name="nominee_name" class="form-control" id="nominee_name" placeholder="Enter Nominee Name">
                                    @error('nominee_name')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_relation') ? 'has-error' :'' }}">
                                    <label for="nominee_relation">Relation with Member</label>
                                    <input type="text" value="{{ old('nominee_relation') }}" name="nominee_relation" class="form-control" id="nominee_relation" placeholder="E.g. Son, Wife, Brother">
                                    @error('nominee_relation')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_nid') ? 'has-error' :'' }}">
                                    <label for="nominee_nid">Nominee NID Number</label>
                                    <input type="text" value="{{ old('nominee_nid') }}" name="nominee_nid" class="form-control" id="nominee_nid" placeholder="Enter Nominee NID">
                                    @error('nominee_nid')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_phone') ? 'has-error' :'' }}">
                                    <label for="nominee_phone">Nominee Phone Number</label>
                                    <input type="text" value="{{ old('nominee_phone') }}" name="nominee_phone" class="form-control" id="nominee_phone" placeholder="Enter Nominee Phone">
                                    @error('nominee_phone')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_image') ? 'has-error' :'' }}">
                                    <label for="nominee_image">Nominee Image</label>
                                    <input type="file" name="nominee_image" class="form-control" id="nominee_image">
                                    @error('nominee_image')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_division') ? 'has-error' :'' }}">
                                    <label for="nominee_division">Division <span class="text-danger">*</span></label>
                                    <select name="nominee_division" id="nominee_division" class="form-control select2">
                                        <option value="">Select Division</option>
                                        @foreach($divisions as $division)
                                            <option {{ old('nominee_division') == $division->id ? 'selected' : '' }} value="{{ $division->id }}">{{ $division->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('nominee_division')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_district') ? 'has-error' :'' }}">
                                    <label for="nominee_district">District <span class="text-danger">*</span></label>
                                    <select name="nominee_district" id="nominee_district" class="form-control select2">
                                        <option value="">Select District</option>
                                    </select>
                                    @error('nominee_district')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_upazila') ? 'has-error' :'' }}">
                                    <label for="nominee_upazila">Upazila <span class="text-danger">*</span></label>
                                    <select name="nominee_upazila" id="nominee_upazila" class="form-control select2">
                                        <option value="">Select Upazila</option>
                                    </select>
                                    @error('nominee_upazila')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_union') ? 'has-error' :'' }}">
                                    <label for="nominee_union">Pourashava/Union</label>
                                    <select name="nominee_union" id="nominee_union" class="form-control select2">
                                        <option value="">Select Pourashava/Union</option>
                                    </select>
                                    @error('nominee_union')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group {{ $errors->has('nominee_village_id') ? 'has-error' :'' }}">
                                    <label for="nominee_village_id">Village/Road</label>
                                    <select name="nominee_village_id" id="nominee_village_id" class="form-control select2" data-selected="{{ old('nominee_village_id') }}">
                                        <option value="">Select Village</option>
                                    </select>
                                    @error('nominee_village_id')
                                    <span class="help-block text-danger">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-primary bg-gradient-primary btn-sm" id="btnPreview">Save</button>
                        <button type="submit" class="btn btn-info bg-gradient-info btn-sm d-none" id="btnRealSubmit">Save</button>
                        <a href="{{ route(!empty($creatingAgent) ? 'card-management.agents.index' : 'shomriddhi-advance.members.index') }}" class="btn btn-danger bg-gradient-danger btn-sm float-right">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Form Preview Modal -->
    <div class="modal fade" id="previewFormModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content shadow-lg border-0" style="border-radius: 12px;">
                <div class="modal-header bg-gradient-primary">
                    <h5 class="modal-title text-white"><i class="fa fa-user-check"></i> Member Profile Preview</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0">
                    <div class="p-4 text-center bg-light border-bottom">
                        <div class="d-inline-flex justify-content-center align-items-center rounded-circle bg-white shadow-sm mb-3" style="width: 80px; height: 80px;">
                            <i class="fa fa-user fa-3x text-primary"></i>
                        </div>
                        <h4 class="font-weight-bold mb-1" id="p_name_header"></h4>
                        <p class="text-muted mb-2"><i class="fa fa-phone-alt"></i> <span id="p_mobile_header"></span></p>
                        <span id="p_status" class="badge px-3 py-1" style="font-size: 13px; font-weight: 500;"></span>
                    </div>
                    
                    <div class="p-4">
                        <h6 class="text-uppercase text-primary font-weight-bold mb-3" style="font-size: 13px; letter-spacing: 1px;"><i class="fa fa-info-circle mr-1"></i> Basic Information</h6>
                        <table class="table table-sm table-borderless mb-4" style="font-size: 14px;">
                            <tr>
                                <td width="35%" class="text-muted">Full Name</td>
                                <td width="65%" class="font-weight-bold text-dark" id="p_name"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Mobile No.</td>
                                <td class="font-weight-bold text-dark" id="p_mobile_no"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Email Address</td>
                                <td class="font-weight-bold text-dark" id="p_email"></td>
                            </tr>
                        </table>

                        <h6 class="text-uppercase text-primary font-weight-bold mb-3" style="font-size: 13px; letter-spacing: 1px;"><i class="fa fa-map-marker-alt mr-1"></i> Address Information</h6>
                        <table class="table table-sm table-borderless mb-0" style="font-size: 14px;">
                            <tr>
                                <td width="35%" class="text-muted">Division</td>
                                <td width="65%" class="font-weight-bold text-dark" id="p_division"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">District</td>
                                <td class="font-weight-bold text-dark" id="p_district"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Upazila</td>
                                <td class="font-weight-bold text-dark" id="p_upazila"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Union/Pourashava</td>
                                <td class="font-weight-bold text-dark" id="p_union"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Village/Road</td>
                                <td class="font-weight-bold text-dark" id="p_village"></td>
                            </tr>
                        </table>

                        <h6 class="text-uppercase text-primary font-weight-bold mb-3 mt-4" style="font-size: 13px; letter-spacing: 1px;"><i class="fa fa-users mr-1"></i> Nominee Information</h6>
                        <table class="table table-sm table-borderless mb-0" style="font-size: 14px;">
                            <tr>
                                <td width="35%" class="text-muted">Nominee Name</td>
                                <td width="65%" class="font-weight-bold text-dark" id="p_nominee_name"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Relation</td>
                                <td class="font-weight-bold text-dark" id="p_nominee_relation"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">NID Number</td>
                                <td class="font-weight-bold text-dark" id="p_nominee_nid"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Phone</td>
                                <td class="font-weight-bold text-dark" id="p_nominee_phone"></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Address</td>
                                <td class="font-weight-bold text-dark" id="p_nominee_address"></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-outline-danger btn-sm" data-dismiss="modal"><i class="fa fa-edit"></i> Edit Data</button>
                    <button type="button" class="btn btn-success bg-gradient-success btn-sm font-weight-bold px-4" id="btnConfirmSave"><i class="fa fa-check-circle"></i> Confirm & Save</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(function () {
            var oldDistrict = "{{ old('district') }}";
            var oldUpazila = "{{ old('upazila') }}";
            var oldUnion = "{{ old('union') }}";

            @if(!empty($creatingAgent))
            const savedBusiness = @json(old());
            async function loadBusiness(target, url, params, saved, prefix = '') {
                const items = await $.get(url, params);
                items.forEach(item => $(target).append(new Option(item.name, prefix + item.id)));
                if (saved) $(target).val(saved).trigger('change');
            }
            $('#business_division').on('change', async function () {
                $('#business_district, #business_upazila, #business_union, #business_village').each(function(){ $(this).find('option:not(:first)').remove(); });
                if (this.value) await loadBusiness('#business_district', @json(route('get_districts')), {divisionId:this.value}, savedBusiness.business_district);
                savedBusiness.business_district = null;
            });
            $('#business_district').on('change', async function () {
                $('#business_upazila, #business_union, #business_village').each(function(){ $(this).find('option:not(:first)').remove(); });
                if (this.value) await loadBusiness('#business_upazila', @json(route('get_upazilas')), {districtId:this.value}, savedBusiness.business_upazila);
                savedBusiness.business_upazila = null;
            });
            $('#business_upazila').on('change', async function () {
                $('#business_union, #business_village').each(function(){ $(this).find('option:not(:first)').remove(); });
                if (this.value) {
                    await loadBusiness('#business_union', @json(route('get_pourashavas')), {districtId:$('#business_district').val()}, null, 'pourashava_');
                    await loadBusiness('#business_union', @json(route('get_unions')), {upazilaId:this.value}, savedBusiness.business_union, 'union_');
                    savedBusiness.business_union = null;
                }
            });
            $('#business_union').on('change', async function () {
                $('#business_village').find('option:not(:first)').remove();
                if (this.value && this.value.startsWith('union_')) await loadBusiness('#business_village', @json(route('get_villages')), {unionId:this.value.slice(6)}, savedBusiness.business_village);
                savedBusiness.business_village = null;
            });
            if ($('#business_division').val()) $('#business_division').trigger('change');
            @endif

            $('#division').change(function () {
                let divisionId = $(this).val();
                $('#district').html('<option value="">Select District</option>');
                $('#upazila').html('<option value="">Select Upazila</option>');
                $('#union').html('<option value="">Select Pourashava/Union</option>');

                if (divisionId != '') {
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_districts') }}",
                        data: { divisionId: divisionId }
                    }).done(function( data ) {
                        $.each(data, function( index, item ) {
                            let selected = (item.id == oldDistrict) ? 'selected' : '';
                            $('#district').append('<option value="'+item.id+'" '+selected+'>'+item.name+'</option>');
                        });
                        if ($('#district').val() != '') {
                            $('#district').trigger('change');
                        }
                    });
                }
            });

            $('#district').change(function () {
                let districtId = $(this).val();
                $('#upazila').html('<option value="">Select Upazila</option>');
                $('#union').html('<option value="">Select Pourashava/Union</option>');

                if (districtId != '') {
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_upazilas') }}",
                        data: { districtId: districtId }
                    }).done(function( data ) {
                        $.each(data, function( index, item ) {
                            let selected = (item.id == oldUpazila) ? 'selected' : '';
                            $('#upazila').append('<option value="'+item.id+'" '+selected+'>'+item.name+'</option>');
                        });
                        if ($('#upazila').val() != '') {
                            $('#upazila').trigger('change');
                        }
                    });
                }
            });

            $('#upazila').change(function () {
                let upazilaId = $(this).val();
                let districtId = $('#district').val();
                $('#union').html('<option value="">Select Pourashava/Union</option>');

                if (districtId != '') {
                    // Load Pourashavas
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_pourashavas') }}",
                        data: { districtId: districtId }
                    }).done(function( data ) {
                        $.each(data, function( index, item ) {
                            let selected = ('pourashava_'+item.id == oldUnion) ? 'selected' : '';
                            $('#union').append('<option value="pourashava_'+item.id+'" '+selected+'>'+item.name+' (P)</option>');
                        });

                        // Then load Unions
                        if (upazilaId != '') {
                            $.ajax({
                                method: "GET",
                                url: "{{ route('get_unions') }}",
                                data: { upazilaId: upazilaId }
                            }).done(function( data ) {
                                $.each(data, function( index, item ) {
                                    let selected = ('union_'+item.id == oldUnion) ? 'selected' : '';
                                    $('#union').append('<option value="union_'+item.id+'" '+selected+'>'+item.name+' (U)</option>');
                                });
                            });
                        }
                    });
                }
            });

            $('#union').change(function () {
                let val = $(this).val();
                let targetEl = $('#village_id');
                targetEl.html('<option value="">Select Village</option>');
                
                if (val) {
                    let data = {};
                    if (val.includes('union_')) {
                        data.unionId = val.replace('union_', '');
                    } else if (val.includes('pourashava_')) {
                        data.pourashavaId = val.replace('pourashava_', '');
                    }
                    
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_villages') }}",
                        data: data
                    }).done(function (response) {
                        $.each(response, function (index, item) {
                            targetEl.append('<option value="' + item.id + '">' + item.name + '</option>');
                        });
                        let oldVillage = targetEl.data('selected');
                        if (oldVillage) {
                            targetEl.val(oldVillage).trigger('change');
                        }
                    });
                }
            });

            if ($('#division').val() != '') {
                $('#division').trigger('change');
            }

            // Nominee JS logic
            var oldNomineeDistrict = "{{ old('nominee_district') }}";
            var oldNomineeUpazila = "{{ old('nominee_upazila') }}";
            var oldNomineeUnion = "{{ old('nominee_union') }}";

            $('#nominee_division').change(function () {
                let divisionId = $(this).val();
                $('#nominee_district').html('<option value="">Select District</option>');
                $('#nominee_upazila').html('<option value="">Select Upazila</option>');
                $('#nominee_union').html('<option value="">Select Pourashava/Union</option>');

                if (divisionId != '') {
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_districts') }}",
                        data: { divisionId: divisionId }
                    }).done(function( data ) {
                        $.each(data, function( index, item ) {
                            let selected = (item.id == oldNomineeDistrict) ? 'selected' : '';
                            $('#nominee_district').append('<option value="'+item.id+'" '+selected+'>'+item.name+'</option>');
                        });
                        if ($('#nominee_district').val() != '') {
                            $('#nominee_district').trigger('change');
                        }
                    });
                }
            });

            $('#nominee_district').change(function () {
                let districtId = $(this).val();
                $('#nominee_upazila').html('<option value="">Select Upazila</option>');
                $('#nominee_union').html('<option value="">Select Pourashava/Union</option>');

                if (districtId != '') {
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_upazilas') }}",
                        data: { districtId: districtId }
                    }).done(function( data ) {
                        $.each(data, function( index, item ) {
                            let selected = (item.id == oldNomineeUpazila) ? 'selected' : '';
                            $('#nominee_upazila').append('<option value="'+item.id+'" '+selected+'>'+item.name+'</option>');
                        });
                        if ($('#nominee_upazila').val() != '') {
                            $('#nominee_upazila').trigger('change');
                        }
                    });
                }
            });

            $('#nominee_upazila').change(function () {
                let upazilaId = $(this).val();
                let districtId = $('#nominee_district').val();
                $('#nominee_union').html('<option value="">Select Pourashava/Union</option>');

                if (districtId != '') {
                    // Load Pourashavas
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_pourashavas') }}",
                        data: { districtId: districtId }
                    }).done(function( data ) {
                        $.each(data, function( index, item ) {
                            let selected = ('pourashava_'+item.id == oldNomineeUnion) ? 'selected' : '';
                            $('#nominee_union').append('<option value="pourashava_'+item.id+'" '+selected+'>'+item.name+' (P)</option>');
                        });

                        // Then load Unions
                        if (upazilaId != '') {
                            $.ajax({
                                method: "GET",
                                url: "{{ route('get_unions') }}",
                                data: { upazilaId: upazilaId }
                            }).done(function( data ) {
                                $.each(data, function( index, item ) {
                                    let selected = ('union_'+item.id == oldNomineeUnion) ? 'selected' : '';
                                    $('#nominee_union').append('<option value="union_'+item.id+'" '+selected+'>'+item.name+' (U)</option>');
                                });
                            });
                        }
                    });
                }
            });

            $('#nominee_union').change(function () {
                let val = $(this).val();
                let targetEl = $('#nominee_village_id');
                targetEl.html('<option value="">Select Village</option>');
                
                if (val) {
                    let data = {};
                    if (val.includes('union_')) {
                        data.unionId = val.replace('union_', '');
                    } else if (val.includes('pourashava_')) {
                        data.pourashavaId = val.replace('pourashava_', '');
                    }
                    
                    $.ajax({
                        method: "GET",
                        url: "{{ route('get_villages') }}",
                        data: data
                    }).done(function (response) {
                        $.each(response, function (index, item) {
                            targetEl.append('<option value="' + item.id + '">' + item.name + '</option>');
                        });
                        let oldVillage = targetEl.data('selected');
                        if (oldVillage) {
                            targetEl.val(oldVillage).trigger('change');
                        }
                    });
                }
            });

            if ($('#nominee_division').val() != '') {
                $('#nominee_division').trigger('change');
            }

            $('#btnPreview').click(function() {
                let group = $('#shomriddhi_group_id').val();
                let name = $('#name').val();
                let mobile = $('#mobile_no').val();
                let div = $('#division').val();
                let dist = $('#district').val();
                let upz = $('#upazila').val();

                if (!group || !name || !mobile || !div || !dist || !upz) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Incomplete Data',
                        text: 'Please fill all the required fields (*).',
                    });
                    return;
                }
                
                $('#p_name_header').text(name);
                $('#p_mobile_header').text(mobile);
                
                $('#p_name').text(name);
                $('#p_mobile_no').text(mobile);
                $('#p_email').text($('#email').val() || 'N/A');
                
                $('#p_division').text($('#division option:selected').text());
                $('#p_district').text($('#district option:selected').text());
                $('#p_upazila').text($('#upazila option:selected').text());
                $('#p_union').text($('#union').val() ? $('#union option:selected').text() : 'N/A');
                $('#p_village').text($('#village_id').val() ? $('#village_id option:selected').text() : 'N/A');
                
                let status = $('input[name="status"]:checked').val();
                if(status == '1') {
                    $('#p_status').removeClass('badge-danger').addClass('badge-success').text('Status: Active');
                } else {
                    $('#p_status').removeClass('badge-success').addClass('badge-danger').text('Status: Inactive');
                }

                // Nominee logic
                $('#p_nominee_name').text($('#nominee_name').val() || '—');
                $('#p_nominee_relation').text($('#nominee_relation').val() || '—');
                $('#p_nominee_nid').text($('#nominee_nid').val() || '—');
                $('#p_nominee_phone').text($('#nominee_phone').val() || '—');

                let n_addr = [];
                if ($('#nominee_village_id').val()) n_addr.push($('#nominee_village_id option:selected').text());
                if ($('#nominee_union').val()) n_addr.push($('#nominee_union option:selected').text());
                if ($('#nominee_upazila').val()) n_addr.push($('#nominee_upazila option:selected').text());
                if ($('#nominee_district').val()) n_addr.push($('#nominee_district option:selected').text());
                if ($('#nominee_division').val()) n_addr.push($('#nominee_division option:selected').text());

                $('#p_nominee_address').text(n_addr.length > 0 ? n_addr.join(', ') : '—');
                
                $('#previewFormModal').modal('show');
            });
            
            $('#btnConfirmSave').click(function() {
                $(this).html('<i class="fa fa-spinner fa-spin"></i> Saving...').prop('disabled', true);
                $('#previewFormModal').modal('hide');
                $('#btnRealSubmit').click();
            });
        });
    </script>
@endsection
