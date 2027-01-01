<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Model;
use App\Support\ApplicationDate;

class SalesInstallmentPlan extends Model
{
    protected $guarded = [];

    protected $casts = ['first_due_date' => 'immutable_date'];

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrder::class);
    }

    public function receipts()
    {
        return $this->hasMany(SalesInstallmentReceipt::class);
    }

    public static function toMinor(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function calculateCharge(int $principal, int $basisPoints): int
    {
        return intdiv($principal * $basisPoints + 5000, 10000);
    }

    public function outstandingMinor(): int
    {
        return $this->principal_minor + $this->charge_minor - $this->collected_minor;
    }

    public function schedule(): array
    {
        $total = $this->principal_minor + $this->charge_minor;
        $regularAmount = intdiv($total, $this->installment_count);
        $unallocated = $this->collected_minor;
        $today = ApplicationDate::today();
        $rows = [];

        for ($offset = 0; $offset < $this->installment_count; $offset++) {
            $date = $this->frequency === 'weekly'
                ? $this->first_due_date->addWeeks($offset)
                : $this->first_due_date->addMonthsNoOverflow($offset);
            $amount = $regularAmount;
            if ($offset === $this->installment_count - 1) {
                $amount += $total % $this->installment_count;
            }

            $paid = min($amount, $unallocated);
            $unallocated -= $paid;
            $rows[] = [
                'number' => $offset + 1,
                'date' => $date,
                'amount' => $amount,
                'paid' => $paid,
                'balance' => $amount - $paid,
                'status' => match (true) {
                    $paid === $amount => 'Paid',
                    $date->toDateString() < $today => 'Overdue',
                    $paid > 0 => 'Partially Paid',
                    default => 'Upcoming',
                },
            ];
        }

        return $rows;
    }
}
