<?php

namespace App\Http\Controllers;

use App\Repositories\PersonnelRequestRepository;
use App\Services\PersonnelRequestService;
use App\Services\PersonnelRequestSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersonnelRequestController extends Controller
{
    public function __construct(
        protected PersonnelRequestService $personnelRequestService,
        protected PersonnelRequestRepository $personnelRequestRepository,
        protected PersonnelRequestSignatureImageService $personnelRequestSignatureImageService,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequests = $this->personnelRequestRepository->paginateForParent(parentId());

        return view('personnel-request.index', compact('personnelRequests'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('personnel-request.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $data = $this->personnelRequestService->validateAndMapForCreate($request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        $personnelRequest = $this->personnelRequestRepository->create(array_merge($data, [
            'parent_id' => parentId(),
        ]));

        try {
            $this->personnelRequestSignatureImageService->syncInlineSignatures($personnelRequest, $request);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))
                ->withInput();
        }

        return redirect()->route('personnel-request.index')->with('success', __('personnel request saved'));
    }

    public function show(int $personnel_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('show personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        return view('personnel-request.show', ['personnelRequest' => $personnelRequest]);
    }

    public function edit(int $personnel_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        return view('personnel-request.edit', ['personnelRequest' => $personnelRequest]);
    }

    public function update(Request $request, int $personnel_request): RedirectResponse
    {
        if (! \Auth::user()->can('edit personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        try {
            $data = $this->personnelRequestService->validateAndMapForUpdate($request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        $this->personnelRequestRepository->update($personnelRequest, $data);

        try {
            $this->personnelRequestSignatureImageService->syncInlineSignatures($personnelRequest->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))
                ->withInput();
        }

        return redirect()->route('personnel-request.index')->with('success', __('personnel request updated'));
    }

    public function destroy(int $personnel_request): RedirectResponse
    {
        if (! \Auth::user()->can('delete personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());
        $this->personnelRequestSignatureImageService->deleteAllStoredFiles($personnelRequest);
        $this->personnelRequestRepository->delete($personnelRequest);

        return redirect()->route('personnel-request.index')->with('success', __('personnel request deleted'));
    }

    public function print(int $personnel_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('show personnel request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $personnelRequest = $this->personnelRequestRepository->findForParentOrFail($personnel_request, parentId());

        return view('personnel-request.print', ['personnelRequest' => $personnelRequest]);
    }
}
