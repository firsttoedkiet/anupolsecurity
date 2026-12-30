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
        $isGuard = fn ($u) => in_array($u->type, LeaveReviewService::GUARD_TYPES, true);
        $unset = $employees->filter(fn ($u) => empty(json_decode($u->leave_reviewers ?? '[]', true)));
        $groups = [
            'guard' => ['label' => 'รปภ.', 'total' => $employees->filter($isGuard)->count(), 'unset' => $unset->filter($isGuard)->count()],
            'office' => ['label' => 'พนักงานออฟฟิศและตำแหน่งอื่น', 'total' => $employees->reject($isGuard)->count(), 'unset' => $unset->reject($isGuard)->count()],
        ];
        $clients = User::where('parent_id', parentId())->where('type', 'client')->orderBy('name')->pluck('name', 'id');

        return view('leave.routing', compact('employees', 'employee', 'reviewers', 'stages', 'assigned', 'groups', 'clients'));
    }

    public function storeMany(Request $request, LeaveReviewService $flow)
    {
        abort_unless($request->user()->type === 'owner', 403);
        $data = $request->validate([
            'group' => 'required|in:guard,office', 'client' => 'nullable|integer', 'overwrite' => 'sometimes|boolean',
            'reviewers' => 'required|array|size:3', 'reviewers.*' => 'required|integer|distinct',
        ]);

        $query = User::where('parent_id', parentId())->where('is_active', 1)
            ->whereNotIn('type', \App\Services\LeaveApplicantService::APPLICANT_TYPES_EXCLUDED);
        $data['group'] === 'guard'
            ? $query->whereIn('type', LeaveReviewService::GUARD_TYPES)
            : $query->whereNotIn('type', LeaveReviewService::GUARD_TYPES);
        if (!empty($data['client']) && $data['group'] === 'guard') {
            // รปภ. ที่มีตารางงานกับลูกค้ารายนี้ในช่วง 30 วันที่ผ่านมาหรือหลังจากนี้
            $query->whereIn('id', \App\Models\Scheduling::where('parent_id', parentId())->where('client', $data['client'])
                ->where('end_date', '>=', today()->subDays(30)->toDateString())->select('guard_id'));
        }
        if (!$request->boolean('overwrite')) {
            $query->where(fn ($q) => $q->whereNull('leave_reviewers')->orWhereJsonLength('leave_reviewers', 0));
        }
        $result = $flow->assignMany($query, $data['group'], $data['reviewers'], parentId());

        $message = 'ตั้งสายอนุมัติแล้ว '.number_format($result['updated']).' คน';
        if ($result['skipped'] > 0) {
            $message .= ' ข้าม '.$result['skipped'].' คนที่เป็นผู้อนุมัติในสายนี้เอง ให้ตั้งรายคนด้านล่าง';
        }

        return back()->with('success', $message);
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
