<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\ContractAddendum;
use App\Models\SecurityEmploymentContract;
use App\Services\Marketing\ContractAddendumService;
use App\Services\Marketing\DocumentSequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ContractAddendumController extends Controller
{
    public function __construct(
        protected ContractAddendumService $addendumService
    ) {
    }

    public function index(Request $request)
    {
        $parentId = parentId();
        $statusFilter = trim((string) $request->query('status', ''));

        $query = ContractAddendum::with(['contract.client.users', 'invoiceNew'])
            ->where('parent_id', $parentId)
            ->orderByDesc('id');

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $addendums = $query->get();

        return view('marketing.addendums.index', compact('addendums', 'statusFilter'));
    }

    public function create(Request $request)
    {
        $parentId = parentId();
        $contracts = SecurityEmploymentContract::with('client.users')
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->get();

        $selectedContractId = $request->query('security_employment_contract_id');
        $billingMode = config('marketing.addendum_billing_mode', ContractAddendumService::MODE_FULL_NEXT_MONTH);

        return view('marketing.addendums.create', compact('contracts', 'selectedContractId', 'billingMode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'security_employment_contract_id' => 'required|integer|exists:security_employment_contracts,id',
            'effective_date' => 'required|date',
            'headcount_delta' => 'required|integer',
            'monthly_rate_delta' => 'required|numeric',
            'reason' => 'nullable|string',
        ]);

        $parentId = parentId();
        $contract = SecurityEmploymentContract::where('parent_id', $parentId)
            ->findOrFail((int) $validated['security_employment_contract_id']);

        $beYear = (int) date('Y') + 543;
        $addendumNo = Schema::hasTable('document_sequences')
            ? app(DocumentSequenceService::class)->nextNumber($parentId, 'contract_addendum', 'ADD', (string) $beYear, 4)
            : sprintf('ADD-%d-%04d', $beYear, random_int(1, 9999));

        $oldHeadcount = (int) ($contract->head_count ?? 0) + (int) ($contract->guard_count ?? 0);
        $headcountDelta = (int) $validated['headcount_delta'];
        $newHeadcount = max(0, $oldHeadcount + $headcountDelta);

        $monthlyRateDelta = round((float) $validated['monthly_rate_delta'], 2);
        $newMonthlyTotal = max(0, round((float) ($contract->subtotal_amount ?? 0) + $monthlyRateDelta, 2));

        $addendum = ContractAddendum::create([
            'parent_id' => $parentId,
            'security_employment_contract_id' => $contract->id,
            'addendum_no' => $addendumNo,
            'effective_date' => $validated['effective_date'],
            'headcount_delta' => $headcountDelta,
            'old_headcount' => $oldHeadcount,
            'new_headcount' => $newHeadcount,
            'monthly_rate_delta' => $monthlyRateDelta,
            'new_monthly_total' => $newMonthlyTotal,
            'reason' => $validated['reason'] ?? null,
            'status' => ContractAddendum::STATUS_DRAFT,
        ]);

        return redirect()
            ->route('marketing.addendums.show', $addendum->id)
            ->with('success', __('สร้างบันทึกแนบท้ายสัญญาเรียบร้อยแล้ว'));
    }

    public function show(int $id)
    {
        $addendum = ContractAddendum::with(['contract.client.users', 'invoiceNew', 'approver'])
            ->where('parent_id', parentId())
            ->findOrFail($id);

        $fullMonthCalc = $this->addendumService->calculateAdjustment($addendum, ContractAddendumService::MODE_FULL_NEXT_MONTH);
        $proRateCalc = $this->addendumService->calculateAdjustment($addendum, ContractAddendumService::MODE_PRO_RATE);
        $defaultMode = config('marketing.addendum_billing_mode', ContractAddendumService::MODE_FULL_NEXT_MONTH);

        $revisions = Schema::hasTable('document_revisions')
            ? DB::table('document_revisions')
                ->where('parent_id', parentId())
                ->where('document_type', 'contract_addendum')
                ->where(function ($q) use ($addendum) {
                    $q->where('document_id', $addendum->id)
                        ->orWhere('original_document_id', $addendum->id);
                })
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('marketing.addendums.show', compact(
            'addendum',
            'fullMonthCalc',
            'proRateCalc',
            'defaultMode',
            'revisions'
        ));
    }

    public function approve(int $id)
    {
        $addendum = ContractAddendum::where('parent_id', parentId())->findOrFail($id);

        if (!$addendum->isDraft()) {
            return redirect()
                ->route('marketing.addendums.show', $addendum->id)
                ->with('error', __('ไม่สามารถอนุมัติบันทึกแนบท้ายในสถานะนี้ได้'));
        }

        $addendum->status = ContractAddendum::STATUS_APPROVED;
        $addendum->approved_by = Auth::id();
        $addendum->approved_at = now();
        $addendum->save();

        return redirect()
            ->route('marketing.addendums.show', $addendum->id)
            ->with('success', __('อนุมัติบันทึกแนบท้ายสัญญาเรียบร้อยแล้ว'));
    }

    public function applyToBilling(Request $request, int $id)
    {
        $addendum = ContractAddendum::where('parent_id', parentId())->findOrFail($id);
        $mode = $request->input('mode');

        try {
            $invoice = $this->addendumService->applyToNextBilling($addendum, $mode ?: null);

            return redirect()
                ->route('marketing.addendums.show', $addendum->id)
                ->with('success', __('นำไปปรับในใบวางบิลร่าง :no เรียบร้อยแล้ว', ['no' => $invoice->invoice_prefix_id]));
        } catch (RuntimeException $e) {
            return redirect()
                ->route('marketing.addendums.show', $addendum->id)
                ->with('error', $e->getMessage());
        }
    }
}
