<?php

namespace App\Http\Controllers;

use App\Exports\UserTimeAttendanceExport;
use App\Services\UserTimeAttendanceExportService;
use App\Services\UserTimeAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserTimeAttendanceController extends Controller
{
    public function __construct(
        protected UserTimeAttendanceService $service
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $filters = $this->listFiltersFromRequest($request);

        if (auth()->user()->type === 'security guard') {
            $filters['user_id'] = (int) auth()->id();
        }

        $records = $this->service->paginateIndex($pid, $filters);

        $assignableUsers = collect();
        if (auth()->user()->type !== 'security guard') {
            $assignableUsers = $this->service->getAssignableUsersForFilter($pid);
        }

        return view('user_time_attendance.index', compact('records', 'assignableUsers'));
    }

    public function exportExcel(
        Request $request,
        UserTimeAttendanceExportService $exportService
    ): BinaryFileResponse|\Illuminate\Http\RedirectResponse {
        if (! \Auth::user()->can('manage user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'user_id' => ['nullable', 'integer'],
        ]);

        $filters = $this->listFiltersFromRequest($request, $validated);

        if (auth()->user()->type === 'security guard') {
            $filters['user_id'] = (int) auth()->id();
        }

        $rows = $exportService->buildExportRows(parentId(), $filters);
        $filename = 'user_time_attendance_'.now(config('app.timezone'))->format('Ymd_His').'.xlsx';

        return Excel::download(
            new UserTimeAttendanceExport($rows),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function create()
    {
        if (!\Auth::user()->can('create user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $users = $this->service->getAssignableUsersForSelect(parentId())->prepend('', __('Select user for time attendance'));
        $clients = $this->service->getClientsForSelect(parentId())->prepend('', __('Select Client'));

        return view('user_time_attendance.create', compact('users', 'clients'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->service->createEntry(parentId(), $request->all(), $this->collectUploadedPhotos($request));
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();

            return redirect()->route('user-time-attendance.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', $first ?: __('Something went wrong.'));
        }

        return redirect()->route('user-time-attendance.index')->with('success', __('User time attendance successfully created.'));
    }

    public function show($user_time_attendance)
    {
        if (!\Auth::user()->can('show user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($user_time_attendance);
        $record = $this->service->findForParent(parentId(), $rowId);
        if (!$record) {
            return redirect()->route('user-time-attendance.index')->with('error', __('Record not found.'));
        }

        return view('user_time_attendance.show', compact('record'));
    }

    public function edit($user_time_attendance)
    {
        if (!\Auth::user()->can('edit user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($user_time_attendance);
        $record = $this->service->findForParent(parentId(), $rowId);
        if (!$record) {
            return redirect()->route('user-time-attendance.index')->with('error', __('Record not found.'));
        }

        $users = $this->service->getAssignableUsersForSelect(parentId())->prepend('', __('Select user for time attendance'));
        $clients = $this->service->getClientsForSelect(parentId())->prepend('', __('Select Client'));
        $location = ['' => __('Select location')] + $this->service->getLocationSelectForClient(parentId(), $record->client_id);

        return view('user_time_attendance.edit', compact('record', 'users', 'clients', 'location'));
    }

    public function update(Request $request, $user_time_attendance)
    {
        if (!\Auth::user()->can('edit user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($user_time_attendance);

        try {
            $this->service->updateEntry(parentId(), $rowId, $request->all(), $this->collectUploadedPhotos($request));
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();

            return redirect()->route('user-time-attendance.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', $first ?: __('Something went wrong.'));
        }

        return redirect()->route('user-time-attendance.index')->with('success', __('User time attendance successfully updated.'));
    }

    public function destroy($user_time_attendance)
    {
        if (!\Auth::user()->can('delete user time attendance')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($user_time_attendance);
        $deleted = $this->service->deleteRow(parentId(), $rowId);

        if (!$deleted) {
            return redirect()->route('user-time-attendance.index')->with('error', __('Record not found.'));
        }

        return redirect()->route('user-time-attendance.index')->with('success', __('User time attendance successfully deleted.'));
    }

    /**
     * @param  array<string, mixed>|null  $validated
     * @return array{date_from?: string, date_to?: string, user_id?: int}
     */
    private function listFiltersFromRequest(Request $request, ?array $validated = null): array
    {
        $validated ??= $request->all();

        $userId = $validated['user_id'] ?? $validated['guard_id'] ?? null;

        return array_filter([
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'user_id' => $userId !== null && $userId !== '' ? (int) $userId : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @return array<string, \Illuminate\Http\UploadedFile>
     */
    private function collectUploadedPhotos(Request $request): array
    {
        $files = [];
        foreach (['check_in_photo', 'check_out_photo'] as $key) {
            if ($request->hasFile($key)) {
                $files[$key] = $request->file($key);
            }
        }

        return $files;
    }
}
