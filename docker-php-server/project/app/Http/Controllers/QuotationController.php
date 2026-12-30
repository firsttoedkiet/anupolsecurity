<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\GuardType;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use App\Models\MarketingWorkflowLog;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\QuotationSignatureImageService;
use App\Services\ThaiPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    public function __construct(
        protected QuotationSignatureImageService $quotationSignatureImageService
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'status' => 'nullable|string|max:30',
        ], [
            'date_to.after_or_equal' => __('วันที่สิ้นสุดต้องไม่ก่อนวันที่เริ่มต้น'),
        ]) + ['q' => null, 'date_from' => null, 'date_to' => null, 'status' => null];

        $query = Quotation::where('parent_id', parentId());
        if (auth()->user()->type == 'client') {
            $query->where('client_id', auth()->user()->id);
        }
        if ($filters['q'] !== null) {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(fn ($q) => $q
                ->where('quotation_prefix_id', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('work_location', 'like', $like)
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)));
        }
        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // จัดกลุ่มสถานะด้วยกฎเดียวกับป้ายในตาราง ตัวเลขบนแท็บจึงตรงกับรายการเสมอ
        $idsByStatus = (clone $query)->get(['id', 'approval_status', 'customer_status'])
            ->groupBy(fn (Quotation $quotation) => $quotation->listStatusKey())
            ->map->modelKeys();
        $statusLabels = Quotation::listStatusLabels();
        $activeStatus = isset($statusLabels[$filters['status']]) ? $filters['status'] : 'all';
        if ($activeStatus !== 'all') {
            $query->whereIn('id', $idsByStatus->get($activeStatus, []));
        }

        // TOR SYS-06: เรียงลำดับ server-side (การค้นหาใช้ filter q ของหน้านี้เองแล้ว)
        $quotations = applyListSearchSort(
            $query->with('client', 'items', 'creator'),
            $request,
            [],
            ['id', 'quotation_prefix_id', 'customer_name', 'work_location', 'quotation_date', 'created_at'],
            'id', 'desc'
        )
            ->paginate(datatableListPerPage())
            ->withQueryString();

        // ใบที่สร้างก่อนมีคอลัมน์ created_by ใช้ผู้ส่งตรวจคนแรกแทน
        $submitters = MarketingWorkflowLog::where('parent_id', parentId())
            ->where('subject_type', 'quotation')
            ->whereIn('subject_id', $quotations->whereNull('created_by')->pluck('id'))
            ->orderByDesc('id')
            ->pluck('actor_name', 'subject_id');

        return view('quotation.index', [
            'quotations' => $quotations,
            'filters' => $filters,
            'activeStatus' => $activeStatus,
            'statusLabels' => $statusLabels,
            'statusCounts' => $idsByStatus->map(fn (array $ids) => count($ids))->all(),
            'submitters' => $submitters,
        ]);
    }

    public function create()
    {
        if (!\Auth::user()->can('create quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Position'));
        $workingDayOptions = quotationWorkingDayOptions();
        $workingHoursOptions = quotationWorkingHoursOptions();
        $clients = $this->clientsForQuotationSelect(parentId());
        $sourceSurvey = null;
        $surveyPrefill = null;
        if (request()->filled('survey')) {
            $sourceSurvey = \App\Models\SiteSurveyInfo::with(['client.user'])
                ->where('parent_id', parentId())
                ->where('id', (int) request()->query('survey'))
                ->first();

            if ($sourceSurvey) {
                $totalGuards = max(0, (int) ($sourceSurvey->guard_headcount ?? 0));
                $dayCount = 0;
                $nightCount = 0;
                $shiftStr = (string) ($sourceSurvey->shift_info ?? '');
                if (preg_match('/กลางวัน\D*(\d+)/u', $shiftStr, $dm)) {
                    $dayCount = (int) $dm[1];
                }
                if (preg_match('/กลางคืน\D*(\d+)/u', $shiftStr, $nm)) {
                    $nightCount = (int) $nm[1];
                }
                if ($dayCount === 0 && $nightCount === 0 && $totalGuards > 0) {
                    $dayCount = (int) ceil($totalGuards / 2);
                    $nightCount = max(0, $totalGuards - $dayCount);
                }
                $resolvedTotal = $dayCount + $nightCount;

                // Pick best default guard position from GuardType list
                $defaultPositionId = null;
                foreach ($guardTypes as $gtId => $gtName) {
                    if (empty($gtId)) {
                        continue;
                    }
                    if ($defaultPositionId === null) {
                        $defaultPositionId = $gtId;
                    }
                    if (str_contains((string) $gtName, 'รักษาความปลอดภัย') || str_contains((string) $gtName, 'รปภ')) {
                        $defaultPositionId = $gtId;
                        break;
                    }
                }

                // Build equipment rows from survey structured items or equipment_notes
                $prefillEquipments = [];
                if (is_array($sourceSurvey->equipment_items) && count($sourceSurvey->equipment_items) > 0) {
                    $stockIds = collect($sourceSurvey->equipment_items)->pluck('stock_item_id')->filter()->all();
                    $stockMap = !empty($stockIds)
                        ? \App\Models\StockItem::whereIn('id', $stockIds)->get()->keyBy('id')
                        : collect();
                    foreach ($sourceSurvey->equipment_items as $eqItem) {
                        $si = !empty($eqItem['stock_item_id']) ? $stockMap->get((int) $eqItem['stock_item_id']) : null;
                        $eqName = $si ? $si->name : trim((string) ($eqItem['name'] ?? ''));
                        if ($eqName === '') {
                            continue;
                        }
                        $qty = max(1, (int) ($eqItem['quantity'] ?? 1));
                        $unit = trim((string) ($eqItem['unit'] ?? 'ชิ้น')) ?: 'ชิ้น';
                        $prefillEquipments[] = [
                            'item' => $eqName,
                            'qty' => $qty . ' ' . $unit,
                            'remarks' => 'อ้างอิงจากใบสำรวจ ' . ($sourceSurvey->survey_no ?: ('SUR-' . $sourceSurvey->id)),
                        ];
                    }
                } elseif (!empty($sourceSurvey->equipment_notes)) {
                    $parts = array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string) $sourceSurvey->equipment_notes))));
                    foreach ($parts as $part) {
                        $eqName = $part;
                        $eqQty = '1 ชุด';
                        if (preg_match('/^(.*?)\s+(\d+\s*[^\d]*)$/u', $part, $em)) {
                            $eqName = trim($em[1]);
                            $eqQty = trim($em[2]);
                        }
                        $prefillEquipments[] = [
                            'item' => $eqName,
                            'qty' => $eqQty,
                            'remarks' => 'อ้างอิงจากใบสำรวจ',
                        ];
                    }
                }

                $noteLines = array_filter([
                    'อ้างอิงใบสำรวจหน้างาน: ' . ($sourceSurvey->survey_no ?: ('SUR-' . $sourceSurvey->id)),
                    $sourceSurvey->shift_info ? ('กะการทำงาน: ' . $sourceSurvey->shift_info) : null,
                    $sourceSurvey->special_points ? ('จุดพิเศษหน้างาน: ' . $sourceSurvey->special_points) : null,
                    $sourceSurvey->survey_result_notes ? ('หมายเหตุสายตรวจ: ' . $sourceSurvey->survey_result_notes) : null,
                ]);

                $surveyPrefill = [
                    'client_user_id' => $sourceSurvey->client?->user_id ?? 0,
                    'customer_name' => $sourceSurvey->establishment_name ?: ($sourceSurvey->client?->user?->name ?? ''),
                    'office_address' => $sourceSurvey->client?->address ?: ($sourceSurvey->location ?? ''),
                    'work_location' => $sourceSurvey->location ?? '',
                    'contact_person' => $sourceSurvey->employer_representative ?: ($sourceSurvey->contact_person ?: ($sourceSurvey->client?->contact_person ?? '')),
                    'email' => $sourceSurvey->client?->user?->email ?? '',
                    'tax_id' => $sourceSurvey->client?->tax_id ?? '',
                    'notes' => implode("\n", $noteLines),
                    'position_id' => $defaultPositionId,
                    'day_shift_count' => $dayCount,
                    'night_shift_count' => $nightCount,
                    'total_count' => $resolvedTotal,
                    'equipment_rows' => $prefillEquipments,
                ];
            }
        }

        return view('quotation.create', compact('guardTypes', 'workingDayOptions', 'workingHoursOptions', 'clients', 'sourceSurvey', 'surveyPrefill'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'quotation_date' => 'required',
            'customer_name' => 'required',
            'client_id' => 'nullable|integer',
            'company_profile_version_id' => 'nullable|integer',
            'vat_included' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'image|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }
        if ($rowError = $this->rowWithoutPositionMessage($request)) {
            return redirect()->back()->withInput()->with('error', $rowError);
        }

        $clientUserId = (int) $request->input('client_id', 0);
        $clientUser = null;
        $clientProfile = null;
        if ($clientUserId > 0) {
            $clientUser = User::where('id', $clientUserId)->where('type', 'client')->where('parent_id', parentId())->first();
            if ($clientUser) {
                $clientProfile = Client::where('user_id', $clientUser->id)->first();
            } else {
                $clientUserId = 0;
            }
        }

        $quotation = new Quotation();
        $quotation->quotation_prefix_id = getQuotationPrefix();
        // NOTE: quotations.client_id stores users.id (users.type = 'client')
        $quotation->client_id = $clientUserId;
        $quotation->quotation_date = $request->quotation_date;
        $quotation->customer_name = $request->filled('customer_name') ? $request->customer_name : ($clientUser->name ?? '');
        $quotation->office_address = $request->filled('office_address') ? $request->office_address : ($clientProfile->address ?? null);
        $quotation->work_location = $request->work_location;
        $quotation->email = $request->filled('email') ? $request->email : ($clientUser->email ?? null);
        $quotation->tax_id = $request->filled('tax_id') ? $request->tax_id : ($clientProfile->tax_id ?? null);
        $quotation->contact_person = $request->filled('contact_person') ? $request->contact_person : ($clientProfile->contact_person ?? null);
        $quotation->location_type = $request->location_type;
        $quotation->branch_detail = $request->branch_detail;
        $quotation->notes = $request->notes;
        if ($request->filled('site_survey_info_id') && Schema::hasColumn('quotations', 'site_survey_info_id')) {
            $quotation->site_survey_info_id = (int) $request->input('site_survey_info_id');
        }
        if ($request->filled('company_profile_version_id') && Schema::hasColumn('quotations', 'company_profile_version_id')) {
            $quotation->company_profile_version_id = (int) $request->input('company_profile_version_id');
        }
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
                    'cost_per_month' => is_numeric($request->cost_per_month[$key] ?? null) && (float) $request->cost_per_month[$key] > 0 ? round((float) $request->cost_per_month[$key], 2) : null,
                ]);
            }
        }

        if (!empty($quotation->site_survey_info_id) && Schema::hasColumn('site_survey_infos', 'quotation_id')) {
            \App\Models\SiteSurveyInfo::where('id', $quotation->site_survey_info_id)
                ->where('parent_id', parentId())
                ->update(['quotation_id' => $quotation->id]);
        }

        if (\Illuminate\Support\Facades\Route::has('marketing.v24.quotation.show')) {
            return redirect()
                ->route('marketing.v24.quotation.show', $quotation->id)
                ->with('success', __('สร้างใบเสนอราคาเรียบร้อยแล้ว — กดส่งหัวหน้าการตลาดตรวจสอบได้ที่แถบด้านขวา'));
        }

        return redirect()->route('quotation.index')->with('success', __('Quotation successfully created.'));
    }

    /**
     * แถวอัตราค่าบริการที่กรอกจำนวนคนหรือราคาแล้วแต่ไม่เลือกตำแหน่ง จะไม่ถูกบันทึก จึงต้องแจ้งก่อน
     */
    private function rowWithoutPositionMessage(Request $request): ?string
    {
        foreach (array_values((array) $request->position) as $i => $guardTypeId) {
            $filled = 0;
            foreach (['day_shift_count', 'night_shift_count', 'price_per_person', 'cost_per_month'] as $field) {
                $filled += (float) ($request->input($field)[$i] ?? 0);
            }
            if ($filled > 0 && ! GuardType::whereKey((int) $guardTypeId)->exists()) {
                return __('กรุณาเลือกตำแหน่งในอัตราค่าบริการ แถวที่ :row', ['row' => $i + 1]);
            }
        }

        return null;
    }

    public function show($id)
    {
        if (!\Auth::user()->can('show quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::where('parent_id', parentId())->with('client', 'items')->findOrFail($id);

        return view('quotation.show', compact('quotation'));
    }

    public function document($id)
    {
        if (!\Auth::user()->can('show quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::where('parent_id', parentId())->with('items')->findOrFail($id);
        $settings = settings();

        return view('quotation.document', compact('quotation', 'settings'));
    }

    public function pdf($id)
    {
        if (!\Auth::user()->can('show quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::where('parent_id', parentId())->with('items')->findOrFail($id);
        $settings = settings();

        return app(ThaiPdfService::class)
            ->fromView('quotation.document-pdf', compact('quotation', 'settings'))
            ->download(ThaiPdfService::fileName('quotation-' . $quotation->quotation_prefix_id));
    }

    public function deleteImage($id, $filename)
    {
        if (!\Auth::user()->can('edit quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::where('parent_id', parentId())->findOrFail($id);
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
        $quotation = Quotation::where('parent_id', parentId())->findOrFail($id);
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
        $quotation = Quotation::where('parent_id', parentId())->findOrFail($id);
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
        $quotation = Quotation::where('parent_id', parentId())->with('items')->findOrFail($id);
        if ($lockError = $this->quotationEditLockMessage($quotation)) {
            return redirect()->back()->with('error', $lockError);
        }
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Position'));
        $workingDayOptions = quotationWorkingDayOptions();
        $workingHoursOptions = quotationWorkingHoursOptions();
        $clients = $this->clientsForQuotationSelect(parentId());

        return view('quotation.edit', compact('quotation', 'guardTypes', 'workingDayOptions', 'workingHoursOptions', 'clients'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit quotation')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = Crypt::decrypt($id);
        $quotation = Quotation::where('parent_id', parentId())->findOrFail($id);
        if ($lockError = $this->quotationEditLockMessage($quotation)) {
            return redirect()->back()->with('error', $lockError);
        }

        $validator = \Validator::make($request->all(), [
            'quotation_date' => 'required',
            'customer_name' => 'required',
            'client_id' => 'nullable|integer',
            'company_profile_version_id' => 'nullable|integer',
            'vat_included' => 'nullable|boolean',
            'images' => 'nullable|array',
            'images.*' => 'image|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }
        if ($rowError = $this->rowWithoutPositionMessage($request)) {
            return redirect()->back()->withInput()->with('error', $rowError);
        }
        if ($request->has('client_id')) {
            $clientUserId = (int) $request->input('client_id', 0);
            if ($clientUserId > 0 && User::where('id', $clientUserId)->where('type', 'client')->where('parent_id', parentId())->exists()) {
                // NOTE: quotations.client_id stores users.id (users.type = 'client')
                $quotation->client_id = $clientUserId;
            } elseif ($clientUserId === 0) {
                $quotation->client_id = 0;
            }
        }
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
        if ($request->has('company_profile_version_id') && Schema::hasColumn('quotations', 'company_profile_version_id')) {
            $quotation->company_profile_version_id = $request->filled('company_profile_version_id')
                ? (int) $request->input('company_profile_version_id')
                : null;
        }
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
                    'cost_per_month' => is_numeric($request->cost_per_month[$key] ?? null) && (float) $request->cost_per_month[$key] > 0 ? round((float) $request->cost_per_month[$key], 2) : null,
                ]);
            }
        }

        if (\Illuminate\Support\Facades\Route::has('marketing.v24.quotation.show')) {
            return redirect()
                ->route('marketing.v24.quotation.show', $quotation->id)
                ->with('success', __('บันทึกการแก้ไขใบเสนอราคาเรียบร้อยแล้ว — สามารถกดส่งตรวจสอบได้ที่แถบด้านขวา'));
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
        app(ApproverSignatureService::class)->authorizeRequest($request, Quotation::class, $quotation);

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
        $quotation = Quotation::where('parent_id', parentId())->find($id);

        if ($quotation) {
            if ($lockError = $this->quotationDeleteLockMessage($quotation)) {
                return redirect()->back()->with('error', $lockError);
            }

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', __('กรุณาระบุเหตุผลการยกเลิก'));
            }

            try {
                // SYS-03/16: ลบ = ยกเลิก (void) — ประวัติ+ลายเซ็นคงอยู่ ไม่ใช่ hard delete
                $quotation->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->route('quotation.index')->with('success', __('Quotation successfully deleted.'));
        }

        return redirect()->back()->with('error', __('Quotation not found.'));
    }

    private function quotationEditLockMessage(Quotation $quotation): ?string
    {
        $status = (string) ($quotation->approval_status ?: 'draft');
        if (in_array($status, ['pending_mk_manager', 'pending_executive'], true)) {
            return __('ไม่สามารถแก้ไขใบเสนอราคาได้ขณะอยู่ระหว่างรอตรวจสอบหรือรออนุมัติ');
        }
        if ($status === 'approved') {
            return __('ไม่สามารถแก้ไขใบเสนอราคาที่ผู้บริหารอนุมัติแล้วได้');
        }

        return null;
    }

    private function quotationDeleteLockMessage(Quotation $quotation): ?string
    {
        $status = (string) ($quotation->approval_status ?: 'draft');
        if (in_array($status, ['pending_mk_manager', 'pending_executive', 'approved'], true)) {
            return __('ไม่สามารถลบใบเสนอราคาได้ขณะอยู่ระหว่างรออนุมัติหรืออนุมัติแล้ว');
        }

        return null;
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

    /**
     * Clients list with both users.id (stored in quotations.client_id) and clients.id (for summary-json auto-fill).
     */
    private function clientsForQuotationSelect(int $parentId)
    {
        return Client::with('users')
            ->where('parent_id', $parentId)
            ->get()
            ->filter(static fn (Client $c) => $c->users !== null)
            ->map(static fn (Client $c) => (object) [
                'client_id' => (int) $c->id,
                'user_id' => (int) $c->user_id,
                'name' => (string) $c->users->name,
            ])
            ->sortBy('name')
            ->values();
    }
}
