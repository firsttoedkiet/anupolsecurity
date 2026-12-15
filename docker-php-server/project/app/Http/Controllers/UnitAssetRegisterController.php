<?php

namespace App\Http\Controllers;

use App\Models\UnitAssetRegister;
use App\Repositories\UnitAssetRegisterRepository;
use App\Services\UnitAssetRegisterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('asset-register.show', compact('register'));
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
