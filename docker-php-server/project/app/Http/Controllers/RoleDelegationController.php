<?php

namespace App\Http\Controllers;

use App\Models\Leave;
use App\Models\RoleDelegation;
use App\Models\User;
use App\Services\Marketing\UserNotificationService;
use App\Services\RoleDelegationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** มอบหมายบทบาทชั่วคราว (Feedback #22) กฎทั้งหมดอยู่ใน RoleDelegationService */
class RoleDelegationController extends Controller
{
    public const CONTEXT_KEY = 'active_delegation_id';

    public function __construct(private readonly RoleDelegationService $delegations)
    {
    }

    public function index(Request $request, UserNotificationService $notifications): View
    {
        $user = Auth::user();
        $parentId = (int) parentId();
        $canManage = $this->delegations->canManage($user);
        $seesAll = $this->delegations->canApprove($user);

        $rows = RoleDelegation::query()->where('parent_id', $parentId)
            ->when(! $seesAll, fn ($q) => $q->where(fn ($own) => $own
                ->where('delegator_id', $user->id)->orWhere('delegatee_id', $user->id)->orWhere('created_by', $user->id)))
            ->with(['delegator.roles', 'delegatee', 'role'])
            ->latest('id')
            ->paginate(20);

        $people = User::query()->with('roles')->where('is_active', 1)->whereNotIn('type', ['client', 'super admin'])
            ->where(fn ($q) => $q->where('id', $parentId)->orWhere('parent_id', $parentId)->orWhere('tenant_root_user_id', $parentId))
            ->orderBy('name')->get()
            ->filter(fn (User $person) => $notifications->resolveParentId($person) === $parentId)->values();
        $delegators = $canManage ? $people : $people->where('id', $user->id)->values();

        return view('role-delegation.index', [
            'rows' => $rows,
            'people' => $people,
            'delegators' => $delegators,
            'rolesByUser' => $delegators->mapWithKeys(fn (User $person) => [
                $person->id => $this->delegations->delegableRoles($person)->map(fn ($role) => ['id' => $role->id, 'name' => $role->name])->values(),
            ]),
            'canManage' => $canManage,
            'service' => $this->delegations,
            'leave' => $this->leaveFor($request, $parentId, $canManage),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'delegator_id' => 'required|integer',
            'delegatee_id' => 'required|integer',
            'role_id' => 'required|integer',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
            'reason' => 'nullable|string|max:500',
            'leave_id' => 'nullable|integer',
        ]);
        foreach (['delegator_id', 'delegatee_id', 'role_id', 'leave_id'] as $key) {
            $data[$key] = isset($data[$key]) ? (int) $data[$key] : null;
        }
        $delegation = $this->delegations->createDelegation(Auth::user(), (int) parentId(), $data);

        return redirect()->route('role-delegation.index')->with('success', $delegation->status === RoleDelegation::PENDING
            ? __('ส่งคำขอมอบหมายบทบาทแล้ว จะมีผลหลังผู้มีอำนาจอนุมัติ')
            : __('มอบหมายบทบาทเรียบร้อยแล้ว'));
    }

    public function approve(int $id): RedirectResponse
    {
        $this->delegations->approveDelegation($this->find($id), Auth::user());

        return redirect()->route('role-delegation.index')->with('success', __('อนุมัติการมอบหมายบทบาทแล้ว'));
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:250']);
        $this->delegations->rejectDelegation($this->find($id), Auth::user(), $data['reason']);

        return redirect()->route('role-delegation.index')->with('success', __('ไม่อนุมัติคำขอมอบหมายบทบาทแล้ว'));
    }

    public function revoke(int $id): RedirectResponse
    {
        $this->delegations->revokeDelegation($this->find($id), Auth::user());

        return redirect()->route('role-delegation.index')->with('success', __('ยกเลิกการมอบหมายบทบาทแล้ว'));
    }

    /** เปลี่ยนเฉพาะป้ายและหน้าแรก สิทธิ์ยังรวมทุกบทบาทเหมือนเดิม */
    public function switchContext(Request $request): RedirectResponse
    {
        $id = (int) $request->validate(['delegation_id' => 'nullable|integer'])['delegation_id'];
        $request->user()->activeRoleDelegations()->contains('id', $id)
            ? session([self::CONTEXT_KEY => $id])
            : session()->forget(self::CONTEXT_KEY);

        return redirect()->back();
    }

    private function find(int $id): RoleDelegation
    {
        $delegation = RoleDelegation::query()->where('parent_id', (int) parentId())->findOrFail($id);
        $user = Auth::user();
        abort_unless($this->delegations->canApprove($user)
            || in_array((int) $user->id, [(int) $delegation->delegator_id, (int) $delegation->delegatee_id, (int) $delegation->created_by], true), 403, __('Permission Denied.'));

        return $delegation;
    }

    private function leaveFor(Request $request, int $parentId, bool $canManage): ?Leave
    {
        if (! $request->filled('leave_id')) {
            return null;
        }

        return Leave::query()->where('parent_id', $parentId)->whereKey((int) $request->query('leave_id'))
            ->when(! $canManage, fn ($q) => $q->where('guard_id', Auth::id()))->first();
    }
}
