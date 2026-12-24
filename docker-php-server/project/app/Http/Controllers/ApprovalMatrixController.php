<?php

namespace App\Http\Controllers;

use App\Models\ApprovalMatrixRule;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Approval matrix: กำหนดสิทธิ์ผู้อนุมัติตามโมดูล + ช่วงวงเงิน (TOR SYS-04)
 * ผู้ดูแล tenant (super admin / owner) หรือผู้มีสิทธิ์ 'manage approval matrix'
 */
class ApprovalMatrixController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $this->authorizeManager();

        $rules = ApprovalMatrixRule::query()
            ->where(function ($q): void {
                $q->where('parent_id', parentId())->orWhereNull('parent_id');
            })
            ->orderBy('module')
            ->orderBy('min_amount')
            ->get();

        return view('approval-matrix.index', [
            'rules' => $rules,
            'modules' => ApprovalService::modules(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        $validator = \Validator::make($request->all(), [
            'module' => 'required|string',
            'permission' => 'required|string|max:120',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0|gte:min_amount',
            'label' => 'nullable|string|max:190',
        ]);
        if ($validator->fails()) {
            return redirect()->route('approval-matrix.index')->with('error', $validator->getMessageBag()->first());
        }

        if (! array_key_exists($request->module, ApprovalService::modules())) {
            return redirect()->route('approval-matrix.index')->with('error', __('ไม่พบโมดูลที่ระบุ'));
        }

        ApprovalMatrixRule::create([
            'parent_id' => parentId(),
            'module' => $request->module,
            'min_amount' => $request->filled('min_amount') ? (float) $request->min_amount : null,
            'max_amount' => $request->filled('max_amount') ? (float) $request->max_amount : null,
            'permission' => trim($request->permission),
            'label' => $request->label,
            'created_by' => (int) Auth::id(),
        ]);

        return redirect()->route('approval-matrix.index')->with('success', __('บันทึกเงื่อนไขอนุมัติเรียบร้อย'));
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->authorizeManager();

        $rule = ApprovalMatrixRule::query()
            ->where(function ($q): void {
                $q->where('parent_id', parentId())->orWhereNull('parent_id');
            })
            ->find((int) $id);

        if (! $rule) {
            return redirect()->route('approval-matrix.index')->with('error', __('ไม่พบเงื่อนไข'));
        }

        // ห้ามลบ global rule จากหน้าจอ tenant ธรรมดา — ยกเว้น super admin
        if ($rule->parent_id === null && ! $this->isSuperAdmin()) {
            return redirect()->route('approval-matrix.index')->with('error', __('ไม่สามารถลบเงื่อนไขกลางได้'));
        }

        $rule->delete();

        return redirect()->route('approval-matrix.index')->with('success', __('ลบเงื่อนไขเรียบร้อย'));
    }

    private function isSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->type === 'super admin';
    }

    private function authorizeManager(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        if ($this->isSuperAdmin() || $user->type === 'owner') {
            return;
        }

        $permissionExists = Schema::hasTable('permissions')
            && \Spatie\Permission\Models\Permission::where('name', 'manage approval matrix')->where('guard_name', 'web')->exists();

        abort_unless($permissionExists && $user->can('manage approval matrix'), 403);
    }
}
