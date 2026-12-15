<?php

namespace App\Http\Controllers;

use App\Models\GuardType;
use App\Models\SecurityEmploymentContract;
use App\Services\InvoiceNewService;
use App\Services\SecurityEmploymentContractAutoSignedPdfService;
use App\Services\SecurityEmploymentContractService;
use App\Services\SecurityEmploymentContractSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
        if (!\Auth::user()->can('create security employment contract')) {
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
        $selectedEmployerClientId = null;
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->pluck('name', 'id');
        $workingHoursOptions = quotationWorkingHoursOptions();

        return view('employment-contract.create', compact(
            'contract', 'contractorSignatoryUsers', 'employerClients', 'selectedEmployerClientId',
            'guardTypes', 'workingHoursOptions'
        ));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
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

        $successMsg = __('บันทึกสัญญาเรียบร้อย');
        $warningMsg = null;

        if (\Auth::user()->can('create invoice-new') && $contract->status === SecurityEmploymentContract::STATUS_PUBLISHED) {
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
                $warningMsg = __('บันทึกสัญญาแล้ว แต่ไม่สามารถสร้างใบวางบิลอัตโนมัติได้ กรุณาสร้างจากเมนูใบวางบิล');
            }
        }

        $redirect = redirect()->route('security-employment-contract.show', encrypt($contract->id))
            ->with('success', $successMsg);

        if ($warningMsg !== null) {
            $redirect->with('warning', $warningMsg);
        }

        return $redirect;
    }

    public function show(string $security_employment_contract)
    {
        if (!\Auth::user()->can('manage security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContract($security_employment_contract);
        $contract->load(['items', 'employerClientLocation']);

        return view('employment-contract.show', compact('contract'));
    }

    public function edit(string $security_employment_contract)
    {
        if (!\Auth::user()->can('edit security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContract($security_employment_contract);

        $contract->contractor_company_name = $this->securityEmploymentContractService->contractorCompanyNameFromSettings();
        $contract->contractor_address = $this->securityEmploymentContractService->contractorAddressFromSettings();
        $contract->load('items');

        $contractorSignatoryUsers = $this->securityEmploymentContractService->contractorSignatoryUsers(parentId());
        $employerClients = $this->securityEmploymentContractService->employerClientsForSelect(parentId());
        $selectedEmployerClientId = $this->securityEmploymentContractService->resolveEmployerClientIdFromContract($contract, parentId());
        $guardTypes = GuardType::where('parent_id', parentId())->orderBy('id')->pluck('name', 'id');
        $workingHoursOptions = quotationWorkingHoursOptions();

        return view('employment-contract.edit', compact(
            'contract', 'contractorSignatoryUsers', 'employerClients', 'selectedEmployerClientId',
            'guardTypes', 'workingHoursOptions'
        ));
    }

    public function update(Request $request, string $security_employment_contract)
    {
        if (!\Auth::user()->can('edit security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContract($security_employment_contract);

        $validator = $this->securityEmploymentContractService->validatePayload($request->all(), parentId(), $contract->id);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->securityEmploymentContractService->update($contract, $validator->validated(), (int) \Auth::id());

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
        if (!\Auth::user()->can('delete security employment contract')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $contract = $this->findContract($security_employment_contract);
        if ($contract->status !== SecurityEmploymentContract::STATUS_DRAFT) {
            return redirect()->route('security-employment-contract.index')->with('error', __('ลบได้เฉพาะสัญญาที่อยู่ในสถานะร่าง'));
        }

        $this->securityEmploymentContractService->delete($contract);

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

    private function findContract(string $encryptedId): SecurityEmploymentContract
    {
        $id = (int) decrypt($encryptedId);

        return SecurityEmploymentContract::where('parent_id', parentId())->findOrFail($id);
    }
}
