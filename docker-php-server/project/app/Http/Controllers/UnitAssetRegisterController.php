<?php

namespace App\Http\Controllers;

use App\Models\AssetTransfer;
use App\Models\ClientLocation;
use App\Models\UnitAssetRegister;
use App\Repositories\UnitAssetRegisterRepository;
use App\Services\UnitAssetRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UnitAssetRegisterController extends Controller
{
    public function __construct(
        protected UnitAssetRegisterService $unitAssetRegisterService,
        protected UnitAssetRegisterRepository $unitAssetRegisterRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $registers = $this->unitAssetRegisterRepository->paginateForParent(parentId());

        return view('asset-register.index', compact('registers'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $register = new UnitAssetRegister();
        $defaultLines = $this->defaultLineRows(8);

        return view('asset-register.create', compact('register', 'defaultLines'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->unitAssetRegisterService->createForParent(parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('unit-asset-register.index')->with('success', __('unit asset register saved'));
    }

    public function show(int $unit_asset_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $register = $this->unitAssetRegisterRepository->findForParentOrFail($unit_asset_register, parentId());
        $transfers = \App\Models\AssetTransfer::with(['fromLocation', 'toLocation'])
            ->where('unit_asset_register_id', $register->id)
            ->orderByDesc('id')
            ->get();
        $locations = \App\Models\ClientLocation::where('parent_id', parentId())
            ->orderBy('site_name')
            ->get()
            ->mapWithKeys(fn ($loc) => [$loc->id => $loc->site_name ?: ($loc->location ?: ('#' . $loc->id))])
            ->toArray();

        return view('asset-register.show', compact('register', 'transfers', 'locations'));
    }

    public function edit(int $unit_asset_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $register = $this->unitAssetRegisterRepository->findForParentOrFail($unit_asset_register, parentId());
        $defaultLines = $this->linesFromModel($register);
        if ($defaultLines === []) {
            $defaultLines = $this->defaultLineRows(1);
        }

        return view('asset-register.edit', compact('register', 'defaultLines'));
    }

    public function update(Request $request, int $unit_asset_register): RedirectResponse
    {
        if (! \Auth::user()->can('edit unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $register = $this->unitAssetRegisterRepository->findForParentOrFail($unit_asset_register, parentId());

        try {
            $this->unitAssetRegisterService->updateForParent($register, parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('unit-asset-register.index')->with('success', __('unit asset register updated'));
    }

    public function destroy(int $unit_asset_register): RedirectResponse
    {
        if (! \Auth::user()->can('delete unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $register = $this->unitAssetRegisterRepository->findForParentOrFail($unit_asset_register, parentId());
        $this->unitAssetRegisterService->deleteStoredImages($register);
        $this->unitAssetRegisterRepository->delete($register);

        return redirect()->route('unit-asset-register.index')->with('success', __('unit asset register deleted'));
    }

    public function print(int $unit_asset_register): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $register = $this->unitAssetRegisterRepository->findForParentOrFail($unit_asset_register, parentId());

        return view('asset-register.print', compact('register'));
    }

    public function transferForm(int $unit_asset_register): View|RedirectResponse
    {
        if (!config('warehouse.asset_transfer_enabled')) {
            return redirect()->route('unit-asset-register.index')->with('error', __('ปิดใช้การคืนหรือย้ายอุปกรณ์อยู่'));
        }
        if (! \Auth::user()->can('edit unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $register = $this->unitAssetRegisterRepository->findForParentOrFail($unit_asset_register, $pid);
        $register->loadMissing(['clientLocation', 'transfers.fromLocation', 'transfers.toLocation', 'transfers.transferredByUser']);

        $locations = ClientLocation::with('client.users')
            ->orderBy('site_name')
            ->get()
            ->mapWithKeys(fn (ClientLocation $loc) => [$loc->id => $loc->mainSiteOptionLabel()])
            ->toArray();

        return view('asset-register.transfer', compact('register', 'locations'));
    }

    public function transfer(Request $request, int $unit_asset_register): RedirectResponse
    {
        if (!config('warehouse.asset_transfer_enabled')) {
            return redirect()->route('unit-asset-register.index')->with('error', __('ปิดใช้การคืนหรือย้ายอุปกรณ์อยู่'));
        }
        if (! \Auth::user()->can('edit unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'transfer_type' => 'required|in:move,withdraw,swap',
            'to_client_location_id' => 'required_if:transfer_type,move,swap|nullable|integer|exists:client_locations,id',
            'transfer_date' => 'required|date',
            'reason' => 'nullable|string|max:1000',
        ]);

        $pid = parentId();

        DB::transaction(function () use ($unit_asset_register, $pid, $validated) {
            $register = UnitAssetRegister::query()
                ->where('parent_id', $pid)
                ->lockForUpdate()
                ->findOrFail($unit_asset_register);

            $fromLocationId = $register->client_location_id;
            $toLocationId = $validated['transfer_type'] === AssetTransfer::TYPE_WITHDRAW
                ? null
                : (int) $validated['to_client_location_id'];

            AssetTransfer::create([
                'parent_id' => $pid,
                'unit_asset_register_id' => $register->id,
                'transfer_type' => $validated['transfer_type'],
                'from_client_location_id' => $fromLocationId,
                'to_client_location_id' => $toLocationId,
                'transfer_date' => $validated['transfer_date'],
                'reason' => $validated['reason'] ?? null,
                'transferred_by' => \Auth::id(),
            ]);

            $register->client_location_id = $toLocationId;
            $register->save();
        }, 3);

        return redirect()->route('unit-asset-register.transfer-form', $unit_asset_register)
            ->with('success', __('บันทึกการย้าย/ถอนอุปกรณ์เรียบร้อย'));
    }

    public function siteReport(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage unit asset register')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $locationId = $request->filled('client_location_id') ? (int) $request->input('client_location_id') : null;

        $locations = ClientLocation::with('client.users')
            ->orderBy('site_name')
            ->get();

        $registers = UnitAssetRegister::query()
            ->with(['lines', 'clientLocation.client.users'])
            ->where('parent_id', $pid)
            ->when($locationId !== null, fn ($q) => $q->where('client_location_id', $locationId))
            ->orderBy('client_location_id')
            ->orderBy('unit_name')
            ->get();

        $groupedByLocation = $registers->groupBy(fn (UnitAssetRegister $r) => $r->client_location_id ?? 0);

        $recentTransfers = AssetTransfer::query()
            ->with(['register', 'fromLocation.client.users', 'toLocation.client.users', 'transferredByUser'])
            ->where('parent_id', $pid)
            ->when($locationId !== null, function ($q) use ($locationId) {
                $q->where(function ($sub) use ($locationId) {
                    $sub->where('from_client_location_id', $locationId)
                        ->orWhere('to_client_location_id', $locationId);
                });
            })
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('asset-register.site-report', compact(
            'locations',
            'locationId',
            'groupedByLocation',
            'recentTransfers'
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function defaultLineRows(int $count): array
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'item_name' => '',
                'quantity' => '1',
                'qty_normal' => '0',
                'qty_damaged' => '0',
                'qty_lost' => '0',
                'remarks' => '',
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function linesFromModel(UnitAssetRegister $register): array
    {
        $out = [];
        foreach ($register->lines as $ln) {
            $out[] = [
                'item_name' => $ln->item_name,
                'quantity' => (string) $ln->quantity,
                'qty_normal' => (string) $ln->qty_normal,
                'qty_damaged' => (string) $ln->qty_damaged,
                'qty_lost' => (string) $ln->qty_lost,
                'remarks' => (string) ($ln->remarks ?? ''),
            ];
        }

        return $out;
    }
}
