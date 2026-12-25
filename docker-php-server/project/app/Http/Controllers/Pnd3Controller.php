<?php

namespace App\Http\Controllers;

use App\Exports\Pnd3Export;
use App\Repositories\Pnd3ReportRepository;
use App\Services\Pnd3ReportSignatureImageService;
use App\Services\Pnd3Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class Pnd3Controller extends Controller
{
    public function __construct(
        protected Pnd3ReportRepository $pnd3ReportRepository,
        protected Pnd3ReportSignatureImageService $pnd3ReportSignatureImageService
    ) {
    }

    public function index(Request $request, Pnd3Service $pnd3Service)
    {
        if (!\Auth::user()->can('manage pnd3')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $year = $request->filled('year') ? (int) $request->year : null;
        $signedStatus = $request->input('signed_status');

        $reports = $this->pnd3ReportRepository->getForList($pid, $year, $signedStatus);
        $years = $this->pnd3ReportRepository->getAvailableYears($pid);
        $exportYears = $pnd3Service->getAvailableYears($pid);
        if (empty($years)) {
            $years = [date('Y')];
        }
        if (empty($exportYears)) {
            $exportYears = [date('Y')];
        }

        return view('pnd3.index', compact('reports', 'years', 'year', 'signedStatus', 'exportYears'));
    }

    public function preview(Request $request, Pnd3Service $pnd3Service)
    {
        if (!\Auth::user()->can('manage pnd3')) {
            return response()->json(['error' => __('Permission Denied.')], 403);
        }

        $pid = parentId();
        $year = (int) $request->input('year', date('Y'));
        $month = (int) $request->input('month', date('n'));

        $rows = $pnd3Service->getDataForExport($pid, $year, $month);

        return response()->json(['rows' => $rows->values()->all()]);
    }

    public function export(Request $request, Pnd3Service $pnd3Service)
    {
        if (!\Auth::user()->can('manage pnd3')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $defaultYear = date('Y');
        $defaultMonth = date('m');
        $year = (int) $request->input('year', $defaultYear);
        $month = (int) $request->input('month', $defaultMonth);

        $rows = $pnd3Service->getDataForExport($pid, $year, $month);

        $this->pnd3ReportRepository->createOrGet($pid, $year, $month);

        $monthPadded = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
        $filename = 'pnd3_' . $year . '-' . $monthPadded . '.xlsx';

        return Excel::download(new Pnd3Export($rows), $filename);
    }

    public function uploadSigned(Request $request)
    {
        if (!\Auth::user()->can('manage pnd3')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'signed_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
            'year' => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $pid = parentId();
        $year = (int) $request->year;
        $month = (int) $request->month;

        $record = $this->pnd3ReportRepository->createOrGet($pid, $year, $month);

        if ($record->signatory_signature && Storage::disk('public')->exists($record->signatory_signature)) {
            Storage::disk('public')->delete($record->signatory_signature);
        }

        if ($record->signed_attachment && Storage::disk('public')->exists('upload/pnd3-report/' . $record->signed_attachment)) {
            Storage::disk('public')->delete('upload/pnd3-report/' . $record->signed_attachment);
        }

        $file = $request->file('signed_attachment');
        $ext = $file->getClientOriginalExtension();
        $name = 'pnd3-' . $year . '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . time() . '.' . $ext;

        $file->storeAs('upload/pnd3-report', $name, 'public');

        $record->update([
            'signatory_signature' => null,
            'signed_attachment' => $name,
            'original_filename' => $file->getClientOriginalName(),
            'uploaded_by' => \Auth::id(),
        ]);

        return redirect()->route('pnd3.index', ['year' => $year])->with('success', __('แนบเอกสารที่เซ็นแล้วเรียบร้อย'));
    }

    public function destroy(int $id)
    {
        if (!\Auth::user()->can('manage pnd3')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $record = \App\Models\Pnd3Report::where('id', $id)->where('parent_id', $pid)->first();

        if (!$record) {
            return redirect()->route('pnd3.index')->with('error', __('ไม่พบรายการ'));
        }

        $this->pnd3ReportSignatureImageService->deleteSignatureFiles($record);

        $record->delete();

        return redirect()->route('pnd3.index')->with('success', __('ลบรายการเรียบร้อย'));
    }
}
