<?php

namespace App\Http\Controllers;

use App\Exports\ReserveMoneyIndexSheetsExport;
use App\Models\ReserveMoney;
use App\Services\ReserveMoneyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class ReserveMoneyController extends Controller
{
    public function __construct(
        protected ReserveMoneyService $reserveMoneyService
    ) {
    }

    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $type = $request->get('type');
        $status = $request->filled('status') ? $request->input('status') : null;
        $startDate = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? $request->input('end_date') : null;

        $validator = Validator::make(
            [
                'type' => $type,
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            [
                'type' => 'nullable|in:general,fuel',
                'status' => 'nullable|in:pending,approved,rejected',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]
        );

        if ($validator->fails()) {
            return redirect()->route('reserve-money.index')->with('error', $validator->errors()->first());
        }

        $records = $this->reserveMoneyService->getPaginatedList(
            parentId(),
            $type,
            20,
            $status,
            $startDate,
            $endDate,
            $request
        );

        return view('reserve-money.index', compact('records', 'type'));
    }

    /**
     * ส่งออกรายการเบิกเงินสำรองจ่ายเป็น Excel (ตามตัวกรองเดียวกับหน้ารายการ)
     */
    public function exportExcel(Request $request)
    {
        if (!\Auth::user()->can('manage reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $typeNorm = $request->filled('type') ? $request->input('type') : null;
        $statusNorm = $request->filled('status') ? $request->input('status') : null;
        $startDateNorm = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDateNorm = $request->filled('end_date') ? $request->input('end_date') : null;

        $validator = Validator::make(
            [
                'type' => $typeNorm,
                'status' => $statusNorm,
                'start_date' => $startDateNorm,
                'end_date' => $endDateNorm,
            ],
            [
                'type' => 'nullable|in:general,fuel',
                'status' => 'nullable|in:pending,approved,rejected',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]
        );

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $sheetsData = $this->reserveMoneyService->getIndexExportSheetsData(
            parentId(),
            $typeNorm,
            $statusNorm,
            $startDateNorm,
            $endDateNorm
        );
        $filename = 'reserve_money_list_' . date('Y-m-d_His') . '.xlsx';
        $dateRangeLine = withdrawMoneyExportDateRangeLine($startDateNorm, $endDateNorm);

        return Excel::download(
            new ReserveMoneyIndexSheetsExport($sheetsData, $dateRangeLine),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function createGeneral()
    {
        if (!\Auth::user()->can('create reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $banks = \App\Support\ThaiBankCatalog::options(parentId());
        $reserveRequesters = $this->reserveMoneyService->getRequesterUsersForSelect(parentId());

        return view('reserve-money.create-general', compact('banks', 'reserveRequesters'));
    }

    public function createFuel()
    {
        if (!\Auth::user()->can('create reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $banks = \App\Support\ThaiBankCatalog::options(parentId());
        $reserveRequesters = $this->reserveMoneyService->getRequesterUsersForSelect(parentId());

        return view('reserve-money.create-fuel', compact('banks', 'reserveRequesters'));
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $type = $request->input('type', ReserveMoney::TYPE_GENERAL);
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:general,fuel',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        try {
            $this->reserveMoneyService->createFromRequest($request, parentId(), $type, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('reserve-money.index', ['type' => $type])
            ->with('success', __('บันทึกสำเร็จ'));
    }

    public function print($id)
    {
        if (!\Auth::user()->can('show reserve money') && !\Auth::user()->can('manage reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->reserveMoneyService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('reserve-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $record->load('items');

        $view = $record->isFuel() ? 'reserve-money.print-fuel' : 'reserve-money.print';

        return view($view, compact('record'));
    }

    public function show($id)
    {
        $record = $this->reserveMoneyService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('reserve-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if (!\Auth::user()->can('manage reserve money') && !\Auth::user()->can('show reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record->load('approver');

        $view = $record->isFuel() ? 'reserve-money.show-fuel' : 'reserve-money.show-general';
        return view($view, compact('record'));
    }

    public function approve($id)
    {
        if (!\Auth::user()->can('approve reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->reserveMoneyService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('reserve-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if ($record->isApproved()) {
            return redirect()->back()->with('error', __('อนุมัติแล้ว'));
        }

        try {
            $this->reserveMoneyService->approve($record, \Auth::id());
        } catch (\InvalidArgumentException $e) {
            // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('อนุมัติสำเร็จ'));
    }

    public function reject(Request $request, $id)
    {
        if (!\Auth::user()->can('approve reserve money') && !\Auth::user()->can('manage reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $record = $this->reserveMoneyService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('reserve-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        try {
            $this->reserveMoneyService->reject($record, \Auth::id(), trim((string) $request->input('reason')));
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('ปฏิเสธรายการเรียบร้อย'));
    }

    public function bulkApprove(Request $request)
    {
        if (! \Auth::user()->can('approve reserve money') && ! \Auth::user()->can('manage reserve money')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => __('Permission Denied.')], 403);
            }

            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'string'],
        ]);

        $result = $this->reserveMoneyService->bulkApproveRecords(
            $validated['ids'],
            parentId(),
            (int) \Auth::id()
        );

        if ($result['approved'] === 0 && $result['skipped'] === 0 && $result['errors'] !== []) {
            $message = implode(' ', $result['errors']);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $message = __('Approved :count reserve money request(s).', ['count' => $result['approved']]);
        if (! empty($result['self_skipped'])) {
            // TOR SYS-02: รายงานจำนวนรายการที่ผู้จัดทำอนุมัติเองไม่ได้
            $message = __('อนุมัติ :approved รายการ, ข้าม :skipped รายการ (ผู้จัดทำอนุมัติเองไม่ได้)', [
                'approved' => $result['approved'],
                'skipped' => $result['self_skipped'],
            ]);
        } elseif ($result['skipped'] > 0) {
            $message .= ' ' . __('Skipped :count already approved.', ['count' => $result['skipped']]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'approved' => $result['approved'],
                'skipped' => $result['skipped'],
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function edit($id)
    {
        $record = $this->reserveMoneyService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('reserve-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if ($record->isApproved()) {
            return redirect()->route('reserve-money.show', encrypt($record->id))
                ->with('error', __('ไม่อนุญาตให้แก้ไขหลังจากอนุมัติแล้ว'));
        }

        if (!\Auth::user()->can('edit reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $banks = \App\Support\ThaiBankCatalog::options(parentId());
        if ($record->transfer_account && !isset($banks[$record->transfer_account])) {
            $banks = [$record->transfer_account => $record->transfer_account] + $banks;
        }
        $reserveRequesters = $this->reserveMoneyService->getRequesterUsersForSelect(parentId());
        if ($record->requester_user_id && ! $reserveRequesters->has($record->requester_user_id)) {
            $reserveRequesters = $reserveRequesters->put(
                $record->requester_user_id,
                $record->requester_name ?? (string) $record->requester_user_id
            );
        }
        $view = $record->isFuel() ? 'reserve-money.edit-fuel' : 'reserve-money.edit-general';

        return view($view, compact('record', 'banks', 'reserveRequesters'));
    }

    public function update(Request $request, $id)
    {
        $record = $this->reserveMoneyService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('reserve-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if ($record->isApproved()) {
            return redirect()->route('reserve-money.show', encrypt($record->id))
                ->with('error', __('ไม่อนุญาตให้แก้ไขหลังจากอนุมัติแล้ว'));
        }

        if (!\Auth::user()->can('edit reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = Validator::make($request->all(), [
            'requester_user_id' => 'required|integer|min:1',
            'reserve_date' => 'required|date',
            'transfer_account' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $attachments = $record->attachments ?? [];
        $removeKeys = array_map('intval', (array) $request->input('remove_attachment', []));
        rsort($removeKeys, SORT_NUMERIC);
        foreach ($removeKeys as $idx) {
            if (isset($attachments[$idx])) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete('upload/reserve-money/' . $attachments[$idx]);
                array_splice($attachments, $idx, 1);
            }
        }
        foreach ($request->file('attachments', []) ?? [] as $file) {
            if ($file && $file->isValid()) {
                $attachments[] = $this->reserveMoneyService->storeEvidenceFile($file);
            }
        }

        try {
            $header = $this->reserveMoneyService->updateHeaderFromRequest($request, $record, parentId());
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        $data = array_merge($header, [
            'attachments' => array_values($attachments),
        ]);

        $items = $this->reserveMoneyService->parseItemsFromRequest($request, $record->type, $record);
        $this->reserveMoneyService->update($record, $data, $items);

        return redirect()->route('reserve-money.show', encrypt($record->id))
            ->with('success', __('อัปเดตสำเร็จ'));
    }

    public function destroy($id)
    {
        $record = $this->reserveMoneyService->findByIdAndParent(decrypt($id), parentId());

        if (!$record) {
            return redirect()->route('reserve-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        if (!\Auth::user()->can('delete reserve money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->route('reserve-money.index')->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $this->reserveMoneyService->delete($record, $reason, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('reserve-money.index')->with('error', $e->getMessage());
        }

        return redirect()->route('reserve-money.index', ['type' => $record->type])
            ->with('success', __('ลบสำเร็จ'));
    }
}
