<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\WageRateAgreement;
use App\Services\Marketing\DocumentSequenceService;
use App\Services\ThaiPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WageRateAgreementController extends Controller
{
    public function index(Request $request)
    {
        $parentId = parentId();
        $statusFilter = trim((string) $request->query('status', ''));

        $query = WageRateAgreement::with(['client.users', 'clientLocation', 'contract', 'quotation'])
            ->where('parent_id', $parentId)
            ->orderByDesc('id');

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $agreements = $query->get();

        return view('marketing.wage-rate-agreements.index', compact('agreements', 'statusFilter'));
    }

    public function create(Request $request)
    {
        $parentId = parentId();
        $clients = Client::with('users')->where('parent_id', $parentId)->orderByDesc('id')->get();
        $locations = ClientLocation::where('parent_id', $parentId)->orderBy('site_name')->get();
        $quotations = Quotation::where('parent_id', $parentId)->orderByDesc('id')->limit(100)->get();
        $surveys = SiteSurveyInfo::where('parent_id', $parentId)->visibleTo(auth()->user())->orderByDesc('id')->limit(100)->get();
        $contracts = SecurityEmploymentContract::where('parent_id', $parentId)->orderByDesc('id')->limit(100)->get();

        $prefill = [
            'client_id' => $request->query('client_id'),
            'client_location_id' => $request->query('client_location_id'),
            'quotation_id' => $request->query('quotation_id'),
            'site_survey_info_id' => $request->query('site_survey_info_id'),
            'security_employment_contract_id' => $request->query('security_employment_contract_id'),
        ];

        return view('marketing.wage-rate-agreements.create', compact(
            'clients',
            'locations',
            'quotations',
            'surveys',
            'contracts',
            'prefill'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'nullable|integer|exists:clients,id',
            'client_location_id' => 'nullable|integer|exists:client_locations,id',
            'quotation_id' => 'nullable|integer|exists:quotations,id',
            'site_survey_info_id' => 'nullable|integer|exists:site_survey_infos,id',
            'security_employment_contract_id' => 'nullable|integer|exists:security_employment_contracts,id',
            'headcount' => 'required|integer|min:1',
            'shift_info' => 'nullable|string|max:255',
            'monthly_rate_per_guard' => 'required|numeric|min:0',
            'effective_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $parentId = parentId();
        $beYear = (int) date('Y') + 543;
        $agreementNo = Schema::hasTable('document_sequences')
            ? app(DocumentSequenceService::class)->nextNumber($parentId, 'wage_rate_agreement', 'WRA', (string) $beYear, 4)
            : sprintf('WRA-%d-%04d', $beYear, random_int(1, 9999));

        $headcount = (int) $validated['headcount'];
        $ratePerGuard = round((float) $validated['monthly_rate_per_guard'], 2);
        $totalMonthly = round($headcount * $ratePerGuard, 2);

        $status = !empty($validated['security_employment_contract_id'])
            ? WageRateAgreement::STATUS_DRAFT
            : WageRateAgreement::STATUS_PRE_CONTRACT_DRAFT;

        $agreement = WageRateAgreement::create([
            'parent_id' => $parentId,
            'agreement_no' => $agreementNo,
            'client_id' => $validated['client_id'] ?? null,
            'client_location_id' => $validated['client_location_id'] ?? null,
            'quotation_id' => $validated['quotation_id'] ?? null,
            'site_survey_info_id' => $validated['site_survey_info_id'] ?? null,
            'security_employment_contract_id' => $validated['security_employment_contract_id'] ?? null,
            'headcount' => $headcount,
            'shift_info' => $validated['shift_info'] ?? null,
            'monthly_rate_per_guard' => $ratePerGuard,
            'total_monthly_amount' => $totalMonthly,
            'effective_date' => $validated['effective_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => $status,
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('marketing.wage-rates.show', $agreement->id)
            ->with('success', __('สร้างใบตกลงอัตราค่าจ้างเรียบร้อยแล้ว'));
    }

    public function show(int $id)
    {
        $agreement = WageRateAgreement::with(['client.users', 'clientLocation', 'quotation', 'siteSurveyInfo', 'contract', 'creator', 'approver'])
            ->where('parent_id', parentId())
            ->findOrFail($id);

        $revisions = Schema::hasTable('document_revisions')
            ? DB::table('document_revisions')
                ->where('parent_id', parentId())
                ->where('document_type', 'wage_rate_agreement')
                ->where(function ($q) use ($agreement) {
                    $q->where('document_id', $agreement->id)
                        ->orWhere('original_document_id', $agreement->id);
                })
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('marketing.wage-rate-agreements.show', compact('agreement', 'revisions'));
    }

    public function approve(int $id)
    {
        $agreement = WageRateAgreement::where('parent_id', parentId())->findOrFail($id);

        if (!$agreement->isDraft()) {
            return redirect()
                ->route('marketing.wage-rates.show', $agreement->id)
                ->with('error', __('ไม่สามารถอนุมัติเอกสารในสถานะนี้ได้'));
        }

        // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง
        if ($agreement->created_by !== null && (int) $agreement->created_by === (int) Auth::id()) {
            return redirect()
                ->route('marketing.wage-rates.show', $agreement->id)
                ->with('error', __('ไม่สามารถอนุมัติเอกสารที่ตนเองจัดทำได้'));
        }

        $agreement->status = WageRateAgreement::STATUS_APPROVED;
        $agreement->approved_by = Auth::id();
        $agreement->approved_at = now();
        $agreement->save();

        return redirect()
            ->route('marketing.wage-rates.show', $agreement->id)
            ->with('success', __('อนุมัติใบตกลงอัตราค่าจ้างเรียบร้อยแล้ว'));
    }

    public function print(int $id)
    {
        $agreement = WageRateAgreement::with(['client.users', 'clientLocation', 'quotation', 'contract', 'approver'])
            ->where('parent_id', parentId())
            ->findOrFail($id);

        $settings = function_exists('settings') ? settings() : [];

        $pdf = app(ThaiPdfService::class)->fromView('marketing.wage-rate-agreements.print', compact('agreement', 'settings'));

        $safeNo = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $agreement->agreement_no);

        return $pdf->stream('wage-rate-agreement-' . $safeNo . '.pdf');
    }
}
