<?php

namespace App\Http\Controllers;

use App\Models\VendorSelection;
use App\Services\VendorEvaluationRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VendorEvaluationRecordController extends Controller
{
    public function __construct(
        protected VendorEvaluationRecordService $vendorEvaluationRecordService
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $records = $this->vendorEvaluationRecordService->paginateForIndex(parentId());

        return view('vendor-evaluation-record.index', compact('records'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('create vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $record = new \App\Models\VendorEvaluationRecord();
        $vendorOptions = $this->vendorEvaluationRecordService->vendorSelectionsForLink(parentId());
        $defaultLines = $this->blankLineTemplates(4);

        if ($request->filled('link')) {
            try {
                $vsId = (int) decrypt((string) $request->query('link'));
                $vs = VendorSelection::query()->where('parent_id', parentId())->find($vsId);
                if ($vs) {
                    $defaultLines[0] = [
                        'vendor_selection_id' => (string) $vs->id,
                        'company_name' => $vs->company_name,
                        'products_services' => Str::limit(strip_tags((string) ($vs->products_services ?? '')), 800),
                        'deliveries_count' => '',
                        'quality_pass_count' => '',
                        'delivery_ontime_count' => '',
                        'price_stable_count' => '',
                        'remarks' => '',
                    ];
                }
            } catch (\Throwable) {
                // ลิงก์ไม่ถูกต้อง — ใช้ค่าเริ่มต้น
            }
        }

        return view('vendor-evaluation-record.create', compact('record', 'vendorOptions', 'defaultLines'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $validator = $this->vendorEvaluationRecordService->validateStore($request->all(), parentId());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $created = $this->vendorEvaluationRecordService->create(
            $validator->validated(),
            parentId(),
            (int) \Auth::id()
        );

        return redirect()
            ->route('vendor-evaluation-record.show', encrypt($created->id))
            ->with('success', __('vendor_eval_saved'));
    }

    public function show(string $vendor_evaluation_record): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorEvaluationRecordService->findForParent((int) decrypt($vendor_evaluation_record), parentId());
        if (! $record) {
            return redirect()->route('vendor-evaluation-record.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('vendor-evaluation-record.show', compact('record'));
    }

    public function edit(string $vendor_evaluation_record): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorEvaluationRecordService->findForParent((int) decrypt($vendor_evaluation_record), parentId());
        if (! $record) {
            return redirect()->route('vendor-evaluation-record.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $vendorOptions = $this->vendorEvaluationRecordService->vendorSelectionsForLink(parentId());
        $defaultLines = $this->linesFromRecordForForm($record);
        if ($defaultLines === []) {
            $defaultLines[] = $this->blankLineTemplate();
        }

        return view('vendor-evaluation-record.edit', compact('record', 'vendorOptions', 'defaultLines'));
    }

    public function update(Request $request, string $vendor_evaluation_record): RedirectResponse
    {
        if (! \Auth::user()->can('edit vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorEvaluationRecordService->findForParent((int) decrypt($vendor_evaluation_record), parentId());
        if (! $record) {
            return redirect()->route('vendor-evaluation-record.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $validator = $this->vendorEvaluationRecordService->validateUpdate($request->all(), parentId());
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first())->withInput();
        }

        $this->vendorEvaluationRecordService->update($record, $validator->validated());

        return redirect()
            ->route('vendor-evaluation-record.show', encrypt($record->id))
            ->with('success', __('แก้ไขข้อมูลเรียบร้อย'));
    }

    public function destroy(string $vendor_evaluation_record): RedirectResponse
    {
        if (! \Auth::user()->can('delete vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorEvaluationRecordService->findForParent((int) decrypt($vendor_evaluation_record), parentId());
        if (! $record) {
            return redirect()->route('vendor-evaluation-record.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $record->delete();

        return redirect()->route('vendor-evaluation-record.index')->with('success', __('ลบเรียบร้อย'));
    }

    public function print(string $vendor_evaluation_record): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage vendor evaluation record')) {
            return $this->permissionDeniedRedirect();
        }

        $record = $this->vendorEvaluationRecordService->findForParent((int) decrypt($vendor_evaluation_record), parentId());
        if (! $record) {
            return redirect()->route('vendor-evaluation-record.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('vendor-evaluation-record.print', compact('record'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function blankLineTemplates(int $count): array
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = $this->blankLineTemplate();
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    protected function blankLineTemplate(): array
    {
        return [
            'vendor_selection_id' => '',
            'company_name' => '',
            'products_services' => '',
            'deliveries_count' => '',
            'quality_pass_count' => '',
            'delivery_ontime_count' => '',
            'price_stable_count' => '',
            'remarks' => '',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function linesFromRecordForForm(\App\Models\VendorEvaluationRecord $record): array
    {
        $out = [];
        foreach ($record->lines as $ln) {
            $out[] = [
                'vendor_selection_id' => $ln->vendor_selection_id ? (string) $ln->vendor_selection_id : '',
                'company_name' => $ln->company_name,
                'products_services' => (string) ($ln->products_services ?? ''),
                'deliveries_count' => (string) $ln->deliveries_count,
                'quality_pass_count' => (string) $ln->quality_pass_count,
                'delivery_ontime_count' => (string) $ln->delivery_ontime_count,
                'price_stable_count' => (string) $ln->price_stable_count,
                'remarks' => (string) ($ln->remarks ?? ''),
            ];
        }

        return $out;
    }

    protected function permissionDeniedRedirect(): RedirectResponse
    {
        return redirect()->back()->with('error', __('Permission Denied.'));
    }
}
