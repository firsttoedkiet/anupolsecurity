<?php

namespace App\Http\Controllers;

use App\Exports\PatrolWorkExport;
use App\Http\Requests\StorePatrolWorkVisitRequest;
use App\Http\Requests\UpdatePatrolWorkVisitRequest;
use App\Services\PatrolWorkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PatrolWorkController extends Controller
{
    public function __construct(
        protected PatrolWorkService $patrolWorkService
    ) {
    }

    private function isRestrictedPatrolUser(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        $type = strtolower(trim((string) ($user->type ?? '')));
        if ($type === 'super admin' || $user->actsAsType(['owner', 'manager', 'operations'])) {
            return false;
        }
        if ($user->can('manage user') || $user->can('manage op site survey')) {
            return false;
        }

        return $type === 'patrol' || $user->hasRole('Patrol') || $user->hasRole('Test - Patrol');
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = auth()->user();
        if (
            ! $user->can('manage patrol work')
            && ! $user->can('show patrol work')
            && ! $user->can('create patrol work')
        ) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($request->input('user_id') === '' || $request->input('user_id') === null) {
            $request->merge(['user_id' => null]);
        }
        if ($request->input('client_location_id') === '' || $request->input('client_location_id') === null) {
            $request->merge(['client_location_id' => null]);
        }

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'user_id' => ['nullable', 'integer'],
            'client_location_id' => ['nullable', 'integer'],
        ]);

        $filters = array_filter([
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'user_id' => $this->isRestrictedPatrolUser()
                ? (int) $user->id
                : (isset($validated['user_id']) ? (int) $validated['user_id'] : null),
            'client_location_id' => isset($validated['client_location_id']) ? (int) $validated['client_location_id'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $perPage = (int) config('patrol.list_per_page', 10);
        $parentId = parentId();
        $data = $this->patrolWorkService->buildIndexPageData($parentId, $filters, $perPage);

        if ($this->isRestrictedPatrolUser() && isset($data['staffUsers'])) {
            $data['staffUsers'] = collect($data['staffUsers'])->filter(fn ($u) => (int) ($u->id ?? 0) === (int) $user->id)->values();
        }

        return view('patrol-work.index', $data);
    }

    public function exportExcel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $user = auth()->user();
        if (
            ! $user->can('manage patrol work')
            && ! $user->can('show patrol work')
            && ! $user->can('create patrol work')
        ) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($request->input('user_id') === '' || $request->input('user_id') === null) {
            $request->merge(['user_id' => null]);
        }
        if ($request->input('client_location_id') === '' || $request->input('client_location_id') === null) {
            $request->merge(['client_location_id' => null]);
        }

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'user_id' => ['nullable', 'integer'],
            'client_location_id' => ['nullable', 'integer'],
        ]);

        $filters = array_filter([
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'user_id' => $this->isRestrictedPatrolUser()
                ? (int) $user->id
                : (isset($validated['user_id']) ? (int) $validated['user_id'] : null),
            'client_location_id' => isset($validated['client_location_id']) ? (int) $validated['client_location_id'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $parentId = parentId();
        $rows = $this->patrolWorkService->buildVisitsExportRows($parentId, $filters);
        $filename = 'patrol_work_'.now(config('app.timezone'))->format('Ymd_His').'.xlsx';

        return Excel::download(
            new PatrolWorkExport($rows),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * เลข visit เดิม — redirect ไปหน้ารายวัน (รองรับลิงก์เก่า)
     */
    public function show(int $id): RedirectResponse
    {
        $user = auth()->user();
        if (
            ! $user->can('manage patrol work')
            && ! $user->can('show patrol work')
            && ! $user->can('create patrol work')
        ) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $visit = $this->patrolWorkService->findVisitForParentDetail($id, parentId());
        if ($visit === null || $visit->check_in_at === null) {
            return redirect()->route('patrol-work.index')->with('error', __('Record not found.'));
        }
        if ($this->isRestrictedPatrolUser() && (int) $visit->user_id !== (int) $user->id) {
            return redirect()->route('patrol-work.index')->with('error', __('Permission Denied.'));
        }

        $date = $visit->check_in_at->timezone(config('app.timezone'))->format('Y-m-d');

        return redirect()->route('patrol-work.day.show', [
            'userId' => $visit->user_id,
            'date' => $date,
        ]);
    }

    public function showDay(int $userId, string $date): View|RedirectResponse
    {
        $user = auth()->user();
        if (
            ! $user->can('manage patrol work')
            && ! $user->can('show patrol work')
            && ! $user->can('create patrol work')
        ) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($this->isRestrictedPatrolUser() && $userId !== (int) $user->id) {
            return redirect()->route('patrol-work.index')->with('error', __('Permission Denied.'));
        }

        $data = $this->patrolWorkService->buildDayDetailPageData(parentId(), $userId, $date);
        if ($data === null) {
            return redirect()->route('patrol-work.index')->with('error', __('Record not found.'));
        }

        return view('patrol-work.show', $data);
    }

    public function create(): View|RedirectResponse
    {
        if (! auth()->user()->can('create patrol work') && ! auth()->user()->can('manage patrol work')) {
            return redirect()->route('patrol-work.index')->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $staffUsers = $this->patrolWorkService->staffUsersForFilter($parentId);
        $locations = $this->patrolWorkService->locationsForFilter($parentId);

        return view('patrol-work.create', compact('staffUsers', 'locations'));
    }

    public function store(StorePatrolWorkVisitRequest $request): RedirectResponse
    {
        try {
            $this->patrolWorkService->createVisit(parentId(), $request->validated());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('patrol-work.index')->with('success', __('Patrol visit recorded.'));
    }

    public function edit(int $id): View|RedirectResponse
    {
        if (! auth()->user()->can('edit patrol work') && ! auth()->user()->can('manage patrol work')) {
            return redirect()->route('patrol-work.index')->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $visit = $this->patrolWorkService->findVisitForParentDetail($id, $parentId);
        if ($visit === null) {
            return redirect()->route('patrol-work.index')->with('error', __('Record not found.'));
        }

        $staffUsers = $this->patrolWorkService->staffUsersForFilter($parentId);
        $locations = $this->patrolWorkService->locationsForFilter($parentId);

        return view('patrol-work.edit', compact('visit', 'staffUsers', 'locations'));
    }

    public function update(UpdatePatrolWorkVisitRequest $request, int $id): RedirectResponse
    {
        try {
            $visit = $this->patrolWorkService->updateVisit(parentId(), $id, $request->validated());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $tz = config('app.timezone');
        $date = $visit->check_in_at === null
            ? now($tz)->format('Y-m-d')
            : $visit->check_in_at->timezone($tz)->format('Y-m-d');

        return redirect()
            ->route('patrol-work.day.show', ['userId' => $visit->user_id, 'date' => $date])
            ->with('success', __('Patrol visit updated.'))
            ->withFragment('patrol-visit-'.$visit->id);
    }

    public function destroy(int $id): RedirectResponse
    {
        if (! auth()->user()->can('manage patrol work')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $ok = $this->patrolWorkService->deleteVisitForParent($id, parentId());
        if (! $ok) {
            return redirect()->route('patrol-work.index')->with('error', __('Record not found.'));
        }

        return redirect()->route('patrol-work.index')->with('success', __('Deleted successfully.'));
    }

    public function updateMobileSitePolicy(Request $request): RedirectResponse
    {
        if (! auth()->user()->can('manage patrol work')) {
            return redirect()->route('patrol-work.assignments.index')->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'patrol_strict_main_site' => ['nullable', 'in:on,off'],
        ]);

        $strict = ($validated['patrol_strict_main_site'] ?? 'off') === 'on';
        $this->patrolWorkService->setPatrolStrictMainSiteForParent(parentId(), $strict);

        return redirect()
            ->route('patrol-work.assignments.index')
            ->with('success', __('Patrol mobile site policy updated.'));
    }
}
