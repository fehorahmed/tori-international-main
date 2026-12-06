<?php

namespace App\Http\Requests\Hrm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->hasPermissionTo('employee_create');
    }

    public function rules(): array
    {
        return [
            'name'               => 'required|max:255',
            'department'         => ['required', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'designation'        => ['required', Rule::exists('designations', 'id')->where('department_id', $this->input('department'))->whereNull('deleted_at')],
            'employee_status'    => ['required', Rule::exists('employee_statuses', 'id')],
            'mobile_no'          => [
                'required', 'string', 'regex:/^\+?[0-9]{7,15}$/', 'max:16',
                Rule::unique('employees', 'mobile_no'),
                Rule::unique('users', 'mobile_no'),
            ],
            'email'              => [
                'nullable', 'string', 'email:rfc,dns', 'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('employees', 'email'),
            ],
            'gender'             => 'required|in:1,2,3',
            'date_of_birth'      => 'required|date_format:d-m-Y|before:today',
            'marital_status'     => 'required|in:1,2,3,4',
            'blood_group'        => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'shift'              => ['required', Rule::exists('shifts', 'id')->whereNull('deleted_at')],
            'salary_structure_id'=> ['required', Rule::exists('salary_structures', 'id')->where('status', 1)],
            'gross_salary'       => 'required|numeric|min:0',
            'bank_name'          => 'nullable|max:255',
            'bank_account_no'    => 'nullable|max:255',
            'photo'              => 'nullable|mimes:jpg,jpeg,png|max:10048',
            'signature_photo'    => 'nullable|mimes:jpg,jpeg,png|max:10048',
            'nid'                => 'nullable|mimes:jpg,jpeg,png|max:10048',
            'cv'                 => 'nullable|mimes:pdf|max:10048',
            // Address fields
            'current_division'   => 'nullable',
            'current_district'   => 'nullable',
            'current_upazila'    => 'nullable',
            'current_union'      => 'nullable',
            'current_village_id' => 'nullable',
            'permanent_division'   => 'nullable',
            'permanent_district'   => 'nullable',
            'permanent_upazila'    => 'nullable',
            'permanent_union'      => 'nullable',
            'permanent_village_id' => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'id_no.required'         => 'Employee ID is required.',
            'id_no.unique'           => 'This Employee ID is already taken.',
            'name.required'          => 'Employee name is required.',
            'department.required'    => 'Please select a department.',
            'designation.required'   => 'Please select a designation.',
            'employee_status.required' => 'Please select an employee status.',
            'mobile_no.required'     => 'Mobile number is required.',
            'mobile_no.unique'       => 'This mobile number is already registered.',
            'shift.required'         => 'Please select a shift.',
            'gross_salary.required'  => 'Gross salary is required.',
        ];
    }
}
