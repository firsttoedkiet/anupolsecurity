<?php

namespace App\View\Composers;

use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\Subscription;
use App\Models\User;
use App\Models\StockRequisition;
use App\Services\StockRequisitionAccess;
use App\Services\Marketing\MarketingWorkflowLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Request;
use Illuminate\View\View;

class SidebarMenuComposer
{
    public function compose(View $view): void
    {
        $menuUser = Auth::user();
        $routeName = (string) (optional(Request::route())->getName() ?? '');
        $pricing_feature_settings = getSettingsValByIdName(1, 'pricing_feature');

        $subscription = null;
        if ($menuUser) {
            $ids = parentId();
            $authUser = User::find($ids);
            $subscription = ($authUser && $authUser->subscription)
                ? Subscription::find($authUser->subscription)
                : null;
        }

        $isPatrolOnlyMenu = false;
        $navPendingOpSurveys = 0;
        $navPendingPatrolSurveys = 0;
        $navPendingMkWorkspace = 0;
        $navPendingPayrollReview = 0;

        $menuUserType = $menuUser ? strtolower(trim((string) ($menuUser->type ?? ''))) : '';

        if ($menuUser && $menuUserType !== 'super admin') {
            $isPatrolOnlyMenu = ($menuUserType === 'patrol' || $menuUser->hasRole('Patrol') || $menuUser->hasRole('Test - Patrol'))
                && !$menuUser->actsAsType(['owner', 'manager', 'operations'])
                && !Gate::check('manage user')
                && !Gate::check('manage op site survey');

            try {
                $parentId = (int) parentId();
                $userId = (int) $menuUser->id;

                $canOp = Gate::check('manage op site survey') || in_array($menuUserType, ['super admin', 'owner'], true);
                $canPatrol = Gate::check('manage patrol site survey');
                $canMk = Gate::check('manage marketing workspace') || in_array($menuUserType, ['super admin', 'owner'], true);

                $canPayroll = Gate::check('verify 3way match') && app(StockRequisitionAccess::class)->canVerifyPayroll($menuUser);

                $scope = ($menuUserType !== '' ? $menuUserType : 'user')
                    . '_' . ($isPatrolOnlyMenu ? '1' : '0')
                    . ($canOp ? '1' : '0')
                    . ($canPatrol ? '1' : '0')
                    . ($canMk ? '1' : '0')
                    . ($canPayroll ? '1' : '0');

                $badges = Cache::remember(
                    "sidebar_badges:{$parentId}:{$userId}:{$scope}",
                    now()->addSeconds(30),
                    function () use ($parentId, $menuUser, $isPatrolOnlyMenu, $canOp, $canPatrol, $canMk, $canPayroll) {
                        $op = 0;
                        $patrol = 0;
                        $mk = 0;

                        if ($canOp) {
                            $op = (int) SiteSurveyInfo::where('parent_id', $parentId)->visibleTo($menuUser)
                                ->whereIn('status', ['requested', 'patrol_completed'])
                                ->count();
                        }

                        if ($canPatrol) {
                            $patrolQ = SiteSurveyInfo::where('parent_id', $parentId)->visibleTo($menuUser)
                                ->whereIn('status', ['patrol_assigned', 'in_progress', 'patrol_returned']);
                            if ($isPatrolOnlyMenu && $menuUser) {
                                $patrolQ->where('patrol_user_id', (int) $menuUser->id);
                            }
                            $patrol = (int) $patrolQ->count();
                        }

                        if ($canMk) {
                            $isNavMkMgr = MarketingWorkflowLogService::isMarketingManager($menuUser);
                            $isNavExec = MarketingWorkflowLogService::isExecutive($menuUser);
                            if ($isNavExec) {
                                $mk = (int) (
                                    Quotation::where('parent_id', $parentId)->where('approval_status', 'pending_executive')->count()
                                    + SecurityEmploymentContract::where('parent_id', $parentId)->where('executive_approval_status', 'pending_executive')->count()
                                );
                            } elseif ($isNavMkMgr) {
                                $mk = (int) (
                                    Quotation::where('parent_id', $parentId)->where('approval_status', 'pending_mk_manager')->count()
                                    + SecurityEmploymentContract::where('parent_id', $parentId)->where('executive_approval_status', 'pending_mk_manager')->count()
                                );
                            } else {
                                $mk = (int) (
                                    SiteSurveyInfo::where('parent_id', $parentId)->visibleTo($menuUser)->where('status', 'returned')->whereNull('quotation_id')->count()
                                    + Quotation::where('parent_id', $parentId)->whereIn('approval_status', ['mk_manager_rejected', 'rejected'])->count()
                                    + SecurityEmploymentContract::where('parent_id', $parentId)->whereIn('executive_approval_status', ['mk_manager_rejected', 'rejected'])->count()
                                );
                            }
                        }

                        return [
                            'op' => $op,
                            'patrol' => $patrol,
                            'mk' => $mk,
                            'payroll' => $canPayroll
                                ? StockRequisition::where('parent_id', $parentId)->awaitingFinancePayroll()->count()
                                : 0,
                        ];
                    }
                );

                $navPendingOpSurveys = (int) ($badges['op'] ?? 0);
                $navPendingPatrolSurveys = (int) ($badges['patrol'] ?? 0);
                $navPendingMkWorkspace = (int) ($badges['mk'] ?? 0);
                $navPendingPayrollReview = (int) ($badges['payroll'] ?? 0);
            } catch (\Throwable $e) {
                $navPendingOpSurveys = 0;
                $navPendingPatrolSurveys = 0;
                $navPendingMkWorkspace = 0;
                $navPendingPayrollReview = 0;
            }
        }

        $view->with([
            'routeName' => $routeName,
            'subscription' => $subscription,
            'pricing_feature_settings' => $pricing_feature_settings,
            'isPatrolOnlyMenu' => $isPatrolOnlyMenu,
            'navPendingOpSurveys' => $navPendingOpSurveys,
            'navPendingPatrolSurveys' => $navPendingPatrolSurveys,
            'navPendingMkWorkspace' => $navPendingMkWorkspace,
            'navPendingPayrollReview' => $navPendingPayrollReview,
        ]);
    }
}
