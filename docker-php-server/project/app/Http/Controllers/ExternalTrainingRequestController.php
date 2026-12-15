<?php

namespace App\Http\Controllers;

use App\Services\ExternalTrainingRequestService;
use App\Services\ExternalTrainingRequestSignatureImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class ExternalTrainingRequestController extends Controller
{
    public function __construct(
        protected ExternalTrainingRequestService $externalTrainingRequestService,
        protected ExternalTrainingRequestSignatureImageService $externalTrainingRequestSignatureImageService
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $records = $this->externalTrainingRequestService->paginateForIndex(parentId());

        return view('external-training-request.index', compact('records'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = new \App\Models\ExternalTrainingRequest();
        $defaultObjectives = ['', ''];
        $defaultParticipants = [
            ['participant_name' => '', 'department' => '', 'cost_per_person' => '', 'remarks' => ''],
            ['participant_name' => '', 'department' => '', 'cost_per_person' => '', 'remarks' => ''],
        ];

        return view('external-training-request.create', compact('record', 'defaultObjectives', 'defaultParticipants'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $validator = $this->externalTrainingRequestService->validateStore($request->all());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $created = $this->externalTrainingRequestService->create(
            $validator->validated(),
            parentId(),
            (int) \Auth::id()
        );

        try {
            $this->externalTrainingRequestSignatureImageService->syncInlineSignatures($created, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        return redirect()
            ->route('external-training-request.show', encrypt($created->id))
            ->with('success', __('บันทึกขออนุมัติอบรมภายนอกเรียบร้อย'));
    }

    public function show(string $external_training_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->externalTrainingRequestService->findForParent((int) decrypt($external_training_request), parentId());
        if (! $record) {
            return redirect()->route('external-training-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('external-training-request.show', compact('record'));
    }

    public function edit(string $external_training_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->externalTrainingRequestService->findForParent((int) decrypt($external_training_request), parentId());
        if (! $record) {
            return redirect()->route('external-training-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $defaultObjectives = $record->objectivesList();
        if ($defaultObjectives === []) {
            $defaultObjectives = [''];
        }
        for ($i = count($defaultObjectives); $i < 2; $i++) {
            $defaultObjectives[] = '';
        }

        $defaultParticipants = [];
        foreach ($record->participants as $p) {
            $defaultParticipants[] = [
                'participant_name' => $p->participant_name,
                'department' => (string) ($p->department ?? ''),
                'cost_per_person' => $p->cost_per_person,
                'remarks' => (string) ($p->remarks ?? ''),
            ];
        }
        if ($defaultParticipants === []) {
            $defaultParticipants[] = ['participant_name' => '', 'department' => '', 'cost_per_person' => '', 'remarks' => ''];
        }
        for ($i = count($defaultParticipants); $i < 2; $i++) {
            $defaultParticipants[] = ['participant_name' => '', 'department' => '', 'cost_per_person' => '', 'remarks' => ''];
        }

        return view('external-training-request.edit', compact('record', 'defaultObjectives', 'defaultParticipants'));
    }

    public function update(Request $request, string $external_training_request): RedirectResponse
    {
        if (! \Auth::user()->can('edit external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->externalTrainingRequestService->findForParent((int) decrypt($external_training_request), parentId());
        if (! $record) {
            return redirect()->route('external-training-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $validator = $this->externalTrainingRequestService->validateUpdate($request->all());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->externalTrainingRequestService->update($record, $validator->validated());

        try {
            $this->externalTrainingRequestSignatureImageService->syncInlineSignatures($record->fresh(), $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }

        return redirect()
            ->route('external-training-request.show', encrypt($record->id))
            ->with('success', __('แก้ไขข้อมูลเรียบร้อย'));
    }

    public function destroy(string $external_training_request): RedirectResponse
    {
        if (! \Auth::user()->can('delete external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->externalTrainingRequestService->findForParent((int) decrypt($external_training_request), parentId());
        if (! $record) {
            return redirect()->route('external-training-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $this->externalTrainingRequestSignatureImageService->deleteAllStoredFiles($record);

        $record->delete();

        return redirect()->route('external-training-request.index')->with('success', __('ลบเรียบร้อย'));
    }

    public function print(string $external_training_request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage external training request')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->externalTrainingRequestService->findForParent((int) decrypt($external_training_request), parentId());
        if (! $record) {
            return redirect()->route('external-training-request.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('external-training-request.print', compact('record'));
    }

    protected function permissionDeniedRedirect(): RedirectResponse
    {
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
