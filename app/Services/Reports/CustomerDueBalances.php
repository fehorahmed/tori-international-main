<?php

namespace App\Services\Reports;

use App\Enumeration\SaleType;
use App\Enumeration\TransactionType;
use App\Enumeration\VoucherType;
use App\Models\Account\AccountHead;
use App\Models\Sales\SaleOrder;
use App\Models\Sales\SalePayment;
use Illuminate\Database\Eloquent\Collection;

class CustomerDueBalances
{
    public function populate(Collection $customers, ?int $branchId, ?string $startDate = null, ?string $endDate = null): void
    {
        if ($customers->isEmpty()) {
            return;
        }

        $customerIds = $customers->modelKeys();
        [$sales, $payments, $ledger] = $this->loadTotals($customerIds, $branchId, $endDate);
        [$priorSales, $priorPayments, $priorLedger] = $startDate === null
            ? [collect(), collect(), collect()]
            : $this->loadTotals($customerIds, $branchId, $startDate, '<');

        foreach ($customers as $customer) {
            $branchSales = $sales->get($customer->id, collect())->keyBy('sister_concern_id');
            $branchPayments = $payments->get($customer->id, collect())->keyBy('sister_concern_id');
            $branchLedger = $ledger->get($customer->id, collect())->keyBy('sister_concern_id');
            $branchPriorSales = $priorSales->get($customer->id, collect())->keyBy('sister_concern_id');
            $branchPriorPayments = $priorPayments->get($customer->id, collect())->keyBy('sister_concern_id');
            $branchPriorLedger = $priorLedger->get($customer->id, collect())->keyBy('sister_concern_id');
            $branches = $branchSales->keys()->merge($branchPayments->keys())->merge($branchLedger->keys())->unique();
            $opening = $sold = $paid = $due = 0;

            foreach ($branches as $id) {
                $entry = $branchLedger->get($id);
                $priorEntry = $branchPriorLedger->get($id);
                $saleAmount = $this->minor($branchSales->get($id)->sales ?? 0);
                $priorSaleAmount = $this->minor($branchPriorSales->get($id)->sales ?? 0);
                $legacyPaid = $this->minor($branchPayments->get($id)->paid ?? 0);
                $priorLegacyPaid = $this->minor($branchPriorPayments->get($id)->paid ?? 0);
                $openingAmount = $this->minor($entry->opening ?? 0);
                // Prefer ledger postings; fall back to orders and payments for legacy balances.
                $hasPostings = ($entry->posting_count ?? 0) > 0;
                $priorHasPostings = ($priorEntry->posting_count ?? 0) > 0;

                $opening += $startDate === null ? $openingAmount : ($priorHasPostings
                    ? $this->minor($priorEntry->balance)
                    : $this->minor($priorEntry->opening ?? 0) + $priorSaleAmount - $priorLegacyPaid);
                $sold += $saleAmount - $priorSaleAmount;
                $paid += $hasPostings
                    ? $this->minor($entry->collected) - $this->minor($priorEntry->collected ?? 0)
                    : $legacyPaid - $priorLegacyPaid;
                $due += $hasPostings ? $this->minor($entry->balance) : $openingAmount + $saleAmount - $legacyPaid;
            }

            $customer->real_opening_balance = $opening / 100;
            $customer->total_sales = $sold / 100;
            $customer->total_paid = $paid / 100;
            $customer->ledger_adjustments = ($due - $opening - $sold + $paid) / 100;
            $customer->real_current_balance = $due / 100;
        }
    }

    private function loadTotals(array $customerIds, ?int $branchId, ?string $cutoff, string $operator = '<='): array
    {
        $sales = SaleOrder::whereIn('customer_id', $customerIds)
            ->whereReportBranch('sister_concern_id', $branchId)
            ->when($cutoff, fn ($query) => $query->where('date', $operator, $cutoff))
            ->whereNotIn('status', [1, 4])->where('type', '!=', SaleType::$PRE_ORDER)
            ->groupBy('customer_id', 'sister_concern_id')
            ->select('customer_id', 'sister_concern_id')->selectRaw('SUM(total) as sales')
            ->get()->groupBy('customer_id');

        $payments = SalePayment::whereIn('customer_id', $customerIds)
            ->whereReportBranch('sister_concern_id', $branchId)->whereNull('deleted_at')
            ->when($cutoff, fn ($query) => $query->where('date', $operator, $cutoff))
            ->groupBy('customer_id', 'sister_concern_id')
            ->select('customer_id', 'sister_concern_id')->selectRaw('SUM(amount) as paid')
            ->get()->groupBy('customer_id');

        $ledger = AccountHead::withTrashed()
            ->join('transactions as entry', 'entry.account_head_id', '=', 'account_heads.id')
            ->where('account_heads.head_type', 'primary')->whereIn('account_heads.supplier_id', $customerIds)
            ->whereNull('entry.deleted_at')
            ->whereReportBranch('entry.sister_concern_id', $branchId)
            ->when($cutoff, fn ($query) => $query->where('entry.date', $operator, $cutoff))
            ->whereIn('entry.transaction_type', [TransactionType::$DEBIT, TransactionType::$CREDIT])
            ->groupBy('account_heads.supplier_id', 'entry.sister_concern_id')
            ->select('account_heads.supplier_id', 'entry.sister_concern_id')
            ->selectRaw('
                SUM(CASE WHEN entry.transaction_type = ? THEN entry.amount ELSE -entry.amount END) as balance,
                SUM(CASE WHEN entry.is_opening_balance = 1 THEN
                    CASE WHEN entry.transaction_type = ? THEN entry.amount ELSE -entry.amount END ELSE 0 END) as opening,
                SUM(CASE WHEN COALESCE(entry.is_opening_balance, 0) = 0 THEN 1 ELSE 0 END) as posting_count,
                SUM(CASE WHEN COALESCE(entry.is_opening_balance, 0) = 0 AND entry.voucher_type = ? THEN
                    CASE WHEN entry.transaction_type = ? THEN entry.amount ELSE -entry.amount END ELSE 0 END) as collected
            ', [TransactionType::$DEBIT, TransactionType::$DEBIT, VoucherType::$COLLECTION_VOUCHER, TransactionType::$CREDIT])
            ->get()->groupBy('supplier_id');

        return [$sales, $payments, $ledger];
    }

    private function minor($amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
