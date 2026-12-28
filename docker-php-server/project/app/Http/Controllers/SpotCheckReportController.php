<?php

namespace App\Http\Controllers;

use App\Exports\SpotCheckCpExport;
use App\Exports\SpotCheckExport;
use App\Http\Requests\UpdateSpotCheckRequest;
use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\SpotCheck;
use App\Models\User;
use Carbon\Carbon;
use App\Services\SpotCheckImportService;
use App\Services\SpotCheckManageService;
use App\Services\SpotCheckReportService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Maatwebsite\Excel\Facades\Excel;

class SpotCheckReportController extends Controller
{
    public function __construct(
        protected SpotCheckReportService $spotCheckReportService,
        protected SpotCheckImportService $spotCheckImportService,
        protected SpotCheckManageService $spotCheckManageService
    ) {
    }

    /**
     * รายงานการตรวจจุด (สำหรับ owner/client ดู) แสดงแบบ grouped by คน
     */
    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage spot check') && !\Auth::user()->can('show spot check')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();

        $filters = ['parent_id' => $pid];

        if (\Auth::user()->type === 'client') {
            $client = Client::where('user_id', \Auth::id())->first();
            if ($client) {
                $filters['location_ids'] = $client->location()->pluck('id')->toArray();
            } else {
                $filters['location_ids'] = [];
            }
        }

        // ไม่ระบุช่วงวัน = โหลดทั้งตาราง (~5 หมื่นแถว) แล้ว timeout — default เป็นวันนี้
        if (! $request->filled('date_from') && ! $request->filled('date_to')) {
            $today = now()->toDateString();
            $request->merge([
                'date_from' => $today,
                'date_to' => $today,
            ]);
        }

        if ($request->filled('date_from')) {
            $filters['date_from'] = $request->date_from;
        }
        if ($request->filled('date_to')) {
            $filters['date_to'] = $request->date_to;
        }
        if ($request->filled('client')) {
            $client = Client::where('user_id', $request->client)->first();
            if ($client) {
                $filters['location_ids'] = $client->location()->pluck('id')->toArray();
            }
        }
        if ($request->filled('guard_id')) {
            $filters['guard_id'] = (int) $request->guard_id;
        }
        if ($request->filled('status')) {
            $filters['status'] = $request->status;
        }

        $groupedAll = $this->spotCheckReportService->getGroupedReport($filters);
        $perPage = (int) config('spot_check.per_page', 15);
        $currentPage = Paginator::resolveCurrentPage();
        $total = $groupedAll->count();
        $items = $groupedAll->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $groupedReport = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url()]
        );

        $siteDaySummariesAll = $this->spotCheckReportService->getSiteDaySummaries($filters);
        $summaryPage = Paginator::resolveCurrentPage('summary_page');
        $summaryTotal = $siteDaySummariesAll->count();
        $summaryItems = $siteDaySummariesAll->slice(($summaryPage - 1) * $perPage, $perPage)->values();
        $siteDaySummaries = new LengthAwarePaginator(
            $summaryItems,
            $summaryTotal,
            $perPage,
            $summaryPage,
            ['path' => $request->url(), 'pageName' => 'summary_page']
        );

        $clients = collect();
        $guards = collect();
        if (!in_array(\Auth::user()->type, ['client'])) {
            $clients = User::where('parent_id', $pid)->where('type', 'client')->orderBy('name')->get(['id', 'name']);
        }
        if (!in_array(\Auth::user()->type, ['security guard'])) {
            $guards = User::where('parent_id', $pid)->where('type', 'security guard')->orderBy('name')->get(['id', 'name']);
        }

        return view('spot_check.index', compact('groupedReport', 'siteDaySummaries', 'clients', 'guards'));
    }

    /**
     * สรุปรายวันตามไซต์ — ไทม์ไลน์ว่าใครตรวจจุดไหน เวลาใด (จัดกลุ่มตามวันที่ปฏิทินที่บันทึก)
     */
    public function siteDayDetail(Request $request)
    {
        if (! \Auth::user()->can('manage spot check') && ! \Auth::user()->can('show spot check')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $clientLocationId = (int) $request->query('client_location_id');
        $date = $request->query('date');
        if ($clientLocationId < 1 || ! $date || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return redirect()->route('spot-check.index')->with('error', __('Invalid parameters.'));
        }

        $pid = parentId();
        $filters = [
            'parent_id' => $pid,
            'date_from' => $date,
            'date_to' => $date,
            'location_ids' => [$clientLocationId],
        ];
        if ($request->filled('status')) {
            $filters['status'] = $request->input('status');
        }

        if (\Auth::user()->type === 'client') {
            $client = Client::where('user_id', \Auth::id())->first();
            $allowed = $client ? $client->location()->pluck('id')->toArray() : [];
            if (! in_array($clientLocationId, $allowed, true)) {
                return redirect()->route('spot-check.index')->with('error', __('Permission Denied.'));
            }
        } else {
            $belongs = Client::where('parent_id', $pid)
                ->whereHas('location', fn ($q) => $q->where('id', $clientLocationId))
                ->exists();
            if (! $belongs) {
                return redirect()->route('spot-check.index')->with('error', __('Record not found.'));
            }
        }

        $location = ClientLocation::query()->find($clientLocationId);
        if (! $location) {
            return redirect()->route('spot-check.index')->with('error', __('Record not found.'));
        }

        $dutyTimeId = $request->has('duty_time_id')
            ? (int) $request->input('duty_time_id')
            : null;

        $timelinePerPage = (int) config('spot_check.timeline_per_page', 15);
        $timelineFilters = $filters;
        if ($dutyTimeId !== null) {
            $timelineFilters['duty_time_id'] = $dutyTimeId;
        }
        $timeline = $this->spotCheckReportService->paginateTimelineForSiteDay($timelineFilters, $timelinePerPage);

        $roundFilters = $filters;
        if ($dutyTimeId !== null) {
            $roundFilters['duty_time_id'] = $dutyTimeId;
        }
        $roundByCheckId = $this->spotCheckReportService->getRoundNumbersBySpotCheckIdForFilters($roundFilters);

        if ($dutyTimeId !== null) {
            $summaryRow = $this->spotCheckReportService->getSiteDaySummaries($filters)->first(
                fn ($r) => (int) ($r['duty_time_id'] ?? -1) === $dutyTimeId
                    && (int) $r['client_location_id'] === $clientLocationId
                    && $r['date'] === $date
            );
        } else {
            $summaryRow = $this->spotCheckReportService->getMergedSiteDaySummaryForSiteDay($filters);
        }
        $dateDisplay = btDate(Carbon::parse($date), 'd/m/Y');

        return view('spot_check.site_day', compact('location', 'date', 'dateDisplay', 'timeline', 'summaryRow', 'filters', 'roundByCheckId', 'dutyTimeId'));
    }

    /**
     * Export รายงานตรวจจุดเป็น Excel
     */
    public function export(Request $request)
    {
        if (!\Auth::user()->can('manage spot check') && !\Auth::user()->can('show spot check')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $filters = ['parent_id' => $pid];

        if (\Auth::user()->type === 'client') {
            $client = Client::where('user_id', \Auth::id())->first();
            $filters['location_ids'] = $client ? $client->location()->pluck('id')->toArray() : [];
        }

        if (! $request->filled('date_from') && ! $request->filled('date_to')) {
            $today = now()->toDateString();
            $request->merge([
                'date_from' => $today,
                'date_to' => $today,
            ]);
        }

        if ($request->filled('date_from')) {
            $filters['date_from'] = $request->date_from;
        }
        if ($request->filled('date_to')) {
            $filters['date_to'] = $request->date_to;
        }
        if ($request->filled('client')) {
            $client = Client::where('user_id', $request->client)->first();
            if ($client) {
                $filters['location_ids'] = $client->location()->pluck('id')->toArray();
            }
        }
        if ($request->filled('guard_id')) {
            $filters['guard_id'] = (int) $request->guard_id;
        }
        if ($request->filled('status')) {
            $filters['status'] = $request->status;
        }

        $request->validate([
            'export_format' => 'nullable|in:default,cp',
        ]);

        $groupedReport = $this->spotCheckReportService->getGroupedReport($filters);
        $dateFrom = $request->date_from ?: now()->format('Y-m-d');
        $dateTo = $request->date_to ?: now()->format('Y-m-d');
        $format = $request->input('export_format', 'default');
        $suffix = $format === 'cp' ? '_cp' : '';
        $filename = 'spot_check_report'.$suffix.'_'.$dateFrom.'_'.$dateTo.'.xlsx';

        $export = $format === 'cp'
            ? new SpotCheckCpExport($groupedReport)
            : new SpotCheckExport($groupedReport);

        return Excel::download(
            $export,
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * นำเข้ารายงานตรวจจุดจาก Excel / CSV / TSV (รูปแบบคอลัมน์ Residence, Checkpoint, วันเวลา)
     */
    public function import(Request $request)
    {
        if (! \Auth::user()->can('manage spot check')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt,xlsx,xls|max:' . fileMaxKb('document'),
            'default_guard_id' => 'nullable|integer|exists:users,id',
            'skip_duplicate_import' => 'nullable|boolean',
        ]);

        $pid = parentId();
        $defaultGuardId = $request->filled('default_guard_id') ? (int) $request->default_guard_id : null;
        if ($defaultGuardId !== null) {
            $validGuard = User::query()
                ->where('id', $defaultGuardId)
                ->where('parent_id', $pid)
                ->where('type', 'security guard')
                ->exists();
            if (! $validGuard) {
                return redirect()->route('spot-check.index')->with('error', __('Invalid default guard.'));
            }
        }

        $result = $this->spotCheckImportService->importFromFile(
            $request->file('import_file'),
            $pid,
            $defaultGuardId,
            $request->boolean('skip_duplicate_import', true)
        );

        if (isset($result['error'])) {
            return redirect()->route('spot-check.index')->with('error', $result['error']);
        }

        return redirect()->route('spot-check.index')->with('spot_check_import_result', $result);
    }

    /**
     * แสดงรายละเอียดการตรวจจุดของคนนั้นในวันนั้น (เปิดหน้าใหม่)
     */
    public function show(Request $request)
    {
        if (!\Auth::user()->can('manage spot check') && !\Auth::user()->can('show spot check')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $guardId = (int) $request->query('guard_id');
        $clientLocationId = (int) $request->query('client_location_id');
        $date = $request->query('date');

        if (!$guardId || !$clientLocationId || !$date) {
            return redirect()->route('spot-check.index')->with('error', __('Invalid parameters.'));
        }

        $pid = parentId();
        $filters = [
            'parent_id' => $pid,
            'date_from' => $date,
            'date_to' => $date,
            'guard_id' => $guardId,
            'location_ids' => [$clientLocationId],
        ];

        if (\Auth::user()->type === 'client') {
            $client = Client::where('user_id', \Auth::id())->first();
            if ($client) {
                $filters['location_ids'] = array_intersect(
                    $filters['location_ids'],
                    $client->location()->pluck('id')->toArray()
                );
            }
            if (empty($filters['location_ids'])) {
                return redirect()->route('spot-check.index')->with('error', __('Permission Denied.'));
            }
        }

        $groupedReport = $this->spotCheckReportService->getGroupedReport($filters);
        $group = $groupedReport->first();

        if (!$group) {
            return redirect()->route('spot-check.index')->with('error', __('Record not found.'));
        }

        return view('spot_check.show', compact('group'));
    }

    public function update(UpdateSpotCheckRequest $request, $id)
    {
        try {
            $plainId = (int) decrypt($id);
        } catch (\Throwable) {
            return redirect()->back()->with('error', __('Invalid parameters.'));
        }

        $this->spotCheckManageService->updateSpotCheck($plainId, parentId(), $request->validated());

        return redirect()->back()->with('success', __('Spot check updated successfully.'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('manage spot check')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $spotCheck = SpotCheck::where('id', $id)->where('parent_id', parentId())->firstOrFail();
        $spotCheck->delete();

        return redirect()->route('spot-check.index')->with('success', __('Spot check deleted successfully.'));
    }
}
