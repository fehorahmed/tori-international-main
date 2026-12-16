<?php

use App\Enumeration\ReservedAccountGroup;
use App\Enumeration\ReservedAccountHead;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $groupId = DB::table('account_groups')
                ->where('reserved_id', ReservedAccountGroup::ADVANCES_PREPAYMENTS)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->value('id');

            if ($groupId === null) {
                // On fresh installs, the account seeder creates the group and head together.
                return;
            }

            $heads = DB::table('account_heads');
            $reservedId = ReservedAccountHead::EMPLOYEE_ADVANCE;

            if ((clone $heads)->where('reserved_id', $reservedId)->whereNull('deleted_at')->exists()) {
                return;
            }

            $existingHeadId = (clone $heads)
                ->where('name', 'Employee Advance')
                ->where('account_group_id', $groupId)
                ->where('nature', 'Debit')
                ->where('payment_mode', 0)
                ->whereNull('sister_concern_id')
                ->whereNull('supplier_id')
                ->whereNull('employee_id')
                ->where(function ($query) use ($reservedId) {
                    $query->where('reserved_id', $reservedId)
                        ->orWhere(function ($query) {
                            $query->whereNull('reserved_id')->whereNull('deleted_at');
                        });
                })
                ->orderByDesc('reserved_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->value('id');

            $systemHead = [
                'reserved_id' => $reservedId,
                'is_system' => 1,
                'is_editable' => 0,
                'status' => 1,
                'deleted_at' => null,
                'updated_at' => now(),
            ];

            if ($existingHeadId !== null) {
                (clone $heads)->where('id', $existingHeadId)->update($systemHead);

                return;
            }

            $code = 1011;
            while ((clone $heads)->where('code', $code)->exists()) {
                $code++;
            }

            $heads->insert($systemHead + [
                'account_group_id' => $groupId,
                'sister_concern_id' => null,
                'name' => 'Employee Advance',
                'code' => $code,
                'nature' => 'Debit',
                'payment_mode' => 0,
                'created_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        // Keep the system head: existing payroll transactions may reference it.
    }
};
