<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\PersonnelRequest;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NewSiteHandoffController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = \Auth::user();
        if (
            !$user->can('manage new site handoff')
            && !$user->can('manage client')
            && !$user->can('manage security employment contract')
            && !$user->can('manage site survey info')
            && !$user->can('manage client user assignment')
            && !$user->can('manage marketing dashboard')
        ) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $filterClientId = $request->filled('client_id') ? (int) $request->input('client_id') : null;
        $filterHandoffStatus = (string) $request->input('handoff_status', '');

        $hasHandoffCol = Schema::hasColumn('client_locations', 'handoff_status');

        $locationsQuery = ClientLocation::with(['client.users'])
            ->where('parent_id', $pid)
            ->orderByDesc('id');

        if ($filterClientId) {
            $locationsQuery->where('client_id', $filterClientId);
        }

        if ($hasHandoffCol && $filterHandoffStatus === 'op_scheduled') {
            $locationsQuery->where('handoff_status', 'op_scheduled');
        } elseif ($hasHandoffCol && $filterHandoffStatus === 'pending') {
            $locationsQuery->where(function ($q) {
                $q->whereNull('handoff_status')->orWhere('handoff_status', '!=', 'op_scheduled');
            });
        }

        $locations = $locationsQuery->limit(100)->get();

        $contracts = SecurityEmploymentContract::with(['client.users'])
            ->where('parent_id', $pid)
            ->orderByDesc('id')
            ->get();

        $contractsByLocation = $contracts
            ->whereNotNull('employer_client_location_id')
            ->groupBy('employer_client_location_id');

        $contractsByClient = $contracts
            ->whereNotNull('client_id')
            ->groupBy('client_id');

        $personnelRequests = PersonnelRequest::where('parent_id', $pid)
            ->orderByDesc('id')
            ->get();

        $prByLocation = $personnelRequests
            ->whereNotNull('client_location_id')
            ->groupBy('client_location_id');

        $prByContract = Schema::hasColumn('personnel_requests', 'security_employment_contract_id')
            ? $personnelRequests->whereNotNull('security_employment_contract_id')->groupBy('security_employment_contract_id')
            : collect();

        $surveys = SiteSurveyInfo::with(['client.users', 'clientLocation'])
            ->where('parent_id', $pid)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $surveysByLocation = $surveys
            ->whereNotNull('client_location_id')
            ->groupBy('client_location_id');

        $clients = Client::with('users')
            ->where('parent_id', $pid)
            ->orderBy('id')
            ->get();

        $allLocationsCount = ClientLocation::where('parent_id', $pid)->count();
        $scheduledCount = $hasHandoffCol
            ? ClientLocation::where('parent_id', $pid)->where('handoff_status', 'op_scheduled')->count()
            : 0;
        $pendingCount = max(0, $allLocationsCount - $scheduledCount);
        $openSurveysCount = Schema::hasColumn('site_survey_infos', 'status')
            ? SiteSurveyInfo::where('parent_id', $pid)->whereIn('status', [SiteSurveyInfo::STATUS_REQUESTED, SiteSurveyInfo::STATUS_SCHEDULED])->count()
            : SiteSurveyInfo::where('parent_id', $pid)->count();

        $summary = [
            'total_sites' => $allLocationsCount,
            'pending_op' => $pendingCount,
            'op_scheduled' => $scheduledCount,
            'open_surveys' => $openSurveysCount,
            'personnel_requests' => $personnelRequests->count(),
        ];

        return view('marketing.handoff.index', compact(
            'locations',
            'contractsByLocation',
            'contractsByClient',
            'prByLocation',
            'prByContract',
            'surveys',
            'surveysByLocation',
            'clients',
            'summary',
            'filterClientId',
            'filterHandoffStatus'
        ));
    }
}
