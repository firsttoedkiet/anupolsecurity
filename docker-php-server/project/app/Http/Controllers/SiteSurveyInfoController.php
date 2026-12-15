<?php

namespace App\Http\Controllers;

use App\Repositories\SiteSurveyInfoRepository;
use App\Services\SiteSurveyInfoService;
use App\Services\SiteSurveyInfoSignatureImageService;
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
}
