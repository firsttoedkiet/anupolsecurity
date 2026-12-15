<?php

namespace App\Http\Controllers;

use App\Models\SatisfactionAssessment;
use App\Models\SatisfactionAssessmentForm;
use App\Models\SatisfactionAssessmentResult;
use App\Models\User;
use App\Services\SatisfactionAssessmentSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SatisfactionAssessmentController extends Controller
{
    public function __construct(
        protected SatisfactionAssessmentSignatureImageService $satisfactionAssessmentSignatureImageService
    ) {
    }
    public function index()
    {
        if (!\Auth::user()->can('manage satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessments = SatisfactionAssessment::with(['form', 'creator', 'client'])
            ->where('parent_id', parentId())
            ->orderBy('assessment_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15);
        return view('satisfaction-assessment.index', compact('assessments'));
    }

    public function create(Request $request)
    {
        if (!\Auth::user()->can('create satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $formId = $request->get('form_id');
        $forms = SatisfactionAssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($forms->isEmpty()) {
            return redirect()->route('satisfaction-assessment.index')
                ->with('error', __('Please create a form template first in Settings.'));
        }

        $form = $formId ? $forms->firstWhere('id', (int) $formId) : null;
        $form = $form ?? $forms->first();

        $clients = User::where('parent_id', parentId())
            ->where('type', 'client')
            ->orderBy('name')
            ->get();
        if ($clients->isEmpty()) {
            return redirect()->route('satisfaction-assessment.index')
                ->with('error', __('Please create a client first.'));
        }
        $clients = $clients->pluck('name', 'id');
        $clients->prepend(__('Select Customer'), '');

        return view('satisfaction-assessment.create', compact('forms', 'form', 'clients'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'satisfaction_assessment_form_id' => 'required|exists:satisfaction_assessment_forms,id',
            'client_id' => 'required|exists:users,id',
            'assessment_date' => 'required|date',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $form = SatisfactionAssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->findOrFail($request->satisfaction_assessment_form_id);

        $totalScore = 0;
        $scores = $request->input('scores', []);
        $remarks = $request->input('remarks', []);

        foreach ($form->items as $item) {
            $score = (int) ($scores[$item->id] ?? 0);
            $level = $form->ratingLevels->firstWhere('score', $score) ?? $form->ratingLevels->first();
            $totalScore += $score;
        }

        $maxScore = count($form->items) * (optional($form->ratingLevels)->max('score') ?: 4);
        $satisfactionRate = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0;
        $grade = SatisfactionAssessment::calculateGrade($satisfactionRate);

        $client = User::where('parent_id', parentId())->where('type', 'client')->findOrFail($request->client_id);

        $assessment = SatisfactionAssessment::create([
            'parent_id' => parentId(),
            'satisfaction_assessment_form_id' => $form->id,
            'client_id' => $client->id,
            'customer_name' => $client->name,
            'assessment_date' => $request->assessment_date,
            'total_score' => $totalScore,
            'satisfaction_rate' => $satisfactionRate,
            'grade' => $grade,
            'suggestions' => $request->suggestions,
            'improvement_details' => $request->improvement_details,
            'created_by' => \Auth::id(),
        ]);

        foreach ($form->items as $item) {
            $score = (int) ($scores[$item->id] ?? 0);
            $level = $form->ratingLevels->firstWhere('score', $score);
            SatisfactionAssessmentResult::create([
                'satisfaction_assessment_id' => $assessment->id,
                'satisfaction_assessment_form_item_id' => $item->id,
                'satisfaction_assessment_form_rating_level_id' => $level?->id,
                'score' => $score,
                'remarks' => $remarks[$item->id] ?? null,
            ]);
        }

        return redirect()->route('satisfaction-assessment.show', encrypt($assessment->id))
            ->with('success', __('Satisfaction assessment saved successfully.'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = SatisfactionAssessment::with(['form.items', 'form.ratingLevels', 'results.formItem', 'results.ratingLevel', 'client'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('satisfaction-assessment.show', compact('assessment'));
    }

    public function print($id)
    {
        if (!\Auth::user()->can('manage satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = SatisfactionAssessment::with(['form.items', 'form.ratingLevels', 'results.formItem', 'results.ratingLevel', 'client'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('satisfaction-assessment.print', compact('assessment'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = SatisfactionAssessment::with(['form.items', 'form.ratingLevels', 'results'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        $forms = SatisfactionAssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $clients = User::where('parent_id', parentId())
            ->where('type', 'client')
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id');
        $clients->prepend(__('Select Customer'), '');

        return view('satisfaction-assessment.edit', compact('assessment', 'forms', 'clients'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'client_id' => 'required|exists:users,id',
            'assessment_date' => 'required|date',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $assessment = SatisfactionAssessment::with(['form.items', 'form.ratingLevels'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        $totalScore = 0;
        $scores = $request->input('scores', []);
        $remarks = $request->input('remarks', []);

        foreach ($assessment->form->items as $item) {
            $totalScore += (int) ($scores[$item->id] ?? 0);
        }

        $maxScore = count($assessment->form->items) * (optional($assessment->form->ratingLevels)->max('score') ?: 4);
        $satisfactionRate = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0;
        $grade = SatisfactionAssessment::calculateGrade($satisfactionRate);

        $client = User::where('parent_id', parentId())->where('type', 'client')->findOrFail($request->client_id);

        $assessment->update([
            'client_id' => $client->id,
            'customer_name' => $client->name,
            'assessment_date' => $request->assessment_date,
            'total_score' => $totalScore,
            'satisfaction_rate' => $satisfactionRate,
            'grade' => $grade,
            'suggestions' => $request->suggestions,
            'improvement_details' => $request->improvement_details,
        ]);

        foreach ($assessment->form->items as $item) {
            $score = (int) ($scores[$item->id] ?? 0);
            $level = $assessment->form->ratingLevels->firstWhere('score', $score);
            SatisfactionAssessmentResult::updateOrCreate(
                [
                    'satisfaction_assessment_id' => $assessment->id,
                    'satisfaction_assessment_form_item_id' => $item->id,
                ],
                [
                    'satisfaction_assessment_form_rating_level_id' => $level?->id,
                    'score' => $score,
                    'remarks' => $remarks[$item->id] ?? null,
                ]
            );
        }

        return redirect()->route('satisfaction-assessment.show', encrypt($assessment->id))
            ->with('success', __('Satisfaction assessment updated successfully.'));
    }

    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('edit satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), SatisfactionAssessmentSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $assessment = SatisfactionAssessment::where('parent_id', parentId())->findOrFail(decrypt($id));

        try {
            $this->satisfactionAssessmentSignatureImageService->syncInlineSignatures($assessment, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->satisfactionAssessmentSignatureImageService->discardSignedAttachmentFile($assessment->fresh());
        $assessment->refresh();
        if (!$this->satisfactionAssessmentSignatureImageService->hasSignatory($assessment)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็น'))->withInput();
        }

        return redirect()->route('satisfaction-assessment.show', encrypt($assessment->id))
            ->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete satisfaction assessment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessment = SatisfactionAssessment::where('parent_id', parentId())->findOrFail(decrypt($id));
        $this->satisfactionAssessmentSignatureImageService->deleteSignatureFiles($assessment);
        $assessment->delete();
        return redirect()->route('satisfaction-assessment.index')
            ->with('success', __('Satisfaction assessment deleted successfully.'));
    }
}
