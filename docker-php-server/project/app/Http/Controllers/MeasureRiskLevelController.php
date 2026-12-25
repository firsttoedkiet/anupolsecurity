<?php

namespace App\Http\Controllers;

use App\Models\MeasureRiskLevel;
use App\Services\MeasureRiskLevelSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MeasureRiskLevelController extends Controller
{
    public function __construct(
        protected MeasureRiskLevelSignatureImageService $measureRiskLevelSignatureImageService
    ) {
    }
    public const TOPIC_ITEMS = [
        ['group' => 1, 'number' => '1.1', 'label' => 'สถานที่ตั้ง'],
        ['group' => 1, 'number' => '1.2', 'label' => 'การออกตรวจพื้นที่'],
        ['group' => 1, 'number' => '1.3', 'label' => 'การบุกรุก'],
        ['group' => 1, 'number' => '1.4', 'label' => 'ถนน'],
        ['group' => 1, 'number' => '1.5', 'label' => 'สถานที่รอบข้าง'],
        ['group' => 2, 'number' => '2.1', 'label' => 'รั้ว'],
        ['group' => 2, 'number' => '2.2', 'label' => 'หลังคา'],
        ['group' => 2, 'number' => '2.3', 'label' => 'ประตู'],
        ['group' => 2, 'number' => '2.4', 'label' => 'หน้าต่าง'],
        ['group' => 2, 'number' => '2.5', 'label' => 'กุญแจ'],
        ['group' => 3, 'number' => '3.1', 'label' => 'เฟอร์นิเจอร์'],
        ['group' => 3, 'number' => '3.2', 'label' => 'อุปกรณ์เครื่องไฟฟ้า'],
        ['group' => 3, 'number' => '3.3', 'label' => 'อุปกรณ์อีเล็กทรอนิก'],
        ['group' => 4, 'number' => '4.1', 'label' => 'การควบคุม'],
        ['group' => 4, 'number' => '4.2', 'label' => 'การควบคุมกุญแจ'],
        ['group' => 4, 'number' => '4.3', 'label' => 'เขตหวงห้าม'],
        ['group' => 4, 'number' => '4.4', 'label' => 'จุดที่สามารถปืนเข้าห้องได้'],
        ['group' => 4, 'number' => '4.5', 'label' => 'การผ่านเข้าพื้นที่'],
        ['group' => 5, 'number' => '5.1', 'label' => 'เครื่องระบายอากาศ'],
        ['group' => 5, 'number' => '5.2', 'label' => 'น้ำเสีย'],
    ];

    public const TOPIC_GROUPS = [
        1 => 'พื้นที่รอบนอก',
        2 => 'พื้นที่เขตแดนภายใน',
        3 => 'ประเภทของสิ่งของที่มีอยู่',
        4 => 'การผ่านเข้า-ออก',
        5 => 'สิ่งแวดล้อม',
    ];

    public function index()
    {
        if (!\Auth::user()->can('manage measure risk level') && !\Auth::user()->can('create measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = MeasureRiskLevel::withCount('entries')
            ->where('parent_id', parentId())
            ->orderBy('survey_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('measure-risk-leve.index', compact('records'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('measure-risk-leve.create');
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'organization_name' => 'nullable|string|max:255',
            'survey_date' => 'required|date',
            'surveyor_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $record = MeasureRiskLevel::create([
            'parent_id' => parentId(),
            'organization_name' => $request->organization_name,
            'survey_date' => $request->survey_date,
            'surveyor_name' => $request->surveyor_name,
        ]);

        $this->saveEntries($record, $request);

        return redirect()->route('measure-risk-leve.show', encrypt($record->id))
            ->with('success', __('บันทึกแบบฟอร์มการวัดระดับความเสี่ยงสำเร็จ'));
    }

    public function show($measure_risk_leve)
    {
        $record = MeasureRiskLevel::with('entries')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($measure_risk_leve));

        if (!\Auth::user()->can('manage measure risk level') && !\Auth::user()->can('create measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('measure-risk-leve.show', compact('record'));
    }

    public function edit($measure_risk_leve)
    {
        $record = MeasureRiskLevel::with('entries')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($measure_risk_leve));

        if (!\Auth::user()->can('edit measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('measure-risk-leve.edit', compact('record'));
    }

    public function update(Request $request, $measure_risk_leve)
    {
        $record = MeasureRiskLevel::where('parent_id', parentId())->findOrFail(decrypt($measure_risk_leve));

        if (!\Auth::user()->can('edit measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'organization_name' => 'nullable|string|max:255',
            'survey_date' => 'required|date',
            'surveyor_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $record->update([
            'organization_name' => $request->organization_name,
            'survey_date' => $request->survey_date,
            'surveyor_name' => $request->surveyor_name,
        ]);

        $this->saveEntries($record, $request);

        return redirect()->route('measure-risk-leve.show', encrypt($record->id))
            ->with('success', __('บันทึกแบบฟอร์มการวัดระดับความเสี่ยงสำเร็จ'));
    }

    public function destroy($measure_risk_leve)
    {
        $record = MeasureRiskLevel::where('parent_id', parentId())->findOrFail(decrypt($measure_risk_leve));

        if (!\Auth::user()->can('delete measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->measureRiskLevelSignatureImageService->deleteSignatureFiles($record);

        $record->delete();

        return redirect()->route('measure-risk-leve.index')
            ->with('success', __('ลบแบบฟอร์มการวัดระดับความเสี่ยงสำเร็จ'));
    }

    public function print($id)
    {
        $record = MeasureRiskLevel::with('entries')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        if (!\Auth::user()->can('manage measure risk level') && !\Auth::user()->can('create measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('measure-risk-leve.print', compact('record'));
    }

    public function printBlank(Request $request)
    {
        if (!\Auth::user()->can('manage measure risk level') && !\Auth::user()->can('create measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $surveyDate = $request->get('survey_date', date('Y-m-d'));
        $organizationName = $request->get('organization_name', '');

        return view('measure-risk-leve.print-blank', compact('surveyDate', 'organizationName'));
    }

    public function storeWithAttachment(Request $request)
    {
        if (!\Auth::user()->can('create measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'organization_name' => 'nullable|string|max:255',
            'survey_date' => 'required|date',
            'surveyor_name' => 'nullable|string|max:255',
            'signed_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $record = MeasureRiskLevel::create([
            'parent_id' => parentId(),
            'organization_name' => $request->organization_name,
            'survey_date' => $request->survey_date,
            'surveyor_name' => $request->surveyor_name,
        ]);

        $file = $request->file('signed_attachment');
        $ext = $file->getClientOriginalExtension();
        $name = 'mrl-' . $record->id . '-' . time() . '.' . $ext;
        $file->storeAs('upload/measure-risk-level', $name, 'public');
        $record->signed_attachment = $name;
        $record->save();

        return redirect()->route('measure-risk-leve.show', encrypt($record->id))
            ->with('success', __('สร้างรายการและแนบเอกสารสำเร็จ'));
    }

    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('edit measure risk level')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), MeasureRiskLevelSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $record = MeasureRiskLevel::where('parent_id', parentId())->findOrFail(decrypt($id));

        try {
            $this->measureRiskLevelSignatureImageService->syncInlineSignatures($record, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->measureRiskLevelSignatureImageService->discardSignedAttachmentFile($record->fresh());
        $record->refresh();
        if (!$this->measureRiskLevelSignatureImageService->hasSignatory($record)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็น'))->withInput();
        }

        return redirect()->route('measure-risk-leve.show', encrypt($record->id))
            ->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    private function saveEntries(MeasureRiskLevel $record, Request $request)
    {
        $record->entries()->delete();
        $items = $request->input('entries', []);
        $totalScore = 0;

        foreach (self::TOPIC_ITEMS as $i => $topic) {
            $key = $topic['number'];
            $row = $items[$key] ?? [];
            $score = isset($row['score']) && $row['score'] !== '' ? (int) $row['score'] : null;
            if ($score !== null && $score >= 0 && $score <= 10) {
                $totalScore += $score;
            }

            $record->entries()->create([
                'sort_order' => $i + 1,
                'topic_group' => $topic['group'],
                'topic_number' => $topic['number'],
                'topic_label' => $topic['label'],
                'item_type' => $row['item_type'] ?? null,
                'score' => $score,
            ]);
        }

        $record->total_score = (float) $totalScore;
        $record->risk_percentage = $totalScore > 0 ? (float) round(($totalScore * 100) / 200, 2) : null;
        $record->save();
    }
}
