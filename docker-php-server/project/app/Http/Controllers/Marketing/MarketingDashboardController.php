<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MarketingDashboardController extends Controller
{
    private const DEFAULT_BILLING_CYCLE_DAYS = [15, 18, 25, 26, 27, 28, 29, 30, 31, 1, 2, 3, 4, 5];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $this->authorizeDashboard($user);

        $parentId = $this->resolveParentId($user);

        $highlightDays = config('marketing.billing_highlight_days', self::DEFAULT_BILLING_CYCLE_DAYS);
        if (! is_array($highlightDays) || empty($highlightDays)) {
            $highlightDays = self::DEFAULT_BILLING_CYCLE_DAYS;
        }
        $highlightDays = array_values(array_unique(array_map('intval', $highlightDays)));

        $selectedDayRaw = $request->query('billing_day');
        $selectedBillingDay = ($selectedDayRaw !== null && $selectedDayRaw !== '')
            ? max(1, min(31, (int) $selectedDayRaw))
            : null;

        $expiryDays = (int) $request->query('expiry_days', config('marketing.expiring_contract_days', 90));
        if ($expiryDays <= 0 || $expiryDays > 365) {
            $expiryDays = 90;
        }

        // Section 1: Contracts due for billing (clients.billing_day matching selected day or highlighted cycle days)
        $billingDueContracts = $this->getBillingDueContracts($parentId, $selectedBillingDay, $highlightDays);

        // Section 2: Pending personnel_requests
        $pendingPersonnelRequests = $this->getPendingPersonnelRequests($parentId);

        // Section 3: Pending / recent quotations
        $pendingQuotations = $this->getPendingQuotations($parentId);

        // Section 4: Contracts expiring within N days (default 90)
        $expiringContracts = $this->getExpiringContracts($parentId, $expiryDays);

        // Section 5: Handoff status summary (site_survey_infos, website_quote_requests, stock_requisitions with client_location_id)
        $handoffSummary = $this->getHandoffSummary($parentId);

        return view('marketing.dashboard.index', [
            'highlightDays' => $highlightDays,
            'selectedBillingDay' => $selectedBillingDay,
            'expiryDays' => $expiryDays,
            'billingDueContracts' => $billingDueContracts,
            'pendingPersonnelRequests' => $pendingPersonnelRequests,
            'pendingQuotations' => $pendingQuotations,
            'expiringContracts' => $expiringContracts,
            'handoffSummary' => $handoffSummary,
        ]);
    }

    private function getBillingDueContracts(int $parentId, ?int $selectedBillingDay, array $highlightDays)
    {
        if (
            ! Schema::hasTable('security_employment_contracts')
            || ! Schema::hasTable('clients')
            || ! Schema::hasColumn('clients', 'billing_day')
        ) {
            return collect();
        }

        $query = DB::table('security_employment_contracts as c')
            ->join('clients as cl', 'cl.id', '=', 'c.client_id')
            ->where('c.parent_id', $parentId)
            ->whereNotNull('cl.billing_day');

        if (Schema::hasColumn('security_employment_contracts', 'is_master_copy')) {
            $query->where(function ($q) {
                $q->whereNull('c.is_master_copy')->orWhere('c.is_master_copy', false);
            });
        }

        if ($selectedBillingDay !== null) {
            $query->where('cl.billing_day', $selectedBillingDay);
        } else {
            $query->whereIn('cl.billing_day', $highlightDays);
        }

        $select = [
            'c.id',
            'c.contract_no',
            'c.employer_company_name',
            'c.total_amount',
            'c.contract_start_date',
            'c.contract_end_date',
            'c.status',
            'cl.id as client_id',
            'cl.billing_day',
        ];
        if (Schema::hasColumn('clients', 'billing_cycle')) {
            $select[] = 'cl.billing_cycle';
        }
        if (Schema::hasColumn('clients', 'billing_condition')) {
            $select[] = 'cl.billing_condition';
        }

        return $query->select($select)
            ->orderBy('cl.billing_day')
            ->orderByDesc('c.id')
            ->limit(100)
            ->get();
    }

    private function getPendingPersonnelRequests(int $parentId)
    {
        if (! Schema::hasTable('personnel_requests')) {
            return collect();
        }

        $query = DB::table('personnel_requests as pr')
            ->where('pr.parent_id', $parentId);

        if (Schema::hasColumn('personnel_requests', 'status')) {
            $query->where(function ($q) {
                $q->whereNull('pr.status')
                    ->orWhereNotIn('pr.status', ['completed', 'approved', 'cancelled', 'void']);
            });
        }

        $select = [
            'pr.id',
            'pr.document_date',
            'pr.required_date',
            'pr.requester_first_name',
            'pr.requester_last_name',
            'pr.qty_security_guard_male',
            'pr.qty_security_guard_female',
        ];
        if (Schema::hasColumn('personnel_requests', 'status')) {
            $select[] = 'pr.status';
        }
        if (Schema::hasColumn('personnel_requests', 'client_id') && Schema::hasTable('clients')) {
            $query->leftJoin('clients as cl', 'cl.id', '=', 'pr.client_id')
                ->leftJoin('users as u', 'u.id', '=', 'cl.user_id');
            $select[] = 'u.name as client_name';
        }
        if (Schema::hasColumn('personnel_requests', 'client_location_id') && Schema::hasTable('client_locations')) {
            $query->leftJoin('client_locations as loc', 'loc.id', '=', 'pr.client_location_id');
            $select[] = 'loc.site_name as location_name';
        }

        return $query->select($select)
            ->orderByDesc('pr.id')
            ->limit(50)
            ->get();
    }

    private function getPendingQuotations(int $parentId)
    {
        if (! Schema::hasTable('quotations')) {
            return collect();
        }

        $query = DB::table('quotations as q')
            ->where('q.parent_id', $parentId);

        $hasStatus = Schema::hasColumn('quotations', 'status');
        if ($hasStatus) {
            $query->where(function ($q) {
                $q->whereNull('q.status')
                    ->orWhereNotIn('q.status', ['approved', 'signed', 'won', 'lost', 'void', 'cancelled']);
            });
        }

        $select = [
            'q.id',
            'q.quotation_prefix_id',
            'q.customer_name',
            'q.quotation_date',
            'q.created_at',
        ];
        if ($hasStatus) {
            $select[] = 'q.status';
        }
        if (Schema::hasColumn('quotations', 'signed_document')) {
            $select[] = 'q.signed_document';
        }

        return $query->select($select)
            ->orderByDesc('q.id')
            ->limit(50)
            ->get();
    }

    private function getExpiringContracts(int $parentId, int $days)
    {
        if (! Schema::hasTable('security_employment_contracts')) {
            return collect();
        }

        $today = Carbon::today();
        $until = $today->copy()->addDays($days);

        $query = DB::table('security_employment_contracts as c')
            ->where('c.parent_id', $parentId)
            ->whereNotNull('c.contract_end_date')
            ->whereBetween('c.contract_end_date', [$today->toDateString(), $until->toDateString()]);

        if (Schema::hasColumn('security_employment_contracts', 'is_master_copy')) {
            $query->where(function ($q) {
                $q->whereNull('c.is_master_copy')->orWhere('c.is_master_copy', false);
            });
        }

        return $query->select([
            'c.id',
            'c.contract_no',
            'c.employer_company_name',
            'c.contract_start_date',
            'c.contract_end_date',
            'c.total_amount',
            'c.status',
        ])
            ->orderBy('c.contract_end_date')
            ->limit(100)
            ->get()
            ->map(function ($row) use ($today) {
                $endDate = Carbon::parse($row->contract_end_date)->startOfDay();
                $row->days_remaining = (int) $today->diffInDays($endDate, false);
                return $row;
            });
    }

    private function getHandoffSummary(int $parentId): array
    {
        $siteSurveysTotal = 0;
        $siteSurveysPending = 0;
        if (Schema::hasTable('site_survey_infos')) {
            $surveyQuery = DB::table('site_survey_infos')->where('parent_id', $parentId);
            $siteSurveysTotal = (clone $surveyQuery)->count();
            if (Schema::hasColumn('site_survey_infos', 'status')) {
                $siteSurveysPending = (clone $surveyQuery)
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhereIn('status', ['requested', 'scheduled', 'surveyed']);
                    })
                    ->count();
            } else {
                $siteSurveysPending = $siteSurveysTotal;
            }
        }

        $webLeadsTotal = 0;
        $webLeadsPending = 0;
        if (Schema::hasTable('website_quote_requests')) {
            $leadQuery = DB::table('website_quote_requests');
            $webLeadsTotal = (clone $leadQuery)->count();
            if (Schema::hasColumn('website_quote_requests', 'status')) {
                $webLeadsPending = (clone $leadQuery)
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhereNotIn('status', ['won', 'lost', 'spam']);
                    })
                    ->count();
            } else {
                $webLeadsPending = $webLeadsTotal;
            }
        }

        $stockReqsWithLocation = 0;
        $stockReqsPending = 0;
        if (Schema::hasTable('stock_requisitions') && Schema::hasColumn('stock_requisitions', 'client_location_id')) {
            $reqQuery = DB::table('stock_requisitions')
                ->where('parent_id', $parentId)
                ->whereNotNull('client_location_id');
            $stockReqsWithLocation = (clone $reqQuery)->count();
            if (Schema::hasColumn('stock_requisitions', 'status')) {
                $stockReqsPending = (clone $reqQuery)
                    ->whereIn('status', ['draft', 'submitted', 'approved'])
                    ->count();
            } else {
                $stockReqsPending = $stockReqsWithLocation;
            }
        }

        return [
            'site_surveys_total' => $siteSurveysTotal,
            'site_surveys_pending' => $siteSurveysPending,
            'web_leads_total' => $webLeadsTotal,
            'web_leads_pending' => $webLeadsPending,
            'stock_reqs_with_location' => $stockReqsWithLocation,
            'stock_reqs_pending' => $stockReqsPending,
        ];
    }

    private function resolveParentId($user): int
    {
        if (function_exists('parentId')) {
            return (int) parentId();
        }

        return (int) ($user->parent_id ?: $user->id);
    }

    private function authorizeDashboard($user): void
    {
        if (! $user) {
            abort(401);
        }

        if (
            in_array($user->type, ['super admin', 'owner'], true)
            || $user->can('manage marketing dashboard')
            || $user->can('view billing status')
            || $user->can('manage quotation')
            || $user->can('manage security employment contract')
        ) {
            return;
        }

        abort(403, __('Permission denied.'));
    }
}
