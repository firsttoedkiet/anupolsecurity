<?php

namespace App\Http\Controllers;

use App\Models\AssessmentForm;
use App\Models\AssessmentFormItem;
use App\Models\AssessmentFormRatingLevel;
use Illuminate\Http\Request;

class AssessmentFormController extends Controller
{
    private const DEFAULT_RATING_LEVELS = [
        ['name' => 'ดีเยี่ยม', 'name_en' => 'Excellent', 'score' => 90],
        ['name' => 'ดีมาก', 'name_en' => 'Very Good', 'score' => 85],
        ['name' => 'ดี', 'name_en' => 'Good', 'score' => 75],
        ['name' => 'พอใช้', 'name_en' => 'Satisfactory', 'score' => 65],
        ['name' => 'ปรับปรุง', 'name_en' => 'Needs Improvement', 'score' => 55],
    ];

    public function index()
    {
        if (!\Auth::user()->can('manage assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessmentForms = AssessmentForm::withCount(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->orderBy('id', 'desc')
            ->paginate(datatableListPerPage())
            ->withQueryString();
        return view('assessment-form.index', compact('assessmentForms'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        return view('assessment-form.create');
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }
        $form = AssessmentForm::create([
            'name' => $request->name,
            'description' => $request->description,
            'parent_id' => parentId(),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $this->seedDefaultRatingLevels($form);
        return redirect()->route('assessment-form.edit', encrypt($form->id))
            ->with('success', __('Assessment form successfully created.'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessmentForm = AssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('assessment-form.show', compact('assessmentForm'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessmentForm = AssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('assessment-form.edit', compact('assessmentForm'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }
        $form = AssessmentForm::where('parent_id', parentId())->findOrFail(decrypt($id));
        $form->update([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);
        $this->saveItems($form, $request);
        $this->saveRatingLevels($form, $request);
        return redirect()->route('assessment-form.edit', encrypt($form->id))
            ->with('success', __('Assessment form successfully updated.'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $assessmentForm = AssessmentForm::where('parent_id', parentId())->findOrFail(decrypt($id));
        $assessmentForm->delete();
        return redirect()->route('assessment-form.index')->with('success', __('Assessment form successfully deleted.'));
    }

    private function seedDefaultRatingLevels(AssessmentForm $form)
    {
        foreach (self::DEFAULT_RATING_LEVELS as $idx => $level) {
            AssessmentFormRatingLevel::create([
                'assessment_form_id' => $form->id,
                'sort_order' => $idx,
                'name' => $level['name'],
                'name_en' => $level['name_en'],
                'score' => $level['score'],
            ]);
        }
    }

    private function saveItems(AssessmentForm $form, Request $request)
    {
        AssessmentFormItem::where('assessment_form_id', $form->id)->delete();
        $titles = $request->input('item_title', []);
        foreach ($titles as $idx => $title) {
            $title = trim($title);
            if ($title !== '') {
                AssessmentFormItem::create([
                    'assessment_form_id' => $form->id,
                    'sort_order' => $idx,
                    'title' => $title,
                ]);
            }
        }
    }

    private function saveRatingLevels(AssessmentForm $form, Request $request)
    {
        $names = $request->input('rating_name', []);
        $namesEn = $request->input('rating_name_en', []);
        $scores = $request->input('rating_score', []);
        AssessmentFormRatingLevel::where('assessment_form_id', $form->id)->delete();
        foreach ($names as $idx => $name) {
            $name = trim($name);
            if ($name !== '') {
                AssessmentFormRatingLevel::create([
                    'assessment_form_id' => $form->id,
                    'sort_order' => $idx,
                    'name' => $name,
                    'name_en' => $namesEn[$idx] ?? null,
                    'score' => (int) ($scores[$idx] ?? 0),
                ]);
            }
        }
    }
}
