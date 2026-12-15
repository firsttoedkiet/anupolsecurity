<?php

namespace App\Http\Controllers;

use App\Exports\ResignationFormExport;
use App\Models\ResignationForm;
use App\Models\User;
use App\Services\ResignationFormEmployeeLookupService;
use App\Services\ResignationFormService;
use App\Services\ResignationFormSignatureImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResignationFormController extends Controller
{
    public function __construct(
        protected ResignationFormService $resignationFormService,
        protected ResignationFormEmployeeLookupService $resignationFormEmployeeLookupService,
        protected ResignationFormSignatureImageService $resignationFormSignatureImageService
    ) {
    }

    public function saveSignatures(Request $request, string $id): RedirectResponse
    {
        if (! \Auth::user()->can('edit resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), ResignationFormSignatureImageService::inlineSignatureRules());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        try {
            $this->resignationFormSignatureImageService->syncInlineSignatures($form, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with(
                'error',
                $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง')
            );
        }

        return redirect()
            ->back()
            ->with('success', __('บันทึกลายเซ็นเรียบร้อย'));
    }

    public function lookupEmployee(int $userId): JsonResponse
    {
        if (! \Auth::user()->can('create resignation form') && ! \Auth::user()->can('edit resignation form')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $data = $this->resignationFormEmployeeLookupService->detailsForUser($userId, parentId());
        if ($data === null) {
            return response()->json(['message' => __('ไม่พบข้อมูล')], 404);
        }

        return response()->json($data);
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $forms = $this->resignationFormService->paginateForIndex(parentId());

        return view('resignation-form.index', compact('forms'));
    }

    public function exportExcel(): BinaryFileResponse|RedirectResponse
    {
        if (! \Auth::user()->can('manage resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rows = $this->resignationFormService->buildExportRows(parentId());
        $filename = 'resignation_forms_'.now(config('app.timezone'))->format('Ymd_His').'.xlsx';

        return Excel::download(
            new ResignationFormExport($rows),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $users = User::where('parent_id', parentId())->orderBy('name')->get()->pluck('name', 'id');
        $users->prepend(__('Select'), '');

        $form = new ResignationForm();
        $form->title_prefix = ResignationForm::PREFIX_MR;

        return view('resignation-form.create', compact('users', 'form'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $data = $request->all();
        if (isset($data['employee_user_id']) && $data['employee_user_id'] === '') {
            $data['employee_user_id'] = null;
        }
        $validator = $this->resignationFormService->validateStore($data, parentId());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $form = $this->resignationFormService->create(
            $validator->validated(),
            parentId(),
            (int) \Auth::id()
        );

        return redirect()
            ->route('resignation-form.show', encrypt($form->id))
            ->with('success', __('บันทึกใบลาออกเรียบร้อย'));
    }

    public function show(string $id): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->load(['employee']);

        return view('resignation-form.show', compact('form'));
    }

    public function edit(string $id): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $users = User::where('parent_id', parentId())->orderBy('name')->get()->pluck('name', 'id');
        $users->prepend(__('Select'), '');

        return view('resignation-form.edit', compact('form', 'users'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        if (! \Auth::user()->can('edit resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $data = $request->all();
        if (isset($data['employee_user_id']) && $data['employee_user_id'] === '') {
            $data['employee_user_id'] = null;
        }
        $validator = $this->resignationFormService->validateUpdate($data, parentId());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->resignationFormService->update($form, $validator->validated());

        return redirect()
            ->route('resignation-form.show', encrypt($form->id))
            ->with('success', __('แก้ไขใบลาออกเรียบร้อย'));
    }

    public function destroy(string $id): RedirectResponse
    {
        if (! \Auth::user()->can('delete resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $this->resignationFormSignatureImageService->deleteSignatureFiles($form);
        $form->delete();

        return redirect()->route('resignation-form.index')->with('success', __('ลบใบลาออกเรียบร้อย'));
    }

    public function print(string $id): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->load(['employee']);

        return view('resignation-form.print', compact('form'));
    }

    public function printWageAppointmentSlip(string $id): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->load(['employee']);

        return view('resignation-form.print-wage-slip', compact('form'));
    }

    public function editWageSlip(string $id): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('resignation-form.edit-wage-slip', compact('form'));
    }

    public function updateWageSlip(Request $request, string $id): RedirectResponse
    {
        if (! \Auth::user()->can('edit resignation form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->resignationFormService->findForParent((int) decrypt($id), parentId());
        if (! $form) {
            return redirect()->route('resignation-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $validator = $this->resignationFormService->validateWageSlipUpdate($request->all());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->resignationFormService->updateWageSlip($form, $validator->validated());

        return redirect()
            ->route('resignation-form.show', encrypt($form->id))
            ->with('success', __('บันทึกใบนัดรับเงินเรียบร้อย'));
    }
}
