<?php

namespace App\Http\Controllers;

use App\Services\UserAssignmentAttendanceTrackingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserAssignmentAttendanceTrackingController extends Controller
{
    public function __construct(
        protected UserAssignmentAttendanceTrackingService $trackingService
    ) {
    }

    public function index(Request $request)
    {
        if (!Auth::user()->can('manage client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = $validated['date'] ?? Carbon::now('Asia/Bangkok')->toDateString();
        $report = $this->trackingService->buildReport((int) parentId(), $date);

        return view('user_assignment_attendance_tracking.index', [
            'lateRows' => $report['late'],
            'absentRows' => $report['absent'],
            'selectedDate' => $report['date'],
            'holidayName' => $report['holiday_name'] ?? null,
        ]);
    }
}
