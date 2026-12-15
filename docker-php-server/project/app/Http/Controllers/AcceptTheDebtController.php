<?php

namespace App\Http\Controllers;

use App\Models\AcceptTheDebt;
use App\Models\ContractUser;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\AcceptTheDebtService;
use App\Services\AcceptTheDebtSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AcceptTheDebtController extends Controller
{
    public function __construct(
        protected AcceptTheDebtService $acceptTheDebtService,
        protected AcceptTheDebtSignatureImageService $acceptTheDebtSignatureImageService
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage accept the debt') && !\Auth::user()->can('show accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $records = $this->acceptTheDebtService->getPaginatedList($parentId);

        return view('accept-the-debt.index', compact('records'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $guards = User::where('parent_id', parentId())
            ->whereIn('type', ['security guard', 'security_guard'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('accept-the-debt.create', compact('guards'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = Validator::make($request->all(), array_merge([
            'document_date' => 'required|date',
            'document_no' => 'nullable|string|max:100',
            'guard_id' => 'required|exists:users,id',
            'debtor_name' => 'required|string|max:255',
            'employee_code' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'department' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'incident_date' => 'nullable|date',
        ], $this->inlineSignatureRules()));

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $data = [
            'parent_id' => parentId(),
            'guard_id' => $request->guard_id ?: null,
            'document_date' => $request->document_date,
            'document_no' => $request->document_no ?: null,
            'debtor_name' => $request->debtor_name,
            'employee_code' => $request->employee_code ?: null,
            'start_date' => $request->start_date ?: null,
            'department' => $request->department ?: null,
            'company_name' => $request->company_name ?: null,
            'amount' => $request->amount,
            'description' => $request->description,
            'incident_date' => $request->incident_date ?: null,
        ];

        $installments = $request->input('installments', []);

        $record = $this->acceptTheDebtService->create($data, $installments);

        try {
            $this->acceptTheDebtSignatureImageService->syncInlineSignatures($record, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        $this->acceptTheDebtSignatureImageService->finalizeAfterInlineSignatures($record->fresh());

        return redirect()->route('accept-the-debt.index')
            ->with('success', __('สร้างหนังสือยอมรับสภาพหนี้สำเร็จ'));
    }

    public function show($id)
    {
        $record = $this->acceptTheDebtService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('accept-the-debt.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if (!\Auth::user()->can('manage accept the debt') && !\Auth::user()->can('show accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('accept-the-debt.show', compact('record'));
    }

    public function edit($id)
    {
        $record = $this->acceptTheDebtService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('accept-the-debt.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if (!\Auth::user()->can('edit accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($record->status !== AcceptTheDebt::STATUS_PENDING) {
            return redirect()->route('accept-the-debt.index')->with('error', __('สามารถแก้ไขได้เฉพาะเอกสารที่อยู่ในสถานะรอดำเนินการเท่านั้น'));
        }

        $guards = User::where('parent_id', parentId())
            ->whereIn('type', ['security guard', 'security_guard'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('accept-the-debt.edit', compact('record', 'guards'));
    }

    public function update(Request $request, $id)
    {
        $record = $this->acceptTheDebtService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('accept-the-debt.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if (!\Auth::user()->can('edit accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($record->status !== AcceptTheDebt::STATUS_PENDING) {
            return redirect()->route('accept-the-debt.index')->with('error', __('สามารถแก้ไขได้เฉพาะเอกสารที่อยู่ในสถานะรอดำเนินการเท่านั้น'));
        }

        $validator = Validator::make($request->all(), array_merge([
            'document_date' => 'required|date',
            'document_no' => 'nullable|string|max:100',
            'guard_id' => 'required|exists:users,id',
            'debtor_name' => 'required|string|max:255',
            'employee_code' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'department' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'incident_date' => 'nullable|date',
        ], $this->inlineSignatureRules()));

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $data = [
            'document_date' => $request->document_date,
            'guard_id' => $request->guard_id ?: null,
            'document_no' => $request->document_no ?: null,
            'debtor_name' => $request->debtor_name,
            'employee_code' => $request->employee_code ?: null,
            'start_date' => $request->start_date ?: null,
            'department' => $request->department ?: null,
            'company_name' => $request->company_name ?: null,
            'amount' => $request->amount,
            'description' => $request->description,
            'incident_date' => $request->incident_date ?: null,
        ];

        $installments = $request->input('installments', []);

        $this->acceptTheDebtService->update($record, $data, $installments);

        try {
            $this->acceptTheDebtSignatureImageService->syncInlineSignatures($record->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        $this->acceptTheDebtSignatureImageService->finalizeAfterInlineSignatures($record->fresh());

        return redirect()->route('accept-the-debt.index')
            ->with('success', __('อัปเดตหนังสือยอมรับสภาพหนี้สำเร็จ'));
    }

    public function destroy($id)
    {
        $record = $this->acceptTheDebtService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('accept-the-debt.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if (!\Auth::user()->can('delete accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($record->status !== AcceptTheDebt::STATUS_PENDING) {
            return redirect()->route('accept-the-debt.index')->with('error', __('สามารถลบได้เฉพาะเอกสารที่อยู่ในสถานะรอดำเนินการเท่านั้น'));
        }

        $this->acceptTheDebtService->delete($record);

        return redirect()->route('accept-the-debt.index')
            ->with('success', __('ลบหนังสือยอมรับสภาพหนี้สำเร็จ'));
    }

    public function print($id)
    {
        $record = $this->acceptTheDebtService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('accept-the-debt.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if (!\Auth::user()->can('manage accept the debt') && !\Auth::user()->can('show accept the debt')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('accept-the-debt.print', compact('record'));
    }

    public function guardDetails($guardId)
    {
        if (!\Auth::user()->can('manage accept the debt') && !\Auth::user()->can('create accept the debt') && !\Auth::user()->can('edit accept the debt')) {
            return response()->json(['error' => __('Permission Denied.')], 403);
        }

        $guardId = (int) decrypt(urldecode($guardId));
        $user = User::with(['guards.types'])->where('parent_id', parentId())
            ->whereIn('type', ['security guard', 'security_guard'])
            ->find($guardId);

        if (!$user) {
            return response()->json(['error' => __('Guard not found.')], 404);
        }

        return response()->json($this->fetchGuardDetails($guardId));
    }

    private function fetchGuardDetails(int $guardId): array
    {
        $user = User::with(['guards.types'])->find($guardId);
        $contractUser = ContractUser::where('user_id', $guardId)
            ->where('parent_id', parentId())
            ->orderByDesc('id')
            ->first();

        $employeeCode = $contractUser?->contract_number ?? formatGuardNumber($guardId);
        $startDate = null;
        if ($contractUser?->start_date) {
            $startDate = \Carbon\Carbon::parse($contractUser->start_date)->format('Y-m-d');
        } elseif ($user?->guards?->join_date) {
            $startDate = \Carbon\Carbon::parse($user->guards->join_date)->format('Y-m-d');
        }
        $department = $contractUser?->unit_name ?? null;

        if (empty($department) && in_array($user?->type ?? '', ['security guard', 'security_guard'])) {
            $sched = Scheduling::where('guard_id', $guardId)
                ->where('end_date', '>=', now()->toDateString())
                ->with('clients')
                ->latest()
                ->first();
            $department = $sched?->clients?->name ?? null;
        }

        $settings = settings();
        $companyName = $settings['company_name'] ?? null;

        return [
            'debtor_name' => $user->name ?? '',
            'employee_code' => $employeeCode ?? '',
            'start_date' => $startDate ?? '',
            'department' => $department ?? '',
            'company_name' => $companyName ?? '',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function inlineSignatureRules(): array
    {
        return [
            'signature_debtor' => 'nullable|string|max:750000',
            'signature_witness_writer' => 'nullable|string|max:750000',
            'signature_witness' => 'nullable|string|max:750000',
            'signature_clear_debtor' => 'nullable|in:0,1',
            'signature_clear_witness_writer' => 'nullable|in:0,1',
            'signature_clear_witness' => 'nullable|in:0,1',
        ];
    }
}
