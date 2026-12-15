<?php

namespace App\Http\Controllers;

use App\Models\AssetHandover;
use App\Repositories\AssetHandoverRepository;
use App\Services\AssetHandoverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetHandoverController extends Controller
{
    public function __construct(
        protected AssetHandoverService $assetHandoverService,
        protected AssetHandoverRepository $assetHandoverRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->assetHandoverRepository->paginateForParent(parentId());

        return view('asset-handover.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('asset-handover.create', [
            'assetHandover' => new AssetHandover(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->assetHandoverService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('asset-handover.show', encrypt($record->id))
            ->with('success', __('asset handover saved'));
    }

    public function show(string $asset_handover): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->assetHandoverRepository->findForParentOrFail(
            (int) decrypt($asset_handover),
            parentId()
        );

        return view('asset-handover.show', [
            'assetHandover' => $record,
        ]);
    }

    public function edit(string $asset_handover): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->assetHandoverRepository->findForParentOrFail(
            (int) decrypt($asset_handover),
            parentId()
        );

        return view('asset-handover.edit', [
            'assetHandover' => $record,
        ]);
    }

    public function update(Request $request, string $asset_handover): RedirectResponse
    {
        if (! \Auth::user()->can('edit asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->assetHandoverRepository->findForParentOrFail(
            (int) decrypt($asset_handover),
            parentId()
        );

        try {
            $this->assetHandoverService->updateForParent($record, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('asset-handover.show', encrypt($record->id))
            ->with('success', __('asset handover updated'));
    }

    public function destroy(string $asset_handover): RedirectResponse
    {
        if (! \Auth::user()->can('delete asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->assetHandoverRepository->findForParentOrFail(
            (int) decrypt($asset_handover),
            parentId()
        );

        $this->assetHandoverRepository->delete($record);

        return redirect()->route('asset-handover.index')->with('success', __('asset handover deleted'));
    }

    public function print(string $asset_handover): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage asset handover')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->assetHandoverRepository->findForParentOrFail(
            (int) decrypt($asset_handover),
            parentId()
        );

        return view('asset-handover.print', [
            'assetHandover' => $record,
        ]);
    }
}
