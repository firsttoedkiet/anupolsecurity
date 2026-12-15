<?php

namespace App\Services;

use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Repositories\ReceiptReportRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReceiptReportService
{
    private const VAT_RATE = 0.07;

    private const DEDUCTION_3_RATE = 0.03;

    public function __construct(
        protected ReceiptReportRepository $repository
    ) {
    }

    /**
     * สร้างข้อมูลรายงานการวางบิล
     *
     * @param  array{parent_id: int, start_date?: string, end_date?: string, client_id?: int|null}  $params
     * @return Collection<int, object>
     */
    public function getReportData(array $params): Collection
    {
        $receipts = $this->repository->getForReport($params);
        $rows = collect();
        $no = 1;

        $billStatus = $params['bill_status'] ?? null;
        $billMonth = isset($params['bill_month']) ? (int) $params['bill_month'] : null;
        $billYear = isset($params['bill_year']) ? (int) $params['bill_year'] : null;

        foreach ($receipts as $receipt) {
            $resolvedFee = $this->resolveReceiptFee($receipt);
            $parentItems = $receipt->items->whereNull('parent_id');

            if ($parentItems->isEmpty()) {
                $row = $this->buildRowFromReceipt($receipt, null, $no, $resolvedFee, true);
                if ($billMonth && $billYear) {
                    continue;
                }
                if (!$billStatus || $row->invoice_status === $billStatus) {
                    $row->no = $no++;
                    $rows->push($row);
                }
                continue;
            }

            $receiptDeduction = (float) ReceiptItem::where('receipt_id', $receipt->id)->where('is_deduction', true)->sum('amount');
            $normalGroups = $parentItems->where('is_deduction', false);
            $isFirstRowForReceipt = true;

            foreach ($normalGroups as $group) {
                $invoice = $group->invoiceNew;
                $invStatus = $invoice ? ($invoice->status ?? 'pending') : null;
                if ($billStatus && $invStatus !== $billStatus) {
                    continue;
                }
                if ($billMonth && $billYear && $invoice) {
                    $invDate = $invoice->invoice_date ?? null;
                    if (!$invDate || (int) $invDate->format('n') !== $billMonth || (int) $invDate->format('Y') !== $billYear) {
                        continue;
                    }
                }
                $rowDeduction = $isFirstRowForReceipt ? $receiptDeduction : 0;
                $rows->push($this->buildRow(
                    $receipt,
                    $group,
                    $invoice,
                    $no++,
                    $rowDeduction,
                    $isFirstRowForReceipt ? $resolvedFee : null,
                    $isFirstRowForReceipt
                ));
                $isFirstRowForReceipt = false;
            }
        }

        return $rows;
    }

    /**
     * ค่าธรรมเนียม: ใช้ค่าที่บันทึกในใบรับ หรือคำนวณจากยอดรับจริง − รับสุทธิรวมของใบรับ
     */
    public function resolveReceiptFee(Receipt $receipt): ?float
    {
        if ($receipt->fee !== null) {
            return round((float) $receipt->fee, 2);
        }

        if ($receipt->actual_received_amount === null) {
            return null;
        }

        $totalNet = $this->computeReceiptNetReceiveTotal($receipt);

        return round((float) $receipt->actual_received_amount - $totalNet, 2);
    }

    /**
     * รับสุทธิรวมของใบรับ (รวมทุกกลุ่มใบวางบิลในใบรceipt)
     */
    public function computeReceiptNetReceiveTotal(Receipt $receipt): float
    {
        if (!$receipt->relationLoaded('items')) {
            $receipt->load(['items.children', 'items.invoiceNew']);
        }

        $parentItems = $receipt->items->whereNull('parent_id');

        if ($parentItems->isEmpty()) {
            $items = ReceiptItem::where('receipt_id', $receipt->id)->get();
            $fullAmount = (float) $items->where('is_deduction', false)->sum('amount');
            $deduction = (float) $items->where('is_deduction', true)->sum('amount');
            $income = $fullAmount - $deduction;
            $totals = $receipt->getTotals();
            [, $netReceive] = $this->computeDeduction3AndNetReceive($income, (float) $totals['total_amount']);

            return $netReceive;
        }

        $receiptDeduction = (float) ReceiptItem::where('receipt_id', $receipt->id)->where('is_deduction', true)->sum('amount');
        $normalGroups = $parentItems->where('is_deduction', false);
        $totalNet = 0.0;
        $isFirst = true;

        foreach ($normalGroups as $group) {
            $children = $group->children ?? collect();
            $fullAmount = (float) $children->sum('amount');
            $rowDeduction = $isFirst ? $receiptDeduction : 0.0;
            $isFirst = false;
            $income = $fullAmount - $rowDeduction;
            $vatAmount = round($income * self::VAT_RATE, 2);
            $total = $income + $vatAmount;
            [, $netReceive] = $this->computeDeduction3AndNetReceive($income, $total);
            $totalNet += $netReceive;
        }

        return round($totalNet, 2);
    }

    /**
     * @return object
     */
    private function buildRow(
        Receipt $receipt,
        $group,
        $invoice,
        int $no,
        float $deduction = 0,
        ?float $fee = null,
        bool $showFee = false
    ) {
        $children = $group->children ?? collect();
        $fullAmount = $children->sum('amount');
        $income = $fullAmount - $deduction;
        $vatAmount = round($income * self::VAT_RATE, 2);
        $total = $income + $vatAmount;
        [$deduction3, $netReceive] = $this->computeDeduction3AndNetReceive($income, $total);
        $paymentFields = $this->receiptPaymentFields($receipt);

        $guardCount = $children->count();

        $invStatus = $invoice ? ($invoice->status ?? 'pending') : null;

        return (object) [
            'no' => $no,
            'bill_no' => $invoice ? ($invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id) : '-',
            'invoice_new_id' => $invoice?->id,
            'invoice_status' => $invStatus,
            'receipt' => $receipt->ref_no ?? ('R' . $receipt->receipt_prefix_id),
            'receipt_id' => $receipt->id,
            'bill_status' => $invoice ? (($invoice->status ?? 'pending') === \App\Models\InvoiceNew::STATUS_COMPLETED ? __('วางแล้ว') : __('ยังไม่วาง')) : '-',
            'payment_status' => ($receipt->status ?? 'pending') === \App\Models\Receipt::STATUS_COMPLETED ? __('รับแล้ว') : __('ยังไม่รับ'),
            ...$paymentFields,
            'department' => $receipt->getDisplayCustomerName(),
            'guard' => $guardCount > 0 ? $guardCount : '-',
            'labor_cost' => $income,
            'full_amount' => $fullAmount,
            'deduction' => $deduction,
            'income' => $income,
            'tax_7' => $vatAmount,
            'total' => $total,
            'deduction_3' => $deduction3,
            'net_receive' => $netReceive,
            'fee' => $fee,
            'fee_is_manual' => $receipt->fee !== null,
            'show_fee' => $showFee,
            'show_actual_received' => $showFee,
            'receipt_net_receive_total' => $showFee ? $this->computeReceiptNetReceiveTotal($receipt) : null,
            'remark' => $group->notes ?? '-',
            'follow_up_status' => $receipt->follow_up_status,
            'show_follow_up_status' => $showFee,
            ...$this->receiptTransferFields($receipt, true),
        ];
    }

    /**
     * @return object
     */
    private function buildRowFromReceipt(Receipt $receipt, $invoice, int $no, ?float $fee, bool $showFee)
    {
        $items = ReceiptItem::where('receipt_id', $receipt->id)->get();
        $fullAmount = (float) $items->where('is_deduction', false)->sum('amount');
        $deduction = (float) $items->where('is_deduction', true)->sum('amount');
        $income = $fullAmount - $deduction;

        $totals = $receipt->getTotals();
        $vatAmount = $totals['vat_amount'];
        $total = $totals['total_amount'];
        [$deduction3, $netReceive] = $this->computeDeduction3AndNetReceive($income, $total);
        $paymentFields = $this->receiptPaymentFields($receipt);

        $invStatus = $invoice ? ($invoice->status ?? 'pending') : null;

        return (object) [
            'no' => $no,
            'bill_no' => $invoice ? ($invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id) : '-',
            'invoice_new_id' => $invoice?->id,
            'invoice_status' => $invStatus,
            'receipt' => $receipt->ref_no ?? ('R' . $receipt->receipt_prefix_id),
            'receipt_id' => $receipt->id,
            'bill_status' => $invoice ? (($invoice->status ?? 'pending') === \App\Models\InvoiceNew::STATUS_COMPLETED ? __('วางแล้ว') : __('ยังไม่วาง')) : '-',
            'payment_status' => ($receipt->status ?? 'pending') === \App\Models\Receipt::STATUS_COMPLETED ? __('รับแล้ว') : __('ยังไม่รับ'),
            ...$paymentFields,
            'department' => $receipt->getDisplayCustomerName(),
            'guard' => 0,
            'labor_cost' => $income,
            'full_amount' => $fullAmount,
            'deduction' => $deduction,
            'income' => $income,
            'tax_7' => $vatAmount,
            'total' => $total,
            'deduction_3' => $deduction3,
            'net_receive' => $netReceive,
            'fee' => $fee,
            'fee_is_manual' => $receipt->fee !== null,
            'show_fee' => $showFee,
            'show_actual_received' => $showFee,
            'receipt_net_receive_total' => $showFee ? $this->computeReceiptNetReceiveTotal($receipt) : null,
            'remark' => '-',
            'follow_up_status' => $receipt->follow_up_status,
            'show_follow_up_status' => $showFee,
            ...$this->receiptTransferFields($receipt, true),
        ];
    }

    /**
     * คำนวณยอดรวมจากข้อมูลรายงาน
     *
     * @return object{guard: int, labor_cost: float, full_amount: float, deduction: float, income: float, tax_7: float, total: float, deduction_3: float, net_receive: float, fee: float, actual_received_amount: float}
     */
    public function getTotals(Collection $reportData): object
    {
        $guard = 0;
        $laborCost = 0.0;
        $fullAmount = 0.0;
        $deduction = 0.0;
        $income = 0.0;
        $tax7 = 0.0;
        $total = 0.0;
        $deduction3 = 0.0;
        $netReceive = 0.0;
        $fee = 0.0;
        $actualReceivedAmount = 0.0;
        $countedReceipts = [];

        foreach ($reportData as $row) {
            if (is_numeric($row->guard ?? null)) {
                $guard += (int) $row->guard;
            }
            $laborCost += is_numeric($row->labor_cost ?? null) ? (float) $row->labor_cost : 0;
            $fullAmount += is_numeric($row->full_amount ?? null) ? (float) $row->full_amount : 0;
            $deduction += is_numeric($row->deduction ?? null) ? (float) $row->deduction : 0;
            $income += is_numeric($row->income ?? null) ? (float) $row->income : 0;
            $tax7 += is_numeric($row->tax_7 ?? null) ? (float) $row->tax_7 : 0;
            $total += is_numeric($row->total ?? null) ? (float) $row->total : 0;
            $deduction3 += is_numeric($row->deduction_3 ?? null) ? (float) $row->deduction_3 : 0;
            $netReceive += is_numeric($row->net_receive ?? null) ? (float) $row->net_receive : 0;

            $receiptId = $row->receipt_id ?? null;
            if ($receiptId && ! empty($row->show_actual_received) && ! isset($countedReceipts[$receiptId])) {
                if ($row->fee !== null && $row->fee !== '' && is_numeric($row->fee)) {
                    $fee += (float) $row->fee;
                }
                if ($row->actual_received_amount !== null && $row->actual_received_amount !== '' && is_numeric($row->actual_received_amount)) {
                    $actualReceivedAmount += (float) $row->actual_received_amount;
                }
                $countedReceipts[$receiptId] = true;
            }
        }

        return (object) [
            'guard' => $guard,
            'labor_cost' => $laborCost,
            'full_amount' => $fullAmount,
            'deduction' => $deduction,
            'income' => $income,
            'tax_7' => $tax7,
            'total' => $total,
            'deduction_3' => $deduction3,
            'net_receive' => $netReceive,
            'fee' => $fee,
            'actual_received_amount' => $actualReceivedAmount,
        ];
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function computeDeduction3AndNetReceive(float $laborCost, float $total): array
    {
        $deduction3 = round($laborCost * self::DEDUCTION_3_RATE, 2);
        $netReceive = round($total - $deduction3, 2);

        return [$deduction3, $netReceive];
    }

    /**
     * @return array{payment_received_date: string, actual_received_amount: float|null}
     */
    private function receiptPaymentFields(Receipt $receipt): array
    {
        return [
            'payment_received_date' => $receipt->payment_received_date ? dateFormatThaiBuddhist($receipt->payment_received_date) : '-',
            'actual_received_amount' => $receipt->actual_received_amount !== null ? (float) $receipt->actual_received_amount : null,
        ];
    }

    /**
     * @return array{transfer_date: string, transfer_date_value: string, show_transfer_date: bool}
     */
    private function receiptTransferFields(Receipt $receipt, bool $showTransferDate): array
    {
        $transferDate = $receipt->transfer_date;
        $transferDateValue = $transferDate ? Carbon::parse($transferDate)->format('Y-m-d') : '';

        return [
            'transfer_date' => $transferDate ? dateFormatThaiBuddhist($transferDate) : '-',
            'transfer_date_value' => $transferDateValue,
            'show_transfer_date' => $showTransferDate,
        ];
    }

    /**
     * ดึงรายการลูกค้าสำหรับ filter
     */
    public function getClientsForSelect(int $parentId): Collection
    {
        return \App\Models\User::where('parent_id', $parentId)
            ->whereIn('type', ['client'])
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id')
            ->prepend(__('-- เลือกลูกค้าทั้งหมด --'), '');
    }
}
