<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\User;
use App\Services\ApprovalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{

    public function index(Request $request)
    {
        if (\Auth::user()->can('manage expense')) {
            $parentId = parentId();
            $selectedTitles = array_values(array_filter((array) $request->input('titles', []), function ($title) {
                return !empty($title);
            }));
            $selectedDateFrom = $request->input('date_from');
            $selectedDateTo = $request->input('date_to');

            try {
                [$query] = $this->buildFilteredExpenseQuery($request, $parentId, false);
            } catch (ValidationException $e) {
                return redirect()->route('expense.index')->withErrors($e->errors())->withInput($request->except('_token'));
            }

            $expensesTotalAmount = (clone $query)->sum('amount');
            $expenses = $query->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();

            $expenseTitles = Expense::where('parent_id', $parentId)
                ->whereNotNull('title')
                ->where('title', '!=', '')
                ->distinct()
                ->orderBy('title')
                ->pluck('title');

            return view('expense.index', compact(
                'expenses',
                'expensesTotalAmount',
                'expenseTitles',
                'selectedTitles',
                'selectedDateFrom',
                'selectedDateTo'
            ));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function create()
    {
        if (\Auth::user()->can('create expense')) {
            return view('expense.create');
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function store(Request $request)
    {
        if (\Auth::user()->can('create expense')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'date' => 'required',
                    'amount' => 'required',
                    // TOR SYS-17: ประเภทบัญชีจากรายการกลาง — ค่าที่ไม่อยู่ใน catalog ของบริษัทถูกปฏิเสธ
                    'account_type' => 'nullable|in:'.implode(',', \App\Support\AccountTypeCatalog::values()),
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $expense = new Expense();
            $expense->title = $request->title;
            $expense->account_type = $request->input('account_type');
            $expense->amount = $request->amount;
            $expense->date = $request->date;
            $expense->notes = $request->notes;
            $expense->parent_id = parentId();
            // SYS-04: ค่าใช้จ่ายคีย์มือต้องผ่านการอนุมัติจากกล่องรออนุมัติ (ข้อมูลเดิม/auto = approved)
            $expense->created_by = \Auth::id();
            $expense->approval_status = 'pending';
            if ($request->hasFile('attachment')) {
                $extension = $request->file('attachment')->getClientOriginalExtension();
                $name = \Str::uuid() . '.' . $extension;
                $attachment = $request->file('attachment')->storeAs('upload/expense', $name, 'public');
                $expense->attachment = $name;
            }
            $expense->save();
            return redirect()->route('expense.index')->with('success', __('Expense successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function show($expense)
    {
        $expense = Expense::where('parent_id', parentId())->findOrFail(decryptIdOr404($expense));
        abort_unless(
            \Auth::user()->can('manage expense') || ApprovalService::canViewRecord(\Auth::user(), $expense, (int) parentId()),
            403
        );
        $names = User::whereIn('id', array_filter([$expense->created_by, $expense->approved_by]))->pluck('name', 'id');

        return view('expense.show', compact('expense', 'names'));
    }


    public function edit($id)
    {
        if (\Auth::user()->can('edit expense')) {
            $id = decrypt($id);
            $expense = Expense::where('parent_id', parentId())->findOrFail($id);
            return view('expense.edit', compact('expense'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit expense')) {
            $id = decrypt($id);
            $expense = Expense::where('parent_id', parentId())->findOrFail($id);
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required',
                    'date' => 'required',
                    'amount' => 'required',
                    'account_type' => 'nullable|in:'.implode(',', array_keys(\App\Support\AccountTypeCatalog::withCurrent($expense->account_type))),
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }

            $expense->title = $request->title;
            $expense->account_type = $request->input('account_type');
            $expense->amount = $request->amount;
            $expense->date = $request->date;
            $expense->notes = $request->notes;
            if ($request->hasFile('attachment')) {
                $extension = $request->file('attachment')->getClientOriginalExtension();
                $name = \Str::uuid() . '.' . $extension;
                $attachment = $request->file('attachment')->storeAs('upload/expense', $name, 'public');
                $expense->attachment = $name;
            }
            $expense->save();
            return redirect()->route('expense.index')->with('success', __('Expense successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('create expense')) {
            $id = decrypt($id);
            $expense = Expense::where('parent_id', parentId())->findOrFail($id);

            $reason = trim((string) request('reason'));
            if ($reason === '') {
                return redirect()->back()->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
            }

            try {
                $expense->void($reason, (int) \Auth::id());
            } catch (\InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->route('expense.index')->with('success', __('Expense successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function exportExcel(Request $request)
    {
        if (!\Auth::user()->can('manage expense')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();

        try {
            [$query, $filterFrom, $filterTo] = $this->buildFilteredExpenseQuery($request, $parentId, true);
        } catch (ValidationException $e) {
            return redirect()->route('expense.index')->withErrors($e->errors())->withInput($request->except('_token'));
        }

        $expenses = $query->orderBy('date')->orderBy('id')->get();

        $companyName = settings()['company_name'] ?? '';

        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม',
            4 => 'เมษายน', 5 => 'พฤษภาคม', 6 => 'มิถุนายน',
            7 => 'กรกฎาคม', 8 => 'สิงหาคม', 9 => 'กันยายน',
            10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];
        $groupedExpenses = $expenses->groupBy(function ($expense) {
            return \Carbon\Carbon::parse($expense->date)->format('Y-m');
        })->sortKeys();

        if ($groupedExpenses->isEmpty()) {
            if ($request->filled('date_from')) {
                $d = Carbon::parse($request->date_from);
                $defaultYear = $d->year;
                $defaultMonth = $d->month;
            } elseif ($request->filled('date_to')) {
                $d = Carbon::parse($request->date_to);
                $defaultYear = $d->year;
                $defaultMonth = $d->month;
            } else {
                $defaultYear = now()->year;
                $defaultMonth = now()->month;
            }
            $groupedExpenses = collect([
                sprintf('%04d-%02d', $defaultYear, $defaultMonth) => collect(),
            ]);
        }

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
              . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
              . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
              . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"'
              . ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        $xml .= $this->expenseWorkbookStylesXml();

        $usedSheetNames = [];
        foreach ($groupedExpenses as $period => $items) {
            [$sheetYear, $sheetMonth] = array_map('intval', explode('-', $period));
            $sheetName = $this->makeExpenseSheetName($thaiMonths[$sheetMonth], $sheetYear + 543, $usedSheetNames);
            $xml .= $this->buildExpenseWorksheetXml(
                $sheetName,
                $items,
                $sheetYear,
                $sheetMonth,
                $companyName,
                $thaiMonths,
                $filterFrom,
                $filterTo
            );
            $detailSheetName = $this->makeExpenseDetailSheetName($thaiMonths[$sheetMonth], $sheetYear + 543, $usedSheetNames);
            $xml .= $this->buildExpenseDetailWorksheetXml(
                $detailSheetName,
                $items,
                $sheetYear,
                $sheetMonth,
                $companyName,
                $thaiMonths,
                $filterFrom,
                $filterTo
            );
        }

        $xml .= '</Workbook>';

        if ($groupedExpenses->count() === 1) {
            [$period] = $groupedExpenses->keys()->all();
            [$year, $month] = array_map('intval', explode('-', $period));
            $filename = 'รายจ่าย_' . $thaiMonths[$month] . '_' . ($year + 543) . '.xls';
        } else {
            $filename = 'รายจ่ายทั้งหมด.xls';
        }

        return response($xml)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"expense_report.xls\"; filename*=UTF-8''" . rawurlencode($filename))
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    private function expenseWorkbookStylesXml(): string
    {
        $darkGreen  = '#375623';
        $lightGreen = '#92D050';
        $white      = '#FFFFFF';
        $black      = '#000000';
        $borders = '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="' . $black . '"/>'
            . '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="' . $black . '"/>'
            . '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="' . $black . '"/>'
            . '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="' . $black . '"/>';

        $xml  = '<Styles>' . "\n";
        $xml .= '<Style ss:ID="Default"><Font ss:FontName="TH SarabunPSK" ss:Size="11"/><Alignment ss:Vertical="Center"/></Style>' . "\n";
        $xml .= '<Style ss:ID="sTitle"><Font ss:FontName="TH SarabunPSK" ss:Size="14" ss:Bold="1" ss:Color="' . $white . '"/>'
              . '<Interior ss:Color="' . $darkGreen . '" ss:Pattern="Solid"/>'
              . '<Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/></Style>' . "\n";
        $xml .= '<Style ss:ID="sHeader"><Font ss:FontName="TH SarabunPSK" ss:Size="11" ss:Bold="1"/>'
              . '<Interior ss:Color="' . $lightGreen . '" ss:Pattern="Solid"/>'
              . '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>'
              . '<Borders>' . $borders . '</Borders></Style>' . "\n";
        $xml .= '<Style ss:ID="sData"><Font ss:FontName="TH SarabunPSK" ss:Size="11"/>'
              . '<Alignment ss:Vertical="Center"/><Borders>' . $borders . '</Borders></Style>' . "\n";
        $xml .= '<Style ss:ID="sNum"><Font ss:FontName="TH SarabunPSK" ss:Size="11"/>'
              . '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>'
              . '<NumberFormat ss:Format="#,##0.00"/><Borders>' . $borders . '</Borders></Style>' . "\n";
        $xml .= '</Styles>' . "\n";

        return $xml;
    }

    private function buildExpenseWorksheetXml(
        string $sheetName,
        $expenses,
        int $year,
        int $month,
        string $companyName,
        array $thaiMonths,
        ?Carbon $filterFrom,
        ?Carbon $filterTo
    ): string {
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        [$dayMin, $dayMax] = $this->expenseDayColumnRangeForMonth($year, $month, $filterFrom, $filterTo, $daysInMonth);
        $numDayCols = $dayMax - $dayMin + 1;

        $buddhistYear = $year + 543;
        $monthName = $thaiMonths[$month];
        $grouped = $expenses->groupBy('title');
        $rows = [];

        foreach ($grouped as $title => $items) {
            $dayAmounts = [];
            $noteParts = [];
            foreach ($items as $item) {
                $day = (int) Carbon::parse($item->date)->format('j');
                $dayAmounts[$day] = ($dayAmounts[$day] ?? 0) + (float) $item->amount;
                $n = trim((string) ($item->notes ?? ''));
                if ($n !== '') {
                    $noteParts[$n] = true;
                }
            }
            $rows[] = [
                'title' => $title,
                'days'  => $dayAmounts,
                'remark' => implode(' | ', array_keys($noteParts)),
            ];
        }

        $titleText = sprintf(
            'รายจ่ายประจำเดือน %02d %s - %02d %s %d (%s)',
            $dayMin,
            $monthName,
            $dayMax,
            $monthName,
            $buddhistYear,
            $companyName
        );
        $totalCols = 2 + $numDayCols + 2;
        $mergeAcross = $totalCols - 1;

        $xml  = '<Worksheet ss:Name="' . htmlspecialchars($sheetName, ENT_XML1, 'UTF-8') . '">' . "\n";
        $xml .= '<Table>' . "\n";
        $xml .= '<Column ss:Width="40"/><Column ss:Width="180"/>';
        for ($i = 0; $i < $numDayCols; $i++) {
            $xml .= '<Column ss:Width="50"/>';
        }
        $xml .= '<Column ss:Width="80"/><Column ss:Width="120"/>' . "\n";
        $xml .= '<Row ss:Height="28"><Cell ss:MergeAcross="' . $mergeAcross . '" ss:StyleID="sTitle">'
              . '<Data ss:Type="String">' . htmlspecialchars($titleText, ENT_XML1, 'UTF-8') . '</Data>'
              . '</Cell></Row>' . "\n";
        $xml .= '<Row ss:Height="22">';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">ลำดับ</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">รายการ</Data></Cell>';
        for ($day = $dayMin; $day <= $dayMax; $day++) {
            $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="Number">' . $day . '</Data></Cell>';
        }
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">รวม</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">หมายเหตุ</Data></Cell>';
        $xml .= '</Row>' . "\n";

        $seq = 1;
        foreach ($rows as $row) {
            $total = 0.0;
            for ($day = $dayMin; $day <= $dayMax; $day++) {
                $total += (float) ($row['days'][$day] ?? 0);
            }
            $xml .= '<Row ss:Height="18">';
            $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="Number">' . $seq++ . '</Data></Cell>';
            $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="String">' . htmlspecialchars($row['title'], ENT_XML1, 'UTF-8') . '</Data></Cell>';
            for ($day = $dayMin; $day <= $dayMax; $day++) {
                if (isset($row['days'][$day])) {
                    $xml .= '<Cell ss:StyleID="sNum"><Data ss:Type="Number">' . $row['days'][$day] . '</Data></Cell>';
                } else {
                    $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="String"></Data></Cell>';
                }
            }
            $xml .= '<Cell ss:StyleID="sNum"><Data ss:Type="Number">' . $total . '</Data></Cell>';
            $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="String">' . htmlspecialchars($row['remark'], ENT_XML1, 'UTF-8') . '</Data></Cell>';
            $xml .= '</Row>' . "\n";
        }

        $dayTotals = [];
        for ($day = $dayMin; $day <= $dayMax; $day++) {
            $dayTotals[$day] = 0.0;
        }
        foreach ($rows as $row) {
            foreach ($row['days'] as $d => $amt) {
                $d = (int) $d;
                if ($d >= $dayMin && $d <= $dayMax) {
                    $dayTotals[$d] += (float) $amt;
                }
            }
        }
        $grandTotal = array_sum($dayTotals);
        $xml .= '<Row ss:Height="22">';
        $xml .= '<Cell ss:MergeAcross="1" ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars(__('Grand total'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        for ($day = $dayMin; $day <= $dayMax; $day++) {
            $v = $dayTotals[$day];
            if ($v != 0.0) {
                $xml .= '<Cell ss:StyleID="sNum"><Data ss:Type="Number">' . $v . '</Data></Cell>';
            } else {
                $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String"></Data></Cell>';
            }
        }
        $xml .= '<Cell ss:StyleID="sNum"><Data ss:Type="Number">' . $grandTotal . '</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String"></Data></Cell>';
        $xml .= '</Row>' . "\n";

        $xml .= '</Table>' . "\n";

        $xml .= '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">';
        $xml .= '<FreezePanes/><FrozenNoSplit/><SplitHorizontal>2</SplitHorizontal><TopRowBottomPane>2</TopRowBottomPane>';
        $xml .= '</WorksheetOptions>' . "\n";
        $xml .= '</Worksheet>' . "\n";

        return $xml;
    }

    /**
     * รายการทีละแถว (หัวข้อ วันที่ จำนวน บันทึก) — แยก Worksheet เพราะ Excel มักไม่แสดง Table ที่สองใน sheet เดียว
     */
    private function buildExpenseDetailWorksheetXml(
        string $sheetName,
        $expenses,
        int $year,
        int $month,
        string $companyName,
        array $thaiMonths,
        ?Carbon $filterFrom,
        ?Carbon $filterTo
    ): string {
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        [$dayMin, $dayMax] = $this->expenseDayColumnRangeForMonth($year, $month, $filterFrom, $filterTo, $daysInMonth);
        $buddhistYear = $year + 543;
        $monthName = $thaiMonths[$month];
        $titleText = __('Expense details')
            . sprintf(' %02d %s - %02d %s %d (%s)', $dayMin, $monthName, $dayMax, $monthName, $buddhistYear, $companyName);

        $xml  = '<Worksheet ss:Name="' . htmlspecialchars($sheetName, ENT_XML1, 'UTF-8') . '">' . "\n";
        $xml .= '<Table>' . "\n";
        $xml .= '<Column ss:Width="40"/><Column ss:Width="220"/><Column ss:Width="120"/><Column ss:Width="100"/><Column ss:Width="280"/>' . "\n";
        $xml .= '<Row ss:Height="28"><Cell ss:MergeAcross="4" ss:StyleID="sTitle">'
              . '<Data ss:Type="String">' . htmlspecialchars($titleText, ENT_XML1, 'UTF-8') . '</Data>'
              . '</Cell></Row>' . "\n";
        $xml .= '<Row ss:Height="22">';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars(__('No.'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars(__('title'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars(__('date'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars(__('amount'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars(__('notes'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        $xml .= '</Row>' . "\n";

        $sorted = $expenses->sortBy([['date', 'asc'], ['id', 'asc']]);
        $seq = 1;
        $grandTotal = 0.0;
        foreach ($sorted as $expense) {
            $grandTotal += (float) $expense->amount;
            $xml .= '<Row ss:Height="18">';
            $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="Number">' . $seq++ . '</Data></Cell>';
            $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="String">' . htmlspecialchars((string) $expense->title, ENT_XML1, 'UTF-8') . '</Data></Cell>';
            $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="String">' . htmlspecialchars(dateFormat($expense->date), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            $xml .= '<Cell ss:StyleID="sNum"><Data ss:Type="Number">' . (float) $expense->amount . '</Data></Cell>';
            $xml .= '<Cell ss:StyleID="sData"><Data ss:Type="String">' . htmlspecialchars((string) ($expense->notes ?? ''), ENT_XML1, 'UTF-8') . '</Data></Cell>';
            $xml .= '</Row>' . "\n";
        }

        $xml .= '<Row ss:Height="22">';
        $xml .= '<Cell ss:MergeAcross="2" ss:StyleID="sHeader"><Data ss:Type="String">' . htmlspecialchars(__('Grand total'), ENT_XML1, 'UTF-8') . '</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sNum"><Data ss:Type="Number">' . $grandTotal . '</Data></Cell>';
        $xml .= '<Cell ss:StyleID="sHeader"><Data ss:Type="String"></Data></Cell>';
        $xml .= '</Row>' . "\n";

        $xml .= '</Table>' . "\n";
        $xml .= '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">';
        $xml .= '<FreezePanes/><FrozenNoSplit/><SplitHorizontal>2</SplitHorizontal><TopRowBottomPane>2</TopRowBottomPane>';
        $xml .= '</WorksheetOptions>' . "\n";
        $xml .= '</Worksheet>' . "\n";

        return $xml;
    }

    private function makeExpenseSheetName(string $monthName, int $buddhistYear, array &$usedSheetNames): string
    {
        $baseName = $monthName . '-' . $buddhistYear;
        $sheetName = mb_substr($baseName, 0, 31);
        $suffix = 1;

        while (in_array($sheetName, $usedSheetNames, true)) {
            $suffixText = '-' . $suffix++;
            $sheetName = mb_substr($baseName, 0, 31 - mb_strlen($suffixText)) . $suffixText;
        }

        $usedSheetNames[] = $sheetName;

        return $sheetName;
    }

    private function makeExpenseDetailSheetName(string $monthName, int $buddhistYear, array &$usedSheetNames): string
    {
        $baseName = __('Expense details') . '-' . $monthName . '-' . $buddhistYear;
        $sheetName = mb_substr($baseName, 0, 31);
        $suffix = 1;

        while (in_array($sheetName, $usedSheetNames, true)) {
            $suffixText = '-' . $suffix++;
            $sheetName = mb_substr($baseName, 0, 31 - mb_strlen($suffixText)) . $suffixText;
        }

        $usedSheetNames[] = $sheetName;

        return $sheetName;
    }

    /**
     * @return array{0: \Illuminate\Database\Eloquent\Builder, 1: ?Carbon, 2: ?Carbon}
     */
    private function buildFilteredExpenseQuery(Request $request, int $parentId, bool $requireDateNotNull)
    {
        [$dateFrom, $dateTo] = $this->resolveExpenseFilterDates($request);

        $query = Expense::query()->where('parent_id', $parentId);

        if ($requireDateNotNull) {
            $query->whereNotNull('date');
        }

        $selectedTitles = array_values(array_filter((array) $request->input('titles', []), fn ($t) => !empty($t)));

        if (!empty($selectedTitles)) {
            $query->whereIn('title', $selectedTitles);
        }

        if ($dateFrom !== null && $dateTo !== null) {
            $query->whereBetween('date', [$dateFrom->toDateString(), $dateTo->toDateString()]);
        } elseif ($dateFrom !== null) {
            $query->where('date', '>=', $dateFrom->toDateString());
        } elseif ($dateTo !== null) {
            $query->where('date', '<=', $dateTo->toDateString());
        }

        return [$query, $dateFrom, $dateTo];
    }

    /**
     * วันที่ต้น–ปลายของเดือนในชีต ที่ตัดกับช่วงกรอง (สำหรับหัวตารางและคอลัมน์วันใน Excel)
     *
     * @return array{0: int, 1: int} วันที่ของเดือน (1–31)
     */
    private function expenseDayColumnRangeForMonth(
        int $year,
        int $month,
        ?Carbon $filterFrom,
        ?Carbon $filterTo,
        int $daysInMonth
    ): array {
        if ($filterFrom === null && $filterTo === null) {
            return [1, $daysInMonth];
        }

        $firstOfMonth = Carbon::create($year, $month, 1)->startOfDay();
        $lastOfMonth = Carbon::create($year, $month, $daysInMonth)->startOfDay();

        $periodStart = $filterFrom?->copy()->startOfDay() ?? Carbon::parse('1970-01-01')->startOfDay();
        $periodEnd = $filterTo?->copy()->startOfDay() ?? Carbon::parse('9999-12-31')->startOfDay();

        $effFrom = $firstOfMonth->copy()->max($periodStart);
        $effTo = $lastOfMonth->copy()->min($periodEnd);

        if ($effFrom->gt($effTo)) {
            return [1, $daysInMonth];
        }

        if ($effFrom->year !== $year || $effFrom->month !== $month) {
            $effFrom = $firstOfMonth->copy();
        }
        if ($effTo->year !== $year || $effTo->month !== $month) {
            $effTo = $lastOfMonth->copy();
        }

        if ($effFrom->gt($effTo)) {
            return [1, $daysInMonth];
        }

        $dayMin = (int) $effFrom->format('j');
        $dayMax = (int) $effTo->format('j');

        return [min($dayMin, $dayMax), max($dayMin, $dayMax)];
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolveExpenseFilterDates(Request $request): array
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $from = $request->filled('date_from') ? Carbon::parse($request->date_from)->startOfDay() : null;
        $to = $request->filled('date_to') ? Carbon::parse($request->date_to)->startOfDay() : null;

        if ($from !== null && $to !== null && $from->gt($to)) {
            throw ValidationException::withMessages([
                'date_to' => [__('The end date must be on or after the start date.')],
            ]);
        }

        return [$from, $to];
    }
}
