<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeAdvanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->user()->can('employee_advance_create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', \Illuminate\Validation\Rule::exists('employees','id')->where('sister_concern_id', auth()->user()->activeConcernId())],
            'date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'note' => 'nullable|string',
        ];
    }
}
