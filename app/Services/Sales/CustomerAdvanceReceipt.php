<?php

namespace App\Services\Sales;

use App\Enumeration\PaymentPurpose;
use App\Enumeration\TransactionType;
use App\Enumeration\VoucherType;
use App\Models\Account\AccountHead;
use App\Models\Account\Voucher;

class CustomerAdvanceReceipt
{
    public function record(
        AccountHead $customerHead,
        int $paymentHeadId,
        int $paymentMode,
        float $amount,
        string $date,
        string $notes,
        ?int $saleId = null,
        ?string $receiptNo = null,
        ?string $chequeNo = null,
    ): void {
        $voucherNo = generateVoucherNo(VoucherType::$COLLECTION_VOUCHER);
        $posting = [
            'sister_concern_id' => auth()->user()->activeConcernId(),
            'voucher_type' => VoucherType::$COLLECTION_VOUCHER,
            'amount' => $amount,
            'date' => $date,
            'voucher_no' => $voucherNo,
            'voucher_no_group_sl' => abs((int) filter_var($voucherNo, FILTER_SANITIZE_NUMBER_INT)),
            'account_head_payee_depositor_id' => $customerHead->id,
            'payment_purpose' => PaymentPurpose::$ADVANCE_COLLECTION,
            'sale_order_id' => $saleId,
            'notes' => $notes,
            'user_id' => auth()->id(),
        ];
        $voucher = Voucher::create($posting + [
            'payment_account_head_id' => $paymentHeadId,
            'payment_type_id' => $paymentMode,
            'rm_no' => $receiptNo,
            'cheque_no' => $chequeNo,
        ]);
        $voucher->transactions()->createMany([
            $posting + ['account_head_id' => $paymentHeadId, 'transaction_type' => TransactionType::$DEBIT],
            $posting + ['account_head_id' => $customerHead->id, 'transaction_type' => TransactionType::$CREDIT],
        ]);
    }
}
