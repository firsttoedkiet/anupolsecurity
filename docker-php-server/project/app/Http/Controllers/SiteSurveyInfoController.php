<?php

namespace App\Http\Controllers;

use App\Repositories\SiteSurveyInfoRepository;
use App\Services\SiteSurveyInfoService;
use App\Services\SiteSurveyInfoSignatureImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('site-survey-info.create');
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

        try {
            $this->siteSurveyInfoService->updateForParent($record, $request);
            $this->siteSurveyInfoSignatureImageService->syncInlineSignatures($record->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('site-survey-info.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('site-survey-info.index')->with('success', __('site survey info updated'));
    }

    public function destroy(int $site_survey_info): RedirectResponse
    {
        if (! \Auth::user()->can('delete site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());
        $this->siteSurveyInfoSignatureImageService->deleteStoredSignatures($record);
        $this->siteSurveyInfoService->deleteAttachments($record);
        $this->siteSurveyInfoRepository->delete($record);

        return redirect()->route('site-survey-info.index')->with('success', __('site survey info deleted'));
    }

    public function print(int $site_survey_info): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage site survey info')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->siteSurveyInfoRepository->findForParentOrFail($site_survey_info, parentId());

        return view('site-survey-info.print', [
            'record' => $record,
        ]);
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
