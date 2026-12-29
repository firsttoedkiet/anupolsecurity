<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\SiteSurveyInfo;
use App\Models\WebsiteQuoteRequest;
use App\Repositories\SiteSurveyInfoRepository;
use App\Services\SiteSurveyInfoService;
use App\Services\SiteSurveyInfoSignatureImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SiteSurveyInfoController extends Controller
{
    public function __construct(
        protected SiteSurveyInfoService $siteSurveyInfoService,
        protected SiteSurveyInfoRepository $siteSurveyInfoRepository,
        protected SiteSurveyInfoSignatureImageService $siteSurveyInfoSignatureImageService,
    ) {}

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->siteSurveyInfoRepository->paginateForParent(parentId());

        return view('site-survey-info.index', [
            'records' => $records,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('create site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $quotationId = (int) $request->old('quotation_id', $request->query('quotation_id', 0));
        $quotation = $quotationId > 0
            ? \App\Models\Quotation::query()->where('parent_id', parentId())->with('siteSurvey')->find($quotationId)
            : null;

        if ($quotation && ($pending = $quotation->pendingResurvey())) {
            return redirect()->route('marketing.v24.survey.show', $pending->id)
                ->with('info', __('ใบเสนอราคานี้มีใบสำรวจหน้างานใหม่อยู่แล้ว'));
        }
        if (!$quotation?->needs_resurvey) {
            $quotation = null;
        }

        $record = null;
        if ($quotation) {
            $previous = $quotation->siteSurvey;
            // quotations.client_id เก็บ users.id แต่ใบสำรวจเก็บ clients.id
            $record = new \App\Models\SiteSurveyInfo([
                'client_id' => $previous?->client_id
                    ?? \App\Models\Client::where('user_id', (int) $quotation->client_id)->value('id'),
                'establishment_name' => $previous?->establishment_name ?: $quotation->customer_name,
                'establishment_type' => $previous?->establishment_type,
                'location' => $previous?->location ?: $quotation->work_location,
                'latitude' => $previous?->latitude,
                'longitude' => $previous?->longitude,
                'employer_representative' => $previous?->employer_representative ?: $quotation->contact_person,
                'contact_phone' => $previous?->contact_phone,
            ]);
        }

        return view('site-survey-info.create', [
            'resurveyQuotation' => $quotation,
            'record' => $record,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->siteSurveyInfoService->createForParent(parentId(), $request);
            $this->siteSurveyInfoSignatureImageService->syncInlineSignatures($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('site-survey-info.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        $isDraft = strtolower(trim((string) $request->input('submit_action', 'submit'))) === 'draft'
            || ($record->status ?? null) === 'draft';

        if ($isDraft) {
            return redirect()
                ->route('site-survey-info.index')
                ->with('success', __('บันทึกร่างใบสำรวจหน้างานเรียบร้อยแล้ว (ยังไม่ส่งให้ฝ่ายปฏิบัติการ)'));
        }

        if (\Illuminate\Support\Facades\Route::has('marketing.v24.survey.show')) {
            return redirect()
                ->route('marketing.v24.survey.show', $record->id)
                ->with('success', __('บันทึกใบสำรวจหน้างานเรียบร้อยแล้ว — ส่งคำขอไปยังฝ่ายปฏิบัติการ (OP) เพื่อมอบหมายสายตรวจแล้ว'));
        }

        return redirect()->route('site-survey-info.index')->with('success', __('site survey info saved'));
    }

    public function show(int $site_survey_info): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());

        return view('site-survey-info.show', [
            'record' => $record,
        ]);
    }

    public function edit(int $site_survey_info): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());

        return view('site-survey-info.edit', [
            'record' => $record,
        ]);
    }

    public function update(Request $request, int $site_survey_info): RedirectResponse
    {
        if (! \Auth::user()->can('edit site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());
        $wasDraft = ($record->status ?? null) === 'draft';

        try {
            $updated = $this->siteSurveyInfoService->updateForParent($record, $request);
            $this->siteSurveyInfoSignatureImageService->syncInlineSignatures($updated, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('site-survey-info.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        if ($wasDraft && ($updated->status ?? null) === SiteSurveyInfo::STATUS_REQUESTED) {
            if (Route::has('marketing.v24.survey.show')) {
                return redirect()
                    ->route('marketing.v24.survey.show', $updated->id)
                    ->with('success', __('ส่งคำขอสำรวจหน้างานไปยังฝ่ายปฏิบัติการ (OP) เรียบร้อยแล้ว'));
            }

            return redirect()
                ->route('site-survey-info.index')
                ->with('success', __('ส่งคำขอสำรวจหน้างานไปยังฝ่ายปฏิบัติการ (OP) เรียบร้อยแล้ว'));
        }

        if (($updated->status ?? null) === 'draft') {
            return redirect()
                ->route('site-survey-info.index')
                ->with('success', __('บันทึกแบบร่างใบสำรวจหน้างานเรียบร้อยแล้ว (ยังไม่ส่งให้ฝ่ายปฏิบัติการ)'));
        }

        return redirect()->route('site-survey-info.index')->with('success', __('site survey info updated'));
    }

    /**
     * CMK-05: Submit an existing draft site survey directly to Operations (draft -> requested).
     */
    public function submitDraftToOp(Request $request, int $id): RedirectResponse
    {
        if (
            ! \Auth::user()->can('edit site survey info')
            && ! \Auth::user()->can('create site survey info')
            && ! \Auth::user()->can('manage site survey info')
        ) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($id, parentId());

        if (($record->status ?? null) !== 'draft') {
            return redirect()->back()->with('error', __('ใบสำรวจนี้ถูกส่งให้ฝ่ายปฏิบัติการไปแล้ว'));
        }

        if (trim((string) ($record->establishment_name ?? '')) === '' || trim((string) ($record->location ?? '')) === '') {
            return redirect()
                ->route('site-survey-info.edit', $record->id)
                ->with('error', __('กรุณาระบุชื่อหน่วยงานและสถานที่สำรวจให้ครบถ้วนก่อนส่งให้ฝ่ายปฏิบัติการ'));
        }

        $note = trim((string) $request->input('note', ''));
        $this->siteSurveyInfoService->submitDraftToOp($record, $note !== '' ? $note : null);

        if (Route::has('marketing.v24.survey.show')) {
            return redirect()
                ->route('marketing.v24.survey.show', $record->id)
                ->with('success', __('ส่งคำขอสำรวจหน้างานไปยังฝ่ายปฏิบัติการ (OP) เรียบร้อยแล้ว'));
        }

        return redirect()
            ->route('site-survey-info.index')
            ->with('success', __('ส่งคำขอสำรวจหน้างานไปยังฝ่ายปฏิบัติการ (OP) เรียบร้อยแล้ว'));
    }

    /**
     * CMK-04: JSON endpoint for the Card Modal Client Picker (Existing Clients & Prospect Leads).
     */
    public function clientPickerJson(Request $request): JsonResponse
    {
        $parentId = (int) parentId();
        $q = trim((string) $request->query('q', ''));
        $placeType = trim((string) $request->query('place_type', ''));
        $status = trim((string) $request->query('status', ''));

        $clientsQuery = Client::query()
            ->with(['users', 'location'])
            ->where('parent_id', $parentId)
            ->orderByDesc('id');

        if ($q !== '') {
            $like = '%' . $q . '%';
            $clientsQuery->where(function ($sub) use ($like) {
                $sub->where('contact_person', 'like', $like)
                    ->orWhere('contact_phone', 'like', $like)
                    ->orWhere('authorized_signatory_name', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhere('tax_id', 'like', $like)
                    ->orWhereHas('users', function ($u) use ($like) {
                        $u->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('phone_number', 'like', $like);
                    });
            });
        }

        $clients = $clientsQuery->limit(60)->get()->map(function (Client $c) {
            $firstLoc = $c->location->first();

            return [
                'id' => (int) $c->id,
                'source' => 'client',
                'client_id' => (int) $c->id,
                'website_quote_request_id' => null,
                'name' => (string) ($c->users?->name ?: ('Client #' . $c->id)),
                'contact_person' => (string) ($c->contact_person ?: ($c->authorized_signatory_name ?: '')),
                'employer_representative' => (string) ($c->authorized_signatory_name ?: ($c->contact_person ?: '')),
                'phone' => (string) ($c->contact_phone ?: ($c->users?->phone_number ?: '')),
                'place_type' => '',
                'address' => (string) ($c->address ?: ($firstLoc?->address ?: '')),
                'latitude' => (string) ($c->latitude ?: ($firstLoc?->latitude ?: '')),
                'longitude' => (string) ($c->longitude ?: ($firstLoc?->longitude ?: '')),
                'status' => (string) ($c->contract_status ?: 'Active'),
                'notes' => (string) ($c->contract_notes ?: ''),
            ];
        })->values();

        $leads = collect();
        if (Schema::hasTable('website_quote_requests')) {
            $leadsQuery = WebsiteQuoteRequest::query()->orderByDesc('id');

            if ($q !== '') {
                $like = '%' . $q . '%';
                $leadsQuery->where(function ($sub) use ($like) {
                    $sub->where('company_name', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('subject', 'like', $like)
                        ->orWhere('place_type', 'like', $like)
                        ->orWhere('message', 'like', $like);
                });
            }

            if ($placeType !== '') {
                $leadsQuery->where('place_type', $placeType);
            }

            if ($status !== '') {
                $leadsQuery->where('status', $status);
            }

            $leads = $leadsQuery->limit(60)->get()->map(function (WebsiteQuoteRequest $lead) {
                $displayName = trim((string) ($lead->company_name ?: $lead->name ?: ('Lead #' . $lead->id)));

                return [
                    'id' => (int) $lead->id,
                    'source' => 'lead',
                    'client_id' => $lead->converted_client_id ? (int) $lead->converted_client_id : null,
                    'website_quote_request_id' => (int) $lead->id,
                    'name' => $displayName,
                    'contact_person' => (string) ($lead->name ?: ''),
                    'employer_representative' => (string) ($lead->name ?: ''),
                    'phone' => (string) ($lead->phone ?: ''),
                    'place_type' => (string) ($lead->place_type ?: ''),
                    'address' => (string) ($lead->subject ?: ''),
                    'latitude' => '',
                    'longitude' => '',
                    'status' => (string) ($lead->status ?: WebsiteQuoteRequest::STATUS_NEW),
                    'notes' => (string) ($lead->message ?: ''),
                ];
            })->values();
        }

        return response()->json([
            'clients' => $clients,
            'leads' => $leads,
            'counts' => [
                'clients' => $clients->count(),
                'leads' => $leads->count(),
            ],
        ]);
    }

    public function destroy(int $site_survey_info): RedirectResponse
    {
        if (! \Auth::user()->can('delete site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $record->void($reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('site-survey-info.index')->with('success', __('site survey info deleted'));
    }

    public function print(int $site_survey_info): View|RedirectResponse
    {
        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());
        $isAssignedPatrol = ! empty($record->patrol_user_id) && (int) $record->patrol_user_id === (int) \Auth::id();

        if (! $isAssignedPatrol && ! \Auth::user()->can('manage site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('site-survey-info.print', [
            'record' => $record,
        ]);
    }

    private function rejectSurveyStatus(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : redirect()->back()->with('error', $message);
    }

    /**
     * MK-12: Operations accepts and schedules a site survey request (requested -> scheduled).
     */
    public function acceptAndSchedule(Request $request, int $site_survey_info): RedirectResponse|JsonResponse
    {
        if (! \Auth::user()->can('edit site survey info') && ! \Auth::user()->can('manage site survey info')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());

        abort_unless(
            \App\Services\Marketing\MarketingWorkflowLogService::isOperationsStaff(\Auth::user()),
            403,
            __('เฉพาะฝ่ายปฏิบัติการเท่านั้นที่ทำขั้นตอนนี้ได้')
        );
        if (! in_array($record->status, ['requested', 'scheduled'], true)) {
            return $this->rejectSurveyStatus($request, __('นัดสำรวจได้เฉพาะคำขอที่ยังไม่ได้มอบหมายสายตรวจ'));
        }

        try {
            $updated = $this->siteSurveyInfoService->acceptAndSchedule($record, $request, (int) \Auth::id());
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $e->errors()], 422);
            }

            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Site survey scheduled.'),
                'data' => $updated,
            ]);
        }

        return redirect()->back()->with('success', __('Site survey scheduled.'));
    }

    /**
     * MK-12: Operations submits survey results (scheduled -> returned).
     */
    public function submitResult(Request $request, int $site_survey_info): RedirectResponse|JsonResponse
    {
        if (! \Auth::user()->can('edit site survey info') && ! \Auth::user()->can('manage site survey info')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());

        // เมื่อมอบหมายสายตรวจแล้ว ผลต้องส่งจากฟอร์มสายตรวจและผ่านการตรวจของฝ่ายปฏิบัติการ
        if ((int) $record->patrol_user_id > 0) {
            abort(403, __('ใบสำรวจนี้มอบหมายสายตรวจแล้ว ต้องส่งผลจากฟอร์มสำรวจของสายตรวจ'));
        }
        abort_unless(
            \App\Services\Marketing\MarketingWorkflowLogService::isOperationsStaff(\Auth::user()),
            403,
            __('เฉพาะฝ่ายปฏิบัติการเท่านั้นที่ทำขั้นตอนนี้ได้')
        );
        if ($record->status !== 'scheduled') {
            return $this->rejectSurveyStatus($request, __('บันทึกผลได้เฉพาะใบสำรวจที่นัดหมายแล้ว'));
        }

        try {
            $updated = $this->siteSurveyInfoService->submitResult($record, $request);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $e->errors()], 422);
            }

            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Site survey results returned to Marketing.'),
                'data' => $updated,
            ]);
        }

        return redirect()->back()->with('success', __('Site survey results returned to Marketing.'));
    }
}
