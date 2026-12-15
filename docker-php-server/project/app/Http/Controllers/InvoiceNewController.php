<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\GuardType;
use App\Models\InvoiceNew;
use App\Models\User;
use App\Services\InvoiceNewService;
use App\Services\InvoiceNewSignatureImageService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class InvoiceNewController extends Controller
{
    /** @see copyFromSearch copyFromData — ข้อมูลจาก DB อาจมีไบต์ encoding เพี้ยน */
    private const JSON_UTF8_SAFE = JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE;

    public function __construct(
        protected InvoiceNewService $service,
        protected InvoiceNewSignatureImageService $invoiceNewSignatureImageService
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

        $pdf = Pdf::loadView('invoice-new.print', compact('invoice'));
        $filename = 'invoice-' . ($invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id) . '.pdf';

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
        if (!\Auth::user()->can('edit invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), InvoiceNewSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $invoiceId = Crypt::decrypt($invoice_new);
        $invoice = $this->service->find($invoiceId, parentId());

        if (!$invoice) {
            return redirect()->route('invoice-new.index')->with('error', __('Invoice not found.'));
        }

        try {
            $this->invoiceNewSignatureImageService->syncInlineSignatures($invoice, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        $invoice->refresh();
        if (!$this->invoiceNewSignatureImageService->hasAnySignature($invoice)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นอย่างน้อย 1 ช่อง'))->withInput();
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

        $this->invoiceNewSignatureImageService->deleteSignatureFiles($invoice);
        $this->service->delete($invoice);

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
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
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
