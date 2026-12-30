<?php

namespace App\Http\Controllers;

use App\Models\ContractUser;
use App\Models\DailyIncidentReport;
use App\Models\Incident;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\DailyIncidentReportSignatureImageService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DailyIncidentReportController extends Controller
{
    public function __construct(
        protected DailyIncidentReportSignatureImageService $dailyIncidentReportSignatureImageService
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('manage daily incident report') && !\Auth::user()->can('create daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $query = DailyIncidentReport::with(['entries', 'guardUser:id,name'])
            ->where('parent_id', parentId());

        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            $query->where('guard_id', \Auth::user()->id);
        }

        $reports = $query->orderBy('report_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('daily-incident-report.index', compact('reports'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $guards = User::where('parent_id', parentId())
            ->whereIn('type', ['security guard', 'security_guard'])
            ->orderBy('name')
            ->get(['id', 'name']);

        $guardId = in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])
            ? \Auth::user()->id
            : ($guards->first()?->id);
        $guardInfo = $guardId ? $this->fetchGuardDetails($guardId) : ['unit_name' => '', 'position' => ''];

        $reportDate = old('report_date', date('Y-m-d'));
        $incidentEntries = $this->fetchIncidentEntriesForGuard($guardId, $reportDate);

        return view('daily-incident-report.create', compact('guards', 'guardInfo', 'incidentEntries'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), array_merge([
            'guard_id' => $this->companyGuardRule(),
            'report_date' => 'required|date',
            'unit_name' => 'required|string|max:255',
            'recipient' => 'nullable|string|max:255',
            'reporter_name' => 'required|string|max:255',
            'reporter_position' => 'nullable|string|max:255',
            'duty_start_time' => 'required|string|max:50',
            'duty_end_time' => 'required|string|max:50',
        ], $this->inlineSignatureRules()), ['guard_id.exists' => __('Guard not found.')]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $guardId = $request->guard_id;
        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            $guardId = \Auth::user()->id;
        }

        $report = DailyIncidentReport::create([
            'parent_id' => parentId(),
            'guard_id' => $guardId,
            'report_date' => $request->report_date,
            'unit_name' => $request->unit_name,
            'recipient' => $request->recipient,
            'reporter_name' => $request->reporter_name,
            'reporter_position' => $request->reporter_position,
            'duty_start_time' => $request->duty_start_time,
            'duty_end_time' => $request->duty_end_time,
            'staff_names' => array_values(array_filter($request->staff_names ?? [])),
        ]);

        $this->saveEntries($report, $request);

        try {
            $this->dailyIncidentReportSignatureImageService->syncInlineSignatures($report, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->dailyIncidentReportSignatureImageService->discardSignedAttachmentFile($report->fresh());

        return redirect()->route('daily-incident-report.show', encrypt($report->id))
            ->with('success', __('บันทึกรายงานเหตุการณ์ประจำวันสำเร็จ'));
    }

    public function show($id)
    {
        $report = DailyIncidentReport::with(['entries', 'guardUser:id,name'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            if ($report->guard_id !== \Auth::user()->id) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
        } elseif (!\Auth::user()->can('manage daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('daily-incident-report.show', compact('report'));
    }

    public function edit($id)
    {
        $report = DailyIncidentReport::with('entries')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            if ($report->guard_id !== \Auth::user()->id) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
        } elseif (!\Auth::user()->can('edit daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $guards = User::where('parent_id', parentId())
            ->whereIn('type', ['security guard', 'security_guard'])
            ->orderBy('name')
            ->get(['id', 'name']);

        $guardInfo = $report->guard_id ? $this->fetchGuardDetails((int) $report->guard_id) : ['unit_name' => '', 'position' => ''];

        return view('daily-incident-report.edit', compact('report', 'guards', 'guardInfo'));
    }

    public function update(Request $request, $id)
    {
        $report = DailyIncidentReport::where('parent_id', parentId())->findOrFail(decrypt($id));

        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            if ($report->guard_id !== \Auth::user()->id) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
        } elseif (!\Auth::user()->can('edit daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), array_merge([
            'guard_id' => $this->companyGuardRule(),
            'report_date' => 'required|date',
            'unit_name' => 'required|string|max:255',
            'recipient' => 'nullable|string|max:255',
            'reporter_name' => 'required|string|max:255',
            'reporter_position' => 'nullable|string|max:255',
            'duty_start_time' => 'required|string|max:50',
            'duty_end_time' => 'required|string|max:50',
        ], $this->inlineSignatureRules()), ['guard_id.exists' => __('Guard not found.')]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $guardId = $request->guard_id;
        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            $guardId = \Auth::user()->id;
        }

        $report->update([
            'guard_id' => $guardId,
            'report_date' => $request->report_date,
            'unit_name' => $request->unit_name,
            'recipient' => $request->recipient,
            'reporter_name' => $request->reporter_name,
            'reporter_position' => $request->reporter_position,
            'duty_start_time' => $request->duty_start_time,
            'duty_end_time' => $request->duty_end_time,
            'staff_names' => array_values(array_filter($request->staff_names ?? [])),
        ]);

        $this->saveEntries($report, $request);

        try {
            $this->dailyIncidentReportSignatureImageService->syncInlineSignatures($report, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->dailyIncidentReportSignatureImageService->discardSignedAttachmentFile($report->fresh());

        return redirect()->route('daily-incident-report.show', encrypt($report->id))
            ->with('success', __('บันทึกรายงานเหตุการณ์ประจำวันสำเร็จ'));
    }

    public function destroy($id)
    {
        $report = DailyIncidentReport::where('parent_id', parentId())->findOrFail(decrypt($id));

        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            if ($report->guard_id !== \Auth::user()->id) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
        } elseif (!\Auth::user()->can('delete daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->dailyIncidentReportSignatureImageService->deleteAllStoredFiles($report);
        $report->delete();

        return redirect()->route('daily-incident-report.index')
            ->with('success', __('ลบรายงานเหตุการณ์ประจำวันสำเร็จ'));
    }

    public function print($id)
    {
        $report = DailyIncidentReport::with(['entries', 'guardUser:id,name'])
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        if (\Auth::user()->type === 'security guard' || \Auth::user()->type === 'security_guard') {
            if ($report->guard_id !== \Auth::user()->id) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
        } elseif (!\Auth::user()->can('manage daily incident report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('daily-incident-report.print', compact('report'));
    }

    public function guardDetails($guardId)
    {
        if (!\Auth::user()->can('manage daily incident report') && !\Auth::user()->can('create daily incident report')) {
            return response()->json(['error' => true], 403);
        }
        return response()->json($this->fetchGuardDetails((int) $guardId));
    }

    public function incidentEntries(Request $request)
    {
        if (!\Auth::user()->can('manage daily incident report') && !\Auth::user()->can('create daily incident report')) {
            return response()->json(['error' => true], 403);
        }
        $guardId = (int) $request->input('guard_id');
        $reportDate = $request->input('report_date');
        if (!$guardId || !$reportDate) {
            return response()->json(['entries' => []]);
        }
        $guardId = in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])
            ? \Auth::user()->id
            : $guardId;
        return response()->json(['entries' => $this->fetchIncidentEntriesForGuard($guardId, $reportDate)]);
    }

    private function fetchIncidentEntriesForGuard(?int $guardId, ?string $reportDate): array
    {
        if (!$guardId || !$reportDate) {
            return [];
        }
        $incidents = Incident::where('guard_id', $guardId)
            ->where('parent_id', parentId())
            ->whereDate('date_time', $reportDate)
            ->orderBy('date_time')
            ->get();

        return $incidents->map(function ($inc) {
            $dt = $inc->date_time ? Carbon::parse($inc->date_time) : null;
            $parts = array_filter([
                $inc->incident_occurred_reason,
                $inc->incident_occurred_place,
                $inc->injury_or_damage_note,
            ]);
            $desc = trim(implode(' ', $parts));
            return [
                'incident_date' => $dt?->format('Y-m-d'),
                'incident_time' => $dt?->format('H:i'),
                'description' => $desc ?: '-',
            ];
        })->toArray();
    }

    private function fetchGuardDetails(int $guardId): array
    {
        $user = User::inCurrentCompany()->with(['guards.types'])->find($guardId);
        $contractUser = ContractUser::where('user_id', $guardId)
            ->where('parent_id', parentId())
            ->orderByDesc('id')
            ->first();
        $position = $user?->guards?->types?->name ?? $contractUser?->position_label ?? '';
        $unitName = $contractUser?->unit_name ?? null;
        if (empty($unitName) && in_array($user?->type ?? '', ['security guard', 'security_guard'])) {
            $sched = Scheduling::where('guard_id', $guardId)
                ->where('end_date', '>=', now()->toDateString())
                ->with('clients')
                ->latest()
                ->first();
            $unitName = $sched?->clients?->name ?? '';
        }
        return [
            'unit_name' => $unitName ?? '',
            'position' => $position ?? '',
        ];
    }

    private function saveEntries(DailyIncidentReport $report, Request $request)
    {
        $report->entries()->delete();
        $items = $request->input('entries', []);

        foreach ($items as $i => $row) {
            if (empty($row['incident_date']) && empty($row['incident_time']) && empty($row['description'] ?? '')) {
                continue;
            }
            $report->entries()->create([
                'sort_order' => $i + 1,
                'incident_date' => $row['incident_date'] ?? null,
                'incident_time' => $row['incident_time'] ?? null,
                'description' => $row['description'] ?? null,
            ]);
        }
    }

    /**
     * หน้ารายงานแสดงชื่อ รปภ. ตาม guard_id จึงต้องเป็นคนของบริษัทนี้
     *
     * @return list<mixed>
     */
    private function companyGuardRule(): array
    {
        return ['nullable', 'integer', Rule::exists('users', 'id')->where('parent_id', parentId())];
    }

    /**
     * @return array<string, string>
     */
    private function inlineSignatureRules(): array
    {
        return [
            'signature_team_leader' => 'nullable|string|max:750000',
            'signature_employer_manager' => 'nullable|string|max:750000',
            'signature_duty_sender' => 'nullable|string|max:750000',
            'signature_duty_receiver' => 'nullable|string|max:750000',
            'signature_clear_team_leader' => 'nullable|in:0,1',
            'signature_clear_employer_manager' => 'nullable|in:0,1',
            'signature_clear_duty_sender' => 'nullable|in:0,1',
            'signature_clear_duty_receiver' => 'nullable|in:0,1',
        ];
    }
}
