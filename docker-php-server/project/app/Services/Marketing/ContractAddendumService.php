<?php

namespace App\Services\Marketing;

use App\Models\Client;
use App\Models\ContractAddendum;
use App\Models\InvoiceNew;
use App\Models\InvoiceNewItem;
use App\Models\SecurityEmploymentContract;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class ContractAddendumService
{
    public const MODE_FULL_NEXT_MONTH = 'full_next_month';
    public const MODE_PRO_RATE = 'pro_rate';

    /**
     * Calculate billing adjustment amount for a contract addendum.
     * Supports 'full_next_month' and 'pro_rate'.
     */
    public function calculateAdjustment(ContractAddendum $addendum, ?string $mode = null): array
    {
        $resolvedMode = $mode !== null && $mode !== ''
            ? $mode
            : (string) config('marketing.addendum_billing_mode', self::MODE_FULL_NEXT_MONTH);

        if (!in_array($resolvedMode, [self::MODE_FULL_NEXT_MONTH, self::MODE_PRO_RATE], true)) {
            throw new InvalidArgumentException("Unsupported addendum billing mode: {$resolvedMode}");
        }

        $monthlyDelta = (float) $addendum->monthly_rate_delta;
        $effectiveDate = $addendum->effective_date instanceof Carbon
            ? $addendum->effective_date->copy()
            : Carbon::parse($addendum->effective_date);

        $daysInMonth = (int) $effectiveDate->daysInMonth;

        if ($resolvedMode === self::MODE_PRO_RATE) {
            $activeDays = max(0, $daysInMonth - (int) $effectiveDate->day + 1);
            $factor = $daysInMonth > 0 ? ($activeDays / $daysInMonth) : 1.0;
            $adjustmentAmount = round($monthlyDelta * $factor, 2);
        } else {
            $activeDays = $daysInMonth;
            $factor = 1.0;
            $adjustmentAmount = round($monthlyDelta, 2);
        }

        return [
            'mode' => $resolvedMode,
            'effective_date' => $effectiveDate->toDateString(),
            'days_in_month' => $daysInMonth,
            'active_days' => $activeDays,
            'factor' => $factor,
            'monthly_rate_delta' => round($monthlyDelta, 2),
            'adjustment_amount' => $adjustmentAmount,
        ];
    }

    /**
     * Apply an approved addendum to the next pending draft InvoiceNew.
     * Never mutates completed invoices or receipts.
     */
    public function applyToNextBilling(ContractAddendum $addendum, ?string $mode = null): InvoiceNew
    {
        if ($addendum->status === ContractAddendum::STATUS_VOID || $addendum->status === ContractAddendum::STATUS_SUPERSEDED) {
            throw new RuntimeException('Cannot apply a void or superseded addendum to billing.');
        }

        if ($addendum->status === ContractAddendum::STATUS_DRAFT) {
            throw new RuntimeException('Addendum must be approved before applying to billing.');
        }

        $contract = SecurityEmploymentContract::find($addendum->security_employment_contract_id);
        if (!$contract) {
            throw new RuntimeException('Linked security employment contract not found.');
        }

        $calc = $this->calculateAdjustment($addendum, $mode);

        return DB::transaction(function () use ($addendum, $contract, $calc): InvoiceNew {
            // If already applied to a pending invoice, return that invoice directly.
            if ($addendum->invoice_new_id) {
                $existingLinked = InvoiceNew::find($addendum->invoice_new_id);
                if ($existingLinked && $existingLinked->isPending()) {
                    return $existingLinked;
                }
            }

            // Bridge clients.id -> users.id for invoice_new.client_id
            $invoiceUserId = null;
            if ($contract->client_id) {
                $client = Client::find($contract->client_id);
                $invoiceUserId = $client ? $client->user_id : null;
            }

            $hasContractFk = Schema::hasColumn('invoice_new', 'security_employment_contract_id');

            // Try to find an existing pending draft invoice linked to this contract (never completed!).
            $invoice = null;
            if ($hasContractFk) {
                $invoice = InvoiceNew::where('parent_id', $addendum->parent_id)
                    ->where('security_employment_contract_id', $contract->id)
                    ->where('status', InvoiceNew::STATUS_PENDING)
                    ->orderByDesc('id')
                    ->first();
            }

            if (!$invoice) {
                $effectiveDate = Carbon::parse($calc['effective_date']);
                $periodStart = $calc['mode'] === self::MODE_FULL_NEXT_MONTH
                    ? $effectiveDate->copy()->addMonthNoOverflow()->startOfMonth()
                    : $effectiveDate->copy()->startOfMonth();
                $periodEnd = $periodStart->copy()->endOfMonth();

                $prefix = $this->nextInvoicePrefix((int) $addendum->parent_id);

                $payload = [
                    'invoice_prefix_id' => $prefix,
                    'parent_id' => (int) $addendum->parent_id,
                    'client_id' => $invoiceUserId,
                    'client_location_id' => $contract->employer_client_location_id,
                    'customer_name' => $contract->employer_company_name,
                    'customer_address' => $contract->employer_address,
                    'invoice_date' => now()->toDateString(),
                    'status' => InvoiceNew::STATUS_PENDING,
                    'vat_included' => ((float) ($contract->vat_rate ?? 7)) > 0,
                    'period_start_date' => $periodStart->toDateString(),
                    'period_end_date' => $periodEnd->toDateString(),
                ];

                if ($hasContractFk) {
                    $payload['security_employment_contract_id'] = $contract->id;
                }

                $invoice = InvoiceNew::create($payload);
            }

            $absAmount = abs((float) $calc['adjustment_amount']);
            $isDeduction = ((float) $calc['adjustment_amount']) < 0;
            $deltaLabel = $addendum->headcount_delta >= 0
                ? '+' . $addendum->headcount_delta
                : (string) $addendum->headcount_delta;

            $modeLabel = $calc['mode'] === self::MODE_PRO_RATE
                ? sprintf('pro-rate %d/%d วัน', $calc['active_days'], $calc['days_in_month'])
                : 'เต็มเดือนถัดไป';

            $nextSort = ((int) InvoiceNewItem::where('invoice_new_id', $invoice->id)->max('sort_order')) + 1;

            InvoiceNewItem::create([
                'invoice_new_id' => $invoice->id,
                'parent_id' => null,
                'sort_order' => $nextSort,
                'description' => sprintf(
                    'ปรับตามบันทึกแนบท้าย %s (%s คน, %s)',
                    $addendum->addendum_no,
                    $deltaLabel,
                    $modeLabel
                ),
                'quantity' => 1,
                'unit_price' => $absAmount,
                'amount' => $absAmount,
                'is_deduction' => $isDeduction,
                'notes' => $addendum->reason,
            ]);

            $addendum->invoice_new_id = $invoice->id;
            $addendum->status = ContractAddendum::STATUS_APPLIED_TO_BILLING;
            $addendum->save();

            return $invoice->fresh();
        });
    }

    private function nextInvoicePrefix(int $parentId): int
    {
        if (Schema::hasTable('document_sequences')) {
            $seq = app(DocumentSequenceService::class)->nextNumber($parentId, 'invoice_new_addendum', 'INV-ADD', null, 4);
            if (preg_match('/-(\d+)$/', $seq, $m)) {
                return (int) $m[1];
            }
        }

        return ((int) InvoiceNew::where('parent_id', $parentId)->max('invoice_prefix_id')) + 1;
    }
}
