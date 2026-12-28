<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\GuardType;
use App\Models\User;
use App\Services\CreditNoteTaxInvoiceService;
use App\Services\CreditNoteTaxInvoiceSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class CreditNoteTaxInvoiceController extends Controller
{
    public function __construct(
        protected CreditNoteTaxInvoiceService $service,
        protected CreditNoteTaxInvoiceSignatureImageService $creditNoteTaxInvoiceSignatureImageService
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $clientId = $request->input('client_id') ? (int) $request->input('client_id') : null;
        $documents = $this->service->paginateList($parentId, $clientId);

        $clients = $this->service->getClientsForSelect($parentId);

        return view('credit-note-tax-invoice.index', compact('documents', 'clients'));
    }

    public function create(Request $request)
    {
        if (!\Auth::user()->can('create credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $clients = $this->service->getClientsForSelect($parentId);
        $invoices = $this->service->getInvoicesForSelect($parentId);
        $receipts = $this->service->getReceiptsForSelect($parentId);
        $guardTypes = GuardType::where('parent_id', $parentId)->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Guard Type'));

        $prefillReceiptId = null;
        if ($request->filled('from_receipt')) {
            try {
                $prefillReceiptId = (int) Crypt::decrypt($request->input('from_receipt'));
            } catch (\Throwable) {
                $prefillReceiptId = null;
            }
        }

        return view('credit-note-tax-invoice.create', compact('clients', 'invoices', 'receipts', 'guardTypes', 'prefillReceiptId'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->service->validateStore($request->all(), parentId());
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first())->withInput();
        }

        $data = $request->only([
            'receipt_date', 'customer_name', 'customer_address', 'customer_tax_id',
            'client_id', 'client_location_id', 'book_no', 'invoice_new_id', 'receipt_id', 'period_start_date', 'period_end_date',
        ]);
        $data['client_id'] = !empty($data['client_id']) ? $data['client_id'] : null;
        $data['client_location_id'] = !empty($data['client_location_id']) ? (int) $data['client_location_id'] : null;
        $data['invoice_new_id'] = !empty($data['invoice_new_id']) ? (int) $data['invoice_new_id'] : null;
        $data['receipt_id'] = !empty($data['receipt_id']) ? (int) $data['receipt_id'] : null;
        $data['vat_included'] = $request->boolean('vat_included', true);
        $data['period_start_date'] = $request->filled('period_start_date') ? $request->period_start_date : null;
        $data['period_end_date'] = $request->filled('period_end_date') ? $request->period_end_date : null;

        $rawGroups = $request->input('groups', []);
        $data['groups'] = $this->normalizeGroups($rawGroups, $data['invoice_new_id']);

        $document = $this->service->create($data, parentId());

        return redirect()->route('credit-note-tax-invoice.print', Crypt::encrypt($document->id))
            ->with('success', __('Credit note / Tax invoice saved.'));
    }

    public function show(string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('show credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        return view('credit-note-tax-invoice.show', compact('creditNote'));
    }

    public function print(string $id)
    {
        if (!\Auth::user()->can('show credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $docId = Crypt::decrypt($id);
        $creditNote = $this->service->find($docId, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        return view('credit-note-tax-invoice.print', compact('creditNote'));
    }

    public function edit(string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('edit credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        $parentId = parentId();
        $clients = $this->service->getClientsForSelect($parentId);
        $invoices = $this->service->getInvoicesForSelect($parentId);
        $receipts = $this->service->getReceiptsForSelect($parentId);
        $guardTypes = GuardType::where('parent_id', $parentId)->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Guard Type'));

        return view('credit-note-tax-invoice.edit', compact('creditNote', 'clients', 'invoices', 'receipts', 'guardTypes'));
    }

    public function update(Request $request, string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('edit credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        try {
            $this->service->validateUpdate($request->all(), parentId());
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first())->withInput();
        }

        $data = $request->only([
            'receipt_date', 'customer_name', 'customer_address', 'customer_tax_id',
            'client_id', 'client_location_id', 'book_no', 'invoice_new_id', 'receipt_id', 'period_start_date', 'period_end_date', 'status',
        ]);
        $data['client_id'] = !empty($data['client_id']) ? $data['client_id'] : null;
        $data['client_location_id'] = !empty($data['client_location_id']) ? (int) $data['client_location_id'] : null;
        $data['invoice_new_id'] = !empty($data['invoice_new_id']) ? (int) $data['invoice_new_id'] : null;
        $data['receipt_id'] = !empty($data['receipt_id']) ? (int) $data['receipt_id'] : null;
        $data['vat_included'] = $request->boolean('vat_included', true);
        $data['period_start_date'] = $request->filled('period_start_date') ? $request->period_start_date : null;
        $data['period_end_date'] = $request->filled('period_end_date') ? $request->period_end_date : null;
        $data['status'] = in_array($data['status'] ?? '', ['pending', 'completed'], true) ? $data['status'] : $creditNote->status;

        $rawGroups = $request->input('groups', []);
        $data['groups'] = $this->normalizeGroups($rawGroups, $data['invoice_new_id']);

        $this->service->update($creditNote, $data);

        return redirect()->route('credit-note-tax-invoice.print', Crypt::encrypt($creditNote->id))
            ->with('success', __('Credit note / Tax invoice updated.'));
    }

    public function destroy(string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('delete credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        if ($creditNote->isCompleted()) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Approved credit notes cannot be edited or deleted.'));
        }

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $creditNote->void($reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('credit-note-tax-invoice.index')->with('success', __('Document deleted.'));
    }

    public function receiptDetails(Request $request)
    {
        $receiptId = (int) $request->input('receipt_id');
        if (!$receiptId) {
            return response()->json([
                'groups' => [],
                'client_id' => null,
                'client_location_id' => null,
                'customer_name' => '',
                'customer_address' => '',
                'customer_tax_id' => '',
                'vat_included' => true,
                'period_start_date' => null,
                'period_end_date' => null,
                'invoice_new_id' => null,
                'receipt_id' => null,
            ]);
        }

        $data = $this->service->getReceiptDetails($receiptId, parentId());

        return response()->json($data ?? [
            'groups' => [],
            'client_id' => null,
            'client_location_id' => null,
            'customer_name' => '',
            'customer_address' => '',
            'customer_tax_id' => '',
            'vat_included' => true,
            'period_start_date' => null,
            'period_end_date' => null,
            'invoice_new_id' => null,
            'receipt_id' => null,
        ]);
    }

    public function invoiceDetails(Request $request)
    {
        $invoiceId = (int) $request->input('invoice_id');
        if (!$invoiceId) {
            return response()->json([
                'groups' => [],
                'client_id' => null,
                'client_location_id' => null,
                'customer_name' => '',
                'customer_address' => '',
                'customer_tax_id' => '',
                'vat_included' => true,
                'period_start_date' => null,
                'period_end_date' => null,
                'invoice_new_id' => null,
                'receipt_id' => null,
            ]);
        }

        $data = $this->service->getInvoiceDetails($invoiceId, parentId());

        return response()->json($data ?? [
            'groups' => [],
            'client_id' => null,
            'client_location_id' => null,
            'customer_name' => '',
            'customer_address' => '',
            'customer_tax_id' => '',
            'vat_included' => true,
            'period_start_date' => null,
            'period_end_date' => null,
            'invoice_new_id' => null,
            'receipt_id' => null,
        ]);
    }

    public function mainSiteLocations(Request $request)
    {
        if (!\Auth::user()->can('create credit note tax invoice') && !\Auth::user()->can('edit credit note tax invoice')) {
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

    public function completeForm(string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('edit credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        if ($creditNote->isCompleted()) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Approved credit notes cannot be edited or deleted.'));
        }

        return view('credit-note-tax-invoice.complete', compact('creditNote'));
    }

    public function approve(string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('create credit note tax invoice')) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Document not found.')], 404);
            }

            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง (เฉพาะแถวที่บันทึกผู้จัดทำไว้)
        if ($creditNote->created_by !== null && (int) $creditNote->created_by === (int) \Auth::id()) {
            $message = __('ไม่สามารถอนุมัติเอกสารที่ตนเองจัดทำได้');
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 403);
            }

            return redirect()->back()->with('error', $message);
        }

        if (!$this->service->approveCreditNote($creditNote)) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('This document is already completed.'),
                ], 422);
            }

            return redirect()->back()->with('error', __('This document is already completed.'));
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => __('Document approved successfully.'),
            ]);
        }

        return redirect()->route('credit-note-tax-invoice.index')->with('success', __('Document approved successfully.'));
    }

    public function complete(Request $request, string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('edit credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        if ($creditNote->isCompleted()) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Approved credit notes cannot be edited or deleted.'));
        }

        $request->validate([
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($creditNote->attachment) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete('upload/credit-note-tax-invoice/' . $creditNote->attachment);
        }

        $file = $request->file('attachment');
        $name = 'cnti-' . $creditNote->id . '-' . time() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('upload/credit-note-tax-invoice', $name, 'public');

        $this->service->complete($creditNote, $name);

        if ($request->input('redirect_to') === 'print') {
            return redirect()->route('credit-note-tax-invoice.print', Crypt::encrypt($creditNote->id))
                ->with('success', __('แนบไฟล์เรียบร้อยแล้ว'));
        }

        return redirect()->route('credit-note-tax-invoice.show', Crypt::encrypt($creditNote->id))
            ->with('success', __('แนบไฟล์เรียบร้อยแล้ว'));
    }

    public function saveSignatures(Request $request, string $credit_note_tax_invoice)
    {
        if (!\Auth::user()->can('edit credit note tax invoice')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), CreditNoteTaxInvoiceSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = Crypt::decrypt($credit_note_tax_invoice);
        $creditNote = $this->service->find($id, parentId());

        if (!$creditNote) {
            return redirect()->route('credit-note-tax-invoice.index')->with('error', __('Document not found.'));
        }

        try {
            $this->creditNoteTaxInvoiceSignatureImageService->syncInlineSignatures($creditNote, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        $creditNote->refresh();
        if (!$this->creditNoteTaxInvoiceSignatureImageService->hasAnySignature($creditNote)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นอย่างน้อย 1 ช่อง'))->withInput();
        }

        return redirect()->back()->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    /**
     * @param  array<int, mixed>  $groups
     * @return array<int, array<string, mixed>>
     */
    private function normalizeGroups(array $groups, ?int $headerInvoiceNewId = null): array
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
            $rowInvoiceId = !empty($g['invoice_new_id']) ? (int) $g['invoice_new_id'] : null;
            if (!$rowInvoiceId && $headerInvoiceNewId) {
                $rowInvoiceId = $headerInvoiceNewId;
            }
            $result[] = [
                'invoice_new_id' => $rowInvoiceId,
                'description' => trim($g['description'] ?? ''),
                'notes' => !empty(trim($g['notes'] ?? '')) ? trim($g['notes']) : null,
                'is_deduction' => $isDeduction,
                'children' => $children,
            ];
        }

        return array_values(array_filter($result, fn ($x) => !empty($x['description'])));
    }
}
