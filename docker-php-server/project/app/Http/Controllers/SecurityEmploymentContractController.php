<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\GuardType;
use App\Models\SecurityEmploymentContract;
use App\Models\StockItem;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\Warehouse\ContractEquipmentResolverService;
use App\Services\InvoiceNewService;
use App\Services\SecurityEmploymentContractAutoSignedPdfService;
use App\Services\SecurityEmploymentContractService;
use App\Services\SecurityEmploymentContractSignatureImageService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SecurityEmploymentContractController extends Controller
{
    public function __construct(
        protected SecurityEmploymentContractService $securityEmploymentContractService,
        protected InvoiceNewService $invoiceNewService,
        protected SecurityEmploymentContractSignatureImageService $securityEmploymentContractSignatureImageService,
        protected SecurityEmploymentContractAutoSignedPdfService $securityEmploymentContractAutoSignedPdfService
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $data = $this->securityEmploymentContractService->getIndexData($parentId, $request->query());
        $items = $data['items'];
        $filters = $data['filters'];

        return view('employment-contract.index', compact('items', 'filters'));
    }

    public function create()
    {
        if ($this->isExecutiveOnly(\Auth::user())) {
            abort(403, __('ผู้บริหารไม่สามารถสร้างหรือแก้ไขสัญญาจ้างได้ เฉพาะฝ่ายการตลาดเท่านั้น'));
        }
        if (!\Auth::user()->can('create security employment contract') && !\Auth::user()->can('manage marketing workspace')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = new SecurityEmploymentContract();
        $contract->contract_no = SecurityEmploymentContract::generateContractNo(parentId());
        $contract->contract_date = now();
        $contract->contractor_company_name = $this->securityEmploymentContractService->contractorCompanyNameFromSettings();
        $contract->contractor_address = $this->securityEmploymentContractService->contractorAddressFromSettings();
        $contract->renewal_period_months = 12;
        $contract->vat_rate = 7;
        $contract->liability_cap_amount = 50000;
        $contract->status = SecurityEmploymentContract::STATUS_DRAFT;
        $contract->site_location_detail = "บริเวณพื้นที่อาคาร 122 หมู่ที่ 2 ตำบลทุ่งสุขลา อำเภอศรีราชา จังหวัดชลบุรี 20230\nพื้นที่อาคาร 112/1 หมู่ที่ 3 ตำบลทุ่งสุขลา อำเภอศรีราชา จังหวัดชลบุรี 20230\nและพื้นที่อาคาร 112/2 หมู่ที่ 3 ตำบลทุ่งสุขลา อำเภอศรีราชา จังหวัดชลบุรี 20230";
        $contract->contract_start_date = now()->startOfMonth();
        $contract->contract_end_date = now()->startOfMonth()->addMonths(11)->endOfMonth();

        $contractorSignatoryUsers = $this->securityEmploymentContractService->contractorSignatoryUsers(parentId());
        $employerClients = $this->securityEmploymentContractService->employerClientsForSelect(parentId());
        $employerClientRecords = Client::with('users')->where('parent_id', parentId())->get()->keyBy('user_id');
        $selectedEmployerClientId = null;
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->pluck('name', 'id');
        $workingHoursOptions = quotationWorkingHoursOptions();

        $equipmentStockItems = $this->equipmentStockItems();

        return view('employment-contract.create', compact(
            'equipmentStockItems',
            'contract', 'contractorSignatoryUsers', 'employerClients', 'employerClientRecords', 'selectedEmployerClientId',
            'guardTypes', 'workingHoursOptions'
        ));
    }

    public function store(Request $request)
    {
        if ($this->isExecutiveOnly(\Auth::user())) {
            abort(403, __('ผู้บริหารไม่สามารถสร้างหรือแก้ไขสัญญาจ้างได้ เฉพาะฝ่ายการตลาดเท่านั้น'));
        }
        if (!\Auth::user()->can('create security employment contract') && !\Auth::user()->can('manage marketing workspace')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        app(ApproverSignatureService::class)->authorizeRequest($request, SecurityEmploymentContract::class, null);

        if ($request->input('status') === SecurityEmploymentContract::STATUS_PUBLISHED) {
            return redirect()->back()->with('error', $this->publishBlockedMessage())->withInput();
        }

        $validator = $this->securityEmploymentContractService->validatePayload($request->all(), parentId());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $contract = $this->securityEmploymentContractService->create(
            $validator->validated(),
            parentId(),
            (int) \Auth::id()
        );
        $this->saveEquipment($request, $contract);

        try {
            $this->securityEmploymentContractSignatureImageService->syncInlineSignatures($contract, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        try {
            $this->securityEmploymentContractAutoSignedPdfService->generateAndAttachSignedPdf($contract->fresh());
        } catch (\Throwable $e) {
            Log::error('Auto signed PDF (security employment contract) failed', [
                'contract_id' => $contract->id,
                'message' => $e->getMessage(),
            ]);
        }

        return redirect()->route('security-employment-contract.show', encrypt($contract->id))
            ->with('success', __('บันทึกสัญญาเรียบร้อย'));
    }

    public function show(string $security_employment_contract)
    {
        if (!\Auth::user()->can('manage security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContract($security_employment_contract);
        $contract->load(['items', 'employerClientLocation', 'client', 'quotation', 'parentContract', 'renewals', 'equipmentItems.stockItem']);
        $copyClients = Client::with('users')->where('parent_id', parentId())->get();

        return view('employment-contract.show', compact('contract', 'copyClients'));
    }

    public function edit(string $security_employment_contract)
    {
        if ($this->isExecutiveOnly(\Auth::user())) {
            abort(403, __('ผู้บริหารไม่สามารถสร้างหรือแก้ไขสัญญาจ้างได้ เฉพาะฝ่ายการตลาดเท่านั้น'));
        }

        $contract = $this->findContract($security_employment_contract);
        if (!$this->canUserEditContract(\Auth::user(), $contract)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if ($lockError = $this->contractLockMessage($contract)) {
            return redirect()->back()->with('error', $lockError);
        }

        $contract->contractor_company_name = $this->securityEmploymentContractService->contractorCompanyNameFromSettings();
        $contract->contractor_address = $this->securityEmploymentContractService->contractorAddressFromSettings();
        $contract->load('items');

        $contractorSignatoryUsers = $this->securityEmploymentContractService->contractorSignatoryUsers(parentId());
        $employerClients = $this->securityEmploymentContractService->employerClientsForSelect(parentId());
        $employerClientRecords = Client::with('users')->where('parent_id', parentId())->get()->keyBy('user_id');
        $selectedEmployerClientId = $this->securityEmploymentContractService->resolveEmployerClientIdFromContract($contract, parentId());
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->pluck('name', 'id');
        $workingHoursOptions = quotationWorkingHoursOptions();

        $equipmentStockItems = $this->equipmentStockItems();
        $contract->load('equipmentItems');

        return view('employment-contract.edit', compact(
            'equipmentStockItems',
            'contract', 'contractorSignatoryUsers', 'employerClients', 'employerClientRecords', 'selectedEmployerClientId',
            'guardTypes', 'workingHoursOptions'
        ));
    }

    public function update(Request $request, string $security_employment_contract)
    {
        if ($this->isExecutiveOnly(\Auth::user())) {
            abort(403, __('ผู้บริหารไม่สามารถสร้างหรือแก้ไขสัญญาจ้างได้ เฉพาะฝ่ายการตลาดเท่านั้น'));
        }

        $contract = $this->findContract($security_employment_contract);
        if (!$this->canUserEditContract(\Auth::user(), $contract)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if ($lockError = $this->contractLockMessage($contract)) {
            return redirect()->back()->with('error', $lockError);
        }

        app(ApproverSignatureService::class)->authorizeRequest($request, SecurityEmploymentContract::class, $contract);

        if ($request->input('status') === SecurityEmploymentContract::STATUS_PUBLISHED && !$contract->canBePublished()) {
            return redirect()->back()->with('error', $this->publishBlockedMessage())->withInput();
        }

        $validator = $this->securityEmploymentContractService->validatePayload($request->all(), parentId(), $contract->id);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->securityEmploymentContractService->update($contract, $validator->validated(), (int) \Auth::id());
        $this->saveEquipment($request, $contract);

        try {
            $this->securityEmploymentContractSignatureImageService->syncInlineSignatures($contract->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        try {
            $this->securityEmploymentContractAutoSignedPdfService->generateAndAttachSignedPdf($contract->fresh());
        } catch (\Throwable $e) {
            Log::error('Auto signed PDF (security employment contract) failed', [
                'contract_id' => $contract->id,
                'message' => $e->getMessage(),
            ]);
        }

        $contract = $contract->fresh();
        $successMsg = __('อัปเดตสัญญาเรียบร้อย');
        $warningMsg = null;

        if (\Auth::user()->can('create invoice-new')
            && $contract->status === SecurityEmploymentContract::STATUS_PUBLISHED
            && empty($contract->invoice_new_id)) {
            try {
                $employerClientId = $this->securityEmploymentContractService->resolveEmployerClientIdFromContract(
                    $contract,
                    parentId()
                );
                $invoice = $this->invoiceNewService->createFromSecurityEmploymentContract(
                    $contract,
                    parentId(),
                    $employerClientId
                );
                $contract->invoice_new_id = $invoice->id;
                $contract->save();
                $successMsg .= ' — ' . __('สร้างใบวางบิล / แจ้งหนี้อัตโนมัติเรียบร้อย (เลขที่อ้างอิง: :ref)', [
                    'ref' => $invoice->ref_no ?? (string) $invoice->id,
                ]);
            } catch (\Throwable $e) {
                Log::error('Auto invoice from security employment contract failed', [
                    'contract_id' => $contract->id,
                    'message' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                $warningMsg = __('อัปเดตสัญญาแล้ว แต่ไม่สามารถสร้างใบวางบิลอัตโนมัติได้ กรุณาสร้างจากเมนูใบวางบิล');
            }
        }

        $redirect = redirect()->route('security-employment-contract.show', encrypt($contract->id))
            ->with('success', $successMsg);

        if ($warningMsg !== null) {
            $redirect->with('warning', $warningMsg);
        }

        return $redirect;
    }

    public function destroy(string $security_employment_contract)
    {
        if ($this->isExecutiveOnly(\Auth::user())) {
            return redirect()->back()->with('error', __('ผู้บริหารไม่สามารถลบสัญญาจ้างได้ เฉพาะฝ่ายการตลาดเท่านั้น'));
        }
        if (!\Auth::user()->can('delete security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContract($security_employment_contract);
        if ($lockError = $this->contractLockMessage($contract)) {
            return redirect()->back()->with('error', $lockError);
        }
        if ($contract->status !== SecurityEmploymentContract::STATUS_DRAFT) {
            return redirect()->route('security-employment-contract.index')->with('error', __('ลบได้เฉพาะสัญญาที่อยู่ในสถานะร่าง'));
        }

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $contract->void($reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('security-employment-contract.index')->with('success', __('ลบสัญญาเรียบร้อย'));
    }

    public function print(string $id)
    {
        if (!\Auth::user()->can('manage security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContract($id);
        $contract->load(['items', 'employerClientLocation']);

        return view('employment-contract.print', compact('contract'));
    }

    /**
     * หน้าพิมพ์สัญญาแบบเดียวกับ BO สำหรับลูกค้า (ลิงก์ลงนามจาก client portal)
     */
    public function printClientPortalSigned(Request $request, int $id)
    {
        $contract = SecurityEmploymentContract::query()->findOrFail($id);

        $parentId = (int) $request->query('parent_id', 0);
        if ($parentId <= 0 || (int) $contract->parent_id !== $parentId) {
            abort(403);
        }

        if ($contract->status !== SecurityEmploymentContract::STATUS_PUBLISHED) {
            abort(404);
        }

        $contract->load(['items', 'employerClientLocation']);

        return view('employment-contract.print-public', compact('contract'));
    }

    /**
     * รายการไซต์ของลูกค้าผู้ว่าจ้าง (สำหรับเลือกในฟอร์มสัญญา)
     */
    public function employerLocations(Request $request)
    {
        if (!\Auth::user()->can('create security employment contract') && !\Auth::user()->can('edit security employment contract')) {
            return response()->json(['sites' => []], 403);
        }

        $clientId = (int) $request->query('client_id', 0);
        if ($clientId <= 0) {
            return response()->json(['sites' => []]);
        }

        return response()->json(
            $this->securityEmploymentContractService->employerSiteOptionsJson($clientId, parentId())
        );
    }

    /**
     * MK-02 AC1: Copy a master contract for a selected client without mutating the master.
     */
    public function copyMaster(Request $request, string $id)
    {
        if ($this->isExecutiveOnly(\Auth::user())) {
            abort(403, __('ผู้บริหารไม่สามารถสร้างหรือแก้ไขสัญญาจ้างได้ เฉพาะฝ่ายการตลาดเท่านั้น'));
        }
        if (!\Auth::user()->can('create security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $source = $this->findContractByIdOrEncrypted($id);
        $source->load('items');

        $targetClientId = $request->input('client_id');
        $targetClient = null;
        if ($targetClientId !== null && $targetClientId !== '') {
            $targetClient = Client::with('users')
                ->where('parent_id', parentId())
                ->findOrFail((int) $targetClientId);
        }

        $clone = DB::transaction(function () use ($source, $targetClient) {
            $newContract = $source->replicate([
                'contract_no',
                'invoice_new_id',
                'signed_attachment',
                'client_draft_pdf_path',
                'postal_tracking_no',
                'postal_carrier',
                'sent_date',
                'signed_received_date',
                'employer_signature',
                'contractor_signature',
                'employer_witness_signature',
                'contractor_witness_signature',
            ]);
            $newContract->contract_no = $this->nextUniqueContractNo(parentId());
            $newContract->parent_contract_id = $source->id;
            $newContract->status = SecurityEmploymentContract::STATUS_DRAFT;
            $this->resetApprovalState($newContract);
            $newContract->is_master_copy = false;
            $newContract->created_by = (int) \Auth::id();
            $newContract->updated_by = (int) \Auth::id();

            if ($targetClient) {
                $newContract->client_id = $targetClient->id;
                $newContract->employer_company_name = $targetClient->users->name ?? $newContract->employer_company_name;
                $newContract->employer_address = $targetClient->address ?: $newContract->employer_address;
                $newContract->employer_rep_name = $targetClient->authorized_signatory_name ?: $newContract->employer_rep_name;
                $newContract->employer_rep_title = $targetClient->authorized_signatory_title ?: $newContract->employer_rep_title;
            }

            $newContract->save();

            foreach ($source->items as $item) {
                $newItem = $item->replicate();
                $newItem->contract_id = $newContract->id;
                $newItem->save();
            }
            foreach ($source->equipmentItems as $equipment) {
                $equipment->replicate()->fill(['security_employment_contract_id' => $newContract->id])->save();
            }

            return $newContract;
        });

        return redirect()->route('security-employment-contract.show', encrypt($clone->id))
            ->with('success', __('คัดลอกสัญญาจากต้นฉบับเรียบร้อย'));
    }

    /**
     * MK-05 AC1: 1-Click Renew contract for the next period without mutating the original.
     */
    public function renew(Request $request, string $id)
    {
        if ($this->isExecutiveOnly(\Auth::user())) {
            abort(403, __('ผู้บริหารไม่สามารถสร้างหรือแก้ไขสัญญาจ้างได้ เฉพาะฝ่ายการตลาดเท่านั้น'));
        }
        if (!\Auth::user()->can('create security employment contract') && !\Auth::user()->can('renew security contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $source = $this->findContractByIdOrEncrypted($id);
        $source->load('items');

        $months = (int) ($request->input('renewal_period_months') ?: ($source->renewal_period_months ?: 12));
        $startDate = $source->contract_end_date
            ? Carbon::parse($source->contract_end_date)->addDay()
            : Carbon::today();
        $endDate = $startDate->copy()->addMonths($months)->subDay();

        $renewed = DB::transaction(function () use ($source, $months, $startDate, $endDate) {
            $newContract = $source->replicate([
                'contract_no',
                'invoice_new_id',
                'signed_attachment',
                'client_draft_pdf_path',
                'postal_tracking_no',
                'postal_carrier',
                'sent_date',
                'signed_received_date',
                'employer_signature',
                'contractor_signature',
                'employer_witness_signature',
                'contractor_witness_signature',
            ]);
            $newContract->contract_no = $this->nextUniqueContractNo(parentId());
            $newContract->parent_contract_id = $source->id;
            $newContract->contract_date = Carbon::today();
            $newContract->contract_start_date = $startDate;
            $newContract->contract_end_date = $endDate;
            $newContract->renewal_period_months = $months;
            $newContract->status = SecurityEmploymentContract::STATUS_DRAFT;
            $this->resetApprovalState($newContract);
            $newContract->is_master_copy = false;
            $newContract->created_by = (int) \Auth::id();
            $newContract->updated_by = (int) \Auth::id();
            $newContract->save();

            foreach ($source->items as $item) {
                $newItem = $item->replicate();
                $newItem->contract_id = $newContract->id;
                $newItem->save();
            }
            foreach ($source->equipmentItems as $equipment) {
                $equipment->replicate()->fill(['security_employment_contract_id' => $newContract->id])->save();
            }

            return $newContract;
        });

        return redirect()->route('security-employment-contract.show', encrypt($renewed->id))
            ->with('success', __('ต่ออายุสัญญาเรียบร้อย'));
    }

    /**
     * MK-02 AC4: Upload customer draft PDF (client_draft_pdf_path) and/or signed PDF (reuse signed_attachment).
     */
    public function uploadAttachments(Request $request, string $id)
    {
        if (!\Auth::user()->can('edit security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContractByIdOrEncrypted($id);

        $validator = \Validator::make($request->all(), [
            'client_draft_pdf' => 'nullable|file|mimes:pdf|max:' . fileMaxKb('document'),
            'signed_attachment' => 'nullable|file|mimes:pdf|max:' . fileMaxKb('document'),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        // TOR SYS-12: สแกนมัลแวร์ก่อนเก็บไฟล์แนบสัญญา
        $scanner = app(\App\Services\FileScanService::class);

        if ($request->hasFile('client_draft_pdf')) {
            $file = $request->file('client_draft_pdf');
            $scanner->assertClean($file);
            $filename = 'draft_' . $contract->id . '_' . Str::uuid() . '.pdf';
            $path = $file->storeAs('upload/employment-contract/drafts', $filename, 'public');
            $contract->client_draft_pdf_path = $path;
        }

        if ($request->hasFile('signed_attachment')) {
            $file = $request->file('signed_attachment');
            $scanner->assertClean($file);
            $filename = 'signed_' . $contract->id . '_' . Str::uuid() . '.pdf';
            $path = $file->storeAs('upload/employment-contract/signed', $filename, 'public');
            $contract->signed_attachment = $path;
        }

        $contract->updated_by = (int) \Auth::id();
        $contract->save();

        return redirect()->back()->with('success', __('อัปโหลดไฟล์แนบสัญญาเรียบร้อย'));
    }

    public function downloadAttachment(string $id, string $type)
    {
        if (!\Auth::user()->can('manage security employment contract') && !\Auth::user()->can('show security employment contract')) {
            abort(403);
        }

        $contract = $this->findContractByIdOrEncrypted($id);
        $path = $type === 'draft' ? $contract->client_draft_pdf_path : $contract->signed_attachment;
        if (!$path) {
            abort(404);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        if (!$disk->exists($path)) {
            abort(404);
        }

        return $disk->download($path, $type . '-contract-' . $contract->id . '.' . (pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf'));
    }

    /**
     * MK-02 AC4: Save postal tracking info for sending/receiving physical contract.
     */
    public function updateTracking(Request $request, string $id)
    {
        if (!\Auth::user()->can('edit security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContractByIdOrEncrypted($id);

        $validator = \Validator::make($request->all(), [
            'postal_tracking_no' => 'nullable|string|max:100',
            'postal_carrier' => 'nullable|string|max:100',
            'sent_date' => 'nullable|date',
            'signed_received_date' => 'nullable|date',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $contract->postal_tracking_no = $request->input('postal_tracking_no');
        $contract->postal_carrier = $request->input('postal_carrier');
        $contract->sent_date = $request->input('sent_date') ?: null;
        $contract->signed_received_date = $request->input('signed_received_date') ?: null;
        $contract->updated_by = (int) \Auth::id();
        $contract->save();

        return redirect()->back()->with('success', __('บันทึกข้อมูลการจัดส่งไปรษณีย์เรียบร้อย'));
    }

    /**
     * MK-03 AC1: Confirm/publish contract, auto-create PersonnelRequest,
     * and notify Operations & HR via UserNotificationService.
     */
    public function confirmAndOpenSite(Request $request, string $id)
    {
        if (
            !\Auth::user()->can('edit security employment contract')
            && !\Auth::user()->can('create security employment contract')
            && !\Auth::user()->can('manage security employment contract')
        ) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContractByIdOrEncrypted($id);
        if (!$contract->canOpenSite()) {
            $message = __('เปิดหน่วยงานได้เมื่อผู้บริหารอนุมัติและลูกค้าลงนามสัญญาแล้ว');

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }
        $contract->load(['items', 'client']);

        $personnelRequest = DB::transaction(function () use ($contract, $request) {
            $contract->status = SecurityEmploymentContract::STATUS_PUBLISHED;
            $contract->updated_by = (int) \Auth::id();
            $contract->save();

            $totalGuards = (int) $contract->items->sum(function ($item) {
                $total = (int) ($item->total_count ?? 0);
                if ($total > 0) {
                    return $total;
                }

                return (int) ($item->day_shift_count ?? 0) + (int) ($item->night_shift_count ?? 0);
            });
            if ($totalGuards <= 0) {
                $totalGuards = (int) ($contract->guard_count ?? 0);
            }

            $shiftInfo = $request->input('shift_info');
            if (!$shiftInfo) {
                $shiftInfo = $contract->items
                    ->pluck('working_hours')
                    ->filter()
                    ->unique()
                    ->implode(', ');
            }

            $wageRate = $request->input('wage_rate');
            if ($wageRate === null || $wageRate === '') {
                $firstItem = $contract->items->first();
                $wageRate = $firstItem ? $firstItem->price_per_person : null;
            }

            $prData = [
                'parent_id' => $contract->parent_id,
                'client_id' => $contract->client_id,
                'client_location_id' => $contract->employer_client_location_id,
                'document_date' => now()->toDateString(),
                'requester_first_name' => (string) (\Auth::user()->name ?? 'Marketing'),
                'requester_last_name' => (string) ($request->input('requester_last_name', '-')),
                'requester_department' => 'Marketing',
                'qty_security_guard_male' => (int) $request->input('qty_security_guard_male', $totalGuards),
                'qty_security_guard_female' => (int) $request->input('qty_security_guard_female', 0),
                'required_date' => $contract->contract_start_date?->toDateString(),
            ];

            if (Schema::hasColumn('personnel_requests', 'security_employment_contract_id')) {
                $prData['security_employment_contract_id'] = $contract->id;
            }
            if (Schema::hasColumn('personnel_requests', 'site_survey_info_id') && $request->filled('site_survey_info_id')) {
                $prData['site_survey_info_id'] = (int) $request->input('site_survey_info_id');
            }
            if (Schema::hasColumn('personnel_requests', 'shift_info')) {
                $prData['shift_info'] = $shiftInfo ?: null;
            }
            if (Schema::hasColumn('personnel_requests', 'wage_rate')) {
                $prData['wage_rate'] = $wageRate !== null && $wageRate !== '' ? (float) $wageRate : null;
            }
            if (Schema::hasColumn('personnel_requests', 'status')) {
                $prData['status'] = (string) $request->input('pr_status', 'pending');
            }

            return \App\Models\PersonnelRequest::create($prData);
        });

        if (class_exists(\App\Services\Marketing\UserNotificationService::class) && Schema::hasTable('user_notifications')) {
            try {
                $notifService = app(\App\Services\Marketing\UserNotificationService::class);
                $actionUrl = \Illuminate\Support\Facades\Route::has('marketing.handoff.index')
                    ? route('marketing.handoff.index')
                    : route('security-employment-contract.show', encrypt($contract->id));
                $title = __('New site opened from contract');
                $body = __('Contract :no has been confirmed and opened a new site (PR #:pr).', [
                    'no' => $contract->contract_no,
                    'pr' => $personnelRequest->id,
                ]);

                $notifService->sendToRole(
                    (int) $contract->parent_id,
                    'Operations',
                    'new_site_opened',
                    $title,
                    $body,
                    $actionUrl,
                    SecurityEmploymentContract::class,
                    (int) $contract->id
                );
                $notifService->sendToRole(
                    (int) $contract->parent_id,
                    'HR',
                    'new_site_opened',
                    $title,
                    $body,
                    $actionUrl,
                    SecurityEmploymentContract::class,
                    (int) $contract->id
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to dispatch new site open notifications to OP/HR', [
                    'contract_id' => $contract->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('Contract confirmed and site opened.'),
                'contract' => $contract->fresh(),
                'personnel_request' => $personnelRequest,
            ]);
        }

        return redirect()->back()->with('success', __('ยืนยันสัญญาและเปิดหน่วยงานเรียบร้อย (สร้างใบขอกำลังพล #:id)', ['id' => $personnelRequest->id]));
    }

    private function nextUniqueContractNo(int $parentId): string
    {
        $beYear = (int) date('Y') + 543;
        if (
            class_exists(\App\Services\Marketing\DocumentSequenceService::class)
            && Schema::hasTable('document_sequences')
        ) {
            return app(\App\Services\Marketing\DocumentSequenceService::class)
                ->nextNumber($parentId, 'security_employment_contract', "A.N.P. {$beYear} / ", (string) $beYear);
        }

        $no = SecurityEmploymentContract::generateContractNo($parentId);
        if (SecurityEmploymentContract::where('parent_id', $parentId)->where('contract_no', $no)->exists()) {
            $no = sprintf('A.N.P. %d / %05d', $beYear, random_int(10000, 99999));
        }

        return $no;
    }

    private function findContractByIdOrEncrypted(string $idOrEncrypted): SecurityEmploymentContract
    {
        if (ctype_digit($idOrEncrypted)) {
            return SecurityEmploymentContract::where('parent_id', parentId())->findOrFail((int) $idOrEncrypted);
        }

        return $this->findContract($idOrEncrypted);
    }

    private function publishBlockedMessage(): string
    {
        return __('เผยแพร่สัญญาได้เมื่อผู้บริหารอนุมัติและลูกค้าลงนามแล้ว กรุณาบันทึกเป็นร่างแล้วส่งอนุมัติ');
    }

    private function isExecutiveOnly(?\App\Models\User $user): bool
    {
        if (!$user) {
            return false;
        }

        $type = strtolower(trim((string) ($user->type ?? '')));
        $isAdmin = in_array($type, ['super admin', 'owner'], true)
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super admin', 'owner']));
        if ($isAdmin) {
            return false;
        }

        $isMarketingRole = in_array($type, ['marketing', 'marketing manager', 'หัวหน้าฝ่ายการตลาด'], true)
            || str_contains($type, 'marketing')
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Marketing', 'Test - Marketing (MK)', 'Marketing Manager', 'Test - Marketing Manager']));
        if ($isMarketingRole) {
            return false;
        }

        return $type === 'ceo'
            || str_contains($type, 'ceo')
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['CEO', 'Test - CEO']))
            || \App\Services\Marketing\MarketingWorkflowLogService::isExecutive($user);
    }

    /** Feedback #25: อุปกรณ์ตามสัญญา บันทึกเมื่อฟอร์มส่งส่วนนี้มาเท่านั้น */
    private function saveEquipment(Request $request, SecurityEmploymentContract $contract): void
    {
        if ($request->boolean('equipment_items_present')) {
            app(ContractEquipmentResolverService::class)->replace($contract, array_filter((array) $request->input('equipment_items', []), 'is_array'));
        }
    }

    private function equipmentStockItems()
    {
        return StockItem::with('category')->where('parent_id', parentId())->whereNotNull('warehouse_id')->orderBy('name')->get();
    }

    private function contractLockMessage(SecurityEmploymentContract $contract): ?string
    {
        if ($contract->isPendingApproval()) {
            return __('ไม่สามารถแก้ไขหรือลบสัญญาได้ขณะอยู่ระหว่างรอตรวจสอบหรือรออนุมัติ');
        }
        if ($contract->isApprovalLocked()) {
            return __('สัญญานี้ผู้บริหารอนุมัติแล้ว แก้ไขหรือลบไม่ได้ หากลูกค้าขอแก้ก่อนลงนามให้บันทึกว่าลูกค้าขอแก้ไข หากลงนามแล้วให้ทำบันทึกแนบท้ายสัญญา');
        }

        return null;
    }

    /**
     * สัญญาที่คัดลอกหรือต่ออายุเป็นฉบับใหม่ ต้องผ่านการอนุมัติและลงนามใหม่ ไม่รับสถานะจากฉบับเดิม
     */
    private function resetApprovalState(SecurityEmploymentContract $contract): void
    {
        $contract->forceFill([
            'executive_approval_status' => 'draft',
            'mk_manager_note' => null,
            'mk_manager_reviewed_by' => null,
            'mk_manager_reviewed_at' => null,
            'executive_note' => null,
            'executive_reviewed_by' => null,
            'executive_reviewed_at' => null,
            'customer_sign_status' => 'pending',
            'customer_revision_note' => null,
            'revision_no' => 1,
        ]);
    }

    private function canUserEditContract(?\App\Models\User $user, SecurityEmploymentContract $contract): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->can('edit security employment contract')) {
            return true;
        }

        if ($user->can('manage marketing workspace')) {
            $execStatus = (string) ($contract->executive_approval_status ?: 'draft');
            $signStatus = (string) ($contract->customer_sign_status ?: 'pending');

            return in_array($execStatus, ['draft', 'mk_manager_rejected', 'executive_rejected', 'rejected'], true)
                || $signStatus === 'revision_requested';
        }

        return false;
    }

    private function findContract(string $encryptedId): SecurityEmploymentContract
    {
        $id = (int) decrypt($encryptedId);

        return SecurityEmploymentContract::where('parent_id', parentId())->findOrFail($id);
    }
}
