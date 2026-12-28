<?php

namespace App\Http\Controllers;

use App\Exports\SchedulingImportTemplateExport;
use App\Http\Requests\StoreSchedulingInsertRequest;
use App\Http\Requests\StoreSchedulingRequest;
use App\Models\ClientLocation;
use App\Models\DutyTime;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\SchedulingCreationService;
use App\Services\SchedulingDeletionService;
use App\Services\SchedulingImportService;
use App\Services\SchedulingInsertService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SchedulingController extends Controller
{
    public function __construct(
        private SchedulingImportService $schedulingImportService,
        private SchedulingCreationService $schedulingCreationService,
        private SchedulingInsertService $schedulingInsertService,
        private SchedulingDeletionService $schedulingDeletionService
    ) {
    }

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage scheduling')) {

            $schedulings_query = DB::table('schedulings')->select('schedulings.*', 'user_clients.name as client_name', 'user_guards.name as guard_name', 'client_locations.location as location', 'duty_times.title as duty_name')
                ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
                ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
                ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
                ->leftJoin('client_locations', 'schedulings.location', '=', 'client_locations.id')
                ->where('schedulings.parent_id', parentId());
            if (auth()->user()->type == 'client') {
                $schedulings_query->Where('schedulings.client', auth()->user()->id);
            }
            if (auth()->user()->type == 'security guard') {
                $schedulings_query->Where('schedulings.guard_id', auth()->user()->id);
            }
            $this->applySchedulingListFilters($schedulings_query, $request);
            $schedulings = $schedulings_query->orderBy('schedulings.id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            $lookups = $this->schedulingInsertFormLookups();
            $filterLookups = $this->schedulingFilterLookups();

            return view('scheduling.index', array_merge(compact('schedulings'), $lookups, $filterLookups));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $schedulings_query
     */
    private function applySchedulingListFilters($schedulings_query, Request $request): void
    {
        if (auth()->user()->type !== 'security guard') {
            $guardFilterId = $this->resolvedSchedulingGuardFilterId($request);
            if ($guardFilterId !== null) {
                $schedulings_query->where('schedulings.guard_id', $guardFilterId);
            }
        }
        if (auth()->user()->type !== 'client') {
            $clientFilterId = $this->resolvedSchedulingClientFilterId($request);
            if ($clientFilterId !== null) {
                $schedulings_query->where('schedulings.client', $clientFilterId);
            }
        }
        $dutyFilterId = $this->resolvedSchedulingDutyFilterId($request);
        if ($dutyFilterId !== null) {
            $schedulings_query->where('schedulings.duty_time', $dutyFilterId);
        }
        [$offFrom, $offTo] = $this->resolvedSchedulingDayOffDateRange($request);
        if ($offFrom !== null && $offTo !== null) {
            $schedulings_query
                ->where('schedulings.start_date', '<=', $offTo)
                ->where('schedulings.end_date', '>=', $offFrom);
        } elseif ($offFrom !== null) {
            $schedulings_query->where('schedulings.end_date', '>=', $offFrom);
        } elseif ($offTo !== null) {
            $schedulings_query->where('schedulings.start_date', '<=', $offTo);
        }
    }

    /**
     * @return array{filterGuards: \Illuminate\Support\Collection, filterClients: \Illuminate\Support\Collection}
     */
    private function schedulingFilterLookups(): array
    {
        $pid = parentId();
        $filterGuards = collect();
        $filterClients = collect();
        if (auth()->user()->type !== 'security guard') {
            $filterGuards = User::query()
                ->where('parent_id', $pid)
                ->where('type', 'security guard')
                ->whereHas('guards')
                ->orderBy('name')
                ->get(['id', 'name']);
        }
        if (auth()->user()->type !== 'client') {
            $filterClients = User::query()
                ->where('parent_id', $pid)
                ->where('type', 'client')
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        return compact('filterGuards', 'filterClients');
    }

    /**
     * GET scheduling.index — กรองรปภ. (เฉพาะผู้ใช้ที่ไม่ใช่ลูกค้า/รปภ. เข้าดูเอง)
     */
    private function resolvedSchedulingGuardFilterId(Request $request): ?int
    {
        $raw = $request->query('guard_id');
        if (! is_numeric($raw)) {
            return null;
        }
        $id = (int) $raw;
        if ($id < 1) {
            return null;
        }

        $exists = User::query()
            ->where('parent_id', parentId())
            ->where('type', 'security guard')
            ->whereHas('guards')
            ->whereKey($id)
            ->exists();

        return $exists ? $id : null;
    }

    private function resolvedSchedulingClientFilterId(Request $request): ?int
    {
        $raw = $request->query('client_id');
        if (! is_numeric($raw)) {
            return null;
        }
        $id = (int) $raw;
        if ($id < 1) {
            return null;
        }

        $exists = User::query()
            ->where('parent_id', parentId())
            ->where('type', 'client')
            ->whereKey($id)
            ->exists();

        return $exists ? $id : null;
    }

    private function resolvedSchedulingDutyFilterId(Request $request): ?int
    {
        $raw = $request->query('duty_time');
        if (! is_numeric($raw)) {
            return null;
        }
        $id = (int) $raw;
        if ($id < 1) {
            return null;
        }

        $exists = DutyTime::query()
            ->where('parent_id', parentId())
            ->whereKey($id)
            ->exists();

        return $exists ? $id : null;
    }

    /**
     * @return array{0: ?string, 1: ?string} [Y-m-d, Y-m-d]
     */
    private function resolvedSchedulingDayOffDateRange(Request $request): array
    {
        $from = $this->parseQueryDate($request->query('off_from'));
        $to = $this->parseQueryDate($request->query('off_to'));

        return [$from, $to];
    }

    private function parseQueryDate(mixed $value): ?string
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

    public function importTemplate()
    {
        if (! \Auth::user()->can('create scheduling')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return Excel::download(new SchedulingImportTemplateExport(), 'scheduling_import_template.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }

    public function import(Request $request)
    {
        if (! \Auth::user()->can('create scheduling')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:' . fileMaxKb('upload'),
        ]);

        $path = $request->file('import_file')->getRealPath();
        $extension = strtolower($request->file('import_file')->getClientOriginalExtension());

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $dataSheet = null;
            foreach ($spreadsheet->getAllSheets() as $s) {
                if ($s->getSheetState() === Worksheet::SHEETSTATE_HIDDEN) {
                    continue;
                }
                $firstRow = $s->rangeToArray('A1:' . $s->getHighestColumn() . '1', null, true, true, false)[0] ?? [];
                $hasGuard = in_array('อีเมลรปภ.', $firstRow, true)
                    || in_array('guard_email', $firstRow, true)
                    || in_array('รปภ.', $firstRow, true)
                    || in_array('รปภ. (อีเมลหรือเบอร์โทร)', $firstRow, true)
                    || in_array('รปภ. (อีเมลหรือเบอร์)', $firstRow, true)
                    || $this->schedulingImportHeaderMatches($firstRow, 'รปภ.', ['อีเมล', 'เบอร์']);
                $hasClient = in_array('อีเมลลูกค้า', $firstRow, true)
                    || in_array('client_email', $firstRow, true)
                    || in_array('ลูกค้า', $firstRow, true)
                    || in_array('ลูกค้า (อีเมลหรือเบอร์โทร)', $firstRow, true)
                    || in_array('ลูกค้า (อีเมลหรือเบอร์)', $firstRow, true)
                    || $this->schedulingImportHeaderMatches($firstRow, 'ลูกค้า', ['อีเมล', 'เบอร์']);
                $hasDuty = in_array('ชื่อกะ', $firstRow, true) || in_array('duty_title', $firstRow, true);
                if ($hasGuard && $hasClient && $hasDuty) {
                    $dataSheet = $s;
                    break;
                }
            }
            $sheet = $dataSheet ?? $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
        } else {
            $rows = array_map('str_getcsv', file($path));
        }

        $result = $this->schedulingImportService->importFromRows($rows, parentId());

        $message = 'นำเข้าตารางงานสำเร็จ ' . (int) $result['imported'] . ' รายการ';
        if (($result['skipped'] ?? 0) > 0) {
            $message .= ' (ข้าม ' . (int) $result['skipped'] . ' แถว)';
        }
        if (! empty($result['errors'])) {
            $message .= ' — ' . implode(' ', array_slice($result['errors'], 0, 10));
        }

        if ((int) ($result['imported'] ?? 0) === 0 && ! empty($result['errors'])) {
            return redirect()->back()->with('error', $message);
        }

        return redirect()->route('scheduling.index')->with('success', $message);
    }

    public function create()
    {
        if (\Auth::user()->can('create scheduling')) {
            $clients = User::where('parent_id', parentId())->where('type', 'client')->get()->pluck('name', 'id');
            $clients->prepend(__('Select Client'), '');
            $guards = $this->guardsForSchedulingSelect();
            $duty_times = DutyTime::where('parent_id', parentId())->get()->pluck('title', 'id');
            $duty_times->prepend(__('Select Duty time'), '');
            return view('scheduling.create', compact('clients', 'guards', 'duty_times'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function store(StoreSchedulingRequest $request)
    {
        if (! \Auth::user()->can('create scheduling')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validated();
        $notes = $validated['notes'] ?? null;
        if ($notes === '') {
            $notes = null;
        }

        $result = $this->schedulingCreationService->createBulk(
            $validated['guard_ids'],
            $validated['start_date'],
            $validated['end_date'],
            (int) $validated['client'],
            (int) $validated['location'],
            (int) $validated['duty_time'],
            $notes,
            parentId()
        );

        if (! ($result['success'] ?? false)) {
            return redirect()->back()->with('error', $result['error'] ?? __('Permission Denied.'));
        }

        $redirect = redirect()->route('scheduling.index')->with('success', $result['message'] ?? '');
        if (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }


    public function show(Scheduling $scheduling)
    {
        //
    }


    public function edit($id)
    {
        if (\Auth::user()->can('edit scheduling')) {
            $id = decrypt($id);
            $scheduling = Scheduling::findOrFail($id);
            $clients = User::where('parent_id', parentId())->where('type', 'client')->get()->pluck('name', 'id');
            $clients->prepend(__('Select Client'), '');
            $guards = $this->guardsForSchedulingSelect((int) $scheduling->guard_id);
            $guards->prepend(__('Select Guard'), '');
            $duty_times = DutyTime::where('parent_id', parentId())->get()->pluck('title', 'id');
            $duty_times->prepend(__('Select Duty time'), '');
            $location = ['' => __('Select Location')];
            $clientUser = User::find($scheduling->client);
            if ($clientUser && $clientUser->clients) {
                foreach ($clientUser->clients->location ?? collect() as $loc) {
                    $location[$loc->id] = $loc->site_name ?: $loc->location;
                }
            }
            $currentLocId = (int) ($scheduling->location ?? 0);
            if ($currentLocId > 0 && ! array_key_exists($currentLocId, $location)) {
                $orphan = ClientLocation::find($currentLocId);
                if ($orphan) {
                    $location[$orphan->id] = $orphan->site_name ?: $orphan->location;
                }
            }

            return view('scheduling.edit', compact('scheduling', 'clients', 'guards', 'duty_times', 'location'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit scheduling')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'guard_id' => 'required',
                    'start_date' => 'required',
                    'end_date' => 'required',
                    'client' => 'required',
                    'location' => 'required',
                    'duty_time' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);
            $scheduling = Scheduling::findOrFail($id);

            $notes = $request->notes;
            if (is_string($notes) && trim($notes) === '') {
                $notes = null;
            }

            $result = $this->schedulingCreationService->updateWithDayOffSplit(
                parentId(),
                $scheduling,
                (int) $request->guard_id,
                $request->start_date,
                $request->end_date,
                (int) $request->client,
                (int) $request->location,
                (int) $request->duty_time,
                $notes
            );

            if (! ($result['success'] ?? false)) {
                return redirect()->back()->with('error', $result['error'] ?? __('Permission Denied.'));
            }

            $redirect = redirect()->route('scheduling.index')->with('success', $result['message'] ?? __('Scheduling successfully updated.'));
            if (! empty($result['warning'])) {
                $redirect->with('warning', $result['warning']);
            }

            return $redirect;
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete scheduling')) {
            $id = decrypt($id);
            $scheduling = Scheduling::findOrFail($id);

            $scheduling->delete();
            return redirect()->route('scheduling.index')->with('success', __('Scheduling successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function bulkDestroy(Request $request)
    {
        if (! \Auth::user()->can('delete scheduling')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        try {
            $deleted = $this->schedulingDeletionService->bulkDelete(
                $request->input('ids', []),
                parentId()
            );
        } catch (\Throwable) {
            return redirect()->back()->with('error', __('Something went wrong.'));
        }

        if ($deleted === 0) {
            return redirect()->back()->with('error', __('ไม่พบรายการที่เลือกสำหรับลบ'));
        }

        return redirect()->back()->with('success', __('ลบตารางงานแล้ว :count รายการ', ['count' => $deleted]));
    }


    public function clientLocation(Request $request)
    {
        $client = User::find($request->value);
        $location = [];
        if ($client && $client->clients) {
            $locations = $client->clients->location ?? collect();
            foreach ($locations as $key => $value) {
                $location[$value->id] = $value->site_name ?: $value->location;
            }
        }
        $response = [
            'status' => true,
            'location' => $location,
        ];
        return response()->json($response);
    }
    public function todayScheduling(Request $request)
    {
        if (\Auth::user()->can('manage scheduling')) {
            $schedulings_query = DB::table('schedulings')->select('schedulings.*', 'user_clients.name as client_name', 'user_guards.name as guard_name', 'client_locations.location as location', 'duty_times.title as duty_name')
                ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
                ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
                ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
                ->leftJoin('client_locations', 'schedulings.location', '=', 'client_locations.id')
                ->where('schedulings.parent_id', parentId())
                ->where('schedulings.start_date', '<=', Carbon::now()->toDateString())
                ->where('schedulings.end_date', '>=', Carbon::now()->toDateString());
            if (auth()->user()->type == 'client') {
                $schedulings_query->Where('schedulings.client', auth()->user()->id);
            }
            if (auth()->user()->type == 'security guard') {
                $schedulings_query->Where('schedulings.guard_id', auth()->user()->id);
            }
            $this->applySchedulingListFilters($schedulings_query, $request);
            $schedulings = $schedulings_query
                ->orderBy('schedulings.id', 'desc')
                ->paginate(datatableListPerPage())
                ->withQueryString();
            $lookups = $this->schedulingInsertFormLookups();
            $filterLookups = $this->schedulingFilterLookups();

            return view('scheduling.index', array_merge(compact('schedulings'), $lookups, $filterLookups));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function insertStore(StoreSchedulingInsertRequest $request, $id)
    {
        if (! \Auth::user()->can('edit scheduling')) {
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
            $result = $this->schedulingInsertService->insert(parentId(), $id, $payload);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $target = $this->safeInternalRedirectUrl(
            $validated['insert_context_url'] ?? null,
            route('scheduling.index')
        );

        $redirect = redirect($target)->with('success', $result['message'] ?? __('Scheduling insert completed.'));
        if (! empty($result['warning'])) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    /**
     * @return array{clients: \Illuminate\Support\Collection, duty_times: \Illuminate\Support\Collection}
     */
    private function schedulingInsertFormLookups(): array
    {
        $clients = User::where('parent_id', parentId())->where('type', 'client')->get()->pluck('name', 'id');
        $clients->prepend(__('Select Client'), '');
        $duty_times = DutyTime::where('parent_id', parentId())->get()->pluck('title', 'id');
        $duty_times->prepend(__('Select Duty time'), '');

        return compact('clients', 'duty_times');
    }

    /**
     * รายชื่อ รปภ. สำหรับเลือกในตารางงาน — เฉพาะผู้ที่มีโปรไฟล์ guards (สอดคล้องหน้ารายชื่อเจ้าหน้าที่)
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function guardsForSchedulingSelect(?int $alwaysIncludeUserId = null): \Illuminate\Support\Collection
    {
        $parentId = parentId();
        $users = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'security guard')
            ->whereHas('guards')
            ->with('guards:id,user_id,guard_id')
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($alwaysIncludeUserId !== null && $alwaysIncludeUserId > 0 && ! $users->contains('id', $alwaysIncludeUserId)) {
            $legacy = User::query()
                ->whereKey($alwaysIncludeUserId)
                ->where('parent_id', $parentId)
                ->where('type', 'security guard')
                ->with('guards:id,user_id,guard_id')
                ->first(['id', 'name']);
            if ($legacy) {
                $users->push($legacy);
            }
        }

        return $users->mapWithKeys(function (User $user): array {
            $label = (string) $user->name;
            $employeeCode = $user->guards?->guard_id;
            if ($employeeCode !== null && $employeeCode !== '') {
                $label .= ' ('.formatGuardNumber($employeeCode).')';
            }

            return [(int) $user->id => $label];
        });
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

    /**
     * @param  array<int, mixed>  $firstRow
     * @param  array<int, string>  $needAnySubstring
     */
    private function schedulingImportHeaderMatches(array $firstRow, string $mustContain, array $needAnySubstring): bool
    {
        foreach ($firstRow as $cell) {
            $c = trim((string) ($cell ?? ''));
            if ($c === '') {
                continue;
            }
            if (! str_contains($c, $mustContain)) {
                continue;
            }
            foreach ($needAnySubstring as $needle) {
                if (str_contains($c, $needle)) {
                    return true;
                }
            }
        }

        return false;
    }
}
