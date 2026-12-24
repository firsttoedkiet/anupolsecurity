<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\User;
use App\Services\ContractService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ContractController extends Controller
{
    public function __construct(
        private readonly ContractService $contractService
    ) {}

    /**
     * หน้าเลือกประเภทสัญญา (ลูกค้า / เจ้าหน้าที่)
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        return view('contract.hub');
    }

    public function indexClient(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $contracts = $this->contractService->paginateContractsForParty(parentId(), ContractService::PARTY_CLIENT);
        $party = ContractService::PARTY_CLIENT;

        return view('contract.client.index', compact('contracts', 'party'));
    }

    public function indexStaff(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $contracts = $this->contractService->paginateContractsForParty(parentId(), ContractService::PARTY_STAFF);
        $party = ContractService::PARTY_STAFF;

        return view('contract.staff.index', compact('contracts', 'party'));
    }

    public function create(Request $request): View|JsonResponse|Response
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('create contract')) {
            return response()->json([
                'status' => 'error',
                'messages' => __('Permission denied.'),
            ]);
        }

        try {
            $party = $this->contractService->normalizeParty($request->query('party'));
        } catch (ValidationException $e) {
            return response(
                '<div class="alert alert-danger m-3">' . e($e->validator->errors()->first()) . '</div>',
                422
            );
        }

        $contract = getSettingsValByName('contract');
        $users = $this->contractService->usersSelectForParty(parentId(), $party);

        return view('contract.create', compact('contract', 'users', 'party'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('create contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        try {
            $this->contractService->createContract($request, parentId());
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first());
        }

        return redirect()->back()->with('success', __('Contract successfully created.'));
    }

    public function show(string $id): View|JsonResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('show contract')) {
            return response()->json([
                'status' => 'error',
                'messages' => __('Permission denied.'),
            ]);
        }

        $id = decrypt($id);
        $contract = $this->contractService->findContractForParentOrFail((int) $id, parentId());

        return view('contract.show', compact('contract'));
    }

    public function edit(string $id): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('edit contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = decrypt($id);
        $Contract = $this->contractService->findContractWithUsedDataForParentOrFail((int) $id, parentId());
        $party = $this->contractService->resolvePartyForContract($Contract);
        $users = $this->contractService->usersSelectForEdit($Contract, parentId(), $party);

        return view('contract.edit', compact('Contract', 'users', 'party'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('edit contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = decrypt($id);

        try {
            $this->contractService->updateContract($request, (int) $id, parentId());
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first());
        }

        return redirect()->back()->with('success', __('Contract successfully updated.'));
    }

    public function destroy(string $id): RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('edit contract')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = decrypt($id);
        $contract = Contract::where('parent_id', parentId())->findOrFail($id);

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $contract->void($reason, (int) Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('Contract successfully deleted.'));
    }
}
