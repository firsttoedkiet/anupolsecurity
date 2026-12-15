<?php

namespace App\Http\Controllers;

use App\Models\PurchaseTaxReport;
use App\Repositories\PurchaseTaxReportRepository;
use App\Services\PurchaseTaxReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseTaxReportController extends Controller
{
    public function __construct(
        protected PurchaseTaxReportService $purchaseTaxReportService,
        protected PurchaseTaxReportRepository $purchaseTaxReportRepository,
    ) {
    }

    public function index(): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $records = $this->purchaseTaxReportRepository->paginateForParent(parentId());

        return view('purchase-tax.index', compact('records'));
    }

    public function show(string $purchase_tax_report): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->purchaseTaxReportRepository->findForParentWithLinesOrFail(
            (int) decrypt($purchase_tax_report),
            parentId()
        );

        return view('purchase-tax.show', compact('report'));
    }

    public function create(): View|RedirectResponse
    {
        if (! \Auth::user()->can('create purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = new PurchaseTaxReport([
            'report_year' => (int) now()->year,
            'report_month' => (int) now()->month,
        ]);

        return view('purchase-tax.create', compact('report'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! \Auth::user()->can('create purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $record = $this->purchaseTaxReportService->createForParent(parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('purchase-tax.edit', encrypt($record->id))
            ->with('success', __('purchase_tax created redirect hint'));
    }

    public function edit(string $purchase_tax_report): View|RedirectResponse
    {
        if (! \Auth::user()->can('edit purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->purchaseTaxReportRepository->findForParentWithLinesOrFail(
            (int) decrypt($purchase_tax_report),
            parentId()
        );

        $lines = old('lines', $this->linesToInput($report));

        return view('purchase-tax.edit', compact('report', 'lines'));
    }

    public function update(Request $request, string $purchase_tax_report): RedirectResponse
    {
        if (! \Auth::user()->can('edit purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->purchaseTaxReportRepository->findForParentWithLinesOrFail(
            (int) decrypt($purchase_tax_report),
            parentId()
        );

        try {
            $this->purchaseTaxReportService->updateReport($report, parentId(), $request->all());
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        }

        return redirect()
            ->route('purchase-tax.edit', encrypt($report->id))
            ->with('success', __('purchase_tax updated'));
    }

    public function destroy(string $purchase_tax_report): RedirectResponse
    {
        if (! \Auth::user()->can('delete purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->purchaseTaxReportRepository->findForParentWithLinesOrFail(
            (int) decrypt($purchase_tax_report),
            parentId()
        );

        $this->purchaseTaxReportRepository->delete($report);

        return redirect()->route('purchase-tax.index')->with('success', __('purchase_tax deleted'));
    }

    public function print(string $purchase_tax_report): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->purchaseTaxReportRepository->findForParentWithLinesOrFail(
            (int) decrypt($purchase_tax_report),
            parentId()
        );

        return view('purchase-tax.print', compact('report'));
    }

    public function importFromGoodsReceipts(Request $request, string $purchase_tax_report): RedirectResponse
    {
        if (! \Auth::user()->can('edit purchase tax report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $report = $this->purchaseTaxReportRepository->findForParentWithLinesOrFail(
            (int) decrypt($purchase_tax_report),
            parentId()
        );

        $count = $this->purchaseTaxReportService->importLinesFromGoodsReceipts($report, parentId());

        return redirect()
            ->route('purchase-tax.edit', encrypt($report->id))
            ->with('success', __('purchase_tax imported rows', ['count' => $count]));
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function linesToInput(PurchaseTaxReport $report): array
    {
        $rows = $report->lines->map(function ($line) {
            return [
                'receipt_no' => $line->receipt_no,
                'supplier_tax_id' => $line->supplier_tax_id,
                'supplier_name' => $line->supplier_name,
                'document_date' => $line->document_date?->format('Y-m-d'),
                'amount_ex_vat' => $line->amount_ex_vat,
                'vat_amount' => $line->vat_amount,
                'penalty' => $line->penalty,
                'wht_pnd53' => $line->wht_pnd53,
            ];
        })->values()->all();

        if ($rows === []) {
            return PurchaseTaxReportService::blankLinesTemplate(15);
        }

        while (count($rows) < 15) {
            $rows[] = [
                'receipt_no' => '',
                'supplier_tax_id' => '',
                'supplier_name' => '',
                'document_date' => null,
                'amount_ex_vat' => '',
                'vat_amount' => '',
                'penalty' => '',
                'wht_pnd53' => '',
            ];
        }

        return $rows;
    }
}
