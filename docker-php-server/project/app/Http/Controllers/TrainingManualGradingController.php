<?php

namespace App\Http\Controllers;

use App\Models\Training\TrainingAttempt;
use App\Services\Training\TrainingManualGradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrainingManualGradingController extends Controller
{
    public function __construct(
        protected TrainingManualGradingService $manualGradingService
    ) {
    }

    public function show(int $attempt): View|RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = TrainingAttempt::query()
            ->with(['enrollment.course', 'answers.question'])
            ->findOrFail($attempt);

        if ((int) $model->enrollment->parent_id !== $parentId) {
            abort(404);
        }

        if ($model->state !== TrainingAttempt::STATE_PENDING_MANUAL) {
            return redirect()->back()->with('error', __('Nothing to grade.'));
        }

        return view('training.manual-grading', ['attempt' => $model]);
    }

    public function update(Request $request, int $attempt): RedirectResponse
    {
        if (!\Auth::user()->can('edit training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $model = TrainingAttempt::query()
            ->with('enrollment.course')
            ->findOrFail($attempt);

        if ((int) $model->enrollment->parent_id !== $parentId) {
            abort(404);
        }

        $validated = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['numeric', 'min:0'],
        ]);

        $course = $model->enrollment->course;
        if ($course === null) {
            abort(404);
        }

        $this->manualGradingService->applyManualScores(
            $model,
            $course,
            $model->enrollment,
            (int) $request->user()->id,
            array_map('floatval', $validated['scores'])
        );

        return redirect()->route('training.courses.show', $course->id)->with('success', __('Grading saved.'));
    }
}
