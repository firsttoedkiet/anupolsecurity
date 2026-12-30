<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\GuardType;
use App\Models\InvoiceNew;
use App\Models\MarketingWorkflowLog;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use App\Services\FinanceDocumentSignatureService;
use App\Services\InvoiceNewService;
use App\Services\InvoiceNewSignatureImageService;
use App\Services\ThaiPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InvoiceNewController extends Controller
{
    /** @see copyFromSearch copyFromData — ข้อมูลจาก DB อาจมีไบต์ encoding เพี้ยน */
    private const JSON_UTF8_SAFE = JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE;

    public function __construct(
        protected InvoiceNewService $service
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();

        $validated = $request->validate([
            'client_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:pending,completed'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'ref_no' => ['nullable', 'string', 'max:100'],
        ]);

        $filters = $this->service->normalizeIndexFilters($validated);

        if (\Auth::user()->type === 'client') {
            $clientId = (int) \Auth::id();
            $invoices = $this->service->paginateList($parentId, $clientId, $filters);
        } else {
            $clientId = ! empty($validated['client_id']) ? (int) $validated['client_id'] : null;
            $invoices = $this->service->paginateList($parentId, $clientId, $filters);
        }

        $clients = \Auth::user()->type === 'client'
            ? collect([\Auth::id() => \Auth::user()->name])->prepend(__('All'), '')
            : $this->service->getClientsForSelect($parentId);

        $invoicesGrandTotal = $this->service->sumTotalAmountForInvoices(
            $this->service->getList($parentId, $clientId, $filters)
        );

        return view('invoice-new.index', compact('invoices', 'clients', 'invoicesGrandTotal', 'filters'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $clients = $this->service->getClientsForSelect(parentId());
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Guard Type'));

        return view('invoice-new.create', compact('clients', 'guardTypes'));
    }

    public function batchCreate(Request $request)
    {
        if (!\Auth::user()->can('create invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = (int) parentId();
        $focusId = (int) $request->query('contract', 0);

        $contracts = SecurityEmploymentContract::query()
            ->with(['client.users', 'employerClientLocation', 'items', 'invoiceNew'])
            ->where('parent_id', $parentId)
            ->where('status', SecurityEmploymentContract::STATUS_PUBLISHED)
            ->orderByDesc('contract_date')
            ->orderByDesc('id')
            ->get();

        $contractIds = $contracts->pluck('id')->all();

        // ใบล่าสุดของแต่ละสัญญา: keyBy เก็บรายการสุดท้าย จึงเรียง id จากน้อยไปมาก
        $latestInvoices = InvoiceNew::query()
            ->where('parent_id', $parentId)
            ->whereIn('security_employment_contract_id', $contractIds)
            ->orderBy('id')
            ->get(['id', 'security_employment_contract_id', 'ref_no', 'invoice_prefix_id', 'invoice_date'])
            ->keyBy('security_employment_contract_id');

        $handedOffIds = Schema::hasTable('marketing_workflow_logs')
            ? MarketingWorkflowLog::query()
                ->where('parent_id', $parentId)
                ->where('subject_type', 'contract')
                ->where('action', 'handoff_billing')
                ->whereIn('subject_id', $contractIds)
                ->pluck('subject_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $contracts->each(function (SecurityEmploymentContract $contract) use ($latestInvoices, $handedOffIds) {
            $contract->setRelation('lastInvoice', $latestInvoices->get($contract->id) ?? $contract->invoiceNew);
            $contract->setAttribute(
                'awaiting_first_invoice',
                in_array((int) $contract->id, $handedOffIds, true) && !$contract->getRelation('lastInvoice')
            );
        });

        // สัญญาที่เปิดมาจากลิงก์ → ที่การตลาดส่งมาและยังไม่เคยออกบิล → ที่เหลือตามวันวางบิล
        $contracts = $contracts
            ->sortBy(function (SecurityEmploymentContract $contract) use ($focusId) {
                $rank = (int) $contract->id === $focusId ? 0 : ($contract->awaiting_first_invoice ? 1 : 2);
                $billingDay = $contract->billingTerms()['day'];

                return sprintf('%d-%03d-%s', $rank, $billingDay !== null ? (int) $billingDay : 999, (string) $contract->contract_no);
            })
            ->values();

        $focusContract = $focusId > 0 ? $contracts->firstWhere('id', $focusId) : null;
        $awaitingCount = $contracts->where('awaiting_first_invoice', true)->count();

        return view('invoice-new.batch-create', compact('contracts', 'focusId', 'focusContract', 'awaitingCount'));
    }

    public function batchStore(Request $request)
    {
        if (!\Auth::user()->can('create invoice-new')) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'invoice_date' => ['required', 'date'],
            'period_start_date' => ['nullable', 'date'],
            'period_end_date' => ['nullable', 'date', 'after_or_equal:period_start_date'],
            'book_no' => ['nullable', 'string', 'max:50'],
            'vat_included' => ['nullable', 'boolean'],
            'contract_ids' => ['required', 'array', 'min:1'],
            'contract_ids.*' => ['required', 'integer', 'min:1'],
            'confirmed_headcount' => ['nullable', 'array'],
            'confirmed_headcount.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $parentId = parentId();
        $contractIds = array_values(array_unique(array_map('intval', $validated['contract_ids'])));
        $confirmedMap = $validated['confirmed_headcount'] ?? [];
        $vatIncluded = $request->boolean('vat_included', true);
        $bookNo = !empty($validated['book_no']) ? $validated['book_no'] : '001';
        $periodStart = !empty($validated['period_start_date']) ? $validated['period_start_date'] : null;
        $periodEnd = !empty($validated['period_end_date']) ? $validated['period_end_date'] : null;

        $contracts = SecurityEmploymentContract::query()
            ->with(['client.users', 'employerClientLocation', 'items'])
            ->where('parent_id', $parentId)
            ->whereIn('id', $contractIds)
            ->get();

        if ($contracts->isEmpty()) {
            $message = 'ไม่พบสัญญาที่เลือกสำหรับออกใบวางบิล';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message)->withInput();
        }

        $created = [];
        DB::transaction(function () use ($contracts, $confirmedMap, $validated, $vatIncluded, $bookNo, $periodStart, $periodEnd, $parentId, &$created) {
            foreach ($contracts as $contract) {
                $client = $contract->client;
                // NOTE: invoice_new.client_id stores users.id (clients.user_id)
                $clientUserId = $client && $client->user_id ? (int) $client->user_id : null;
                $clientUser = $client?->users;

                $contractHeadcount = $contract->contractedHeadcount();

                $rawConfirmed = $confirmedMap[$contract->id] ?? null;
                $confirmedHeadcount = ($rawConfirmed !== null && $rawConfirmed !== '')
                    ? max(0, (int) $rawConfirmed)
                    : $contractHeadcount;

                $ratio = ($contractHeadcount > 0 && $confirmedHeadcount !== $contractHeadcount)
                    ? ($confirmedHeadcount / $contractHeadcount)
                    : 1.0;

                $children = [];
                if ($contract->items->isNotEmpty()) {
                    foreach ($contract->items as $item) {
                        $itemQty = (int) ($item->total_count ?? 0);
                        if ($itemQty <= 0) {
                            $itemQty = (int) ($item->day_shift_count ?? 0) + (int) ($item->night_shift_count ?? 0);
                        }
                        if ($itemQty <= 0) {
                            $itemQty = 1;
                        }

                        $itemTotal = (float) $item->price_per_month;
                        if ($itemTotal <= 0) {
                            $itemTotal = (float) $item->price_per_person * $itemQty;
                        }

                        $desc = trim((string) ($item->position ?: 'พนักงานรักษาความปลอดภัย'));
                        if ($ratio !== 1.0) {
                            $adjustedTotal = round($itemTotal * $ratio, 2);
                            $children[] = [
                                'description' => $desc . ' (ปรับกำลังพลยืนยัน ' . $confirmedHeadcount . '/' . $contractHeadcount . ' คน)',
                                'quantity' => 1,
                                'unit_price' => $adjustedTotal,
                                'notes' => 'คำนวณตามสัดส่วนกำลังพลจริง',
                            ];
                        } else {
                            $unitPrice = round($itemTotal / $itemQty, 2);
                            $children[] = [
                                'description' => $desc,
                                'quantity' => $itemQty,
                                'unit_price' => $unitPrice,
                                'notes' => null,
                            ];
                        }
                    }
                } else {
                    $baseSubtotal = (float) $contract->subtotal_amount;
                    if ($baseSubtotal <= 0) {
                        $baseSubtotal = (float) $contract->head_team_monthly_fee + (float) $contract->guard_team_monthly_fee;
                    }
                    $adjustedTotal = round($baseSubtotal * $ratio, 2);
                    $children[] = [
                        'description' => $ratio !== 1.0
                            ? 'ค่าบริการรักษาความปลอดภัย (ปรับกำลังพลยืนยัน ' . $confirmedHeadcount . '/' . $contractHeadcount . ' คน)'
                            : 'ค่าบริการรักษาความปลอดภัย',
                        'quantity' => 1,
                        'unit_price' => $adjustedTotal,
                        'notes' => $ratio !== 1.0 ? 'คำนวณตามสัดส่วนกำลังพลจริง' : null,
                    ];
                }

                $groups = [
                    [
                        'description' => 'ค่าบริการรักษาความปลอดภัยตามสัญญาเลขที่ ' . ($contract->contract_no ?: '-'),
                        // หมายเหตุวางบิลที่ตกลงกันไว้ตั้งแต่ใบเสนอราคา
                        'notes' => trim(strip_tags((string) $contract->invoice_note)) ?: null,
                        'notes_extra' => null,
                        'is_deduction' => false,
                        'children' => $children,
                    ],
                ];
                // ส่วนลดที่ผู้บริหารให้ไว้ในสัญญา รายการข้างบนเป็นราคาก่อนหักส่วนลด
                $discount = $contract->items->isNotEmpty() ? round((float) $contract->discount_amount * $ratio, 2) : 0.0;
                if ($discount > 0) {
                    $groups[] = [
                        'description' => 'ส่วนลดตามสัญญา',
                        'notes' => null,
                        'notes_extra' => null,
                        'is_deduction' => true,
                        'children' => [['description' => 'ส่วนลดค่าบริการ', 'quantity' => 1, 'unit_price' => $discount, 'notes' => null]],
                    ];
                }

                $data = [
                    'client_id' => $clientUserId,
                    'client_location_id' => $contract->employer_client_location_id ? (int) $contract->employer_client_location_id : null,
                    'security_employment_contract_id' => (int) $contract->id,
                    'confirmed_headcount' => $confirmedHeadcount,
                    'customer_name' => (string) ($contract->employer_company_name ?: ($clientUser?->name ?? '')),
                    'customer_address' => (string) ($contract->employer_address ?: ($client?->address ?? '')),
                    'customer_tax_id' => (string) ($client?->tax_id ?? ''),
                    'invoice_date' => $validated['invoice_date'],
                    'receipt_date' => null,
                    'book_no' => $bookNo,
                    'vat_included' => $vatIncluded,
                    'period_start_date' => $periodStart,
                    'period_end_date' => $periodEnd,
                    'groups' => $groups,
                ];

                $created[] = $this->service->create($data, $parentId);
            }
        });

        $message = 'สร้างใบวางบิลแบบชุดเรียบร้อยแล้ว จำนวน ' . count($created) . ' ฉบับ';
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'count' => count($created),
                'invoice_ids' => array_map(fn ($inv) => $inv->id, $created),
            ], 201);
        }

        return redirect()->route('invoice-new.index')->with('success', $message);
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->service->validateStore($request->all(), parentId());
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first())->withInput();
        }

        $data = $request->only([
            'invoice_date', 'receipt_date', 'customer_name', 'customer_address', 'customer_tax_id',
            'client_id', 'client_location_id', 'book_no', 'period_start_date', 'period_end_date',
        ]);
        $data['client_id'] = !empty($data['client_id']) ? $data['client_id'] : null;
        $data['client_location_id'] = !empty($data['client_location_id']) ? (int) $data['client_location_id'] : null;
        $data['vat_included'] = $request->boolean('vat_included', true);
        $data['receipt_date'] = $request->filled('receipt_date') ? $request->receipt_date : null;
        $data['period_start_date'] = $request->filled('period_start_date') ? $request->period_start_date : null;
        $data['period_end_date'] = $request->filled('period_end_date') ? $request->period_end_date : null;

        $rawGroups = $request->input('groups', []);
        $data['groups'] = $this->normalizeGroups($rawGroups);

        $invoice = $this->service->create($data, parentId());

        return redirect()->route('invoice-new.print', Crypt::encrypt($invoice->id))
            ->with('success', __('Invoice successfully created.'));
    }

    public function show(string $invoice_new)
    {
        if (!\Auth::user()->can('show invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        if (\Auth::user()->type === 'client' && $invoice->client_id !== \Auth::id()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('invoice-new.show', compact('invoice'));
    }

    public function print(string $id)
    {
        if (!\Auth::user()->can('show invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($id);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        if (\Auth::user()->type === 'client' && $invoice->client_id !== \Auth::id()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('invoice-new.print', compact('invoice'));
    }

    public function pdf(string $id)
    {
        if (!\Auth::user()->can('show invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($id);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        if (\Auth::user()->type === 'client' && $invoice->client_id !== \Auth::id()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pdf = app(ThaiPdfService::class)->fromView('invoice-new.document-pdf', compact('invoice'));
        $filename = ThaiPdfService::fileName('invoice-' . ($invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id));

        return $pdf->download($filename);
    }

    public function edit(string $invoice_new)
    {
        if (!\Auth::user()->can('edit invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        $clients = $this->service->getClientsForSelect(parentId());
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Guard Type'));

        return view('invoice-new.edit', compact('invoice', 'clients', 'guardTypes'));
    }

    public function update(Request $request, string $invoice_new)
    {
        if (!\Auth::user()->can('edit invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        try {
            $this->service->validateUpdate($request->all(), parentId(), (int) $invoice->id);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first())->withInput();
        }

        $fields = [
            'invoice_date', 'receipt_date', 'customer_name', 'customer_address', 'customer_tax_id',
            'client_id', 'client_location_id', 'book_no', 'status', 'period_start_date', 'period_end_date',
        ];
        if (canEditRefNo()) {
            $fields[] = 'ref_no';
        }
        $data = $request->only($fields);
        $data['client_id'] = !empty($data['client_id']) ? $data['client_id'] : null;
        $data['client_location_id'] = !empty($data['client_location_id']) ? (int) $data['client_location_id'] : null;
        $data['status'] = in_array($data['status'] ?? '', ['pending', 'completed']) ? $data['status'] : 'pending';
        $data['vat_included'] = $request->boolean('vat_included', true);
        $data['receipt_date'] = $request->filled('receipt_date') ? $request->receipt_date : null;
        $data['period_start_date'] = $request->filled('period_start_date') ? $request->period_start_date : null;
        $data['period_end_date'] = $request->filled('period_end_date') ? $request->period_end_date : null;

        $rawGroups = $request->input('groups', []);
        $data['groups'] = $this->normalizeGroups($rawGroups);

        $this->service->update($invoice, $data);

        return redirect()->route('invoice-new.print', Crypt::encrypt($invoice->id))
            ->with('success', __('Invoice successfully updated.'));
    }

    public function saveSignatures(Request $request, string $invoice_new)
    {
        $request->validate(InvoiceNewSignatureImageService::inlineSignatureRules());
        $invoice = $this->service->find(Crypt::decrypt($invoice_new), parentId());
        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        try {
            app(FinanceDocumentSignatureService::class)->save($invoice, \Auth::user(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first());
        }

        return redirect()->back()->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function destroy(string $invoice_new)
    {
        if (!\Auth::user()->can('delete invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        if ($invoice->isCompleted()) {
            return redirect()->route('invoice-new.index')->with('error', __('Approved invoices cannot be edited or deleted.'));
        }

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $invoice->void($reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('invoice-new.index')->with('success', __('Invoice successfully deleted.'));
    }

    public function completeForm(string $invoice_new)
    {
        if (!\Auth::user()->can('edit invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        if ($invoice->isCompleted()) {
            return redirect()->route('invoice-new.index')->with('error', __('Approved invoices cannot be edited or deleted.'));
        }

        return view('invoice-new.complete', compact('invoice'));
    }

    public function approve(string $invoice_new)
    {
        if (!\Auth::user()->can('create invoice-new')) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Invoice not found.')], 404);
            }

            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        if (\Auth::user()->type === 'client' && $invoice->client_id !== \Auth::id()) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง (เฉพาะแถวที่บันทึกผู้จัดทำไว้)
        if ($invoice->created_by !== null && (int) $invoice->created_by === (int) \Auth::id()) {
            $message = __('ไม่สามารถอนุมัติเอกสารที่ตนเองจัดทำได้');
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 403);
            }

            return redirect()->back()->with('error', $message);
        }

        if (!$this->service->approveInvoice($invoice)) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('This invoice is already completed.'),
                ], 422);
            }

            return redirect()->back()->with('error', __('This invoice is already completed.'));
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => __('Invoice approved successfully.'),
            ]);
        }

        return redirect()->route('invoice-new.index')->with('success', __('Invoice approved successfully.'));
    }

    public function bulkApprove(Request $request)
    {
        if (! \Auth::user()->can('create invoice-new')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string'],
        ]);

        $clientUserId = \Auth::user()->type === 'client' ? (int) \Auth::id() : null;
        $result = $this->service->bulkApproveInvoices($validated['ids'], parentId(), $clientUserId);

        if ($result['approved'] === 0 && $result['skipped'] === 0 && $result['errors'] !== []) {
            $message = implode(' ', $result['errors']);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $message = __('Approved :count invoice(s).', ['count' => $result['approved']]);
        if ($result['skipped'] > 0) {
            $message .= ' ' . __('Skipped :count already approved.', ['count' => $result['skipped']]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'approved' => $result['approved'],
                'skipped' => $result['skipped'],
            ]);
        }

        return redirect()->route('invoice-new.index')->with('success', $message);
    }

    public function complete(Request $request, string $invoice_new)
    {
        if (!\Auth::user()->can('edit invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        if ($invoice->isCompleted()) {
            return redirect()->route('invoice-new.index')->with('error', __('Approved invoices cannot be edited or deleted.'));
        }

        $request->validate([
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($invoice->attachment) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete('upload/invoice-new/' . $invoice->attachment);
        }

        $file = $request->file('attachment');
        $name = 'invoice-new-' . $invoice->id . '-' . time() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('upload/invoice-new', $name, 'public');

        $this->service->complete($invoice, $name);

        if ($request->input('redirect_to') === 'print') {
            return redirect()->route('invoice-new.print', Crypt::encrypt($invoice->id))
                ->with('success', __('แนบไฟล์เรียบร้อยแล้ว'));
        }

        return redirect()->route('invoice-new.show', Crypt::encrypt($invoice->id))
            ->with('success', __('แนบไฟล์เรียบร้อยแล้ว'));
    }

    public function clientDetails(Request $request)
    {
        $clientId = $request->input('client_id');
        if (!$clientId) {
            return response()->json(['name' => '', 'address' => '', 'tax_id' => '']);
        }

        $user = User::where('id', $clientId)->where('parent_id', parentId())->first();
        if (!$user) {
            return response()->json(['name' => '', 'address' => '', 'tax_id' => '']);
        }

        $client = Client::where('user_id', $clientId)->where('parent_id', parentId())->first();

        return response()->json([
            'name' => $user->name ?? '',
            'address' => $client->address ?? '',
            'tax_id' => $client->tax_id ?? '',
        ]);
    }

    /**
     * รายการไซต์หลักของลูกค้า (สำหรับฟอร์มใบวางบิล)
     */
    /**
     * รายการตำแหน่ง/จำนวน รปภ. จากสัญญาว่าจ้าง (สำหรับเติมกลุ่ม 1 บนใบวางบิล)
     */
    public function contractItems(Request $request)
    {
        if (! \Auth::user()->can('create invoice-new') && ! \Auth::user()->can('edit invoice-new')) {
            return response()->json(['items' => []], 403);
        }

        $validated = $request->validate([
            'client_id' => ['nullable', 'integer', 'min:1'],
            'client_location_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $clientId = ! empty($validated['client_id']) ? (int) $validated['client_id'] : null;
        $locationId = ! empty($validated['client_location_id']) ? (int) $validated['client_location_id'] : null;

        return response()->json(
            $this->service->contractItemsForInvoiceForm(parentId(), $clientId, $locationId),
            200,
            [],
            self::JSON_UTF8_SAFE
        );
    }

    public function mainSiteLocations(Request $request)
    {
        if (!\Auth::user()->can('create invoice-new') && !\Auth::user()->can('edit invoice-new')) {
            return response()->json(['sites' => []], 403);
        }

        $clientId = (int) $request->query('client_id', 0);
        if ($clientId <= 0) {
            return response()->json(['sites' => []]);
        }

        return response()->json(
            $this->service->mainSiteOptionsJson($clientId, parentId())
        );
    }

    /**
     * ค้นหาใบวางบิลสำหรับดึงข้อมูลลงฟอร์ม (Select2 AJAX)
     */
    public function copyFromSearch(Request $request)
    {
        if (!\Auth::user()->can('create invoice-new') && !\Auth::user()->can('edit invoice-new')) {
            return response()->json(['results' => []], 403);
        }

        $validated = $request->validate([
            'q' => 'nullable|string|max:120',
            'exclude_id' => 'nullable|integer|min:1',
        ]);

        $excludeId = isset($validated['exclude_id']) ? (int) $validated['exclude_id'] : null;

        $tenantParentId = (int) (parentId() ?? 0);

        $results = $this->service->searchInvoicesForCopySelect(
            $tenantParentId,
            $validated['q'] ?? null,
            $excludeId ?: null
        );

        return response()->json(['results' => $results], 200, [], self::JSON_UTF8_SAFE);
    }

    /**
     * JSON ข้อมูลฟอร์มจากใบวางบิลที่เลือก (คัดลอกรายการ / ลูกค้า)
     */
    public function copyFromData(Request $request)
    {
        if (!\Auth::user()->can('create invoice-new') && !\Auth::user()->can('edit invoice-new')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $validated = $request->validate([
            'invoice_id' => 'required|integer|min:1',
        ]);

        $tenantParentId = (int) (parentId() ?? 0);
        $payload = $this->service->getInvoiceFormCopyPayload((int) $validated['invoice_id'], $tenantParentId);

        if ($payload === null) {
            return response()->json(['message' => __('Invoice not found.')], 404);
        }

        return response()->json($payload, 200, [], self::JSON_UTF8_SAFE);
    }

    private function normalizeGroups(array $groups): array
    {
        $result = [];
        foreach (array_values($groups) as $g) {
            $isDeduction = !empty($g['is_deduction']);
            $children = [];
            $childrenRaw = $g['children'] ?? [];
            ksort($childrenRaw, SORT_NUMERIC);
            foreach (array_values($childrenRaw) as $c) {
                $desc = trim($c['description'] ?? '');
                if ($isDeduction || !empty($desc)) {
                    $children[] = [
                        'description' => $desc,
                        'quantity' => (float) ($c['quantity'] ?? 1),
                        'unit_price' => (float) ($c['unit_price'] ?? 0),
                        'notes' => $c['notes'] ?? null,
                    ];
                }
            }
            $result[] = [
                'description' => trim($g['description'] ?? ''),
                'notes' => !empty(trim($g['notes'] ?? '')) ? trim($g['notes']) : null,
                'notes_extra' => !empty(trim($g['notes_extra'] ?? '')) ? trim($g['notes_extra']) : null,
                'is_deduction' => $isDeduction,
                'children' => $children,
            ];
        }
        return array_filter($result, fn ($x) => !empty($x['description']));
    }
}
