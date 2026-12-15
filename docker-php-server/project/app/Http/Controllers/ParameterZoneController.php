<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParameterZoneGuardActivityRequest;
use App\Http\Requests\ParameterZoneShowRequest;
use App\Models\User;
use App\Services\ParameterZoneGuardActivityService;
use App\Services\ParameterZoneService;
use Illuminate\Http\Request;
class ParameterZoneController extends Controller
{
    public function __construct(
        private ParameterZoneService $parameterZoneService,
        private ParameterZoneGuardActivityService $parameterZoneGuardActivityService
    ) {
    }

    public function index()
    {
        if (! \Auth::user()->can('manage parameter zone')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parameterZones = $this->parameterZoneService->paginateForParent(parentId());

        return view('parametter-zone.index', compact('parameterZones'));
    }

    public function browse()
    {
        if (! \Auth::user()->can('manage parameter zone')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parameterZones = $this->parameterZoneService->paginateForBrowse(parentId());

        return view('parametter-zone.browse', compact('parameterZones'));
    }

    public function create()
    {
        return view('parametter-zone.create');
    }

    public function store(Request $request)
    {
        if (! \Auth::user()->can('create parameter zone')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $result = $this->parameterZoneService->store($request->all(), parentId());

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('parameter-zone.index')->with('success', __('Parameter zone successfully created.'));
    }

    public function show(ParameterZoneShowRequest $request, $id)
    {
        if (! \Auth::user()->can('manage parameter zone')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $validated = $request->validated();
        $assignmentViewDate = $this->parameterZoneService->resolveAssignmentViewDate(
            $validated['assignment_date'] ?? null
        );
        $data = $this->parameterZoneService->getShowViewData((int) $id, parentId(), $assignmentViewDate);
        if (! $data) {
            return redirect()->route('parameter-zone.index')->with('error', __('Permission Denied.'));
        }

        $parameterZone = $data['zone'];
        $clients = $data['clients'];

        return view('parametter-zone.show', compact('parameterZone', 'clients', 'assignmentViewDate'));
    }

    public function guardActivity(ParameterZoneGuardActivityRequest $request)
    {
        if (! \Auth::user()->can('manage parameter zone')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if (! \Auth::user()->can('manage attendance')
            && ! \Auth::user()->can('manage spot check')
            && ! \Auth::user()->can('show spot check')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $validated = $request->validated();
        $guardId = (int) $validated['guard_id'];
        $clientUserId = (int) $validated['client'];
        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;

        $perPage = max(1, (int) config('client.index_per_page', 15));

        $schedulings = $this->parameterZoneGuardActivityService->paginateSchedulingsForGuardClient(
            $pid,
            $guardId,
            $clientUserId,
            $dateFrom,
            $dateTo,
            $perPage
        );

        $attendances = \Auth::user()->can('manage attendance')
            ? $this->parameterZoneGuardActivityService->paginateAttendanceRows(
                $pid,
                $guardId,
                $clientUserId,
                $dateFrom,
                $dateTo,
                $perPage
            )
            : $this->parameterZoneGuardActivityService->emptyPaginator($perPage, 'ga_attendance_page');

        $spotGroups = (\Auth::user()->can('manage spot check') || \Auth::user()->can('show spot check'))
            ? $this->parameterZoneGuardActivityService->paginateSpotGroupedForGuardClient(
                $pid,
                $guardId,
                $clientUserId,
                $dateFrom,
                $dateTo,
                $perPage
            )
            : $this->parameterZoneGuardActivityService->emptyPaginator($perPage, 'ga_spot_page');

        $guard = User::query()
            ->where('parent_id', $pid)
            ->where('id', $guardId)
            ->first(['id', 'name', 'email', 'phone_number', 'profile', 'type']);
        $clientUser = User::query()
            ->where('parent_id', $pid)
            ->where('id', $clientUserId)
            ->first(['id', 'name', 'email', 'phone_number', 'profile']);

        $schedulingStatusAsOf = now()->format('Y-m-d');

        return view('parametter-zone.guard_activity', compact(
            'attendances',
            'spotGroups',
            'schedulings',
            'schedulingStatusAsOf',
            'guard',
            'clientUser',
            'dateFrom',
            'dateTo'
        ));
    }

    public function clientLocationShow($client_location)
    {
        if (! \Auth::user()->can('manage parameter zone')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $locationId = (int) decrypt($client_location);
        $withAttendance = \Auth::user()->can('manage attendance');
        $withSpot = \Auth::user()->can('manage spot check') || \Auth::user()->can('show spot check');
        $data = $this->parameterZoneService->getClientLocationDetailViewData(
            $locationId,
            parentId(),
            $withAttendance,
            $withSpot
        );
        if (! $data) {
            return redirect()->route('parameter-zone.browse')->with('error', __('Permission Denied.'));
        }

        $location = $data['location'];
        $clientUser = $data['clientUser'];
        $parameterZone = $data['parameterZone'];
        $subSitesPaginator = $data['subSitesPaginator'];
        $locationAttendances = $data['locationAttendances'];
        $locationSpotChecks = $data['locationSpotChecks'];
        $clientMapPins = $data['clientMapPins'];

        return view('parametter-zone.client_location_detail', compact(
            'location',
            'clientUser',
            'parameterZone',
            'subSitesPaginator',
            'locationAttendances',
            'locationSpotChecks',
            'clientMapPins'
        ));
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $parameterZone = $this->parameterZoneService->findForParent((int) $id, parentId());
        if (! $parameterZone) {
            return redirect()->route('parameter-zone.index')->with('error', __('Permission Denied.'));
        }

        return view('parametter-zone.edit', compact('parameterZone'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('edit parameter zone')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $parameterZone = $this->parameterZoneService->findForParent((int) $id, parentId());
        if (! $parameterZone) {
            return redirect()->route('parameter-zone.index')->with('error', __('Permission Denied.'));
        }

        $result = $this->parameterZoneService->update($parameterZone, $request->all());

        if (! $result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('parameter-zone.index')->with('success', __('Parameter zone successfully updated.'));
    }

    public function destroy($id)
    {
        if (! \Auth::user()->can('delete parameter zone')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $id = decrypt($id);
        $parameterZone = $this->parameterZoneService->findForParent((int) $id, parentId());
        if (! $parameterZone) {
            return redirect()->route('parameter-zone.index')->with('error', __('Permission Denied.'));
        }

        $this->parameterZoneService->delete($parameterZone);

        return redirect()->route('parameter-zone.index')->with('success', __('Parameter zone successfully deleted.'));
    }
}
