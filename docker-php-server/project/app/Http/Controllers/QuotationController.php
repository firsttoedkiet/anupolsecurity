<?php

namespace App\Http\Controllers;

use App\Models\GuardType;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Services\QuotationSignatureImageService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    public function __construct(
        protected QuotationSignatureImageService $quotationSignatureImageService
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('manage quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $query = Quotation::where('parent_id', parentId())->with('client', 'items');
        if (auth()->user()->type == 'client') {
            $query->where('client_id', auth()->user()->id);
        }
        $quotations = $query->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();

        return view('quotation.index', compact('quotations'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Position'));
        $workingDayOptions = quotationWorkingDayOptions();
        $workingHoursOptions = quotationWorkingHoursOptions();

        return view('quotation.create', compact('guardTypes', 'workingDayOptions', 'workingHoursOptions'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'quotation_date' => 'required',
            'customer_name' => 'required',
            'vat_included' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'image|max:5120',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $quotation = new Quotation();
        $quotation->quotation_prefix_id = getQuotationPrefix();
        $quotation->client_id = 0;
        $quotation->quotation_date = $request->quotation_date;
        $quotation->customer_name = $request->customer_name;
        $quotation->office_address = $request->office_address;
        $quotation->work_location = $request->work_location;
        $quotation->email = $request->email;
        $quotation->tax_id = $request->tax_id;
        $quotation->contact_person = $request->contact_person;
        $quotation->location_type = $request->location_type;
        $quotation->branch_detail = $request->branch_detail;
        $quotation->notes = $request->notes;
        for ($i = 1; $i <= 4; $i++) {
            $quotation->{'footer_note_' . $i} = $request->input('footer_note_' . $i);
        }
        $quotation->vat_included = $request->boolean('vat_included', true);
        $quotation->equipment_list = $this->parseEquipmentList($request);
        $quotation->parent_id = parentId();

        if ($request->hasFile('images')) {
            $images = [];
            foreach ($request->file('images') as $image) {
                $name = \Str::uuid() . '.' . $image->getClientOriginalExtension();
                $image->storeAs('upload/quotation', $name, 'public');
                $images[] = $name;
            }
            $quotation->images = $images;
        }
        $quotation->save();

        if (!empty($request->position)) {
            foreach ($request->position as $key => $guardTypeId) {
                $guardType = GuardType::find($guardTypeId);
                $positionName = $guardType ? $guardType->name : '';
                if (empty($positionName)) {
                    continue;
                }
                $totalCount = ($request->day_shift_count[$key] ?? 0) + ($request->night_shift_count[$key] ?? 0);
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'working_day' => $request->working_day[$key] ?? null,
                    'working_hours' => $request->working_hours[$key] ?? null,
                    'position' => $positionName,
                    'day_shift_count' => $request->day_shift_count[$key] ?? 0,
                    'night_shift_count' => $request->night_shift_count[$key] ?? 0,
                    'total_count' => $totalCount,
                    'price_per_person' => $request->price_per_person[$key] ?? 0,
                    'price_per_month' => $request->price_per_month[$key] ?? 0,
                ]);
            }
        }

        return redirect()->route('quotation.index')->with('success', __('Quotation successfully created.'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('show quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::with('client', 'items')->findOrFail($id);

        return view('quotation.show', compact('quotation'));
    }

    public function document($id)
    {
        if (!\Auth::user()->can('show quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::with('items')->findOrFail($id);
        $settings = settings();

        return view('quotation.document', compact('quotation', 'settings'));
    }

    public function pdf($id)
    {
        if (!\Auth::user()->can('show quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::with('items')->findOrFail($id);
        $settings = settings();

        $pdf = Pdf::loadView('quotation.document-pdf', compact('quotation', 'settings'));
        $filename = 'quotation-' . $quotation->quotation_prefix_id . '.pdf';

        return $pdf->download($filename);
    }

    public function deleteImage($id, $filename)
    {
        if (!\Auth::user()->can('edit quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::findOrFail($id);
        $images = $quotation->images ?? [];
        $images = array_values(array_filter($images, fn($img) => $img !== $filename));
        $quotation->images = $images;
        $quotation->save();

        Storage::disk('public')->delete('upload/quotation/' . $filename);

        return redirect()->back()->with('success', __('Image deleted.'));
    }

    public function deleteSignedDocument($id)
    {
        if (!\Auth::user()->can('edit quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::findOrFail($id);
        if ($quotation->signed_document) {
            Storage::disk('public')->delete('upload/quotation/signed/' . $quotation->signed_document);
            $quotation->signed_document = null;
            $quotation->save();
        }

        return redirect()->back()->with('success', __('Signed document deleted.'));
    }

    public function downloadSignedDocument($id)
    {
        if (!\Auth::user()->can('show quotation')) {
            abort(403, __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::findOrFail($id);
        if (!$quotation->signed_document) {
            abort(404);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        $path = $disk->path('upload/quotation/signed/' . $quotation->signed_document);
        if (!file_exists($path)) {
            abort(404);
        }

        return response()->download($path, 'signed-quotation-' . $quotation->quotation_prefix_id . '.pdf');
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::with('items')->findOrFail($id);
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Position'));
        $workingDayOptions = quotationWorkingDayOptions();
        $workingHoursOptions = quotationWorkingHoursOptions();

        return view('quotation.edit', compact('quotation', 'guardTypes', 'workingDayOptions', 'workingHoursOptions'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'quotation_date' => 'required',
            'customer_name' => 'required',
            'vat_included' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'image|max:5120',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::findOrFail($id);
        $quotation->quotation_date = $request->quotation_date;
        $quotation->customer_name = $request->customer_name;
        $quotation->office_address = $request->office_address;
        $quotation->work_location = $request->work_location;
        $quotation->email = $request->email;
        $quotation->tax_id = $request->tax_id;
        $quotation->contact_person = $request->contact_person;
        $quotation->location_type = $request->location_type;
        $quotation->branch_detail = $request->branch_detail;
        $quotation->notes = $request->notes;
        for ($i = 1; $i <= 4; $i++) {
            $quotation->{'footer_note_' . $i} = $request->input('footer_note_' . $i);
        }
        $quotation->vat_included = $request->boolean('vat_included', true);
        $quotation->equipment_list = $this->parseEquipmentList($request);

        if ($request->hasFile('images')) {
            $existing = $quotation->images ?? [];
            foreach ($request->file('images') as $image) {
                $name = \Str::uuid() . '.' . $image->getClientOriginalExtension();
                $image->storeAs('upload/quotation', $name, 'public');
                $existing[] = $name;
            }
            $quotation->images = $existing;
        }

        $quotation->save();

        QuotationItem::where('quotation_id', $id)->delete();

        if (!empty($request->position)) {
            foreach ($request->position as $key => $guardTypeId) {
                $guardType = GuardType::find($guardTypeId);
                $positionName = $guardType ? $guardType->name : '';
                if (empty($positionName)) {
                    continue;
                }
                $totalCount = ($request->day_shift_count[$key] ?? 0) + ($request->night_shift_count[$key] ?? 0);
                QuotationItem::create([
                    'quotation_id' => $quotation->id,
                    'working_day' => $request->working_day[$key] ?? null,
                    'working_hours' => $request->working_hours[$key] ?? null,
                    'position' => $positionName,
                    'day_shift_count' => $request->day_shift_count[$key] ?? 0,
                    'night_shift_count' => $request->night_shift_count[$key] ?? 0,
                    'total_count' => $totalCount,
                    'price_per_person' => $request->price_per_person[$key] ?? 0,
                    'price_per_month' => $request->price_per_month[$key] ?? 0,
                ]);
            }
        }

        return redirect()->route('quotation.index')->with('success', __('Quotation successfully updated.'));
    }

    public function saveSignatures(Request $request, $id)
    {
        if (!\Auth::user()->can('edit quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $validator = \Validator::make($request->all(), QuotationSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $quotation = Quotation::where('parent_id', parentId())->findOrFail(Crypt::decrypt($id));

        try {
            $this->quotationSignatureImageService->syncInlineSignatures($quotation, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $quotation->refresh();
        if (!$this->quotationSignatureImageService->hasAnySignature($quotation)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นอย่างน้อย 1 ช่อง'))->withInput();
        }
        $this->quotationSignatureImageService->discardSignedAttachmentFile($quotation->fresh());

        return redirect()->back()->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::find($id);

        if ($quotation) {
            $this->quotationSignatureImageService->deleteSignatureFiles($quotation);
            QuotationItem::where('quotation_id', $id)->delete();
            $quotation->delete();
            return redirect()->route('quotation.index')->with('success', __('Quotation successfully deleted.'));
        }

        return redirect()->back()->with('error', __('Quotation not found.'));
    }

    /**
     * @param \Illuminate\Http\Request $request
     * @return array|null
     */
    private function parseEquipmentList(Request $request)
    {
        $list = [];
        $items = $request->equipment_item ?? [];
        $qtys = $request->equipment_qty ?? [];
        $remarks = $request->equipment_remarks ?? [];
        foreach ($items as $i => $item) {
            $item = is_string($item) ? trim($item) : '';
            if ($item !== '') {
                $list[] = [
                    'item' => $item,
                    'qty' => $qtys[$i] ?? '',
                    'remarks' => $remarks[$i] ?? '',
                ];
            }
        }
        return !empty($list) ? $list : null;
    }
}
