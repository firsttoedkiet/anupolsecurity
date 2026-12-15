<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentForm;
use App\Models\AssessmentResult;
use App\Models\User;
use Illuminate\Http\Request;

class PerformanceAssessmentController extends Controller
{
    public function index()
    {
        if (!\Auth::user()->can('manage performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessments = Assessment::with(['appraisee', 'appraiser', 'assessmentForm'])
            ->where('parent_id', parentId())
            ->orderBy('assessment_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);
        return view('performance-assessment.index', compact('assessments'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $forms = AssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->where('is_active', true)
            ->get();
        if ($forms->isEmpty()) {
            return redirect()->back()->with('error', __('Please create an assessment form first in System Configuration.'));
        }
        $guards = User::where('parent_id', parentId())->where('type', 'security guard')->orderBy('name')->get()->pluck('name', 'id');
        $guards->prepend(__('Select Appraisee'), '');
        $appraisers = User::where('parent_id', parentId())->whereNotIn('type', ['client', 'security guard'])->orderBy('name')->get()->pluck('name', 'id');
        $appraisers->prepend(__('Select Appraiser'), '');
        return view('performance-assessment.create', compact('forms', 'guards', 'appraisers'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'assessment_form_id' => 'required|exists:assessment_forms,id',
            'appraisee_id' => 'required|exists:users,id',
            'appraiser_id' => 'required|exists:users,id',
            'assessment_date' => 'required|date',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }
        $form = AssessmentForm::where('parent_id', parentId())->findOrFail($request->assessment_form_id);
        $assessment = Assessment::create([
            'parent_id' => parentId(),
            'assessment_form_id' => $form->id,
            'appraisee_id' => $request->appraisee_id,
            'appraiser_id' => $request->appraiser_id,
            'position' => $request->position,
            'assessment_date' => $request->assessment_date,
            'strengths' => $request->strengths,
            'weaknesses' => $request->weaknesses,
            'areas_for_development' => $request->areas_for_development,
        ]);
        $this->saveResults($assessment, $request);
        return redirect()->route('performance-assessment.show', encrypt($assessment->id))
            ->with('success', __('Assessment saved successfully.'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = Assessment::with(['appraisee', 'appraiser', 'assessmentForm.items', 'assessmentForm.ratingLevels', 'results.assessmentFormItem', 'results.assessmentFormRatingLevel'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('performance-assessment.show', compact('assessment'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = Assessment::with(['assessmentForm.items', 'assessmentForm.ratingLevels', 'results'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        $guards = User::where('parent_id', parentId())->where('type', 'security guard')->orderBy('name')->get()->pluck('name', 'id');
        $appraisers = User::where('parent_id', parentId())->whereNotIn('type', ['client', 'security guard'])->orderBy('name')->get()->pluck('name', 'id');
        return view('performance-assessment.edit', compact('assessment', 'guards', 'appraisers'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = Assessment::where('parent_id', parentId())->findOrFail(decrypt($id));
        $validator = \Validator::make($request->all(), [
            'appraisee_id' => 'required|exists:users,id',
            'appraiser_id' => 'required|exists:users,id',
            'assessment_date' => 'required|date',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }
        $assessment->update([
            'appraisee_id' => $request->appraisee_id,
            'appraiser_id' => $request->appraiser_id,
            'position' => $request->position,
            'assessment_date' => $request->assessment_date,
            'strengths' => $request->strengths,
            'weaknesses' => $request->weaknesses,
            'areas_for_development' => $request->areas_for_development,
        ]);
        $this->saveResults($assessment, $request);
        return redirect()->route('performance-assessment.show', encrypt($assessment->id))
            ->with('success', __('Assessment updated successfully.'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = Assessment::where('parent_id', parentId())->findOrFail(decrypt($id));
        $assessment->delete();
        return redirect()->route('performance-assessment.index')->with('success', __('Assessment deleted successfully.'));
    }

    public function print($id)
    {
        if (!\Auth::user()->can('manage performance assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = Assessment::with(['appraisee', 'appraiser', 'assessmentForm.items', 'assessmentForm.ratingLevels', 'results.assessmentFormItem', 'results.assessmentFormRatingLevel'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('performance-assessment.print', compact('assessment'));
    }

    private function saveResults(Assessment $assessment, Request $request)
    {
        AssessmentResult::where('assessment_id', $assessment->id)->delete();
        $formId = $assessment->assessment_form_id;
        $itemIds = $request->input('item_id.' . $formId, []);
        $ratingIds = $request->input('rating_level_id.' . $formId, []);
        $remarks = $request->input('remarks.' . $formId, []);
        foreach ($itemIds as $itemId) {
            if (empty($itemId)) {
                continue;
            }
            AssessmentResult::create([
                'assessment_id' => $assessment->id,
                'assessment_form_item_id' => $itemId,
                'assessment_form_rating_level_id' => $ratingIds[$itemId] ?? null,
                'remarks' => $remarks[$itemId] ?? null,
            ]);
        }
    }
}
