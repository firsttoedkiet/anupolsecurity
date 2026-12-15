<?php

namespace App\Http\Controllers;

use App\Repositories\FeedbackRecordRepository;
use App\Services\FeedbackRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeedbackRecordController extends Controller
{
    public function __construct(
        protected FeedbackRecordService $feedbackRecordService,
        protected FeedbackRecordRepository $feedbackRecordRepository,
    ) {}

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->feedbackRecordRepository->paginateForParent(parentId());

        return view('feedback-record.index', [
            'records' => $records,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('feedback-record.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->feedbackRecordService->createForParent(parentId(), $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('feedback-record.create')
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('feedback-record.index')->with('success', __('feedback record saved'));
    }

    public function show(int $feedback_record): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->feedbackRecordRepository->findForParentOrFail($feedback_record, parentId());

        return view('feedback-record.show', [
            'record' => $record,
        ]);
    }

    public function edit(int $feedback_record): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->feedbackRecordRepository->findForParentOrFail($feedback_record, parentId());

        return view('feedback-record.edit', [
            'record' => $record,
        ]);
    }

    public function update(Request $request, int $feedback_record): RedirectResponse
    {
        if (! \Auth::user()->can('edit feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->feedbackRecordRepository->findForParentOrFail($feedback_record, parentId());

        try {
            $this->feedbackRecordService->updateForParent($record, $request);
        } catch (ValidationException $e) {
            return redirect()
                ->route('feedback-record.edit', $record->id)
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('feedback-record.index')->with('success', __('feedback record updated'));
    }

    public function destroy(int $feedback_record): RedirectResponse
    {
        if (! \Auth::user()->can('delete feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->feedbackRecordRepository->findForParentOrFail($feedback_record, parentId());
        $this->feedbackRecordRepository->delete($record);

        return redirect()->route('feedback-record.index')->with('success', __('feedback record deleted'));
    }

    public function print(int $feedback_record): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage feedback record')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->feedbackRecordRepository->findForParentOrFail($feedback_record, parentId());

        return view('feedback-record.print', [
            'record' => $record,
        ]);
    }
}
