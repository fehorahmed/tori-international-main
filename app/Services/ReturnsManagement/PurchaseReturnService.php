<?php

namespace App\Services\ReturnsManagement;

use App\Models\ReturnsManagement\PurchaseReturn;
use App\Models\ReturnsManagement\PurchaseReturnItem;
use App\Models\Account\Transaction;
use App\Models\Account\Voucher;
use App\Models\Account\AccountHead;
use App\Models\Inventory\Inventory;
use App\Models\Inventory\InventoryLog;
use App\Enumeration\VoucherType;
use App\Enumeration\TransactionType;
use App\Enumeration\InventoryLogType;
use App\Enumeration\ReservedAccountHead;
use App\Models\Purchase\PurchaseOrder;
use App\Models\Purchase\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;

class PurchaseReturnService
{
    /**
     * Post a purchase return and its stock and journal movements.
     */
    public function storeAndApprove(array $data, $userId, $sisterConcernId)
    {
        DB::beginTransaction();
        try {
            $order = PurchaseOrder::where('sister_concern_id', $sisterConcernId)
                ->where('supplier_id', $data['supplier_id'])->where('status', 'received')
                ->lockForUpdate()->findOrFail($data['purchase_order_id']);

            // Generate Return No
            $lastReturn = PurchaseReturn::withTrashed()->latest('id')->first();
            $nextId = 1;
            if ($lastReturn && preg_match('/PR-(\d+)/', $lastReturn->return_no, $matches)) {
                $nextId = (int)$matches[1] + 1;
            }
            $returnNo = 'PR-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

            $totalReturnValue = 0;
            $itemsToReturn = [];

            foreach ($data['return_items'] as $item) {
                $quantity = (float) ($item['quantity'] ?? 0);
                if ($quantity <= 0) {
                    continue;
                }

                $lineId = (int) $item['purchase_order_item_id'];
                $line = PurchaseOrderItem::where('purchase_order_id', $order->id)->lockForUpdate()->findOrFail($lineId);
                $remaining = round($line->quantity - $line->return_quantity, 2);
                if (isset($itemsToReturn[$lineId]) || $quantity > $remaining || round($quantity, 2) !== $quantity) {
                    throw new \RuntimeException('Return quantity exceeds the remaining quantity for the selected purchase line.');
                }
                if ($line->batch_no === null || $line->batch_no === '') {
                    throw new \RuntimeException('The selected purchase line has no batch number.');
                }

                $itemsToReturn[$lineId] = [
                    'line' => $line, 'product_id' => $line->product_id,
                    'batch_no' => $line->batch_no, 'quantity' => $quantity, 'unit_price' => $line->unit_price,
                ];
                $totalReturnValue += round($quantity * $line->unit_price, 2);
            }

            if (empty($itemsToReturn)) {
                throw new \Exception("Please provide at least one product to return.");
            }

            $formattedDate = \Carbon\Carbon::parse($data['date'])->format('Y-m-d');

            $purchaseReturn = PurchaseReturn::create([
                'sister_concern_id' => $sisterConcernId,
                'supplier_id' => $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'],
                'return_warehouse_id' => $data['return_warehouse_id'],
                'return_no' => $returnNo,
                'date' => $formattedDate,
                'total_return_value' => $totalReturnValue,
                'status' => 2, // 2 = Sent/Approved
                'create_user_id' => $userId
            ]);

            foreach ($itemsToReturn as $item) {
                PurchaseReturnItem::create([
                    'purchase_return_id' => $purchaseReturn->id,
                    'purchase_order_item_id' => $item['line']->id,
                    'product_id' => $item['product_id'],
                    'returned_qty' => $item['quantity'],
                    'replaced_qty' => 0, 
                    'unit_price' => $item['unit_price'],
                ]);

                $item['line']->increment('return_quantity', $item['quantity']);
            }

            // Financial Voucher (Journal)
            $supplierAccountHead = AccountHead::where('head_type', 'primary')->where('supplier_id', $purchaseReturn->supplier_id)->first();
            if (!$supplierAccountHead) throw new \Exception('Supplier Account Head not found.');

            $voucherNo = generateVoucherNo(VoucherType::$JOURNAL_VOUCHER, sisterConcernId: $purchaseReturn->sister_concern_id);
            $voucherNoGroupSl = abs((int) filter_var($voucherNo, FILTER_SANITIZE_NUMBER_INT));
            
            $voucher = new Voucher();
            $voucher->sister_concern_id = $purchaseReturn->sister_concern_id;
            $voucher->voucher_type = VoucherType::$JOURNAL_VOUCHER;
            $voucher->amount = $purchaseReturn->total_return_value;
            $voucher->date = $purchaseReturn->date;
            $voucher->voucher_no = $voucherNo;
            $voucher->voucher_no_group_sl = $voucherNoGroupSl;
            $voucher->account_head_payee_depositor_id = $supplierAccountHead->id;
            $voucher->notes = 'Supplier Return No: ' . $purchaseReturn->return_no;
            $voucher->user_id = $userId;
            $voucher->save();

            // Accounting Logic: Supplier owes us money for returned items -> Debit Supplier
            $debitTx = new Transaction();
            $debitTx->sister_concern_id = $purchaseReturn->sister_concern_id;
            $debitTx->voucher_id = $voucher->id;
            $debitTx->account_head_id = $supplierAccountHead->id;
            $debitTx->voucher_type = VoucherType::$JOURNAL_VOUCHER;
            $debitTx->transaction_type = TransactionType::$DEBIT;
            $debitTx->amount = $purchaseReturn->total_return_value;
            $debitTx->date = $purchaseReturn->date;
            $debitTx->voucher_no = $voucherNo;
            $debitTx->voucher_no_group_sl = $voucherNoGroupSl;
            $debitTx->notes = 'Supplier Debit for Return No: ' . $purchaseReturn->return_no;
            $debitTx->user_id = $userId;
            $debitTx->save();

            // Credit Finished Goods Inventory (পণ্য warehouse থেকে supplier এর কাছে ফিরে গেছে — Asset কমলো)
            $creditTx = new Transaction();
            $creditTx->sister_concern_id = $purchaseReturn->sister_concern_id;
            $creditTx->voucher_id = $voucher->id;
            $creditTx->account_head_id = reservedAccountHeadId(ReservedAccountHead::FINISHED_GOODS_INVENTORY)
                ?? throw new \RuntimeException('Finished Goods Inventory account head is not configured.');
            $creditTx->voucher_type = VoucherType::$JOURNAL_VOUCHER;
            $creditTx->transaction_type = TransactionType::$CREDIT;
            $creditTx->amount = $purchaseReturn->total_return_value;
            $creditTx->date = $purchaseReturn->date;
            $creditTx->voucher_no = $voucherNo;
            $creditTx->voucher_no_group_sl = $voucherNoGroupSl;
            $creditTx->notes = 'Inventory reduced — Purchase Return No: ' . $purchaseReturn->return_no;
            $creditTx->user_id = $userId;
            $creditTx->save();

            // Reduce stock from the selected warehouse and record the exact inventory rows.
            foreach ($itemsToReturn as $item) {
                $remainingQtyToReturn = $item['quantity'];

                if (empty($item['batch_no'])) {
                    throw new \Exception("Batch Number is missing for Product ID: " . $item['product_id'] . ". Legacy orders without batches cannot be returned until manually updated.");
                }

                $query = Inventory::where('product_id', $item['product_id'])
                                        ->where('warehouse_id', $purchaseReturn->return_warehouse_id)
                                        ->where('sister_concern_id', $purchaseReturn->sister_concern_id)
                                        ->where('batch_no', $item['batch_no'])
                                        ->where('quantity', '>', 0);

                $inventories = $query->orderBy('id')->lockForUpdate()->get();
                
                $totalAvailable = round($inventories->sum('quantity'), 2);
                if ($totalAvailable < $remainingQtyToReturn) {
                    throw new \Exception("Not enough stock in the selected warehouse to return. Product ID: " . $item['product_id']);
                }

                foreach ($inventories as $invOut) {
                    if ($remainingQtyToReturn <= 0) break;

                    $deduct = min($invOut->quantity, $remainingQtyToReturn);
                    $invOut->decrement('quantity', $deduct);
                    $remainingQtyToReturn = round($remainingQtyToReturn - $deduct, 2);

                    InventoryLog::create([
                        'inventory_id' => $invOut->id,
                        'product_id' => $item['product_id'],
                        'warehouse_id' => $purchaseReturn->return_warehouse_id,
                        'purchase_return_id' => $purchaseReturn->id,
                        'type' => InventoryLogType::$PURCHASE_RETURN_OUT,
                        'batch_no' => $invOut->batch_no,
                        'unit_price' => $invOut->unit_price,
                        'quantity' => $deduct,
                        'notes' => 'Supplier Return No: ' . $purchaseReturn->return_no,
                        'date' => $formattedDate,
                        'sister_concern_id' => $purchaseReturn->sister_concern_id,
                        'user_id' => $userId
                    ]);
                }
            }

            $purchaseReturn->update(['return_voucher_id' => $voucher->id]);

            DB::commit();
            return $purchaseReturn;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Reverse and Delete a Purchase Return
     */
    public function deleteAndReverse($id, $branchId)
    {
        DB::beginTransaction();
        try {
            $purchaseReturn = PurchaseReturn::with('items')->where('sister_concern_id', $branchId)->lockForUpdate()->findOrFail($id);

            // Reverse only if it was approved
            if ($purchaseReturn->status == 2) {
                PurchaseOrder::where('sister_concern_id', $branchId)->lockForUpdate()->findOrFail($purchaseReturn->purchase_order_id);
                $logs = InventoryLog::where('purchase_return_id', $purchaseReturn->id)
                    ->where('type', InventoryLogType::$PURCHASE_RETURN_OUT)->orderBy('inventory_id')->get();

                $returnedByProduct = $purchaseReturn->items->groupBy('product_id');
                $logsByProduct = $logs->groupBy('product_id');
                if ($logsByProduct->keys()->diff($returnedByProduct->keys())->isNotEmpty()) {
                    throw new \RuntimeException('Stock movement records do not match this purchase return.');
                }

                foreach ($returnedByProduct as $productId => $items) {
                    $movements = $logsByProduct->get($productId, collect());
                    if ($movements->isEmpty()
                        || round($movements->sum('quantity') - $items->sum('returned_qty'), 2) !== 0.0) {
                        throw new \RuntimeException('Matching stock movements are required to reverse this return.');
                    }

                    foreach ($items as $item) {
                        $orderLines = PurchaseOrderItem::where('purchase_order_id', $purchaseReturn->purchase_order_id)
                            ->where('product_id', $item->product_id)->lockForUpdate();
                        if ($item->purchase_order_item_id) {
                            $line = $orderLines->findOrFail($item->purchase_order_item_id);
                        } else {
                            // Legacy lines lack a stored ID; reverse only an unambiguous batch match.
                            $batches = $movements->pluck('batch_no')->unique();
                            if ($items->count() !== 1 || $batches->count() !== 1 || $batches->first() === null) {
                                throw new \RuntimeException('The original purchase line for this legacy return is ambiguous.');
                            }
                            $line = $orderLines->where('batch_no', $batches->first())->sole();
                        }

                        if (round($line->return_quantity - $item->returned_qty, 2) < 0) {
                            throw new \RuntimeException('The original purchase line no longer has enough returned quantity to reverse.');
                        }
                        $line->decrement('return_quantity', $item->returned_qty);
                    }
                }

                foreach ($logs as $log) {
                    $inventory = Inventory::where('sister_concern_id', $branchId)
                        ->where('warehouse_id', $purchaseReturn->return_warehouse_id)
                        ->where('product_id', $log->product_id)->where('batch_no', $log->batch_no)
                        ->lockForUpdate()->findOrFail($log->inventory_id);
                    $inventory->increment('quantity', $log->quantity);
                }

                // 2. Delete Inventory Logs
                InventoryLog::where('purchase_return_id', $purchaseReturn->id)->delete();

                // 3. Delete Accounting Vouchers
                if ($purchaseReturn->return_voucher_id) {
                    Transaction::where('voucher_id', $purchaseReturn->return_voucher_id)->delete();
                    Voucher::where('id', $purchaseReturn->return_voucher_id)->delete();
                }
                
                if ($purchaseReturn->replacement_voucher_id) {
                    Transaction::where('voucher_id', $purchaseReturn->replacement_voucher_id)->delete();
                    Voucher::where('id', $purchaseReturn->replacement_voucher_id)->delete();
                }
            }

            // 4. Delete Items and Return
            PurchaseReturnItem::where('purchase_return_id', $purchaseReturn->id)->delete();
            $purchaseReturn->delete();

            DB::commit();
            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
