<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Repositories\PatrolWorkRepository;
use App\Services\PatrolUserProfileService;
use App\Services\PatrolWorkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatrolUserHistoryController extends Controller
{
    public function __construct(
        protected PatrolWorkService $patrolWorkService,
        protected PatrolUserProfileService $patrolUserProfileService,
        protected PatrolWorkRepository $patrolWorkRepository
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

    private function canViewPatrolUserHistory(): bool
    {
        $user = auth()->user();

        return $user->can('manage patrol work')
            || $user->can('show patrol work')
            || $user->can('manage user');
    }

    private function canViewUserProfile(): bool
    {
        $user = auth()->user();

        return $user->can('manage user')
            || $user->can('show user')
            || $user->can('manage patrol work')
            || $user->can('show patrol work');
    }

    private function findStaffUserForProfile(int $userId): User
    {
        return User::query()
            ->where('id', $userId)
            ->where('parent_id', parentId())
            ->whereNotIn('type', ['client', 'security guard'])
            ->with(['roles', 'patrolUserProfile'])
            ->firstOrFail();
    }

    private function canEditPatrolUserProfile(): bool
    {
        $user = auth()->user();

        return $user->can('edit user') || $user->can('manage user');
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (! $this->canViewPatrolUserHistory()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($this->isRestrictedPatrolUser()) {
            return redirect()->route('patrol-user-history.show', (int) auth()->id());
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
        ]);

        $perPage = max(1, (int) config('patrol.list_per_page', 10));
        $data = $this->patrolWorkService->buildPatrolUserHistoryIndex(
            parentId(),
            $validated['search'] ?? null,
            $perPage
        );

        return view('patrol-user-history.index', $data);
    }

    public function show(Request $request, int $userId): View|RedirectResponse
    {
        if (! $this->canViewPatrolUserHistory()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($this->isRestrictedPatrolUser() && $userId !== (int) auth()->id()) {
            return redirect()->route('patrol-user-history.show', (int) auth()->id())
                ->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $perPage = max(1, (int) config('patrol.list_per_page', 10));
        $data = $this->patrolWorkService->buildPatrolUserHistoryShow(
            parentId(),
            $userId,
            $validated,
            $perPage
        );

        if ($data === null) {
            return redirect()->route('patrol-user-history.index')->with('error', __('Record not found.'));
        }

        return view('patrol-user-history.show', $data);
    }

    public function profileModal(int $userId): View|RedirectResponse
    {
        if (! $this->canViewUserProfile()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if ($this->isRestrictedPatrolUser() && $userId !== (int) auth()->id()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $user = $this->findStaffUserForProfile($userId);
        $isPatrolUser = $this->patrolWorkService->isPatrolRoleUserForParent(parentId(), $userId);

        $profile = $this->patrolUserProfileService->getOrCreate((int) $user->id, parentId());
        $display = $this->patrolUserProfileService->resolveProfileDisplay($user, parentId(), $profile);
        $stats = $isPatrolUser
            ? $this->patrolWorkRepository->visitStatsForUserIds(parentId(), [$userId])->get($userId)
            : null;
        $recentVisits = $isPatrolUser
            ? $this->patrolWorkRepository->paginateDaySummariesForParent(parentId(), ['user_id' => $userId], 5)
            : null;
        $canEdit = $this->canEditPatrolUserProfile();

        return view('patrol-user-history.profile-modal', compact(
            'user',
            'profile',
            'display',
            'stats',
            'recentVisits',
            'canEdit',
            'isPatrolUser'
        ));
    }

    public function updateProfile(Request $request, int $userId): RedirectResponse
    {
        if (! $this->canEditPatrolUserProfile()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->findStaffUserForProfile($userId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'date_of_birth' => ['nullable', 'date'],
            'work_start_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:2000'],
            'personal_history' => ['nullable', 'string', 'max:20000'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . fileMaxKb('upload')],
            'other_documents' => ['nullable', 'array'],
            'other_documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:' . fileMaxKb('upload')],
            'delete_other_documents' => ['nullable', 'array'],
            'delete_other_documents.*' => ['integer', 'min:0'],
            'return_to' => ['nullable', 'string', 'in:users,patrol-history'],
        ]);

        $user = User::query()
            ->where('id', $userId)
            ->where('parent_id', parentId())
            ->firstOrFail();

        $this->patrolUserProfileService->updateProfile(
            $user,
            parentId(),
            $validated,
            [
                'document' => $request->file('document'),
                'other_documents' => $request->file('other_documents', []),
            ]
        );

        $redirect = ($validated['return_to'] ?? '') === 'users'
            ? route('users.index')
            : route('patrol-user-history.show', $userId);

        return redirect($redirect)->with('success', __('User profile updated successfully.'));
    }

    public function showAttachment(int $userId, string $filename): StreamedResponse|RedirectResponse
    {
        if (! $this->canViewUserProfile()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $user = $this->findStaffUserForProfile($userId);
        $filename = basename($filename);

        if (! $this->patrolUserProfileService->userCanAccessAttachment($user, parentId(), $filename)) {
            abort(404);
        }

        $path = $this->patrolUserProfileService->resolveStoredAttachmentPath($filename);
        if ($path === null) {
            abort(404);
        }

        return Storage::disk('public')->response($path, $filename);
    }
}
