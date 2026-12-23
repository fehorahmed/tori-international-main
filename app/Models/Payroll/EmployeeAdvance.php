<?php

namespace App\Models\Payroll;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Hrm\Employee;
use App\Models\User;
use App\Models\BranchManagement\SisterConcern;

class EmployeeAdvance extends Model
{
    use SoftDeletes;
    
    protected $guarded = [];

    public function salaryDeductions(): HasMany
    {
        return $this->hasMany(SalaryProcessItem::class, 'employee_id', 'employee_id')
            ->where('salary_process_items.advance', '>', 0);
    }

    public function scopeWithSalaryDeduction(Builder $query): Builder
    {
        // Payroll stores a pooled employee balance, not the specific request it recovered.
        return $query->withExists(['salaryDeductions as has_salary_deduction' => function (Builder $deductions) {
            $deductions->where(function (Builder $dates) {
                $dates->whereNull('employee_advances.approved_at')
                    ->orWhereNull('salary_process_items.updated_at')
                    ->orWhereColumn('salary_process_items.updated_at', '>=', 'employee_advances.approved_at');
            });
        }]);
    }

    public function isUnposted(): bool
    {
        return in_array($this->status, ['Pending', 'Rejected'], true) && !$this->voucher_no;
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function sisterConcern()
    {
        return $this->belongsTo(SisterConcern::class);
    }
}
