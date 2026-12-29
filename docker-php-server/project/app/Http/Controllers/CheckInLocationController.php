<?php

namespace App\Http\Controllers;

use App\Exports\CheckInLocationExport;
use App\Exports\CheckInLocationImportTemplateExport;
use App\Models\CheckInLocation;
use App\Services\CheckInLocationImportService;
use App\Services\CheckInLocationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class CheckInLocationController extends Controller
{
    public function __construct(
        protected CheckInLocationService $service,
        protected CheckInLocationImportService $importService
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $locations = $this->service->getLocations(parentId(), false);
        $locations->load('assignedUsers', 'responsibleUsers', 'teamLeader', 'deputyTeamLeader');

        return view('check-in-locations.index', compact('locations'));
    }

    public function importTemplate()
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return Excel::download(new CheckInLocationImportTemplateExport(), 'check_in_location_import_template.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }

    /** TOR SYS-08: ส่งออกพิกัดจุดตรวจทั้งหมดของ tenant เป็นไฟล์เดียวกับรูปแบบนำเข้า (สำรอง/ย้ายระบบได้เอง) */
    public function export()
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $locations = $this->service->getLocations(parentId(), false);
        $locations->load('assignedUsers', 'responsibleUsers', 'teamLeader', 'deputyTeamLeader');

        $filename = 'check_in_locations_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new CheckInLocationExport($locations), $filename, \Maatwebsite\Excel\Excel::XLSX);
    }

    public function import(Request $request)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:' . fileMaxKb('upload'),
        ]);

        $result = $this->importService->importFromFile(
            $request->file('import_file'),
            parentId(),
            $request->boolean('update_existing')
        );

        if (isset($result['error'])) {
            return redirect()->route('check-in-location.index')->with('error', $result['error']);
        }

        return redirect()->route('check-in-location.index')->with('check_in_location_import_result', $result);
    }

    public function create()
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $assignableUsers = $this->getAssignableUsers(parentId());

        return view('check-in-locations.create', compact('assignableUsers'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $request->merge([
            'team_leader_user_id' => $request->filled('team_leader_user_id') ? (int) $request->input('team_leader_user_id') : null,
            'deputy_team_leader_user_id' => $request->filled('deputy_team_leader_user_id') ? (int) $request->input('deputy_team_leader_user_id') : null,
        ]);
        $assignableIds = $this->getAssignableUsers($pid)->pluck('id')->all();

        $request->validate([
            'name' => 'required|string|max:255',
            'instruction' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'required|integer|min:1|max:5000',
            'team_leader_user_id' => ['nullable', 'integer', Rule::in($assignableIds)],
            'deputy_team_leader_user_id' => ['nullable', 'integer', Rule::in($assignableIds)],
        ]);

        $this->assertTeamLeadersDistinct($request);

        $data = $request->only(['name', 'instruction', 'latitude', 'longitude', 'radius', 'team_leader_user_id', 'deputy_team_leader_user_id']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        $location = $this->service->createLocation($pid, $data);

        $userIds = $request->input('assigned_user_ids', []);
        if (is_array($userIds)) {
            $this->service->syncAssignedUsers($location, $pid, array_filter(array_map('intval', $userIds)));
        }

        $responsibleIds = $request->input('responsible_user_ids', []);
        if (is_array($responsibleIds)) {
            $this->service->syncResponsibleUsers($location, $pid, array_filter(array_map('intval', $responsibleIds)));
        }

        return redirect()->route('check-in-location.index')->with('success', __('Location created successfully.'));
    }

    public function edit(CheckInLocation $check_in_location)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($check_in_location->parent_id !== parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $check_in_location->load('assignedUsers', 'responsibleUsers', 'teamLeader', 'deputyTeamLeader');
        $assignableUsers = $this->getAssignableUsers(parentId());

        return view('check-in-locations.edit', ['checkInLocation' => $check_in_location, 'assignableUsers' => $assignableUsers]);
    }

    public function update(Request $request, CheckInLocation $check_in_location)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($check_in_location->parent_id !== parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $request->merge([
            'team_leader_user_id' => $request->filled('team_leader_user_id') ? (int) $request->input('team_leader_user_id') : null,
            'deputy_team_leader_user_id' => $request->filled('deputy_team_leader_user_id') ? (int) $request->input('deputy_team_leader_user_id') : null,
        ]);
        $assignableIds = $this->getAssignableUsers($pid)->pluck('id')->all();

        $request->validate([
            'name' => 'required|string|max:255',
            'instruction' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'required|integer|min:1|max:5000',
            'team_leader_user_id' => ['nullable', 'integer', Rule::in($assignableIds)],
            'deputy_team_leader_user_id' => ['nullable', 'integer', Rule::in($assignableIds)],
        ]);

        $this->assertTeamLeadersDistinct($request);

        $data = $request->only(['name', 'instruction', 'latitude', 'longitude', 'radius', 'team_leader_user_id', 'deputy_team_leader_user_id']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        $this->service->updateLocation($check_in_location, $data);

        $userIds = $request->input('assigned_user_ids', []);
        if (is_array($userIds)) {
            $this->service->syncAssignedUsers($check_in_location, parentId(), array_filter(array_map('intval', $userIds)));
        }

        $responsibleIds = $request->input('responsible_user_ids', []);
        if (is_array($responsibleIds)) {
            $this->service->syncResponsibleUsers($check_in_location, parentId(), array_filter(array_map('intval', $responsibleIds)));
        }

        return redirect()->route('check-in-location.index')->with('success', __('Location updated successfully.'));
    }

    public function destroy(CheckInLocation $check_in_location)
    {
        if (!\Auth::user()->can('manage check-in location')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($check_in_location->parent_id !== parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->service->deleteLocation($check_in_location);

        return redirect()->route('check-in-location.index')->with('success', __('Location deleted successfully.'));
    }

    private function assertTeamLeadersDistinct(Request $request): void
    {
        $leader = $request->input('team_leader_user_id');
        $deputy = $request->input('deputy_team_leader_user_id');
        if ($leader === null || $deputy === null) {
            return;
        }
        if ((int) $leader === (int) $deputy) {
            throw ValidationException::withMessages([
                'deputy_team_leader_user_id' => [__('The deputy head cannot be the same person as the team leader.')],
            ]);
        }
    }

    private function getAssignableUsers(int $parentId): \Illuminate\Support\Collection
    {
        $types = [
            'owner',
            'manager',
            'security guard',
            'finance',
            'marketing',
            'purchasing',
            'resource',
            'operations',
            'hr',
            'patrol',
        ];

        return \App\Models\User::where(function ($q) use ($parentId) {
            $q->where('parent_id', $parentId)->orWhere('id', $parentId);
        })
            ->whereIn('type', $types)
            ->orderByRaw("CASE type
                WHEN 'owner' THEN 1
                WHEN 'manager' THEN 2
                WHEN 'security guard' THEN 3
                WHEN 'finance' THEN 4
                WHEN 'marketing' THEN 5
                WHEN 'purchasing' THEN 6
                WHEN 'resource' THEN 7
                WHEN 'operations' THEN 8
                WHEN 'hr' THEN 9
                WHEN 'patrol' THEN 10
                ELSE 99 END")
            ->orderBy('name')
            ->get(['id', 'name', 'type']);
    }
}
