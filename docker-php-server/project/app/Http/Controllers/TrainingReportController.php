<?php

namespace App\Http\Controllers;

use App\Repositories\Training\TrainingEnrollmentRepository;
use App\Services\Training\TrainingReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrainingReportController extends Controller
{
    public function __construct(
        protected TrainingReportService $reportService,
        protected TrainingEnrollmentRepository $enrollmentRepository
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (!\Auth::user()->can('show training')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $parentId = (int) parentId();
        $rawCourse = $request->query('training_course_id');
        $courseId = $rawCourse !== null && $rawCourse !== '' ? (int) $rawCourse : null;

        $dashboard = $this->reportService->dashboard($parentId, $courseId);

        $filters = [
            'training_course_id' => $request->query('training_course_id'),
            'status' => $request->query('status'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $report = $this->enrollmentRepository->paginateForReport($parentId, array_filter($filters), 25);

        $pendingManualByEnrollment = [];
        if ($report->count() > 0) {
            $pendingManualByEnrollment = $this->enrollmentRepository->pendingManualAttemptIdsByEnrollmentIds(
                $parentId,
                $report->getCollection()->pluck('id')->all()
            );
        }

        return view('training.report', compact('dashboard', 'report', 'filters', 'pendingManualByEnrollment'));
    }
}
