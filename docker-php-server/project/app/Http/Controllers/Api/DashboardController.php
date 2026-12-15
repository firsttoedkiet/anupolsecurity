<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Expense;
use App\Models\Incident;
use App\Models\Leave;
use App\Models\NoticeBoard;
use App\Models\Scheduling;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $user = auth()->user();
        $pid = $this->getParentId($user);

        $today = Carbon::today()->toDateString();

        $totalGuards = User::where('parent_id', $pid)
            ->where('type', 'security guard')
            ->count();

        $totalClients = User::where('parent_id', $pid)
            ->where('type', 'client')
            ->count();

        $todayLeaves = Leave::where('parent_id', $pid)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->count();

        $pendingLeaves = Leave::where('parent_id', $pid)
            ->where('status', 'Pending')
            ->count();

        $totalExpense = Expense::where('parent_id', $pid)->sum('amount');

        $todaySchedules = Scheduling::where('parent_id', $pid)
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->count();

        $todayAttendance = Attendance::where('parent_id', $pid)
            ->where('date', $today)
            ->count();

        $todayCheckedIn = Attendance::where('parent_id', $pid)
            ->where('date', $today)
            ->whereNotNull('start_time')
            ->whereNull('end_time')
            ->count();

        $totalIncidents = Incident::where('parent_id', $pid)->count();

        $recentIncidents = Incident::where('parent_id', $pid)
            ->orderBy('created_at', 'desc')
            ->limit(2)
            ->get(['id', 'name', 'severity', 'date_time', 'incident_location', 'created_at']);

        $totalNotes = NoticeBoard::where('parent_id', $pid)->count();

        $recentNotes = NoticeBoard::where('parent_id', $pid)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get(['id', 'title', 'type', 'description', 'attachment', 'thumbnail', 'created_at'])
            ->map(function ($note) {
                $note->attachment_url = null;
                if (!empty($note->attachment)) {
                    $path = 'upload/applicant/attachment/' . $note->attachment;
                    if (Storage::disk('public')->exists($path)) {
                        $note->attachment_url = asset('storage/' . $path);
                    }
                }
                $note->image_url = null;
                if (!empty($note->thumbnail)) {
                    $path = 'upload/applicant/thumbnail/' . $note->thumbnail;
                    if (Storage::disk('public')->exists($path)) {
                        $note->image_url = asset('storage/' . $path);
                    }
                }
                return $note;
            });

        return response()->json([
            'success' => true,
            'data' => [
                'total_guards' => $totalGuards,
                'total_clients' => $totalClients,
                'today_leaves' => $todayLeaves,
                'pending_leaves' => $pendingLeaves,
                'total_expense' => $totalExpense,
                'today_schedules' => $todaySchedules,
                'today_attendance' => $todayAttendance,
                'today_checked_in' => $todayCheckedIn,
                'total_incidents' => $totalIncidents,
                'total_notes' => $totalNotes,
                'recent_incidents' => $recentIncidents,
                'recent_notes' => $recentNotes,
            ],
        ]);
    }

    public function expenseByMonth(): JsonResponse
    {
        $user = auth()->user();
        $pid = $this->getParentId($user);

        $labels = [];
        $expenses = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = Carbon::create(null, $m, 1)->format('M');
            $expenses[] = (float) Expense::where('parent_id', $pid)
                ->whereMonth('date', $m)
                ->whereYear('date', date('Y'))
                ->sum('amount');
        }

        return response()->json([
            'success' => true,
            'data' => [
                'labels' => $labels,
                'expenses' => $expenses,
            ],
        ]);
    }

    /**
     * Super Admin: สถิติทั้งหมดไม่กรอง parent_id
     */
    public function superAdminStats(): JsonResponse
    {
        $user = auth()->user();

        if ($user->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $today = Carbon::today()->toDateString();

        $totalGuards = User::where('type', 'security guard')->count();
        $totalClients = User::where('type', 'client')->count();
        $totalOwners = User::where('type', 'owner')->count();

        $todayLeaves = Leave::where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->count();

        $pendingLeaves = Leave::where('status', 'Pending')->count();

        $totalExpense = Expense::sum('amount');

        $todaySchedules = Scheduling::where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->count();

        $todayAttendance = Attendance::where('date', $today)->count();

        $todayCheckedIn = Attendance::where('date', $today)
            ->whereNotNull('start_time')
            ->whereNull('end_time')
            ->count();

        $totalIncidents = Incident::count();

        $recentIncidents = Incident::orderBy('created_at', 'desc')
            ->limit(5)
            ->get(['id', 'name', 'severity', 'date_time', 'incident_location', 'created_at']);

        $totalNotes = NoticeBoard::count();

        $recentNotes = NoticeBoard::orderBy('created_at', 'desc')
            ->limit(5)
            ->get(['id', 'title', 'type', 'description', 'attachment', 'thumbnail', 'created_at'])
            ->map(function ($note) {
                $note->attachment_url = null;
                if (!empty($note->attachment)) {
                    $path = 'upload/applicant/attachment/' . $note->attachment;
                    if (Storage::disk('public')->exists($path)) {
                        $note->attachment_url = asset('storage/' . $path);
                    }
                }
                $note->image_url = null;
                if (!empty($note->thumbnail)) {
                    $path = 'upload/applicant/thumbnail/' . $note->thumbnail;
                    if (Storage::disk('public')->exists($path)) {
                        $note->image_url = asset('storage/' . $path);
                    }
                }
                return $note;
            });

        return response()->json([
            'success' => true,
            'data' => [
                'total_guards' => $totalGuards,
                'total_clients' => $totalClients,
                'total_owners' => $totalOwners,
                'today_leaves' => $todayLeaves,
                'pending_leaves' => $pendingLeaves,
                'total_expense' => $totalExpense,
                'today_schedules' => $todaySchedules,
                'today_attendance' => $todayAttendance,
                'today_checked_in' => $todayCheckedIn,
                'total_incidents' => $totalIncidents,
                'total_notes' => $totalNotes,
                'recent_incidents' => $recentIncidents,
                'recent_notes' => $recentNotes,
            ],
        ]);
    }

    /**
     * Super Admin: ค่าใช้จ่ายรายเดือนทั้งหมดไม่กรอง parent_id
     */
    public function superAdminExpenseByMonth(): JsonResponse
    {
        $user = auth()->user();

        if ($user->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $labels = [];
        $expenses = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = Carbon::create(null, $m, 1)->format('M');
            $expenses[] = (float) Expense::whereMonth('date', $m)
                ->whereYear('date', date('Y'))
                ->sum('amount');
        }

        return response()->json([
            'success' => true,
            'data' => [
                'labels' => $labels,
                'expenses' => $expenses,
            ],
        ]);
    }

    private function getParentId($user): int
    {
        if (in_array($user->type, ['owner', 'super admin'])) {
            return $user->id;
        }

        return $user->parent_id;
    }
}
