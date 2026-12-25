<?php

namespace App\Http\Controllers;

use App\Models\ThirdPartyRecord;
use App\Services\ThirdPartyRecordSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ThirdPartyRecordController extends Controller
{
    public function __construct(
        protected ThirdPartyRecordSignatureImageService $thirdPartyRecordSignatureImageService
    ) {
    }
    public function index()
    {
        if (!\Auth::user()->can('manage third party record') && !\Auth::user()->can('create third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = ThirdPartyRecord::withCount('entries')
            ->where('parent_id', parentId())
            ->orderBy('record_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('third-party-record.index', compact('records'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('third-party-record.create');
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'record_date' => 'required|date',
            'title' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $record = ThirdPartyRecord::create([
            'parent_id' => parentId(),
            'record_date' => $request->record_date,
            'title' => $request->title,
        ]);

        $this->saveEntries($record, $request);

        return redirect()->route('third-party-record.show', encrypt($record->id))
            ->with('success', __('บันทึกบุคคลภายนอกสำเร็จ'));
    }

    public function show($third_party_record)
    {
        $record = ThirdPartyRecord::with('entries')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($third_party_record));

        if (!\Auth::user()->can('manage third party record') && !\Auth::user()->can('create third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('third-party-record.show', compact('record'));
    }

    public function edit($third_party_record)
    {
        $record = ThirdPartyRecord::with('entries')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($third_party_record));

        if (!\Auth::user()->can('edit third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('third-party-record.edit', compact('record'));
    }

    public function update(Request $request, $third_party_record)
    {
        $record = ThirdPartyRecord::where('parent_id', parentId())->findOrFail(decrypt($third_party_record));

        if (!\Auth::user()->can('edit third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'record_date' => 'required|date',
            'title' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $record->update([
            'record_date' => $request->record_date,
            'title' => $request->title,
        ]);

        $this->saveEntries($record, $request);

        return redirect()->route('third-party-record.show', encrypt($record->id))
            ->with('success', __('บันทึกบุคคลภายนอกสำเร็จ'));
    }

    public function destroy($third_party_record)
    {
        $record = ThirdPartyRecord::where('parent_id', parentId())->findOrFail(decrypt($third_party_record));

        if (!\Auth::user()->can('delete third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->thirdPartyRecordSignatureImageService->deleteSignatureFiles($record);

        $record->delete();

        return redirect()->route('third-party-record.index')
            ->with('success', __('ลบบันทึกบุคคลภายนอกสำเร็จ'));
    }

    public function print($id)
    {
        $record = ThirdPartyRecord::with('entries')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        if (!\Auth::user()->can('manage third party record') && !\Auth::user()->can('create third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('third-party-record.print', compact('record'));
    }

    public function printBlank(Request $request)
    {
        if (!\Auth::user()->can('manage third party record') && !\Auth::user()->can('create third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $recordDate = $request->get('record_date', date('Y-m-d'));
        $title = $request->get('title', '');

        return view('third-party-record.print-blank', compact('recordDate', 'title'));
    }

    public function storeWithAttachment(Request $request)
    {
        if (!\Auth::user()->can('create third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'record_date' => 'required|date',
            'title' => 'nullable|string|max:255',
            'signed_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $record = ThirdPartyRecord::create([
            'parent_id' => parentId(),
            'record_date' => $request->record_date,
            'title' => $request->title,
        ]);

        $file = $request->file('signed_attachment');
        $ext = $file->getClientOriginalExtension();
        $name = 'tpr-' . $record->id . '-' . time() . '.' . $ext;
        $file->storeAs('upload/third-party-record', $name, 'public');
        $record->signed_attachment = $name;
        $record->save();

        return redirect()->route('third-party-record.show', encrypt($record->id))
            ->with('success', __('สร้างรายการและแนบเอกสารสำเร็จ'));
    }

    public function uploadSigned(Request $request, $id)
    {
        $record = ThirdPartyRecord::where('parent_id', parentId())->findOrFail(decrypt($id));

        if (!\Auth::user()->can('edit third party record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'signed_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        if ($record->signatory_signature && Storage::disk('public')->exists($record->signatory_signature)) {
            Storage::disk('public')->delete($record->signatory_signature);
        }
        $record->signatory_signature = null;

        $file = $request->file('signed_attachment');
        $ext = $file->getClientOriginalExtension();
        $name = 'tpr-' . $record->id . '-' . time() . '.' . $ext;

        if ($record->signed_attachment) {
            Storage::disk('public')->delete('upload/third-party-record/' . $record->signed_attachment);
        }

        $file->storeAs('upload/third-party-record', $name, 'public');
        $record->signed_attachment = $name;
        $record->save();

        return redirect()->route('third-party-record.show', encrypt($record->id))
            ->with('success', __('แนบเอกสารที่เซ็นแล้วเรียบร้อย'));
    }

    private function saveEntries(ThirdPartyRecord $record, Request $request)
    {
        $record->entries()->delete();
        $items = $request->input('entries', []);

        foreach ($items as $i => $row) {
            if (empty(array_filter([
                $row['entry_date'] ?? '',
                $row['full_name'] ?? '',
                $row['id_card'] ?? '',
                $row['vehicle_type'] ?? '',
                $row['vehicle_brand'] ?? '',
                $row['vehicle_plate'] ?? '',
                $row['vehicle_color'] ?? '',
                $row['time_in'] ?? '',
                $row['time_out'] ?? '',
                $row['purpose'] ?? '',
            ]))) {
                continue;
            }

            $record->entries()->create([
                'sort_order' => $i + 1,
                'entry_date' => $row['entry_date'] ?? null,
                'full_name' => $row['full_name'] ?? null,
                'id_card' => $row['id_card'] ?? null,
                'vehicle_type' => $row['vehicle_type'] ?? null,
                'vehicle_brand' => $row['vehicle_brand'] ?? null,
                'vehicle_plate' => $row['vehicle_plate'] ?? null,
                'vehicle_color' => $row['vehicle_color'] ?? null,
                'time_in' => $row['time_in'] ?? null,
                'time_out' => $row['time_out'] ?? null,
                'purpose' => $row['purpose'] ?? null,
            ]);
        }
    }
}
