<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientUserAssignmentInsertRequest;
use App\Http\Requests\StoreClientUserAssignmentRequest;
use App\Models\ClientLocation;
use App\Models\DutyTime;
use App\Models\User;
use App\Services\ClientUserAssignmentInsertService;
use App\Services\ClientUserAssignmentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ClientUserAssignmentController extends Controller
{
    public function __construct(
        protected ClientUserAssignmentService $service,
        protected ClientUserAssignmentInsertService $clientUserAssignmentInsertService
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $filterUserId = $this->resolvedClientUserAssignmentFilterUserId($request);
        $filters = array_filter([
            'user_id' => $filterUserId,
            'off_from' => $this->parseCuaQueryDate($request->query('off_from')),
            'off_to' => $this->parseCuaQueryDate($request->query('off_to')),
        ], static fn ($v) => $v !== null && $v !== '');

        $assignments = $this->service->paginateIndex(parentId(), $filters);
        $clients = $this->service->getClientsForSelect(parentId())->prepend('', __('Select Client'));
        $duty_times = DutyTime::where('parent_id', parentId())->get()->pluck('title', 'id');
        $duty_times->prepend(__('Select Duty time'), '');

        return view('client_user_assignment.index', compact('assignments', 'clients', 'duty_times'));
    }

    private function resolvedClientUserAssignmentFilterUserId(Request $request): ?int
    {
        $raw = $request->query('user_id');
        if (! is_numeric($raw)) {
            return null;
        }
        $id = (int) $raw;
        if ($id < 1) {
            return null;
        }

        $exists = User::query()
            ->where('parent_id', parentId())
            ->whereKey($id)
            ->exists();

        return $exists ? $id : null;
    }

    private function parseCuaQueryDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    public function create()
    {
        if (!\Auth::user()->can('create client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $users = $this->service->getAssignableUsersForSelect(parentId());
        $clients = $this->service->getClientsForSelect(parentId())->prepend('', __('Select Client'));
        $duty_times = DutyTime::where('parent_id', parentId())->get()->pluck('title', 'id');
        $duty_times->prepend(__('Select Duty time'), '');

        return view('client_user_assignment.create', compact('users', 'clients', 'duty_times'));
    }

    public function store(StoreClientUserAssignmentRequest $request)
    {
        if (!\Auth::user()->can('create client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $result = $this->service->createBulkAssignments(parentId(), $request->validated());
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();

            return redirect()->route('client-user-assignment.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', $first ?: __('Something went wrong.'));
        }

        $count = (int) ($result['created'] ?? 0);
        $message = __('Client user assignment successfully created.');
        if ($count > 1) {
            $message .= ' (' . $count . ')';
        }

        $redirect = redirect()->route('client-user-assignment.index')->with('success', $message);
        if (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function show($client_user_assignment)
    {
        if (!\Auth::user()->can('show client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($client_user_assignment);
        $assignment = $this->service->findForParent(parentId(), $rowId);
        if (!$assignment) {
            return redirect()->route('client-user-assignment.index')->with('error', __('Record not found.'));
        }

        return view('client_user_assignment.show', compact('assignment'));
    }

    public function edit($client_user_assignment)
    {
        if (!\Auth::user()->can('edit client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($client_user_assignment);
        $assignment = $this->service->findForParent(parentId(), $rowId);

        if (!$assignment) {
            return redirect()->route('client-user-assignment.index')->with('error', __('Record not found.'));
        }

        $users = $this->service->getAssignableUsersForSelect(parentId(), (int) $assignment->user_id)
            ->prepend('', __('Select user for assignment'));
        $clients = $this->service->getClientsForSelect(parentId())->prepend('', __('Select Client'));
        $duty_times = DutyTime::where('parent_id', parentId())->get()->pluck('title', 'id');
        $duty_times->prepend(__('Select Duty time'), '');

        $location = ['' => __('Select Location')];
        foreach (ClientLocation::where('parent_id', parentId())->get() as $loc) {
            $location[$loc->id] = $loc->site_name ?: $loc->location;
        }

        return view('client_user_assignment.edit', compact('assignment', 'users', 'clients', 'duty_times', 'location'));
    }

    public function update(Request $request, $client_user_assignment)
    {
        if (!\Auth::user()->can('edit client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($client_user_assignment);

        try {
            $result = $this->service->updateAssignment(parentId(), $rowId, $request->all());
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();

            return redirect()->route('client-user-assignment.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', $first ?: __('Something went wrong.'));
        }

        $redirect = redirect()->route('client-user-assignment.index')
            ->with('success', $result['message'] ?? __('Assignment successfully updated.'));
        if (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function destroy($client_user_assignment)
    {
        if (!\Auth::user()->can('delete client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rowId = (int) decrypt($client_user_assignment);
        $deleted = $this->service->deleteRow(parentId(), $rowId);

        if (!$deleted) {
            return redirect()->route('client-user-assignment.index')->with('error', __('Record not found.'));
        }

        return redirect()->route('client-user-assignment.index')->with('success', __('Assignment successfully deleted.'));
    }

    public function insertStore(StoreClientUserAssignmentInsertRequest $request, $id)
    {
        if (! \Auth::user()->can('edit client user assignment')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validated();
        $payload = [
            'insert_start' => $validated['insert_start'],
            'insert_end' => $validated['insert_end'],
            'client' => $validated['client'],
            'location' => $validated['location'],
            'duty_time' => $validated['duty_time'],
            'notes' => $validated['notes'] ?? null,
        ];

        try {
            $result = $this->clientUserAssignmentInsertService->insert(parentId(), $id, $payload);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $target = $this->safeInternalRedirectUrl(
            $validated['insert_context_url'] ?? null,
            route('client-user-assignment.index')
        );

        $redirect = redirect($target)->with('success', $result['message'] ?? __('Client user assignment insert completed.'));
        if (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    /**
     * MK-03 AC3: Operations marks guard scheduling complete for a client location
     * and notifies Role Marketing via UserNotificationService.
     */
    public function markScheduleComplete(Request $request, $locationId)
    {
        if (
            !\Auth::user()->can('edit client user assignment')
            && !\Auth::user()->can('create client user assignment')
            && !\Auth::user()->can('manage client user assignment')
        ) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $location = ClientLocation::where('parent_id', parentId())->findOrFail((int) $locationId);
        $location->handoff_status = 'op_scheduled';
        $location->op_scheduled_at = now();
        $location->op_scheduled_by = (int) \Auth::id();
        $location->save();

        if (
            class_exists(\App\Services\Marketing\UserNotificationService::class)
            && \Illuminate\Support\Facades\Schema::hasTable('user_notifications')
        ) {
            try {
                $actionUrl = \Illuminate\Support\Facades\Route::has('marketing.handoff.index')
                    ? route('marketing.handoff.index')
                    : route('client-user-assignment.index');

                app(\App\Services\Marketing\UserNotificationService::class)->sendToRole(
                    (int) $location->parent_id,
                    'Marketing',
                    'op_schedule_complete',
                    __('OP schedule completed'),
                    __('Operations completed shift scheduling for site :site.', [
                        'site' => $location->site_name ?: ($location->location ?: ('#' . $location->id)),
                    ]),
                    $actionUrl,
                    ClientLocation::class,
                    (int) $location->id
                );
            } catch (\Throwable $e) {
                \Log::warning('Failed to notify Marketing of OP schedule completion', [
                    'client_location_id' => $location->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('OP schedule marked complete.'),
                'data' => $location->fresh(),
            ]);
        }

        return redirect()->back()->with('success', __('บันทึกการจัดตารางเวรเสร็จสิ้นและแจ้งฝ่ายการตลาดเรียบร้อย'));
    }

    private function safeInternalRedirectUrl(?string $url, string $fallback): string
    {
        if ($url === null || $url === '') {
            return $fallback;
        }
        $base = rtrim((string) config('app.url'), '/');
        if (str_starts_with($url, $base.'/') || $url === $base) {
            return $url;
        }
        if (str_starts_with($url, '/')) {
            return $url;
        }

        return $fallback;
    }
}
