<?php

namespace App\Http\Controllers;

use App\Services\ReferralFormService;
use App\Services\ResignationFormEmployeeLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralFormController extends Controller
{
    public function __construct(
        protected ReferralFormService $referralFormService,
        protected ResignationFormEmployeeLookupService $resignationFormEmployeeLookupService
    ) {
    }

    public function lookupEmployee(int $userId): JsonResponse
    {
        if (! \Auth::user()->can('create referral form') && ! \Auth::user()->can('edit referral form')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $data = $this->resignationFormEmployeeLookupService->detailsForUser($userId, parentId());
        if ($data === null) {
            return response()->json(['message' => __('ไม่พบข้อมูล')], 404);
        }

        return response()->json($data);
    }

    public function lookupContactUser(int $userId): JsonResponse
    {
        if (! \Auth::user()->can('create referral form') && ! \Auth::user()->can('edit referral form')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $data = $this->referralFormService->contactUserDetailsForPicker($userId, parentId());
        if ($data === null) {
            return response()->json(['message' => __('ไม่พบข้อมูล')], 404);
        }

        return response()->json($data);
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $forms = $this->referralFormService->paginateForIndex(parentId());

        return view('referral-form.index', compact('forms'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = new \App\Models\ReferralForm();
        $defaultEmployees = [
            ['employee_user_id' => '', 'full_name' => '', 'position' => '', 'remark' => '', 'phone' => ''],
            ['employee_user_id' => '', 'full_name' => '', 'position' => '', 'remark' => '', 'phone' => ''],
            ['employee_user_id' => '', 'full_name' => '', 'position' => '', 'remark' => '', 'phone' => ''],
        ];
        $defaultAttachments = [
            ['item_name' => '', 'quantity' => '', 'unit' => ''],
            ['item_name' => '', 'quantity' => '', 'unit' => ''],
        ];
        $defaultContacts = [
            ['contact_user_id' => '', 'contact_name' => '', 'contact_phone' => ''],
            ['contact_user_id' => '', 'contact_name' => '', 'contact_phone' => ''],
        ];
        $clientOptions = $this->referralFormService->getRecipientClientOptionsForParent(parentId());
        $employeeUserOptions = $this->referralFormService->getSecurityGuardUserOptionsForParent(parentId());
        $contactUserOptions = $this->referralFormService->getContactPickerUserOptionsForParent(parentId());

        return view('referral-form.create', compact('form', 'defaultEmployees', 'defaultAttachments', 'defaultContacts', 'clientOptions', 'employeeUserOptions', 'contactUserOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = $this->referralFormService->validateStore($request->all(), parentId());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $form = $this->referralFormService->create(
            $validator->validated(),
            parentId(),
            (int) \Auth::id()
        );

        return redirect()
            ->route('referral-form.show', encrypt($form->id))
            ->with('success', __('บันทึกใบส่งตัวพนักงานเรียบร้อย'));
    }

    public function show(string $referral_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->referralFormService->findForParent((int) decrypt($referral_form), parentId());
        if (! $form) {
            return redirect()->route('referral-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->load(['employees', 'attachments', 'contacts', 'recipientClient']);

        return view('referral-form.show', compact('form'));
    }

    public function edit(string $referral_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->referralFormService->findForParent((int) decrypt($referral_form), parentId());
        if (! $form) {
            return redirect()->route('referral-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $defaultEmployees = [];
        foreach ($form->employees as $emp) {
            $euid = $emp->employee_user_id;
            if ($euid === null || (int) $euid < 1) {
                $euid = '';
            }
            $defaultEmployees[] = [
                'employee_user_id' => $euid,
                'full_name' => $emp->full_name,
                'position' => $emp->position,
                'remark' => $emp->remark,
                'phone' => $emp->phone,
            ];
        }
        if ($defaultEmployees === []) {
            $defaultEmployees[] = ['employee_user_id' => '', 'full_name' => '', 'position' => '', 'remark' => '', 'phone' => ''];
        }
        for ($i = count($defaultEmployees); $i < 3; $i++) {
            $defaultEmployees[] = ['employee_user_id' => '', 'full_name' => '', 'position' => '', 'remark' => '', 'phone' => ''];
        }

        $defaultAttachments = [];
        foreach ($form->attachments as $att) {
            $defaultAttachments[] = [
                'item_name' => $att->item_name,
                'quantity' => $att->quantity,
                'unit' => $att->unit,
            ];
        }
        if ($defaultAttachments === []) {
            $defaultAttachments[] = ['item_name' => '', 'quantity' => '', 'unit' => ''];
        }
        for ($i = count($defaultAttachments); $i < 2; $i++) {
            $defaultAttachments[] = ['item_name' => '', 'quantity' => '', 'unit' => ''];
        }

        $defaultContacts = [];
        foreach ($form->contacts as $c) {
            $defaultContacts[] = [
                'contact_user_id' => '',
                'contact_name' => $c->contact_name,
                'contact_phone' => $c->contact_phone,
            ];
        }
        if ($defaultContacts === []) {
            $defaultContacts[] = ['contact_user_id' => '', 'contact_name' => '', 'contact_phone' => ''];
        }
        for ($i = count($defaultContacts); $i < 2; $i++) {
            $defaultContacts[] = ['contact_user_id' => '', 'contact_name' => '', 'contact_phone' => ''];
        }

        $clientOptions = $this->referralFormService->getRecipientClientOptionsForParent(parentId());
        $employeeUserOptions = $this->referralFormService->getSecurityGuardUserOptionsForParent(parentId());
        $contactUserOptions = $this->referralFormService->getContactPickerUserOptionsForParent(parentId());

        return view('referral-form.edit', compact('form', 'defaultEmployees', 'defaultAttachments', 'defaultContacts', 'clientOptions', 'employeeUserOptions', 'contactUserOptions'));
    }

    public function update(Request $request, string $referral_form): RedirectResponse
    {
        if (! \Auth::user()->can('edit referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->referralFormService->findForParent((int) decrypt($referral_form), parentId());
        if (! $form) {
            return redirect()->route('referral-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $validator = $this->referralFormService->validateUpdate($request->all(), parentId());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->referralFormService->update($form, $validator->validated());

        return redirect()
            ->route('referral-form.show', encrypt($form->id))
            ->with('success', __('แก้ไขใบส่งตัวพนักงานเรียบร้อย'));
    }

    public function destroy(string $referral_form): RedirectResponse
    {
        if (! \Auth::user()->can('delete referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->referralFormService->findForParent((int) decrypt($referral_form), parentId());
        if (! $form) {
            return redirect()->route('referral-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->delete();

        return redirect()->route('referral-form.index')->with('success', __('ลบใบส่งตัวพนักงานเรียบร้อย'));
    }

    public function printLetter(string $referral_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->referralFormService->findForParent((int) decrypt($referral_form), parentId());
        if (! $form) {
            return redirect()->route('referral-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->load(['employees', 'recipientClient', 'attachments', 'contacts']);

        return view('referral-form.print-letter', compact('form'));
    }

    public function printPermissionRequest(string $referral_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->referralFormService->findForParent((int) decrypt($referral_form), parentId());
        if (! $form) {
            return redirect()->route('referral-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->load(['employees', 'recipientClient', 'attachments', 'contacts']);

        return view('referral-form.print-permission-request', compact('form'));
    }

    public function printRoster(string $referral_form): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage referral form')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $form = $this->referralFormService->findForParent((int) decrypt($referral_form), parentId());
        if (! $form) {
            return redirect()->route('referral-form.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $form->load(['employees', 'recipientClient']);

        return view('referral-form.print-roster', compact('form'));
    }
}
