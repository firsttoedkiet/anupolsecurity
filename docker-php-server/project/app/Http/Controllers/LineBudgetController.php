<?php

namespace App\Http\Controllers;

use App\Models\GeneralSetting;
use App\Models\LineBudget;
use App\Models\LineMessageLog;
use App\Services\LineBudgetService;
use App\Support\LineAlertLevels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * เพดานโควตา LINE รายเดือน (TOR SYS-15) — owner / super admin เท่านั้น
 */
class LineBudgetController extends Controller
{
    public function index(Request $request, LineBudgetService $budget): View
    {
        $this->authorizeBudgetManager();

        $parentId = $request->input('global') && $this->isSuperAdmin() ? 0 : $budget->resolveParentId();
        $limit = $budget->limitFor($parentId);
        $used = $budget->usageThisMonth($parentId);
        $percent = $limit ? min(100, (int) floor($used / max(1, $limit) * 100)) : null;

        $row = LineBudget::query()->where('parent_id', $parentId)->first();
        $warnPercent = $budget->warnPercent($parentId);

        $blockedRecent = LineMessageLog::query()
            ->where('parent_id', $parentId)
            ->where('blocked', true)
            ->latest('id')
            ->limit(10)
            ->get();

        return view('line-budget.index', [
            'parentId' => $parentId,
            'row' => $row,
            'limit' => $limit,
            'used' => $used,
            'percent' => $percent,
            'warnPercent' => $warnPercent,
            'stats' => $budget->monthlyStats($parentId, 3),
            'blockedRecent' => $blockedRecent,
            'isGlobal' => $parentId === 0,
            // TOR SYS-15: ตั้งระดับขั้นต่ำของการแจ้งเตือนต่อประเภทงาน
            'alertCategories' => LineAlertLevels::CATEGORIES,
            'alertLevelLabels' => LineAlertLevels::levelLabels(),
            'alertMinimums' => LineAlertLevels::minimums($parentId),
        ]);
    }

    /** TOR SYS-15: บันทึกระดับขั้นต่ำของการแจ้งเตือน LINE ต่อประเภทงาน */
    public function updateAlertLevels(Request $request, LineBudgetService $budget): RedirectResponse
    {
        $this->authorizeBudgetManager();

        $validator = \Validator::make($request->all(), [
            'levels' => 'nullable|array',
            'levels.*' => 'integer|between:1,3',
        ]);
        if ($validator->fails()) {
            return redirect()->route('line-budget.index')
                ->with('error', $validator->getMessageBag()->first());
        }

        $parentId = $request->input('global') && $this->isSuperAdmin() ? 0 : $budget->resolveParentId();
        $levels = LineAlertLevels::normalizeInput($request->input('levels'));

        $row = GeneralSetting::query()->firstOrNew(['parent_id' => $parentId]);
        if (Schema::hasColumn($row->getTable(), 'line_alert_levels')) {
            $row->line_alert_levels = json_encode($levels, JSON_UNESCAPED_UNICODE);
            $row->save();
        }

        return redirect()->route('line-budget.index', $request->filled('global') ? ['global' => 1] : [])
            ->with('success', 'บันทึกระดับขั้นต่ำของการแจ้งเตือนเรียบร้อย');
    }

    public function update(Request $request, LineBudgetService $budget): RedirectResponse
    {
        $this->authorizeBudgetManager();

        $validator = \Validator::make($request->all(), [
            'monthly_limit' => 'nullable|integer|min:1|max:100000000',
            'warn_percent' => 'nullable|integer|min:1|max:99',
            'levels' => 'nullable|array',
            'levels.*' => 'integer|between:1,3',
        ]);
        if ($validator->fails()) {
            return redirect()->route('line-budget.index')->with('error', $validator->getMessageBag()->first());
        }

        $parentId = $request->input('global') && $this->isSuperAdmin() ? 0 : $budget->resolveParentId();

        $row = LineBudget::query()->firstOrNew(['parent_id' => $parentId]);
        $row->monthly_limit = (int) ($request->monthly_limit ?? 0) ?: 1;
        $row->warn_percent = (int) ($request->warn_percent ?? 80) ?: 80;
        $row->is_active = $request->filled('monthly_limit');
        $row->updated_by = (int) Auth::id();
        $row->save();

        return redirect()->route('line-budget.index', $request->filled('global') ? ['global' => 1] : [])
            ->with('success', 'บันทึกเพดาน LINE ประจำเดือนเรียบร้อย');
    }

    private function isSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->type === 'super admin';
    }

    private function authorizeBudgetManager(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        if (in_array($user->type, ['super admin', 'owner'], true)) {
            return;
        }

        $permissionExists = \Spatie\Permission\Models\Permission::where('name', 'manage line budget')
            ->where('guard_name', 'web')
            ->exists();

        abort_unless($permissionExists && $user->can('manage line budget'), 403);
    }
}
