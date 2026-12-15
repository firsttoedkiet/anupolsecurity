<?php

namespace App\Http\Controllers;

use App\Models\CentralVehicleRequest;
use App\Services\CentralVehicleRequestService;
use App\Services\CentralVehicleRequestSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class CentralVehicleRequestController extends Controller
{
    public function __construct(
        protected CentralVehicleRequestService $centralVehicleRequestService,
        protected CentralVehicleRequestSignatureImageService $centralVehicleRequestSignatureImageService
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $records = $this->centralVehicleRequestService->paginateForIndex(parentId());

        return view('request-cat.index', compact('records'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = new CentralVehicleRequest();
        $record->address_to = CentralVehicleRequestService::defaultAddressTo();
        $record->signer_driver_position = CentralVehicleRequestService::defaultDriverPosition();
        $mdDefault = CentralVehicleRequestService::defaultMdPrintedName();
        if ($mdDefault !== '') {
            $record->signer_md_name = $mdDefault;
        }

        return view('request-cat.create', compact('record'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $validator = $this->centralVehicleRequestService->validateStore($request->all());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $created = $this->centralVehicleRequestService->create(
            $validator->validated(),
            parentId(),
            (int) \Auth::id()
        );

        try {
            $this->centralVehicleRequestSignatureImageService->syncInlineSignatures($created, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        return redirect()
            ->route('central-vehicle-request.show', encrypt($created->id))
            ->with('success', __('บันทึกข้อมูลเรียบร้อย'));
    }

    public function show(string $central_vehicle_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->centralVehicleRequestService->findForParent((int) decrypt($central_vehicle_request), parentId());
        if (! $record) {
            return redirect()->route('central-vehicle-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('request-cat.show', compact('record'));
    }

    public function edit(string $central_vehicle_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->centralVehicleRequestService->findForParent((int) decrypt($central_vehicle_request), parentId());
        if (! $record) {
            return redirect()->route('central-vehicle-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('request-cat.edit', compact('record'));
    }

    public function update(Request $request, string $central_vehicle_request): RedirectResponse
    {
        if (! \Auth::user()->can('edit central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->centralVehicleRequestService->findForParent((int) decrypt($central_vehicle_request), parentId());
        if (! $record) {
            return redirect()->route('central-vehicle-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $validator = $this->centralVehicleRequestService->validateUpdate($request->all());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->centralVehicleRequestService->update($record, $validator->validated());

        try {
            $this->centralVehicleRequestSignatureImageService->syncInlineSignatures($record->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        return redirect()
            ->route('central-vehicle-request.show', encrypt($record->id))
            ->with('success', __('แก้ไขข้อมูลเรียบร้อย'));
    }

    public function destroy(string $central_vehicle_request): RedirectResponse
    {
        if (! \Auth::user()->can('delete central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->centralVehicleRequestService->findForParent((int) decrypt($central_vehicle_request), parentId());
        if (! $record) {
            return redirect()->route('central-vehicle-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $this->centralVehicleRequestSignatureImageService->deleteAllStoredFiles($record);

        $record->delete();

        return redirect()->route('central-vehicle-request.index')->with('success', __('ลบเรียบร้อย'));
    }

    public function print(string $central_vehicle_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage central vehicle request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->centralVehicleRequestService->findForParent((int) decrypt($central_vehicle_request), parentId());
        if (! $record) {
            return redirect()->route('central-vehicle-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('request-cat.print', compact('record'));
    }

    protected function permissionDeniedRedirect(): RedirectResponse
    {
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
