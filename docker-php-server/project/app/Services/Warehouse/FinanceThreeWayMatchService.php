<?php

namespace App\Services\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptInvoiceRevision;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FinanceThreeWayMatchService
{
    /**
     * Compute pre-VAT accepted subtotal: sum of qty_accepted * po_item.unit_price
     * (falling back to GR item unit_price when PO item is not linked).
     */
    public function calculateAcceptedSubtotal(GoodsReceipt $gr): float
    {
        $gr->loadMissing(['items.purchaseOrderItem']);

        $total = 0.0;
        foreach ($gr->items as $item) {
            $orderQty = (float) ($item->order_quantity ?? 0);
            $receivedQty = (float) $item->received_quantity;
            $claimQty = (float) ($item->claim_qty ?? 0);
            if ($item->qty_accepted !== null) {
                $qtyAccepted = (float) $item->qty_accepted;
            } elseif ($orderQty > 0 && $claimQty > 0 && ($receivedQty + $claimQty) <= $orderQty) {
                // received_quantity already excludes claimed/rejected units
                $qtyAccepted = $receivedQty;
            } else {
                $qtyAccepted = max(0.0, $receivedQty - $claimQty);
            }

            $unitPrice = $item->purchaseOrderItem
                ? (float) $item->purchaseOrderItem->unit_price
                : (float) $item->unit_price;

            $total += $qtyAccepted * $unitPrice;
        }

        return round($total, 2);
    }

    /**
     * Compute VAT on accepted subtotal when the linked PurchaseOrder is VAT-applicable.
     * Matches PurchaseOrder::getVatAmountAttribute() rounding.
     */
    public function calculateAcceptedVat(GoodsReceipt $gr, ?float $subtotal = null): float
    {
        $gr->loadMissing('purchaseOrder');

        if (!$gr->purchaseOrder?->is_vat_applicable) {
            return 0.0;
        }

        $sub = $subtotal ?? $this->calculateAcceptedSubtotal($gr);
        $rate = (float) config('vat.rate', 0.07);

        return round($sub * $rate, 2);
    }

    /**
     * Return full Pre-VAT, VAT, and Grand Total breakdown for accepted GR items.
     *
     * @return array{subtotal: float, is_vat_applicable: bool, vat_rate: float, vat_amount: float, grand_total: float}
     */
    public function calculateAcceptedBreakdown(GoodsReceipt $gr): array
    {
        $gr->loadMissing(['items.purchaseOrderItem', 'purchaseOrder']);

        $subtotal = $this->calculateAcceptedSubtotal($gr);
        $isVatApplicable = (bool) ($gr->purchaseOrder?->is_vat_applicable ?? false);
        $vatRate = (float) config('vat.rate', 0.07);
        $vatAmount = $isVatApplicable ? round($subtotal * $vatRate, 2) : 0.0;
        $grandTotal = round($subtotal + $vatAmount, 2);

        return [
            'subtotal' => $subtotal,
            'is_vat_applicable' => $isVatApplicable,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Compute accepted value (including VAT when linked PO has is_vat_applicable = true).
     */
    public function calculateAcceptedAmount(GoodsReceipt $gr): float
    {
        $breakdown = $this->calculateAcceptedBreakdown($gr);

        return $breakdown['grand_total'];
    }

    /**
     * Resolve payment term type from GR or its parent PurchaseOrder (defaults to 'credit').
     */
    public function resolvePaymentTermType(GoodsReceipt $gr): string
    {
        $gr->loadMissing('purchaseOrder');

        $term = $gr->payment_term_type ?: ($gr->purchaseOrder?->payment_term_type ?: 'credit');

        return in_array($term, ['credit', 'cod'], true) ? $term : 'credit';
    }

    /**
     * Perform 3-Way Match verification (PO vs GR Accepted Amount vs Vendor Invoice).
     *
     * @param  array{invoice_no: string, invoice_amount: float|int|string, action?: string, hold_reason?: ?string, discrepancy_type?: ?string, missing_documents?: ?array, finance_notes?: ?string}  $data
     */
    public function verifyMatch(GoodsReceipt $gr, array $data, int $userId, ?UploadedFile $invoiceFile = null): GoodsReceipt
    {
        return DB::transaction(function () use ($gr, $data, $userId, $invoiceFile) {
            $lockedGr = GoodsReceipt::with(['items.purchaseOrderItem', 'purchaseOrder'])
                ->lockForUpdate()
                ->findOrFail($gr->id);

            if ($lockedGr->status !== 'received') {
                throw new InvalidArgumentException(__('ต้องยืนยันการรับของก่อนตรวจเอกสาร'));
            }

            if ($lockedGr->three_way_match_status === 'matched') {
                throw new InvalidArgumentException(__('ใบรับของนี้ผ่านการตรวจเอกสารแล้ว'));
            }

            if ($lockedGr->three_way_match_status === 'on_hold') {
                throw new InvalidArgumentException(__('ใบรับของนี้พักจ่ายอยู่ ต้องรอจัดซื้อส่งใบแจ้งหนี้ที่แก้ไขแล้วก่อนตรวจอีกครั้ง'));
            }

            $invoiceNo = trim((string) ($data['invoice_no'] ?? ''));
            if ($invoiceNo === '') {
                throw new InvalidArgumentException(__('กรุณาระบุเลขที่ใบแจ้งหนี้/ใบส่งของ'));
            }

            if (!isset($data['invoice_amount']) || !is_numeric($data['invoice_amount']) || (float) $data['invoice_amount'] < 0) {
                throw new InvalidArgumentException(__('กรุณาระบุยอดเงินตามใบแจ้งหนี้ให้ถูกต้อง'));
            }

            $invoiceAmount = round((float) $data['invoice_amount'], 2);
            $acceptedAmount = $this->calculateAcceptedAmount($lockedGr);
            $action = (string) ($data['action'] ?? 'match');
            $isMismatch = abs($invoiceAmount - $acceptedAmount) > 0.01;

            $lockedGr->payment_term_type = $this->resolvePaymentTermType($lockedGr);
            $lockedGr->invoice_no = $invoiceNo;
            $lockedGr->invoice_amount = $invoiceAmount;
            $lockedGr->finance_notes = $data['finance_notes'] ?? $lockedGr->finance_notes;
            $lockedGr->verified_by = $userId;
            $lockedGr->verified_at = now();

            if ($action === 'hold' || $isMismatch) {
                $reason = trim((string) ($data['hold_reason'] ?? ''));
                if ($reason === '') {
                    $reason = __('ยอดใบแจ้งหนี้ (:invoice) ไม่ตรงกับยอดรับสินค้าจริง (:accepted)', [
                        'invoice' => number_format($invoiceAmount, 2),
                        'accepted' => number_format($acceptedAmount, 2),
                    ]);
                }
                // กดยืนยันแต่ยอดไม่ตรง ระบบพักจ่ายให้ จึงถือเป็นสาเหตุยอดเงินเมื่อไม่ได้เลือกไว้
                $type = ($data['discrepancy_type'] ?? null) ?: ($isMismatch ? 'wrong_amount' : 'other');
                $lockedGr->three_way_match_status = 'on_hold';
                $lockedGr->hold_reason = $reason;
                $lockedGr->invoice_discrepancy_type = $type;
                $lockedGr->missing_documents = $type === 'incomplete_documents' ? array_values($data['missing_documents'] ?? []) : null;
                $lockedGr->vendor_return_status = 'pending_purchasing';
                $lockedGr->sent_to_vendor_at = null;
                $lockedGr->sent_to_vendor_by = null;
                $lockedGr->vendor_response_due_at = null;
                $lockedGr->items_checked_by = null;
                $lockedGr->items_checked_at = null;
            } else {
                $itemsChecked = filter_var($data['items_checked'] ?? false, FILTER_VALIDATE_BOOLEAN);
                if (!$itemsChecked) {
                    throw new InvalidArgumentException(__('กรุณาตรวจรายการและจำนวน แล้วติ๊กยืนยันก่อน'));
                }
                $lockedGr->three_way_match_status = 'matched';
                $lockedGr->vendor_return_status = 'resolved';
                $lockedGr->invoice_discrepancy_type = null;
                $lockedGr->missing_documents = null;
                $lockedGr->hold_reason = null;
                $lockedGr->items_checked_by = $userId;
                $lockedGr->items_checked_at = now();
            }

            $lockedGr->save();
            $lockedGr->replaceVendorInvoice($invoiceFile);
            $held = $lockedGr->three_way_match_status === 'on_hold';
            $this->logRevision($lockedGr, $held ? 'rejected_by_finance' : 'matched', $held ? $lockedGr->hold_reason : ($data['finance_notes'] ?? null), $userId);

            if ($held) {
                $this->notify($lockedGr, ['create purchase order'], 'เอกสารไม่ตรง พักจ่าย', 'พักจ่ายเงิน เหตุผล: ' . $lockedGr->hold_reason . ' กรุณาประสานผู้ขายแก้ใบแจ้งหนี้');
            }

            return $lockedGr->fresh(['purchaseOrder', 'items.purchaseOrderItem', 'verifier']);
        });
    }

    /**
     * ใบรับของใบอื่นของผู้ขายเดียวกันที่ใช้เลขใบแจ้งหนี้นี้แล้ว (หนึ่งใบแจ้งหนี้อาจครอบคลุมหลายใบรับ จึงใช้เตือน ไม่ห้าม)
     *
     * @return list<string>
     */
    public function duplicateInvoiceReceipts(GoodsReceipt $gr): array
    {
        $vendor = $gr->purchaseOrder?->to;
        if (!$gr->invoice_no || !$vendor) {
            return [];
        }

        return GoodsReceipt::where('parent_id', $gr->parent_id)
            ->where('id', '!=', $gr->id)
            ->where('invoice_no', $gr->invoice_no)
            ->whereHas('purchaseOrder', fn ($q) => $q->where('to', $vendor))
            ->pluck('reference_no')
            ->all();
    }

    /**
     * Purchasing resubmits a revised invoice for an On-Hold GR so Finance can re-verify.
     *
     * @param  array{invoice_no: string, invoice_amount: float|int|string, finance_notes?: ?string}  $data
     */
    public function resubmitInvoice(GoodsReceipt $gr, array $data, int $userId, ?UploadedFile $invoiceFile = null): GoodsReceipt
    {
        return DB::transaction(function () use ($gr, $data, $userId, $invoiceFile) {
            $lockedGr = GoodsReceipt::lockForUpdate()->findOrFail($gr->id);

            if ($lockedGr->three_way_match_status !== 'on_hold') {
                throw new InvalidArgumentException(__('สามารถส่งใบแจ้งหนี้แก้ไขได้เฉพาะรายการที่ถูกระงับจ่ายเท่านั้น'));
            }

            $invoiceNo = trim((string) ($data['invoice_no'] ?? ''));
            if ($invoiceNo === '') {
                throw new InvalidArgumentException(__('กรุณาระบุเลขที่ใบแจ้งหนี้ฉบับแก้ไข'));
            }

            if (!isset($data['invoice_amount']) || !is_numeric($data['invoice_amount']) || (float) $data['invoice_amount'] < 0) {
                throw new InvalidArgumentException(__('กรุณาระบุยอดเงินตามใบแจ้งหนี้ฉบับแก้ไขให้ถูกต้อง'));
            }

            $lockedGr->invoice_no = $invoiceNo;
            $lockedGr->invoice_amount = round((float) $data['invoice_amount'], 2);
            $lockedGr->three_way_match_status = 'pending';
            $lockedGr->vendor_return_status = 'vendor_revised';
            $lockedGr->invoice_revision_count = (int) $lockedGr->invoice_revision_count + 1;
            $lockedGr->hold_reason = null;
            $lockedGr->items_checked_by = null;
            $lockedGr->items_checked_at = null;
            if (array_key_exists('finance_notes', $data) && $data['finance_notes'] !== null && trim((string) $data['finance_notes']) !== '') {
                $lockedGr->finance_notes = $data['finance_notes'];
            }
            $lockedGr->save();
            $lockedGr->replaceVendorInvoice($invoiceFile);
            $this->logRevision($lockedGr, 'resubmitted', $data['finance_notes'] ?? null, $userId);
            $this->notify($lockedGr, ['verify 3way match'], 'ใบแจ้งหนี้แก้ไขแล้วรอตรวจ', 'ส่งใบแจ้งหนี้ ' . $invoiceNo . ' ฉบับแก้ไขแล้ว กรุณาตรวจเอกสารอีกครั้ง');

            return $lockedGr->fresh(['purchaseOrder', 'items.purchaseOrderItem', 'verifier']);
        });
    }

    /**
     * จัดซื้อบันทึกว่าส่งใบวางบิลกลับให้ผู้ขายแก้แล้ว บันทึกซ้ำได้เมื่อเลื่อนวันนัด
     *
     * @param  array{contact_note: string, vendor_response_due_at?: ?string}  $data
     */
    public function markSentToVendor(GoodsReceipt $gr, array $data, int $userId): GoodsReceipt
    {
        return DB::transaction(function () use ($gr, $data, $userId) {
            $lockedGr = GoodsReceipt::lockForUpdate()->findOrFail($gr->id);
            if ($lockedGr->three_way_match_status !== 'on_hold') {
                throw new InvalidArgumentException(__('ส่งกลับผู้ขายได้เฉพาะใบที่พักการจ่ายอยู่'));
            }

            $lockedGr->vendor_return_status = 'sent_to_vendor';
            // เลื่อนวันนัดในรอบเดิม ให้นับวันรอจากวันที่ส่งครั้งแรก
            $lockedGr->sent_to_vendor_at ??= now();
            $lockedGr->sent_to_vendor_by = $userId;
            $lockedGr->vendor_response_due_at = $data['vendor_response_due_at'] ?? null;
            $lockedGr->save();
            $this->logRevision($lockedGr, 'sent_to_vendor', $data['contact_note'], $userId);
            $due = $lockedGr->vendor_response_due_at ? ' นัดรับฉบับแก้ไข ' . btDate($lockedGr->vendor_response_due_at) : '';
            $this->notify($lockedGr, ['verify 3way match'], 'ส่งใบวางบิลกลับผู้ขายแล้ว', 'จัดซื้อส่งใบแจ้งหนี้ ' . $lockedGr->invoice_no . ' กลับให้ผู้ขายแก้ไขแล้ว' . $due);

            return $lockedGr;
        });
    }

    private function logRevision(GoodsReceipt $gr, string $action, ?string $reason, int $userId): void
    {
        $rejected = $action === 'rejected_by_finance';
        GoodsReceiptInvoiceRevision::create([
            'parent_id' => $gr->parent_id,
            'goods_receipt_id' => $gr->id,
            'revision_no' => (int) $gr->invoice_revision_count + 1,
            'action' => $action,
            'discrepancy_type' => $rejected ? $gr->invoice_discrepancy_type : null,
            'missing_documents' => $rejected ? $gr->missing_documents : null,
            'invoice_no' => $gr->invoice_no,
            'invoice_amount' => $gr->invoice_amount,
            'attachment_path' => $gr->vendor_invoice_attachment,
            'reason' => $reason,
            'vendor_response_due_at' => $action === 'sent_to_vendor' ? $gr->vendor_response_due_at : null,
            'acted_by' => $userId,
            'acted_at' => now(),
        ]);
    }

    /** @param list<string> $permissions */
    protected function notify(GoodsReceipt $gr, array $permissions, string $title, string $text): void
    {
        app(WarehouseNotifier::class)->sendToPermissions(
            (int) $gr->parent_id,
            $permissions,
            $title . ': ' . $gr->reference_no,
            $gr->reference_no . ' ' . $text,
            route('goods-receipt.show', encrypt($gr->id)),
            'goods_receipt',
            (int) $gr->id
        );
    }

    /**
     * PO ฉุกเฉินรับของก่อนได้ แต่ต้องอนุมัติย้อนหลังก่อน และ PO ต้องปิดแล้วจึงจะตั้งหนี้หรือจ่ายเงินได้ (ข้อ 3)
     */
    protected function assertPurchaseOrderApproved(GoodsReceipt $gr): void
    {
        $po = $gr->purchaseOrder;
        if ($po && ($po->status === 'emergency_pending_approval' || ($po->is_emergency && empty($po->emergency_approved_by)))) {
            throw new InvalidArgumentException(__('ใบสั่งซื้อฉุกเฉินต้องได้รับอนุมัติก่อนตั้งหนี้หรือจ่ายเงิน'));
        }
        if ($po && $po->status !== 'closed') {
            throw new InvalidArgumentException(__('ต้องรับของครบและปิดใบสั่งซื้อก่อนตั้งหนี้หรือจ่ายเงิน'));
        }
    }

    /**
     * Record Accounts Payable (AP) for a matched Credit GR.
     */
    public function recordAp(GoodsReceipt $gr, string $apDueDate, ?string $notes, int $userId): GoodsReceipt
    {
        return DB::transaction(function () use ($gr, $apDueDate, $notes) {
            $lockedGr = GoodsReceipt::with('purchaseOrder')
                ->lockForUpdate()
                ->findOrFail($gr->id);

            if ($lockedGr->three_way_match_status !== 'matched') {
                throw new InvalidArgumentException(__('ต้องผ่านการตรวจเอกสารก่อนบันทึกตั้งเจ้าหนี้'));
            }

            $this->assertPurchaseOrderApproved($lockedGr);

            $termType = $this->resolvePaymentTermType($lockedGr);
            if ($termType !== 'credit') {
                throw new InvalidArgumentException(__('การบันทึกตั้งเจ้าหนี้ใช้สำหรับเงื่อนไขการชำระเงินแบบเครดิตเท่านั้น'));
            }

            if ($lockedGr->payment_status === 'paid') {
                throw new InvalidArgumentException(__('ใบรับของนี้ชำระเงินเรียบร้อยแล้ว'));
            }

            $lockedGr->payment_term_type = 'credit';
            $lockedGr->ap_due_date = $apDueDate;
            $lockedGr->payment_status = 'ap_recorded';
            if ($notes !== null && trim($notes) !== '') {
                $lockedGr->finance_notes = $notes;
            }
            $lockedGr->save();

            return $lockedGr->fresh(['purchaseOrder', 'items.purchaseOrderItem', 'verifier']);
        });
    }

    /**
     * Confirm payment (for Credit AP or COD direct pay) and optionally store payment proof.
     */
    public function confirmPayment(GoodsReceipt $gr, ?UploadedFile $proof, ?string $notes, int $userId): GoodsReceipt
    {
        return DB::transaction(function () use ($gr, $proof, $notes) {
            $lockedGr = GoodsReceipt::with('purchaseOrder')
                ->lockForUpdate()
                ->findOrFail($gr->id);

            if ($lockedGr->three_way_match_status !== 'matched') {
                throw new InvalidArgumentException(__('ต้องผ่านการตรวจเอกสารก่อนยืนยันการชำระเงิน'));
            }

            if ($lockedGr->payment_status === 'paid') {
                throw new InvalidArgumentException(__('ใบรับของนี้ชำระเงินเรียบร้อยแล้ว'));
            }

            $this->assertPurchaseOrderApproved($lockedGr);

            $termType = $this->resolvePaymentTermType($lockedGr);
            if ($termType === 'credit' && $lockedGr->payment_status !== 'ap_recorded') {
                throw new InvalidArgumentException(__('เงื่อนไขการชำระเงินแบบเครดิตต้องบันทึกตั้งเจ้าหนี้ก่อนยืนยันการชำระเงิน'));
            }

            if (!$proof && !$lockedGr->payment_proof) {
                throw new InvalidArgumentException(__('กรุณาแนบหลักฐานการจ่ายเงิน'));
            }

            $lockedGr->payment_term_type = $termType;

            if ($proof instanceof UploadedFile) {
                $path = $proof->store('warehouse/payment_proofs', 'public');
                $lockedGr->payment_proof = $path;
            }

            $lockedGr->payment_status = 'paid';
            $lockedGr->paid_at = now();
            if ($notes !== null && trim($notes) !== '') {
                $lockedGr->finance_notes = $notes;
            }
            $lockedGr->save();

            return $lockedGr->fresh(['purchaseOrder', 'items.purchaseOrderItem', 'verifier']);
        });
    }
}
