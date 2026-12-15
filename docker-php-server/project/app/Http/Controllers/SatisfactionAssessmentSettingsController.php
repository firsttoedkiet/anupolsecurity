<?php

namespace App\Http\Controllers;

use App\Models\SatisfactionAssessmentForm;
use App\Models\SatisfactionAssessmentFormItem;
use App\Models\SatisfactionAssessmentFormRatingLevel;
use Illuminate\Http\Request;

class SatisfactionAssessmentSettingsController extends Controller
{
    private const DEFAULT_RATING_LEVELS = [
        ['name' => 'ดีมาก', 'name_en' => 'Very Good', 'score' => 4],
        ['name' => 'ดี', 'name_en' => 'Good', 'score' => 3],
        ['name' => 'พอใช้', 'name_en' => 'Fair', 'score' => 2],
        ['name' => 'ปรับปรุง', 'name_en' => 'Needs Improvement', 'score' => 1],
    ];

    private const DEFAULT_ITEMS = [
        ['title' => 'คุณภาพการให้บริการของเจ้าหน้าที่', 'title_en' => 'Quality of staff service'],
        ['title' => 'ความรวดเร็วในการทำงานร่วมกัน', 'title_en' => 'Speed of collaboration'],
        ['title' => 'ความถูกต้องของข้อมูลในการให้บริการ', 'title_en' => 'Accuracy of information provided'],
        ['title' => 'ความสามารถในการดำเนินการตามที่ร้องขอ', 'title_en' => 'Ability to perform as requested'],
        ['title' => 'การใช้เทคโนโลยีสารสนเทศที่เกี่ยวข้อง', 'title_en' => 'Use of relevant information technology'],
        ['title' => 'การดูแลรักษาทรัพย์สินและสถานที่', 'title_en' => 'Maintenance of property and premises'],
        ['title' => 'การพัฒนาอย่างต่อเนื่องของบริษัท', 'title_en' => 'Continuous development of the company'],
    ];

    public function index()
    {
        if (!\Auth::user()->can('manage satisfaction assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $forms = SatisfactionAssessmentForm::withCount(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->orderBy('id', 'desc')
            ->paginate(datatableListPerPage())
            ->withQueryString();
        return view('satisfaction-assessment-settings.index', compact('forms'));
    }

    public function create()
    {
        if (!\Auth::user()->can('manage satisfaction assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        return view('satisfaction-assessment-settings.create');
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('manage satisfaction assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }
        $form = SatisfactionAssessmentForm::create([
            'name' => $request->name,
            'description' => $request->description,
            'parent_id' => parentId(),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $this->seedDefaultData($form);
        return redirect()->route('satisfaction-assessment-settings.edit', encrypt($form->id))
            ->with('success', __('Satisfaction assessment form successfully created.'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage satisfaction assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $form = SatisfactionAssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('satisfaction-assessment-settings.show', compact('form'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('manage satisfaction assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $form = SatisfactionAssessmentForm::with(['items', 'ratingLevels'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));
        return view('satisfaction-assessment-settings.edit', compact('form'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('manage satisfaction assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), [
            'name' => 'required',
        ]);
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }
        $form = SatisfactionAssessmentForm::where('parent_id', parentId())->findOrFail(decrypt($id));
        $form->update([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);
        $this->saveItems($form, $request);
        $this->saveRatingLevels($form, $request);
        return redirect()->route('satisfaction-assessment-settings.edit', encrypt($form->id))
            ->with('success', __('Satisfaction assessment form successfully updated.'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('manage satisfaction assessment form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $form = SatisfactionAssessmentForm::where('parent_id', parentId())->findOrFail(decrypt($id));
        $form->delete();
        return redirect()->route('satisfaction-assessment-settings.index')
            ->with('success', __('Satisfaction assessment form successfully deleted.'));
    }

    private function seedDefaultData(SatisfactionAssessmentForm $form)
    {
        foreach (self::DEFAULT_RATING_LEVELS as $idx => $level) {
            SatisfactionAssessmentFormRatingLevel::create([
                'satisfaction_assessment_form_id' => $form->id,
                'sort_order' => $idx,
                'name' => $level['name'],
                'name_en' => $level['name_en'],
                'score' => $level['score'],
            ]);
        }
        foreach (self::DEFAULT_ITEMS as $idx => $item) {
            SatisfactionAssessmentFormItem::create([
                'satisfaction_assessment_form_id' => $form->id,
                'sort_order' => $idx,
                'title' => $item['title'],
                'title_en' => $item['title_en'],
            ]);
        }
    }

    private function saveItems(SatisfactionAssessmentForm $form, Request $request)
    {
        SatisfactionAssessmentFormItem::where('satisfaction_assessment_form_id', $form->id)->delete();
        $titles = $request->input('item_title', []);
        $titlesEn = $request->input('item_title_en', []);
        foreach ($titles as $idx => $title) {
            $title = trim($title);
            if ($title !== '') {
                SatisfactionAssessmentFormItem::create([
                    'satisfaction_assessment_form_id' => $form->id,
                    'sort_order' => $idx,
                    'title' => $title,
                    'title_en' => trim($titlesEn[$idx] ?? ''),
                ]);
            }
        }
    }

    private function saveRatingLevels(SatisfactionAssessmentForm $form, Request $request)
    {
        $names = $request->input('rating_name', []);
        $namesEn = $request->input('rating_name_en', []);
        $scores = $request->input('rating_score', []);
        SatisfactionAssessmentFormRatingLevel::where('satisfaction_assessment_form_id', $form->id)->delete();
        foreach ($names as $idx => $name) {
            $name = trim($name);
            if ($name !== '') {
                SatisfactionAssessmentFormRatingLevel::create([
                    'satisfaction_assessment_form_id' => $form->id,
                    'sort_order' => $idx,
                    'name' => $name,
                    'name_en' => trim($namesEn[$idx] ?? ''),
                    'score' => (int) ($scores[$idx] ?? 0),
                ]);
            }
        }
    }
}
