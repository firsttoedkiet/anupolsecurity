<?php

namespace App\Http\Controllers;

use App\Repositories\RiskAssessmentRegisterRepository;
use App\Services\RiskAssessmentRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RiskAssessmentRegisterController extends Controller
{
    public function __construct(
        protected RiskAssessmentRegisterService $riskAssessmentRegisterService,
        protected RiskAssessmentRegisterRepository $riskAssessmentRegisterRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->riskAssessmentRegisterRepository->paginateForParent(parentId());

        return view('risk-assessment-register.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('risk-assessment-register.create', [
            'rows' => $this->riskAssessmentRegisterService->rowsForIndexForm(old('rows')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->riskAssessmentRegisterService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('risk-assessment-register.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('risk-assessment-register.index')->with('success', __('risk assessment register saved'));
    }

    public function show(int $risk_assessment_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->riskAssessmentRegisterRepository->findForParentOrFail(
            $risk_assessment_register,
            parentId()
        );
        $rows = $this->riskAssessmentRegisterService->enrichedRowsForModel($record);
        $rowSpanMeta = RiskAssessmentRegisterService::rowSpanMetaForPrint($rows);

        return view('risk-assessment-register.show', [
            'riskAssessmentRegister' => $record,
            'rows' => $rows,
            'rowSpanMeta' => $rowSpanMeta,
        ]);
    }

    public function edit(int $risk_assessment_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->riskAssessmentRegisterRepository->findForParentOrFail(
            $risk_assessment_register,
            parentId()
        );

        return view('risk-assessment-register.edit', [
            'riskAssessmentRegister' => $record,
            'rows' => $this->riskAssessmentRegisterService->rowsForEditForm($record->rows, old('rows')),
        ]);
    }

    public function update(Request $request, int $risk_assessment_register): RedirectResponse
    {
        if (! \Auth::user()->can('edit risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->riskAssessmentRegisterRepository->findForParentOrFail(
            $risk_assessment_register,
            parentId()
        );

        try {
            $this->riskAssessmentRegisterService->updateForParent($record, $request->all());
        } catch (ValidationException $e) {
            return redirect()
                ->route('risk-assessment-register.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('risk-assessment-register.index')->with('success', __('risk assessment register updated'));
    }

    public function destroy(int $risk_assessment_register): RedirectResponse
    {
        if (! \Auth::user()->can('delete risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->riskAssessmentRegisterRepository->findForParentOrFail(
            $risk_assessment_register,
            parentId()
        );
        $this->riskAssessmentRegisterRepository->delete($record);

        return redirect()->route('risk-assessment-register.index')->with('success', __('risk assessment register deleted'));
    }

    public function print(int $risk_assessment_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage risk assessment register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->riskAssessmentRegisterRepository->findForParentOrFail(
            $risk_assessment_register,
            parentId()
        );
        $rows = $this->riskAssessmentRegisterService->rowsForPrint($record);
        $rowSpanMeta = RiskAssessmentRegisterService::rowSpanMetaForPrint($rows);

        return view('risk-assessment-register.print', [
            'riskAssessmentRegister' => $record,
            'rows' => $rows,
            'rowSpanMeta' => $rowSpanMeta,
        ]);
    }
}
