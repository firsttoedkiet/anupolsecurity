<?php

namespace App\Http\Controllers\Marketing;

use App\Exports\MarketingContractBillingExport;
use App\Exports\MarketingExpiringContractsExport;
use App\Http\Controllers\Controller;
use App\Services\ThaiPdfService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class MarketingReportController extends Controller
{
    /**
     * MK-09 AC1: Contract total vs Billed (invoice_new) vs Received (receipts) — Read-only!
     * Matching priority:
     * 1. Direct link via invoice_new.security_employment_contract_id
     * 2. Legacy contract pointer via security_employment_contracts.invoice_new_id
     * 3. Fallback via clients.user_id + employer_client_location_id
     * 4. Fallback via clients.user_id
     */
    public function contractBilling(Request $request): View
    {
        $user = Auth::user();
        $this->authorizeReport($user);

        $parentId = $this->resolveParentId($user);
        $statusFilter = trim((string) $request->query('status', ''));

        [$rows, $summary] = $this->buildContractBillingData($parentId, $statusFilter);

        return view('marketing.reports.contract-billing', [
            'rows' => $rows,
            'summary' => $summary,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function exportContractBillingPdf(Request $request): Response
    {
        $user = Auth::user();
        $this->authorizeReport($user);

        $parentId = $this->resolveParentId($user);
        $statusFilter = trim((string) $request->query('status', ''));

        [$rows, $summary] = $this->buildContractBillingData($parentId, $statusFilter);

        $pdf = app(ThaiPdfService::class)->fromView('marketing.reports.contract-billing-pdf', [
            'rows' => $rows,
            'summary' => $summary,
            'statusFilter' => $statusFilter,
            'generatedAt' => Carbon::now(),
        ])->setPaper('a4', 'landscape');

        $filename = 'contract-billing-' . Carbon::now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    public function exportContractBillingExcel(Request $request): Response
    {
        $user = Auth::user();
        $this->authorizeReport($user);

        $parentId = $this->resolveParentId($user);
        $statusFilter = trim((string) $request->query('status', ''));

        [$rows] = $this->buildContractBillingData($parentId, $statusFilter);

        $filename = 'contract-billing-' . Carbon::now()->format('Ymd-His') . '.xlsx';
        $binary = Excel::raw(new MarketingContractBillingExport($rows), ExcelFormat::XLSX);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * MK-09 AC2: Contracts expiring within N days (default 90).
     */
    public function expiringContracts(Request $request): View
    {
        $user = Auth::user();
        $this->authorizeReport($user);

        $parentId = $this->resolveParentId($user);
        [$contracts, $days, $today, $until] = $this->buildExpiringContractsData($parentId, $request);

        return view('marketing.reports.expiring-contracts', [
            'contracts' => $contracts,
            'days' => $days,
            'today' => $today,
            'until' => $until,
        ]);
    }

    public function exportExpiringPdf(Request $request): Response
    {
        $user = Auth::user();
        $this->authorizeReport($user);

        $parentId = $this->resolveParentId($user);
        [$contracts, $days, $today, $until] = $this->buildExpiringContractsData($parentId, $request);

        $pdf = app(ThaiPdfService::class)->fromView('marketing.reports.expiring-contracts-pdf', [
            'contracts' => $contracts,
            'days' => $days,
            'today' => $today,
            'until' => $until,
            'generatedAt' => Carbon::now(),
        ])->setPaper('a4', 'landscape');

        $filename = 'expiring-contracts-' . Carbon::now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    public function exportExpiringExcel(Request $request): Response
    {
        $user = Auth::user();
        $this->authorizeReport($user);

        $parentId = $this->resolveParentId($user);
        [$contracts] = $this->buildExpiringContractsData($parentId, $request);

        $filename = 'expiring-contracts-' . Carbon::now()->format('Ymd-His') . '.xlsx';
        $binary = Excel::raw(new MarketingExpiringContractsExport($contracts), ExcelFormat::XLSX);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * @return array{0: Collection, 1: array<string, float|int>}
     */
    private function buildContractBillingData(int $parentId, string $statusFilter): array
    {
        $rows = collect();
        $summary = [
            'contract_total' => 0.0,
            'billed_total' => 0.0,
            'received_total' => 0.0,
            'outstanding_total' => 0.0,
            'contract_count' => 0,
        ];

        if (! Schema::hasTable('security_employment_contracts')) {
            return [$rows, $summary];
        }

        $query = DB::table('security_employment_contracts as c')
            ->where('c.parent_id', $parentId);

        if (Schema::hasColumn('security_employment_contracts', 'is_master_copy')) {
            $query->where(function ($q) {
                $q->whereNull('c.is_master_copy')->orWhere('c.is_master_copy', false);
            });
        }

        if ($statusFilter !== '' && Schema::hasColumn('security_employment_contracts', 'status')) {
            $query->where('c.status', $statusFilter);
        }

        $hasContractInvoiceNewFk = Schema::hasColumn('security_employment_contracts', 'invoice_new_id');

        $select = [
            'c.id',
            'c.contract_no',
            'c.employer_company_name',
            'c.employer_client_location_id',
            'c.contract_start_date',
            'c.contract_end_date',
            'c.total_amount',
            'c.status',
        ];
        if ($hasContractInvoiceNewFk) {
            $select[] = 'c.invoice_new_id as legacy_invoice_new_id';
        }

        $hasContractClientId = Schema::hasColumn('security_employment_contracts', 'client_id');
        if ($hasContractClientId && Schema::hasTable('clients')) {
            $query->leftJoin('clients as cl', 'cl.id', '=', 'c.client_id');
            $select[] = 'c.client_id';
            $select[] = 'cl.user_id as client_user_id';
            if (Schema::hasColumn('clients', 'billing_day')) {
                $select[] = 'cl.billing_day';
            }
        }

        $contracts = $query->select($select)
            ->orderByDesc('c.id')
            ->get();

        $hasInvoiceTable = Schema::hasTable('invoice_new');
        $hasInvoiceItemsTable = Schema::hasTable('invoice_new_items');
        $hasReceiptTable = Schema::hasTable('receipts');
        $hasInvoiceContractFk = $hasInvoiceTable && Schema::hasColumn('invoice_new', 'security_employment_contract_id');
        $vatRate = (float) config('vat.rate', 0.07);

        if ($hasInvoiceTable && $hasInvoiceItemsTable) {
            $itemSums = DB::table('invoice_new_items')
                ->select(
                    'invoice_new_id',
                    DB::raw('SUM(CASE WHEN is_deduction = 1 THEN -COALESCE(amount, 0) ELSE COALESCE(amount, 0) END) as net_subtotal')
                )
                ->groupBy('invoice_new_id')
                ->pluck('net_subtotal', 'invoice_new_id');

            $invoicesMeta = DB::table('invoice_new')
                ->where('parent_id', $parentId)
                ->get(array_values(array_filter([
                    'id',
                    'client_id',
                    'client_location_id',
                    'vat_included',
                    $hasInvoiceContractFk ? 'security_employment_contract_id' : null,
                ])));

            $receiptSumsByInvoice = [];
            if ($hasReceiptTable) {
                $receiptSumsByInvoice = DB::table('receipts')
                    ->where('parent_id', $parentId)
                    ->whereNotNull('invoice_new_id')
                    ->select(
                        'invoice_new_id',
                        DB::raw('SUM(COALESCE(actual_received_amount, 0)) as received_total'),
                        DB::raw('COUNT(*) as receipt_count')
                    )
                    ->groupBy('invoice_new_id')
                    ->get()
                    ->keyBy('invoice_new_id');
            }

            $invoicesById = [];
            $invoicesByContract = [];
            $legacyInvoicesByUserLocation = [];
            $legacyInvoicesByUser = [];

            foreach ($invoicesMeta as $inv) {
                $subTotal = (float) ($itemSums[$inv->id] ?? 0.0);
                $vatIncluded = (bool) ($inv->vat_included ?? true);
                $gross = $vatIncluded ? round($subTotal * (1 + $vatRate), 2) : round($subTotal, 2);
                $recMeta = $receiptSumsByInvoice[$inv->id] ?? null;
                $received = $recMeta ? (float) ($recMeta->received_total ?? 0.0) : 0.0;
                $receiptCount = $recMeta ? (int) ($recMeta->receipt_count ?? 0) : 0;

                $entry = [
                    'id' => (int) $inv->id,
                    'gross' => $gross,
                    'received' => $received,
                    'receipt_count' => $receiptCount,
                ];

                $invoicesById[(int) $inv->id] = $entry;

                $linkedContractId = $hasInvoiceContractFk ? ($inv->security_employment_contract_id ?? null) : null;
                if (! empty($linkedContractId)) {
                    $invoicesByContract[(int) $linkedContractId][] = $entry;
                } else {
                    $uId = (int) ($inv->client_id ?? 0);
                    $locId = (int) ($inv->client_location_id ?? 0);
                    if ($uId > 0 && $locId > 0) {
                        $legacyInvoicesByUserLocation[$uId . ':' . $locId][] = $entry;
                    } elseif ($uId > 0) {
                        $legacyInvoicesByUser[$uId][] = $entry;
                    }
                }
            }

            foreach ($contracts as $contract) {
                $contractValue = (float) ($contract->total_amount ?? 0.0);
                $matched = $invoicesByContract[(int) $contract->id] ?? [];

                $usedFallback = false;
                if (empty($matched) && $hasContractInvoiceNewFk) {
                    $legacyInvoiceId = (int) ($contract->legacy_invoice_new_id ?? 0);
                    if ($legacyInvoiceId > 0 && isset($invoicesById[$legacyInvoiceId])) {
                        $matched = [$invoicesById[$legacyInvoiceId]];
                        $usedFallback = true;
                    }
                }

                if (empty($matched)) {
                    $uId = (int) ($contract->client_user_id ?? 0);
                    $locId = (int) ($contract->employer_client_location_id ?? 0);
                    if ($uId > 0 && $locId > 0 && ! empty($legacyInvoicesByUserLocation[$uId . ':' . $locId])) {
                        $matched = $legacyInvoicesByUserLocation[$uId . ':' . $locId];
                        $usedFallback = true;
                    } elseif ($uId > 0 && ! empty($legacyInvoicesByUser[$uId])) {
                        $matched = $legacyInvoicesByUser[$uId];
                        $usedFallback = true;
                    }
                }

                $billed = 0.0;
                $received = 0.0;
                $invoiceCount = count($matched);
                $receiptCount = 0;

                foreach ($matched as $m) {
                    $billed += $m['gross'];
                    $received += $m['received'];
                    $receiptCount += $m['receipt_count'];
                }

                $billed = round($billed, 2);
                $received = round($received, 2);
                $outstanding = round($billed - $received, 2);

                $row = (object) [
                    'id' => $contract->id,
                    'contract_no' => $contract->contract_no,
                    'employer_company_name' => $contract->employer_company_name,
                    'contract_start_date' => $contract->contract_start_date,
                    'contract_end_date' => $contract->contract_end_date,
                    'status' => $contract->status,
                    'billing_day' => $contract->billing_day ?? null,
                    'contract_total' => $contractValue,
                    'billed_total' => $billed,
                    'received_total' => $received,
                    'outstanding_total' => $outstanding,
                    'invoice_count' => $invoiceCount,
                    'receipt_count' => $receiptCount,
                    'used_fallback' => $usedFallback,
                ];

                $rows->push($row);
                $summary['contract_total'] += $contractValue;
                $summary['billed_total'] += $billed;
                $summary['received_total'] += $received;
                $summary['outstanding_total'] += $outstanding;
            }
        } else {
            foreach ($contracts as $contract) {
                $contractValue = (float) ($contract->total_amount ?? 0.0);
                $rows->push((object) [
                    'id' => $contract->id,
                    'contract_no' => $contract->contract_no,
                    'employer_company_name' => $contract->employer_company_name,
                    'contract_start_date' => $contract->contract_start_date,
                    'contract_end_date' => $contract->contract_end_date,
                    'status' => $contract->status,
                    'billing_day' => $contract->billing_day ?? null,
                    'contract_total' => $contractValue,
                    'billed_total' => 0.0,
                    'received_total' => 0.0,
                    'outstanding_total' => 0.0,
                    'invoice_count' => 0,
                    'receipt_count' => 0,
                    'used_fallback' => false,
                ]);
                $summary['contract_total'] += $contractValue;
            }
        }

        $summary['contract_count'] = $rows->count();
        $summary['contract_total'] = round($summary['contract_total'], 2);
        $summary['billed_total'] = round($summary['billed_total'], 2);
        $summary['received_total'] = round($summary['received_total'], 2);
        $summary['outstanding_total'] = round($summary['outstanding_total'], 2);

        return [$rows, $summary];
    }

    /**
     * @return array{0: Collection, 1: int, 2: Carbon, 3: Carbon}
     */
    private function buildExpiringContractsData(int $parentId, Request $request): array
    {
        $days = (int) $request->query('days', config('marketing.expiring_contract_days', 90));
        if ($days <= 0 || $days > 365) {
            $days = 90;
        }

        $today = Carbon::today();
        $until = $today->copy()->addDays($days);

        $contracts = collect();
        if (Schema::hasTable('security_employment_contracts')) {
            $query = DB::table('security_employment_contracts as c')
                ->where('c.parent_id', $parentId)
                ->whereNotNull('c.contract_end_date')
                ->whereBetween('c.contract_end_date', [$today->toDateString(), $until->toDateString()]);

            if (Schema::hasColumn('security_employment_contracts', 'is_master_copy')) {
                $query->where(function ($q) {
                    $q->whereNull('c.is_master_copy')->orWhere('c.is_master_copy', false);
                });
            }

            $select = [
                'c.id',
                'c.contract_no',
                'c.employer_company_name',
                'c.contract_start_date',
                'c.contract_end_date',
                'c.total_amount',
                'c.status',
            ];

            if (Schema::hasColumn('security_employment_contracts', 'client_id') && Schema::hasTable('clients')) {
                $query->leftJoin('clients as cl', 'cl.id', '=', 'c.client_id');
                if (Schema::hasColumn('clients', 'contact_person')) {
                    $select[] = 'cl.contact_person';
                }
                if (Schema::hasColumn('clients', 'contact_phone')) {
                    $select[] = 'cl.contact_phone';
                }
                if (Schema::hasColumn('clients', 'billing_day')) {
                    $select[] = 'cl.billing_day';
                }
            }

            $contracts = $query->select($select)
                ->orderBy('c.contract_end_date')
                ->get()
                ->map(function ($row) use ($today) {
                    $endDate = Carbon::parse($row->contract_end_date)->startOfDay();
                    $row->days_remaining = (int) $today->diffInDays($endDate, false);
                    return $row;
                });
        }

        return [$contracts, $days, $today, $until];
    }

    private function resolveParentId($user): int
    {
        if (function_exists('parentId')) {
            return (int) parentId();
        }

        return (int) ($user->parent_id ?: $user->id);
    }

    private function authorizeReport($user): void
    {
        if (! $user) {
            abort(401);
        }

        if (
            in_array($user->type, ['super admin', 'owner'], true)
            || $user->can('export marketing report')
            || $user->can('view billing status')
            || $user->can('manage marketing dashboard')
            || $user->can('manage security employment contract')
        ) {
            return;
        }

        abort(403, __('Permission denied.'));
    }
}
