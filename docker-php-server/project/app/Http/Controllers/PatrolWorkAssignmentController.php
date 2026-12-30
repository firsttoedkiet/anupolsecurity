<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePatrolWorkAssignmentRequest;
use App\Http\Requests\UpdatePatrolWorkAssignmentRequest;
use App\Services\PatrolWorkAssignmentService;
use App\Services\PatrolWorkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PatrolWorkAssignmentController extends Controller
{
    public function __construct(
        protected PatrolWorkAssignmentService $assignmentService,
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

    public function index(): View|RedirectResponse
    {
        $user = auth()->user();
        if (
            $this->isRestrictedPatrolUser()
            || (
                ! $user->can('manage patrol work')
                && ! $user->can('show patrol work')
                && ! $user->can('create patrol work')
                && ! $user->can('edit patrol work')
            )
        ) {
            return redirect()->route('dashboard')->with('error', __('Permission Denied.'));
        }

        $perPage = (int) config('patrol.list_per_page', 10);

        $assignments = $this->assignmentService->paginateIndex(parentId(), $perPage);
        $patrolStrictMainSite = $this->patrolWorkService->isPatrolStrictMainSiteForParent(parentId());

        return view('patrol-work.assignments.index', compact('assignments', 'patrolStrictMainSite'));
    }

    public function create(): View|RedirectResponse
    {
        if (! auth()->user()->can('create patrol work') && ! auth()->user()->can('manage patrol work')) {
            return redirect()->route('patrol-work.assignments.index')->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $staffUsers = $this->patrolWorkService->patrolRoleUsersForParent($parentId);
        $locations = $this->patrolWorkService->locationsForFilter($parentId);
        $patrolRoleName = $this->patrolWorkService->patrolRoleName();

        return view('patrol-work.assignments.create', compact('staffUsers', 'locations', 'patrolRoleName'));
    }

    public function store(StorePatrolWorkAssignmentRequest $request): RedirectResponse
    {
        try {
            $result = $this->assignmentService->createBulk(parentId(), $request->validated());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $n = (int) ($result['created'] ?? 0);
        $message = $n > 1
            ? __('Patrol assignments saved.') . ' (' . $n . ')'
            : __('Patrol assignment saved.');

        $redirect = redirect()->route('patrol-work.assignments.index')->with('success', $message);
        if (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function edit(int $id): View|RedirectResponse
    {
        if (! auth()->user()->can('edit patrol work') && ! auth()->user()->can('manage patrol work')) {
            return redirect()->route('patrol-work.assignments.index')->with('error', __('Permission Denied.'));
        }

        $row = $this->assignmentService->findForParent(parentId(), $id);
        if (! $row) {
            return redirect()->route('patrol-work.assignments.index')->with('error', __('Record not found.'));
        }

        $parentId = parentId();
        $staffUsers = $this->patrolWorkService->patrolRoleUsersForAssignmentForm($parentId, (int) $row->user_id);
        $locations = $this->patrolWorkService->locationsForFilter($parentId);
        $patrolRoleName = $this->patrolWorkService->patrolRoleName();

        return view('patrol-work.assignments.edit', compact('row', 'staffUsers', 'locations', 'patrolRoleName'));
    }

    public function update(UpdatePatrolWorkAssignmentRequest $request, int $id): RedirectResponse
    {
        $row = $this->assignmentService->findForParent(parentId(), $id);
        if (! $row) {
            return redirect()->route('patrol-work.assignments.index')->with('error', __('Record not found.'));
        }

        try {
            $result = $this->assignmentService->updateAssignment($row, parentId(), $request->validated());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $redirect = redirect()->route('patrol-work.assignments.index')
            ->with('success', $result['message'] ?? __('Patrol assignment updated.'));
        if (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function destroy(int $id): RedirectResponse
    {
        if (! auth()->user()->can('manage patrol work')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $ok = $this->assignmentService->deleteForParent($id, parentId());
        if (! $ok) {
            return redirect()->route('patrol-work.assignments.index')->with('error', __('Record not found.'));
        }

        return redirect()->route('patrol-work.assignments.index')->with('success', __('Deleted successfully.'));
    }
}
