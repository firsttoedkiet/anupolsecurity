<?php

namespace App\Http\Controllers;

use App\Models\ContractSetting;
use App\Models\ContractUser;
use App\Models\User;
use App\Services\ContractUserAutoSignedPdfService;
use App\Services\ContractUserEmployeeSignatureResolverService;
use App\Services\ContractUserSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ContractUserController extends Controller
{
    public function __construct(
        protected ContractUserEmployeeSignatureResolverService $employeeSignatureResolver
    ) {
    }

    public function index()
    {
        if (\Auth::user()->can('manage employee contract')) {
            $contractUsers = ContractUser::with('user')
                ->where('parent_id', parentId())
                ->orderBy('id', 'desc')
                ->paginate(datatableListPerPage())
                ->withQueryString();

            return view('contract-user.index', compact('contractUsers'));
        }

        return redirect()->back()->with('error', __('Permission denied.'));
    }

    public function create()
    {
        if (\Auth::user()->can('create employee contract')) {
            $contractNumber = $this->generateContractNumber();
            $users = User::where('parent_id', parentId())->get()->pluck('name', 'id')->prepend(__('Select User'), '');

            $employeeSignaturePath = null;
            $oldUserId = old('user_id');
            if ($oldUserId !== null && $oldUserId !== '') {
                $employeeSignaturePath = $this->employeeSignatureResolver->resolveForUserId(
                    (int) $oldUserId,
                    parentId()
                );
            }

            return view('contract-user.create', compact('users', 'contractNumber', 'employeeSignaturePath'));
        }
        $return = ['status' => 'error', 'messages' => __('Permission denied.')];

        return response()->json($return);
    }

    public function store(Request $request, ContractUserSignatureImageService $signatureImageService, ContractUserAutoSignedPdfService $autoSignedPdfService)
    {
        if (!\Auth::user()->can('create employee contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $rules = [
            'user_id' => 'required',
            'title_prefix' => 'required',
            'position_type' => 'required',
            'unit_name' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'hourly_rate' => 'required|numeric|min:0',
            'employer_signer_name' => 'nullable|string|max:255',
            'witness1_name' => 'nullable|string|max:255',
            'witness2_name' => 'nullable|string|max:255',
        ];
        if ($request->position_type === 'other') {
            $rules['position_other'] = 'required|string';
        }
        $validator = \Validator::make($request->all(), array_merge($rules, self::inlineSignatureRules()));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $item = new ContractUser();
        $item->contract_number = $this->generateContractNumber();
        $item->user_id = $request->user_id;
        $item->title_prefix = $request->title_prefix;
        $item->position_type = $request->position_type;
        $item->position_other = $request->position_other;
        $item->unit_name = $request->unit_name;
        $item->start_date = $request->start_date;
        $item->end_date = $request->end_date;
        $item->hourly_rate = $request->hourly_rate;
        $item->employer_signer_name = $request->input('employer_signer_name');
        $item->witness1_name = $request->input('witness1_name');
        $item->witness2_name = $request->input('witness2_name');
        $item->parent_id = parentId();
        $item->save();

        $signatureImageService->syncInlineSignatures($item, $request);

        $autoPdfAttached = false;
        try {
            $autoPdfAttached = $autoSignedPdfService->generateAndAttachSignedPdf($item->fresh(), parentId());
        } catch (\Throwable $e) {
            Log::error('contract-user auto signed pdf failed', [
                'contract_user_id' => $item->id,
                'message' => $e->getMessage(),
            ]);
        }

        return redirect()->route('contract-user.index')->with(
            'success',
            $autoPdfAttached
                ? __('สร้างสัญญาเรียบร้อย และสร้างไฟล์แนบอัตโนมัติจากเอกสารแล้ว')
                : __('Contract successfully created.')
        );
    }

    public function employeeSignaturePreview(Request $request)
    {
        if (!\Auth::user()->can('create employee contract') && !\Auth::user()->can('edit employee contract')) {
            return response()->json(['message' => __('Permission denied.')], 403);
        }

        $validated = $request->validate([
            'user_id' => 'required|integer',
            'contract_user_id' => 'nullable|integer',
        ]);

        $parentId = parentId();
        $userId = (int) $validated['user_id'];

        if (!User::query()->where('parent_id', $parentId)->where('id', $userId)->exists()) {
            return response()->json([
                'signature_url' => null,
                'source' => null,
                'message' => null,
            ]);
        }

        $contractUser = null;
        if (!empty($validated['contract_user_id'])) {
            $contractUser = ContractUser::query()
                ->where('parent_id', $parentId)
                ->find((int) $validated['contract_user_id']);
        }

        return response()->json(
            $this->employeeSignatureResolver->previewForUserSelection($userId, $parentId, $contractUser)
        );
    }

    public function show($id)
    {
        if (\Auth::user()->can('show employee contract')) {
            $id = decrypt($id);
            $contractUser = ContractUser::with('user')->findOrFail($id);
            $contractSetting = ContractSetting::with('clauseItems')
                ->where('parent_id', parentId())
                ->orderByRaw('is_default DESC')
                ->first();

            $employeeSignaturePath = $this->employeeSignatureResolver->resolveEmployeeSignaturePath($contractUser);

            return view('contract-user.show', compact('contractUser', 'contractSetting', 'employeeSignaturePath'));
        }
        $return = ['status' => 'error', 'messages' => __('Permission denied.')];

        return response()->json($return);
    }

    public function edit($id)
    {
        if (\Auth::user()->can('edit employee contract')) {
            $id = decrypt($id);
            $contractUser = ContractUser::findOrFail($id);
            $users = User::where('parent_id', parentId())->get()->pluck('name', 'id')->prepend(__('Select User'), '');

            $employeeSignaturePath = $this->employeeSignatureResolver->resolveEmployeeSignaturePath($contractUser);

            return view('contract-user.edit', compact('contractUser', 'users', 'employeeSignaturePath'));
        }

        return redirect()->back()->with('error', __('Permission denied.'));
    }

    public function update(Request $request, $id, ContractUserSignatureImageService $signatureImageService, ContractUserAutoSignedPdfService $autoSignedPdfService)
    {
        if (!\Auth::user()->can('edit employee contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $updateRules = [
            'user_id' => 'required',
            'title_prefix' => 'required',
            'position_type' => 'required',
            'unit_name' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'hourly_rate' => 'required|numeric|min:0',
            'employer_signer_name' => 'nullable|string|max:255',
            'witness1_name' => 'nullable|string|max:255',
            'witness2_name' => 'nullable|string|max:255',
        ];
        if ($request->position_type === 'other') {
            $updateRules['position_other'] = 'required|string';
        }
        $validator = \Validator::make($request->all(), array_merge($updateRules, self::inlineSignatureRules()));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $id = decrypt($id);
        $item = ContractUser::findOrFail($id);
        $item->user_id = $request->user_id;
        $item->title_prefix = $request->title_prefix;
        $item->position_type = $request->position_type;
        $item->position_other = $request->position_other;
        $item->unit_name = $request->unit_name;
        $item->start_date = $request->start_date;
        $item->end_date = $request->end_date;
        $item->hourly_rate = $request->hourly_rate;
        $item->employer_signer_name = $request->input('employer_signer_name');
        $item->witness1_name = $request->input('witness1_name');
        $item->witness2_name = $request->input('witness2_name');

        if ($request->hasFile('signed_attachment')) {
            if ($item->signed_attachment && Storage::disk('public')->exists($item->signed_attachment)) {
                Storage::disk('public')->delete($item->signed_attachment);
            }
            $file = $request->file('signed_attachment');
            $fileName = 'contract-' . $item->id . '-' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('upload/contract_signed', $fileName, 'public');
            $item->signed_attachment = $path;
        }

        $item->save();

        $signatureImageService->syncInlineSignatures($item, $request);

        if ($request->hasFile('signed_attachment')) {
            return redirect()->route('contract-user.index')->with('success', __('Contract successfully updated.'));
        }

        $autoPdfAttached = false;
        try {
            $autoPdfAttached = $autoSignedPdfService->generateAndAttachSignedPdf($item->fresh(), parentId());
        } catch (\Throwable $e) {
            Log::error('contract-user auto signed pdf failed', [
                'contract_user_id' => $item->id,
                'message' => $e->getMessage(),
            ]);
        }

        return redirect()->route('contract-user.index')->with(
            'success',
            $autoPdfAttached
                ? __('แก้ไขสัญญาเรียบร้อย และสร้างไฟล์แนบอัตโนมัติจากเอกสารแล้ว')
                : __('Contract successfully updated.')
        );
    }

    public function destroy($id)
    {
        if (\Auth::user()->can('delete employee contract')) {
            $id = decrypt($id);
            $item = ContractUser::where('parent_id', parentId())->findOrFail($id);

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            try {
                $item->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->back()->with('success', __('Contract successfully deleted.'));
        }

        return redirect()->back()->with('error', __('Permission denied.'));
    }

    private function deleteContractUserFiles(ContractUser $item): void
    {
        $disk = Storage::disk('public');
        foreach (['employee_signature', 'employer_signature', 'witness1_signature', 'witness2_signature'] as $col) {
            $p = $item->{$col};
            if ($p && $disk->exists($p)) {
                $disk->delete($p);
            }
        }
        if ($item->signed_attachment && $disk->exists($item->signed_attachment)) {
            $disk->delete($item->signed_attachment);
        }
    }

    private function generateContractNumber()
    {
        $lastContract = ContractUser::where('parent_id', parentId())->latest()->first();
        $newNumber = 1;

        if ($lastContract && preg_match('/FM-CON-(\d+)/', $lastContract->contract_number, $matches)) {
            $newNumber = intval($matches[1]) + 1;
        }

        do {
            $contractNumber = 'FM-CON-' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
            $exists = ContractUser::where('contract_number', $contractNumber)
                ->where('parent_id', parentId())
                ->exists();

            if ($exists) {
                $newNumber++;
            }
        } while ($exists);

        return $contractNumber;
    }

    /**
     * @return array<string, string>
     */
    private static function inlineSignatureRules(): array
    {
        return [
            'signature_employee' => 'nullable|string|max:750000',
            'signature_employer' => 'nullable|string|max:750000',
            'signature_witness1' => 'nullable|string|max:750000',
            'signature_witness2' => 'nullable|string|max:750000',
            'signature_clear_employee' => 'nullable|in:0,1',
            'signature_clear_employer' => 'nullable|in:0,1',
            'signature_clear_witness1' => 'nullable|in:0,1',
            'signature_clear_witness2' => 'nullable|in:0,1',
        ];
    }
}
