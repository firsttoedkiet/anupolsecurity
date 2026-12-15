<?php

namespace App\Http\Controllers;

use App\Models\EmployerMeetingReport;
use App\Services\EmployerMeetingReportSignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EmployerMeetingReportController extends Controller
{
    public function __construct(
        protected EmployerMeetingReportSignatureImageService $employerMeetingReportSignatureImageService
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('manage employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $reports = EmployerMeetingReport::with('items')
            ->where('parent_id', parentId())
            ->orderBy('meeting_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('employer-meeting-report.index', compact('reports'));
    }

    public function create()
    {
        if (!\Auth::user()->can('create employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('employer-meeting-report.create');
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $validator = \Validator::make($request->all(), array_merge([
            'department' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'meeting_time' => 'required|string|max:50',
        ], $this->inlineSignatureRules()));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $report = EmployerMeetingReport::create([
            'parent_id' => parentId(),
            'department' => $request->department,
            'meeting_date' => $request->meeting_date,
            'meeting_time' => $request->meeting_time,
            'employer_attendees' => array_values(array_filter($request->employer_attendees ?? [])),
            'contractor_attendees' => array_values(array_filter($request->contractor_attendees ?? [])),
            'contractor_requests' => $request->contractor_requests,
            'prev_followup_day' => $request->prev_followup_day ?: null,
            'prev_followup_month' => $request->prev_followup_month ?: null,
            'prev_followup_year' => $request->prev_followup_year ?: null,
            'prev_followup' => $request->prev_followup,
        ]);

        $this->saveItems($report, $request);

        try {
            $this->employerMeetingReportSignatureImageService->syncInlineSignatures($report, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->employerMeetingReportSignatureImageService->discardSignedAttachmentFile($report->fresh());

        return redirect()->route('employer-meeting-report.show', encrypt($report->id))
            ->with('success', __('บันทึกรายงานการพบผู้ว่าจ้างสำเร็จ'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $report = EmployerMeetingReport::with('items')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        return view('employer-meeting-report.show', compact('report'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $report = EmployerMeetingReport::with('items')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        return view('employer-meeting-report.edit', compact('report'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $report = EmployerMeetingReport::where('parent_id', parentId())->findOrFail(decrypt($id));
        $validator = \Validator::make($request->all(), array_merge([
            'department' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'meeting_time' => 'required|string|max:50',
        ], $this->inlineSignatureRules()));
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $report->update([
            'department' => $request->department,
            'meeting_date' => $request->meeting_date,
            'meeting_time' => $request->meeting_time,
            'employer_attendees' => array_values(array_filter($request->employer_attendees ?? [])),
            'contractor_attendees' => array_values(array_filter($request->contractor_attendees ?? [])),
            'contractor_requests' => $request->contractor_requests,
            'prev_followup_day' => $request->prev_followup_day ?: null,
            'prev_followup_month' => $request->prev_followup_month ?: null,
            'prev_followup_year' => $request->prev_followup_year ?: null,
            'prev_followup' => $request->prev_followup,
        ]);

        $this->saveItems($report, $request);

        try {
            $this->employerMeetingReportSignatureImageService->syncInlineSignatures($report, $request);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first('signature') ?? __('ข้อมูลลายเซ็นไม่ถูกต้อง'))->withInput();
        }
        $this->employerMeetingReportSignatureImageService->discardSignedAttachmentFile($report->fresh());

        return redirect()->route('employer-meeting-report.show', encrypt($report->id))
            ->with('success', __('บันทึกรายงานการพบผู้ว่าจ้างสำเร็จ'));
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $report = EmployerMeetingReport::where('parent_id', parentId())->findOrFail(decrypt($id));
        $this->employerMeetingReportSignatureImageService->deleteAllStoredFiles($report);
        $report->delete();

        return redirect()->route('employer-meeting-report.index')
            ->with('success', __('ลบรายงานการพบผู้ว่าจ้างสำเร็จ'));
    }

    public function print($id)
    {
        if (!\Auth::user()->can('manage employer meeting report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        $report = EmployerMeetingReport::with('items')
            ->where('parent_id', parentId())
            ->findOrFail(decrypt($id));

        return view('employer-meeting-report.print', compact('report'));
    }

    private function saveItems(EmployerMeetingReport $report, Request $request)
    {
        $report->items()->delete();
        $items = $request->input('items', []);
        foreach ($items as $i => $row) {
            $report->items()->create([
                'sort_order' => $i + 1,
                'problem' => $row['problem'] ?? null,
                'follow_up' => $row['follow_up'] ?? null,
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function inlineSignatureRules(): array
    {
        return [
            'signature_employer' => 'nullable|string|max:750000',
            'signature_contractor' => 'nullable|string|max:750000',
            'signature_clear_employer' => 'nullable|in:0,1',
            'signature_clear_contractor' => 'nullable|in:0,1',
        ];
    }
}
