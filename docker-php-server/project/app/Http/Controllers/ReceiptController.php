<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\GuardType;
use App\Models\Receipt;
use App\Models\User;
use App\Services\ReceiptService;
use App\Services\ReceiptSignatureImageService;
use App\Services\ThaiPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class ReceiptController extends Controller
{
    public function __construct(
        protected ReceiptService $service,
        protected ReceiptSignatureImageService $receiptSignatureImageService
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage receipt')) {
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
            $receipts = $this->service->paginateList($parentId, $clientId, $filters);
        } else {
            $clientId = ! empty($validated['client_id']) ? (int) $validated['client_id'] : null;
            $receipts = $this->service->paginateList($parentId, $clientId, $filters);
        }

        $clients = \Auth::user()->type === 'client'
            ? collect([\Auth::id() => \Auth::user()->name])->prepend(__('All'), '')
            : $this->service->getClientsForSelect($parentId);

        $receiptsGrandTotal = $this->service->sumTotalAmountForReceipts(
            $this->service->getList($parentId, $clientId, $filters)
        );

        return view('receipt.index', compact('receipts', 'clients', 'receiptsGrandTotal', 'filters'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $clients = $this->service->getClientsForSelect(parentId());
        $invoices = $this->service->getInvoicesForSelect(parentId());
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Guard Type'));

        return view('receipt.create', compact('clients', 'invoices', 'guardTypes'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->service->validateStore($request->all(), parentId());
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first())->withInput();
        }

        $data = $request->only([
            'receipt_date', 'payment_received_date', 'actual_received_amount', 'fee',
            'customer_name', 'customer_address', 'customer_tax_id',
            'client_id', 'client_location_id', 'book_no', 'invoice_new_id', 'period_start_date', 'period_end_date',
        ]);
        $data['client_id'] = !empty($data['client_id']) ? $data['client_id'] : null;
        $data['client_location_id'] = !empty($data['client_location_id']) ? (int) $data['client_location_id'] : null;
        $data['invoice_new_id'] = !empty($data['invoice_new_id']) ? (int) $data['invoice_new_id'] : null;
        $data['vat_included'] = $request->boolean('vat_included', true);
        $data['period_start_date'] = $request->filled('period_start_date') ? $request->period_start_date : null;
        $data['period_end_date'] = $request->filled('period_end_date') ? $request->period_end_date : null;
        $data['payment_received_date'] = $request->filled('payment_received_date') ? $request->payment_received_date : null;
        $data['actual_received_amount'] = $request->filled('actual_received_amount') ? $request->actual_received_amount : null;
        $data['fee'] = $request->filled('fee') ? $request->fee : null;

        $rawGroups = $request->input('groups', []);
        $data['groups'] = $this->normalizeGroups($rawGroups, $data['invoice_new_id']);

        $receipt = $this->service->create($data, parentId());

        return redirect()->route('receipt.print', Crypt::encrypt($receipt->id))
            ->with('success', __('Receipt successfully created.'));
    }

    public function show(string $receipt)
    {
        if (!\Auth::user()->can('show receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($receipt);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        if (\Auth::user()->type === 'client' && $receipt->client_id !== \Auth::id()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('receipt.show', compact('receipt'));
    }

    public function print(string $id)
    {
        if (!\Auth::user()->can('show receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($id);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        if (\Auth::user()->type === 'client' && $receipt->client_id !== \Auth::id()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('receipt.print', compact('receipt'));
    }

    public function pdf(string $id)
    {
        if (!\Auth::user()->can('show receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($id);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        if (\Auth::user()->type === 'client' && $receipt->client_id !== \Auth::id()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pdf = app(ThaiPdfService::class)->fromView('receipt.document-pdf', compact('receipt'));
        $filename = ThaiPdfService::fileName('receipt-' . ($receipt->ref_no ?? 'R' . $receipt->receipt_prefix_id));

        return $pdf->download($filename);
    }

    public function edit(string $receipt)
    {
        if (!\Auth::user()->can('edit receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($receipt);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        $clients = $this->service->getClientsForSelect(parentId());
        $invoices = $this->service->getInvoicesForSelect(parentId());
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->get()->pluck('name', 'id')->prepend('', __('Select Guard Type'));

        return view('receipt.edit', compact('receipt', 'clients', 'invoices', 'guardTypes'));
    }

    public function update(Request $request, string $receipt)
    {
        if (!\Auth::user()->can('edit receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($receipt);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        try {
            $this->service->validateUpdate($request->all(), parentId(), (int) $receipt->id);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first())->withInput();
        }

        $fields = [
            'receipt_date', 'payment_received_date', 'actual_received_amount', 'fee',
            'customer_name', 'customer_address', 'customer_tax_id',
            'client_id', 'client_location_id', 'book_no', 'status', 'invoice_new_id', 'period_start_date', 'period_end_date',
        ];
        if (canEditRefNo()) {
            $fields[] = 'ref_no';
        }
        $data = $request->only($fields);
        $data['client_id'] = !empty($data['client_id']) ? $data['client_id'] : null;
        $data['client_location_id'] = !empty($data['client_location_id']) ? (int) $data['client_location_id'] : null;
        $data['invoice_new_id'] = !empty($data['invoice_new_id']) ? (int) $data['invoice_new_id'] : null;
        $data['vat_included'] = $request->boolean('vat_included', true);
        $data['period_start_date'] = $request->filled('period_start_date') ? $request->period_start_date : null;
        $data['period_end_date'] = $request->filled('period_end_date') ? $request->period_end_date : null;
        $data['payment_received_date'] = $request->filled('payment_received_date') ? $request->payment_received_date : null;
        $data['actual_received_amount'] = $request->filled('actual_received_amount') ? $request->actual_received_amount : null;
        $data['fee'] = $request->filled('fee') ? $request->fee : null;
        $data['status'] = in_array($data['status'] ?? '', ['pending', 'completed']) ? $data['status'] : 'pending';

        $rawGroups = $request->input('groups', []);
        $data['groups'] = $this->normalizeGroups($rawGroups, $data['invoice_new_id']);

        $this->service->update($receipt, $data);

        return redirect()->route('receipt.print', Crypt::encrypt($receipt->id))
            ->with('success', __('Receipt successfully updated.'));
    }

    public function saveSignatures(Request $request, string $encrypted_receipt)
    {
        if (!\Auth::user()->can('edit receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), ReceiptSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $receiptId = Crypt::decrypt($encrypted_receipt);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        try {
            $this->receiptSignatureImageService->syncInlineSignatures($receipt, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        $receipt->refresh();
        if (!$this->receiptSignatureImageService->hasAnySignature($receipt)) {
            return redirect()->back()->with('error', __('กรุณาลงลายเซ็นอย่างน้อย 1 ช่อง'))->withInput();
        }

        return redirect()->back()->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function destroy(string $receipt)
    {
        if (!\Auth::user()->can('delete receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($receipt);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        if ($receipt->isCompleted()) {
            return redirect()->route('receipt.index')->with('error', __('Approved receipts cannot be edited or deleted.'));
        }

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $receipt->void($reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('receipt.index')->with('success', __('Receipt successfully deleted.'));
    }

    public function completeForm(string $receipt)
    {
        if (!\Auth::user()->can('edit receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($receipt);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        if ($receipt->isCompleted()) {
            return redirect()->route('receipt.index')->with('error', __('Approved receipts cannot be edited or deleted.'));
        }

        return view('receipt.complete', compact('receipt'));
    }

    public function approve(string $receipt)
    {
        if (!\Auth::user()->can('create receipt')) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($receipt);
        $receiptModel = $this->service->find($receiptId, parentId());

        if (!$receiptModel) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Receipt not found.')], 404);
            }

            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        if (\Auth::user()->type === 'client' && $receiptModel->client_id !== \Auth::id()) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง (เฉพาะแถวที่บันทึกผู้จัดทำไว้)
        if ($receiptModel->created_by !== null && (int) $receiptModel->created_by === (int) \Auth::id()) {
            $message = __('ไม่สามารถอนุมัติเอกสารที่ตนเองจัดทำได้');
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 403);
            }

            return redirect()->back()->with('error', $message);
        }

        if ($receiptModel->actual_received_amount === null || (float) $receiptModel->actual_received_amount <= 0 || empty($receiptModel->payment_received_date)) {
            $message = 'ไม่สามารถอนุมัติ/ออกใบเสร็จได้ กรุณาระบุยอดเงินที่รับจริง (> 0) และวันที่รับชำระก่อน';
            if (request()->expectsJson() || request()->ajax() || request()->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        if (!$this->service->approveReceipt($receiptModel)) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('This receipt is already completed.'),
                ], 422);
            }

            return redirect()->back()->with('error', __('This receipt is already completed.'));
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => __('Receipt approved successfully.'),
            ]);
        }

        return redirect()->route('receipt.index')->with('success', __('Receipt approved successfully.'));
    }

    public function bulkApprove(Request $request)
    {
        if (! \Auth::user()->can('create receipt')) {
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
        $result = $this->service->bulkApproveReceipts($validated['ids'], parentId(), $clientUserId);

        if ($result['approved'] === 0 && $result['skipped'] === 0 && $result['errors'] !== []) {
            $message = implode(' ', $result['errors']);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $message = __('Approved :count receipt(s).', ['count' => $result['approved']]);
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

        return redirect()->route('receipt.index')->with('success', $message);
    }

    public function complete(Request $request, string $receipt)
    {
        if (!\Auth::user()->can('edit receipt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $receiptId = Crypt::decrypt($receipt);
        $receipt = $this->service->find($receiptId, parentId());

        if (!$receipt) {
            return redirect()->route('receipt.index')->with('error', __('Receipt not found.'));
        }

        // TOR SYS-02: ห้ามผู้จัดทำอนุมัติ/ปิดรายการเอง (เฉพาะแถวที่บันทึกผู้จัดทำไว้)
        if ($receipt->created_by !== null && (int) $receipt->created_by === (int) \Auth::id()) {
            $message = __('ไม่สามารถอนุมัติเอกสารที่ตนเองจัดทำได้');
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 403);
            }

            return redirect()->back()->with('error', $message);
        }

        if ($receipt->isCompleted()) {
            return redirect()->route('receipt.index')->with('error', __('Approved receipts cannot be edited or deleted.'));
        }

        if ($receipt->actual_received_amount === null || (float) $receipt->actual_received_amount <= 0 || empty($receipt->payment_received_date)) {
            $message = 'ไม่สามารถปิดรายการ/ออกใบเสร็จได้ กรุณาระบุยอดเงินที่รับจริง (> 0) และวันที่รับชำระก่อน';
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $request->validate([
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($receipt->attachment) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete('upload/receipt/' . $receipt->attachment);
        }

        $file = $request->file('attachment');
        $name = 'receipt-' . $receipt->id . '-' . time() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('upload/receipt', $name, 'public');

        $this->service->complete($receipt, $name);

        if ($request->input('redirect_to') === 'print') {
            return redirect()->route('receipt.print', Crypt::encrypt($receipt->id))
                ->with('success', __('แนบไฟล์เรียบร้อยแล้ว'));
        }

        return redirect()->route('receipt.show', Crypt::encrypt($receipt->id))
            ->with('success', __('แนบไฟล์เรียบร้อยแล้ว'));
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
        ]);
    }

    /**
     * รายการไซต์หลักของลูกค้า (ฟอร์มใบรับ)
     */
    public function mainSiteLocations(Request $request)
    {
        if (!\Auth::user()->can('create receipt') && !\Auth::user()->can('edit receipt')) {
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
        return array_filter($result, fn ($x) => !empty($x['description']));
    }
}
