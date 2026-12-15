<?php

namespace App\Http\Controllers;

use App\Models\StockRequisition;
use App\Repositories\SafectStockReportRepository;
use App\Services\SafectStockReportService;
use App\Services\SafectStockReportStockLevelsService;
use App\Services\SafectStockReportStockPrefillService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SafectStockReportController extends Controller
{
    public function __construct(
        protected SafectStockReportService $safectStockReportService,
        protected SafectStockReportRepository $safectStockReportRepository,
        protected SafectStockReportStockPrefillService $safectStockReportStockPrefillService,
        protected SafectStockReportStockLevelsService $safectStockReportStockLevelsService,
    ) {
    }

    public function index()
    {
        if (!\Auth::user()->can('manage safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $reports = $this->safectStockReportRepository->paginateForParent(parentId());

        return view('safect-stock.index', compact('reports'));
    }

    public function create(Request $request)
    {
        if (!\Auth::user()->can('create safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $itemDefinitions = $this->safectStockReportService->itemDefinitionsForForm($parentId, null);
        $clientOptions = $this->safectStockReportService->getClientOptionsForParent($parentId);

        $requisitionDefaults = $this->resolveRequisitionDefaultsForCreate($request, $parentId);

        return view('safect-stock.create', compact('itemDefinitions', 'clientOptions', 'requisitionDefaults'));
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function resolveRequisitionDefaultsForCreate(Request $request, int $parentId): ?array
    {
        if (! $request->filled('from_requisition')) {
            return null;
        }

        try {
            $rid = decrypt($request->query('from_requisition'));
        } catch (\Throwable) {
            return null;
        }

        $req = StockRequisition::query()
            ->where('parent_id', $parentId)
            ->find($rid);

        if ($req === null) {
            return null;
        }

        $ts = $req->disbursed_at ?? $req->recorded_at ?? $req->created_at;
        $c = $ts ? \Carbon\Carbon::parse($ts) : now();

        $clientId = null;
        $aff = trim((string) ($req->requester_affiliation ?? ''));
        if ($aff !== '') {
            $clientId = \App\Models\User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'client')
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($aff)])
                ->value('id');
        }

        if ($request->filled('client_id')) {
            $overrideId = (int) $request->query('client_id');
            $exists = \App\Models\User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'client')
                ->whereKey($overrideId)
                ->exists();
            if ($exists) {
                $clientId = $overrideId;
            }
        }

        return [
            'client_id' => $clientId,
            'period_month' => (int) $c->month,
            'period_year_be' => (int) $c->year + 543,
            'report_date' => now()->format('Y-m-d'),
            'source_requisition_no' => $req->requisition_no,
        ];
    }

    public function store(Request $request)
    {
        if (!\Auth::user()->can('create safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $report = $this->safectStockReportService->createReport(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('safect-stock.show', encrypt($report->id))
            ->with('success', __('safect stock report saved'));
    }

    public function show($id)
    {
        if (!\Auth::user()->can('manage safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->safectStockReportRepository->findForParentOrFail(decrypt($id), parentId());

        return view('safect-stock.show', compact('report'));
    }

    public function edit($id)
    {
        if (!\Auth::user()->can('edit safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->safectStockReportRepository->findForParentOrFail(decrypt($id), parentId());
        $parentId = parentId();
        $itemDefinitions = $this->safectStockReportService->itemDefinitionsForForm($parentId, $report);
        $clientOptions = $this->safectStockReportService->getClientOptionsForParent($parentId);

        return view('safect-stock.edit', compact('report', 'itemDefinitions', 'clientOptions'));
    }

    public function update(Request $request, $id)
    {
        if (!\Auth::user()->can('edit safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->safectStockReportRepository->findForParentOrFail(decrypt($id), parentId());

        try {
            $this->safectStockReportService->updateReport($report, $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()->route('safect-stock.show', encrypt($report->id))
            ->with('success', __('safect stock report saved'));
    }

    public function prefillRows(Request $request)
    {
        if (! \Auth::user()->can('create safect stock report') && ! \Auth::user()->can('edit safect stock report')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'client_id' => [
                'required',
                'integer',
                \Illuminate\Validation\Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('parent_id', parentId())->where('type', 'client');
                }),
            ],
            'period_month' => 'required|integer|min:1|max:12',
            'period_year_be' => 'required|integer|min:2500|max:2700',
        ]);

        $payload = $this->safectStockReportStockPrefillService->buildPrefillPayload(
            parentId(),
            (int) $request->client_id,
            (int) $request->period_month,
            (int) $request->period_year_be,
        );
        $totals = $payload['daily_totals'];

        $rowTemplate = [];
        foreach ($this->safectStockReportService->itemDefinitionsForForm(parentId(), null) as $def) {
            $key = $def['key'];
            $daily = [];
            for ($d = 1; $d <= \App\Services\SafectStockReportService::MAX_DAY_COLUMNS; $d++) {
                $daily[$d] = (int) ($totals[$key][$d] ?? 0);
            }
            $rowTemplate[$key] = ['daily' => $daily];
        }

        return response()->json([
            'rows' => $rowTemplate,
            'requisitions' => $payload['requisitions'],
            'requisition_count' => count($payload['requisitions']),
        ]);
    }

    public function prefillStockLevels(Request $request)
    {
        if (! \Auth::user()->can('create safect stock report') && ! \Auth::user()->can('edit safect stock report')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'warehouse_id' => [
                'nullable',
                'integer',
                \Illuminate\Validation\Rule::exists('warehouses', 'id')->where(function ($q) {
                    $q->where('parent_id', parentId());
                }),
            ],
        ]);

        $warehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $aggregated = $this->safectStockReportStockLevelsService->aggregateForParent(parentId(), $warehouseId);

        $rowTemplate = [];
        foreach ($this->safectStockReportService->itemDefinitionsForForm(parentId(), null) as $def) {
            $key = $def['key'];
            $row = $aggregated[$key] ?? ['opening_stock' => 0, 'unit_price' => 0.0];
            $rowTemplate[$key] = [
                'opening_stock' => (int) $row['opening_stock'],
                'unit_price' => (float) $row['unit_price'],
            ];
        }

        return response()->json(['rows' => $rowTemplate]);
    }

    public function destroy($id)
    {
        if (!\Auth::user()->can('delete safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->safectStockReportRepository->findForParentOrFail(decrypt($id), parentId());
        $this->safectStockReportRepository->delete($report);

        return redirect()->route('safect-stock.index')
            ->with('success', __('safect stock report deleted'));
    }

    public function print($id)
    {
        if (!\Auth::user()->can('manage safect stock report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->safectStockReportRepository->findForParentOrFail(decrypt($id), parentId());
        $service = $this->safectStockReportService;
        $effectiveDays = $service->effectiveDayCount((int) $report->period_month, (int) $report->period_year_be);
        $yearAd = $service->gregorianYearFromBe((int) $report->period_year_be);

        return view('safect-stock.print', compact('report', 'effectiveDays', 'yearAd'));
    }
}
