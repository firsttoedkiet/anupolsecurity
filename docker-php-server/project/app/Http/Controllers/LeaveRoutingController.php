<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LeaveReviewService;
use Illuminate\Http\Request;

class LeaveRoutingController extends Controller
{
    public function limits(Request $request, \App\Services\LeaveLimits $limits)
    {
        abort_unless($request->user()->type === 'owner', 403);
        $data = $request->validate([
            'guard_id'=>'required|integer','year'=>'required|integer|between:2000,2200',
            'kind'=>['required',\Illuminate\Validation\Rule::in(array_keys($limits::TYPES))],
            'days'=>'required|numeric|between:0,366|decimal:0,2',
            'minutes_per_day'=>'required|integer|between:2,1440|multiple_of:2',
            'notice_days'=>'required|integer|between:0,365','skip_holidays'=>'sometimes|boolean',
        ]);
        $limits->configure(parentId(),$request->user()->id,$data);
        return back()->with('success','บันทึกสิทธิ์ลาแล้ว');
    }

    public function index(Request $request, LeaveReviewService $flow)
    {
        abort_unless($request->user()->type === 'owner', 403);
        $employees = User::where('parent_id', parentId())->where('is_active', 1)->whereNotIn('type', \App\Services\LeaveApplicantService::APPLICANT_TYPES_EXCLUDED)->with(['roles.permissions','permissions'])->orderBy('name')->get();
        $employee = $employees->firstWhere('id', $request->query('employee')) ?? $employees->first();
        $reviewers = $employees->concat([$request->user()])->unique('id')->filter(fn ($u) => $flow->eligibleReviewer($u));
        $stages = $employee ? $flow->stages($employee) : [];
        $assigned = json_decode($employee->leave_reviewers ?? '[]', true);
        return view('leave.routing', compact('employees', 'employee', 'reviewers', 'stages', 'assigned'));
    }

    public function store(Request $request, LeaveReviewService $flow)
    {
        abort_unless($request->user()->type === 'owner', 403);
        $data = $request->validate(['employee'=>'required|integer', 'reviewers'=>'required|array|size:3', 'reviewers.*'=>'required|integer|distinct']);
        $employee = User::where('parent_id', parentId())->findOrFail($data['employee']);
        $flow->assign($employee, $data['reviewers'], parentId());
        return back()->with('success', 'บันทึกสายอนุมัติแล้ว');
    }

    public function decide(Request $request, int $id, LeaveReviewService $flow)
    {
        $data = $request->validate(['decision'=>'required|in:approve,reject', 'rejection_reason'=>'nullable|string|max:1000']);
        $leave = $flow->decide($request->user(), $id, $data['decision'] === 'approve', $data['rejection_reason'] ?? null);
        return back()->with('success', 'บันทึกผลแล้ว • '.$leave->status);
    }
}
