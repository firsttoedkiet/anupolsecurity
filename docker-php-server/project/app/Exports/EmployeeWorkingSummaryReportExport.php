<?php



namespace App\Exports;



use App\Models\EmployeeWorkingSummary;

use Maatwebsite\Excel\Concerns\FromArray;

use Maatwebsite\Excel\Concerns\WithEvents;

use Maatwebsite\Excel\Concerns\WithTitle;

use Maatwebsite\Excel\Events\AfterSheet;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

use PhpOffice\PhpSpreadsheet\Style\Alignment;

use PhpOffice\PhpSpreadsheet\Style\Border;

use PhpOffice\PhpSpreadsheet\Style\Fill;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;



class EmployeeWorkingSummaryReportExport implements FromArray, WithEvents, WithTitle

{

    private const FILL_HEADER_GREEN = 'E2EFDA';



    private const FILL_HEADER_BLUE = 'DDEBF7';



    private const FILL_CASH_HIGHLIGHT = 'FCE4D6';



    /**

     * @param  array<string, mixed>  $report  ผลจาก EmployeeWorkingSummaryService::buildReport()

     */

    public function __construct(

        private array $report,

    ) {

    }



    public function title(): string

    {

        $t = (string) __('employee_working_summary.report_title');



        return mb_substr($t, 0, 31);

    }



    public function registerEvents(): array

    {

        return [

            AfterSheet::class => function (AfterSheet $event): void {

                $sheet = $event->sheet->getDelegate();

                $rv = $this->report['report_view'] ?? EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;

                if ($rv === EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE) {

                    $this->styleEmployeeSheet($sheet);



                    return;

                }

                $this->stylePivotSheet($sheet);

            },

        ];

    }



    public function array(): array

    {

        $sites = $this->report['sites'] ?? [];

        $rows = $this->report['rows'] ?? [];

        $footer = $this->report['footer'] ?? [];

        $rv = $this->report['report_view'] ?? EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;

        $isEmployee = $rv === EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;

        $titleDates = (string) ($this->report['title_dates'] ?? '');



        $titleLine = trim((string) __('employee_working_summary.report_title').' '.$titleDates);



        $out = [

            [$titleLine],

        ];



        $out = array_merge($out, $isEmployee

            ? $this->employeeSection($sites, $rows, $footer)

            : $this->pivotSection($sites, $rows, $footer));



        $notes = (string) ($footer['footer_notes'] ?? '');

        if ($notes !== '') {

            $out[] = [];

            $out[] = [__('employee_working_summary.footer_notes_label'), $notes];

        }



        $cashLabor = $footer['cash_labor_rows'] ?? [];

        if (is_array($cashLabor) && $cashLabor !== []) {

            $out[] = [];

            $out[] = [__('employee_working_summary.cash_labor_summary')];

            $out[] = [__('client'), __('employee_working_summary.footer_cash_paid')];

            foreach ($cashLabor as $clr) {

                if (! is_array($clr)) {

                    continue;

                }

                $cash = $clr['cash'] ?? null;

                $out[] = [

                    (string) ($clr['unit'] ?? ''),

                    $cash !== null && $cash !== '' ? (string) $cash : '',

                ];

            }

        }



        return $out;

    }



    private static function fmtDays(float $d): string

    {

        return $d == floor($d) ? (string) (int) $d : number_format($d, 2, '.', '');

    }



    private static function fmtNullableDays(?float $v): string

    {

        if ($v === null) {

            return '';

        }



        return self::fmtDays($v);

    }



    /**

     * @param  array<int, array{key:string,label:string,location_ids?:array<int,int>}>  $sites

     * @param  array<int, array<string, mixed>>  $rows

     * @param  array<string, mixed>  $footer

     * @return list<list<mixed>>

     */

    private function employeeSection(array $sites, array $rows, array $footer): array

    {

        $head = [

            __('employee_working_summary.col_no'),

            __('employee_working_summary.col_position'),

            __('employee_working_summary.col_name'),

            __('employee_working_summary.col_join_date'),

            __('employee_working_summary.col_rights'),

            __('employee_working_summary.col_wage'),

        ];

        foreach ($sites as $site) {

            $head[] = $site['label'];

        }

        $head[] = __('employee_working_summary.col_total');

        $head[] = __('employee_working_summary.col_ot_holiday');

        $head[] = __('employee_working_summary.col_supervisor');

        $head[] = __('employee_working_summary.col_overtime');

        $head[] = __('employee_working_summary.col_bank_account');

        $head[] = __('employee_working_summary.col_bank');

        $head[] = __('employee_working_summary.col_remarks');



        $out = [$head];

        foreach ($rows as $r) {

            $line = [

                $r['index'] ?? '',

                $r['position'] ?? '',

                $r['name'] ?? '',

                $r['join_date_display'] ?? '',

                $r['benefits'] ?? '',

                $r['wage'] ?? '',

            ];

            foreach ($sites as $site) {

                $line[] = self::fmtDays((float) ($r['sites'][$site['key']] ?? 0));

            }

            $line[] = self::fmtDays((float) ($r['total_days'] ?? 0));

            $line[] = $r['holiday_ot'] ?? '';

            $line[] = $r['supervisor_fee'] ?? '';

            $line[] = $r['overtime_note'] ?? '';

            $line[] = $r['bank_account'] ?? '';

            $line[] = $r['bank_name'] ?? '';

            $line[] = $r['remarks'] ?? '';

            $out[] = $line;

        }



        if ($rows !== []) {

            return array_merge($out, $this->employeeFooters($sites, $footer));

        }



        $out[] = [__('ไม่พบข้อมูล')];



        return $out;

    }



    /**

     * @param  array<int, array{key:string,label:string}>  $sites

     * @param  array<string, mixed>  $footer

     * @return list<list<mixed>>

     */

    private function employeeFooters(array $sites, array $footer): array

    {

        $cash = is_array($footer['cash_by_site'] ?? null) ? $footer['cash_by_site'] : [];

        $actual = is_array($footer['actual_labor_by_site'] ?? null) ? $footer['actual_labor_by_site'] : [];

        $diff = is_array($footer['difference_by_site'] ?? null) ? $footer['difference_by_site'] : [];

        $totals = is_array($footer['totals_by_site'] ?? null) ? $footer['totals_by_site'] : [];

        $empCt = is_array($footer['employee_count_by_site'] ?? null) ? $footer['employee_count_by_site'] : [];

        $wageContract = is_array($footer['wage_contract_by_site'] ?? null) ? $footer['wage_contract_by_site'] : [];

        $footerCountLabel = $footer['footer_count_label'] ?? __('employee_working_summary.footer_employee_labor_count');



        $leadPad = static fn (string $label): array => ['', '', $label, '', '', ''];

        $trailPad = static fn (): array => array_fill(0, 6, '');



        $siteTotals = [];

        foreach ($sites as $site) {

            $siteTotals[] = self::fmtDays((float) ($totals[$site['key']] ?? 0));

        }

        $gt = (float) ($footer['grand_total_days'] ?? 0);



        $out = [

            array_merge(

                $leadPad(__('employee_working_summary.footer_total_labor')),

                $siteTotals,

                [self::fmtDays($gt)],

                $trailPad(),

            ),

        ];



        $cashCells = [];

        foreach ($sites as $site) {

            $k = $site['key'];

            $cashCells[] = array_key_exists($k, $cash) ? self::fmtNullableDays((float) $cash[$k]) : '';

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_cash_paid')),

            $cashCells,

            [''],

            $trailPad(),

        );



        $countCells = [];

        foreach ($sites as $site) {

            $countCells[] = (string) ((int) ($empCt[$site['key']] ?? 0));

        }

        $out[] = array_merge(

            $leadPad($footerCountLabel),

            $countCells,

            [''],

            $trailPad(),

        );



        $wageContractCells = [];

        foreach ($sites as $site) {

            $wageContractCells[] = (string) ((int) ($wageContract[$site['key']] ?? 0));

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_wage_contract_unit')),

            $wageContractCells,

            [''],

            $trailPad(),

        );



        $banner = (string) ($footer['period_days_banner'] ?? '');

        $periodBySite = is_array($footer['period_days_by_site'] ?? null) ? $footer['period_days_by_site'] : [];

        $periodDayCountVal = (int) ($footer['period_day_count'] ?? 0);

        $periodColsTotal = (int) ($footer['period_days_columns_total'] ?? ($periodDayCountVal * count($sites)));

        if ($banner !== '') {

            $periodCells = [];

            foreach ($sites as $site) {

                $pk = $site['key'];

                $periodCells[] = self::fmtDays((float) ((int) ($periodBySite[$pk] ?? $periodDayCountVal)));

            }

            $out[] = array_merge(

                $leadPad($banner),

                $periodCells,

                [self::fmtDays((float) $periodColsTotal)],

                $trailPad(),

            );

        }



        $actualCells = [];

        foreach ($sites as $site) {

            $k = $site['key'];

            $actualCells[] = array_key_exists($k, $actual) ? self::fmtNullableDays((float) $actual[$k]) : '';

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_actual_labor')),

            $actualCells,

            [''],

            $trailPad(),

        );



        $diffCells = [];

        foreach ($sites as $site) {

            $k = $site['key'];

            $diffCells[] = array_key_exists($k, $diff) ? self::fmtNullableDays((float) $diff[$k]) : '';

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_difference')),

            $diffCells,

            [''],

            $trailPad(),

        );



        return $out;

    }



    /**

     * @param  array<int, array{key:string,label:string}>  $sites

     * @param  array<int, array<string, mixed>>  $rows

     * @param  array<string, mixed>  $footer

     * @return list<list<mixed>>

     */

    private function pivotSection(array $sites, array $rows, array $footer): array

    {

        $head = [

            __('employee_working_summary.col_no'),

            __('employee_working_summary.col_row_label'),

        ];

        foreach ($sites as $site) {

            $head[] = $site['label'];

        }

        $head[] = __('employee_working_summary.col_total');

        $head[] = __('employee_working_summary.col_remarks');



        $out = [$head];

        foreach ($rows as $r) {

            $line = [$r['index'] ?? '', $r['label'] ?? ''];

            foreach ($sites as $site) {

                $line[] = self::fmtDays((float) ($r['sites'][$site['key']] ?? 0));

            }

            $line[] = self::fmtDays((float) ($r['total_days'] ?? 0));

            $line[] = $r['remarks'] ?? '';

            $out[] = $line;

        }



        if ($rows === []) {

            $out[] = [__('ไม่พบข้อมูล')];



            return $out;

        }



        $cash = is_array($footer['cash_by_site'] ?? null) ? $footer['cash_by_site'] : [];

        $actual = is_array($footer['actual_labor_by_site'] ?? null) ? $footer['actual_labor_by_site'] : [];

        $diff = is_array($footer['difference_by_site'] ?? null) ? $footer['difference_by_site'] : [];

        $totals = is_array($footer['totals_by_site'] ?? null) ? $footer['totals_by_site'] : [];

        $empCt = is_array($footer['employee_count_by_site'] ?? null) ? $footer['employee_count_by_site'] : [];

        $wageContract = is_array($footer['wage_contract_by_site'] ?? null) ? $footer['wage_contract_by_site'] : [];

        $footerCountLabel = $footer['footer_count_label'] ?? __('employee_working_summary.footer_employee_labor_count');



        $leadPad = static fn (string $label): array => [$label, ''];

        $trailPivot = static fn (): array => ['', ''];



        $siteTotals = [];

        foreach ($sites as $site) {

            $siteTotals[] = self::fmtDays((float) ($totals[$site['key']] ?? 0));

        }

        $gt = (float) ($footer['grand_total_days'] ?? 0);



        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_total_labor')),

            $siteTotals,

            [self::fmtDays($gt), ''],

        );



        $cashCells = [];

        foreach ($sites as $site) {

            $k = $site['key'];

            $cashCells[] = array_key_exists($k, $cash) ? self::fmtNullableDays((float) $cash[$k]) : '';

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_cash_paid')),

            $cashCells,

            $trailPivot(),

        );



        $countCells = [];

        foreach ($sites as $site) {

            $countCells[] = (string) ((int) ($empCt[$site['key']] ?? 0));

        }

        $out[] = array_merge(

            $leadPad($footerCountLabel),

            $countCells,

            $trailPivot(),

        );



        $wageContractCells = [];

        foreach ($sites as $site) {

            $wageContractCells[] = (string) ((int) ($wageContract[$site['key']] ?? 0));

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_wage_contract_unit')),

            $wageContractCells,

            $trailPivot(),

        );



        $banner = (string) ($footer['period_days_banner'] ?? '');

        $periodBySite = is_array($footer['period_days_by_site'] ?? null) ? $footer['period_days_by_site'] : [];

        $periodDayCountVal = (int) ($footer['period_day_count'] ?? 0);

        $periodColsTotal = (int) ($footer['period_days_columns_total'] ?? ($periodDayCountVal * count($sites)));

        if ($banner !== '') {

            $periodCells = [];

            foreach ($sites as $site) {

                $pk = $site['key'];

                $periodCells[] = self::fmtDays((float) ((int) ($periodBySite[$pk] ?? $periodDayCountVal)));

            }

            $out[] = array_merge(

                $leadPad($banner),

                $periodCells,

                [self::fmtDays((float) $periodColsTotal), ''],

            );

        }



        $actualCells = [];

        foreach ($sites as $site) {

            $k = $site['key'];

            $actualCells[] = array_key_exists($k, $actual) ? self::fmtNullableDays((float) $actual[$k]) : '';

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_actual_labor')),

            $actualCells,

            $trailPivot(),

        );



        $diffCells = [];

        foreach ($sites as $site) {

            $k = $site['key'];

            $diffCells[] = array_key_exists($k, $diff) ? self::fmtNullableDays((float) $diff[$k]) : '';

        }

        $out[] = array_merge(

            $leadPad(__('employee_working_summary.footer_difference')),

            $diffCells,

            $trailPivot(),

        );



        return $out;

    }



    private function styleEmployeeSheet(Worksheet $sheet): void

    {

        $sites = $this->report['sites'] ?? [];

        $rows = $this->report['rows'] ?? [];

        $footer = $this->report['footer'] ?? [];

        $nSites = count($sites);

        $lastColIdx = 13 + $nSites;

        $lastLetter = Coordinate::stringFromColumnIndex($lastColIdx);



        $sheet->mergeCells('A1:'.$lastLetter.'1');

        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->getStyle('A1')->applyFromArray([

            'font' => ['bold' => true, 'size' => 14],

            'alignment' => [

                'horizontal' => Alignment::HORIZONTAL_CENTER,

                'vertical' => Alignment::VERTICAL_CENTER,

                'wrapText' => true,

            ],

        ]);



        $headerRow = 2;

        $sheet->getStyle('A'.$headerRow.':'.$lastLetter.$headerRow)->applyFromArray([

            'font' => ['bold' => true],

        ]);



        $cLeadEnd = 6;

        $cSiteStart = 7;

        $cSiteEnd = 6 + max(0, $nSites);



        $sheet->getStyle('A'.$headerRow.':'.$this->colLetter($cLeadEnd).$headerRow)->applyFromArray([

            'fill' => [

                'fillType' => Fill::FILL_SOLID,

                'startColor' => ['rgb' => self::FILL_HEADER_GREEN],

            ],

        ]);



        if ($nSites > 0) {

            $sheet->getStyle($this->colLetter($cSiteStart).$headerRow.':'.$this->colLetter($cSiteEnd).$headerRow)->applyFromArray([

                'fill' => [

                    'fillType' => Fill::FILL_SOLID,

                    'startColor' => ['rgb' => self::FILL_HEADER_BLUE],

                ],

            ]);

        }



        $cAfterSites = 7 + max(0, $nSites);

        $sheet->getStyle($this->colLetter($cAfterSites).$headerRow.':'.$lastLetter.$headerRow)->applyFromArray([

            'fill' => [

                'fillType' => Fill::FILL_SOLID,

                'startColor' => ['rgb' => self::FILL_HEADER_GREEN],

            ],

        ]);



        $sheet->getRowDimension($headerRow)->setRowHeight(90);

        $this->applyEmployeeHeaderCellAlignments($sheet, $headerRow, $nSites);



        $numData = count($rows);

        $lastBodyRow = $headerRow;

        if ($numData > 0) {

            $firstDataRow = $headerRow + 1;

            $lastBodyRow = $firstDataRow + $numData - 1;

            $sheet->getStyle('A'.$firstDataRow.':'.$lastLetter.$lastBodyRow)->applyFromArray([

                'alignment' => [

                    'vertical' => Alignment::VERTICAL_CENTER,

                    'wrapText' => true,

                    'textRotation' => 0,

                ],

            ]);

            $sheet->getStyle('A'.$firstDataRow.':A'.$lastBodyRow)->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle($this->colLetter($cSiteStart).$firstDataRow.':'.$this->colLetter(6 + $nSites + 1).$lastBodyRow)->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

        } else {

            $lastBodyRow = $headerRow + 1;

        }



        $banner = (string) ($footer['period_days_banner'] ?? '');

        $footerRows = $banner !== '' ? 7 : 6;

        $footerStart = $numData > 0 ? $lastBodyRow + 1 : null;



        if ($footerStart !== null) {

            $footerEnd = $footerStart + $footerRows - 1;

            $sheet->getStyle('A'.$footerStart.':'.$lastLetter.$footerEnd)->applyFromArray([

                'font' => ['bold' => true],

                'alignment' => [

                    'vertical' => Alignment::VERTICAL_CENTER,

                    'wrapText' => true,

                    'textRotation' => 0,

                ],

            ]);

            $cashRow = $footerStart + 1;
            $contractRow = $footerStart + 3;
            $diffRow = $banner !== '' ? $footerStart + 6 : $footerStart + 5;

            if ($nSites > 0) {
                $colStart = $this->colLetter($cSiteStart);
                $colEnd = $this->colLetter(6 + $nSites + 1);

                $sheet->getStyle($colStart.$cashRow.':'.$colEnd.$cashRow)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFF2CC'],
                    ],
                ]);

                $sheet->getStyle($colStart.$contractRow.':'.$colEnd.$contractRow)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'C6E0B4'],
                    ],
                ]);

                $sheet->getStyle($colStart.$diffRow.':'.$colEnd.$diffRow)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FCE4D6'],
                    ],
                ]);
            }

            if ($banner !== '') {
                $periodRow = $footerStart + 4;
                $sheet->getStyle('C'.$periodRow)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'C00000']],
                ]);
            }



            $lastBodyRow = $footerEnd;

        }



        $sheet->getStyle('A'.$headerRow.':'.$lastLetter.$lastBodyRow)->applyFromArray([

            'borders' => [

                'allBorders' => [

                    'borderStyle' => Border::BORDER_THIN,

                    'color' => ['rgb' => '000000'],

                ],

            ],

        ]);



        $this->setEmployeeColumnWidths($sheet, $lastColIdx, $nSites);

    }



    /**

     * หัวคอลัมน์หน่วยงาน (ไซต์) อยู่กลุ่มฟ้า — ตำแหน่ง/ชื่อ/เลขบัญชี/ธนาคาร/หมายเหตุ แนวนอน ที่เหลือหมุน 90° ตามแบบฟอร์ม

     */

    private function applyEmployeeHeaderCellAlignments(Worksheet $sheet, int $headerRow, int $nSites): void

    {

        $lastCol = 13 + $nSites;

        $horizontalCols = [2, 3, 4, 11 + $nSites, 12 + $nSites, 13 + $nSites];

        $horizontalSet = array_flip($horizontalCols);



        for ($c = 1; $c <= $lastCol; $c++) {

            $coord = $this->colLetter($c).$headerRow;

            $isHorizontal = isset($horizontalSet[$c]);



            $sheet->getStyle($coord)->applyFromArray([

                'alignment' => [

                    'horizontal' => Alignment::HORIZONTAL_CENTER,

                    'vertical' => Alignment::VERTICAL_CENTER,

                    'wrapText' => true,

                    'textRotation' => $isHorizontal ? 0 : 90,

                ],

            ]);

        }

    }



    private function stylePivotSheet(Worksheet $sheet): void

    {

        $sites = $this->report['sites'] ?? [];

        $rows = $this->report['rows'] ?? [];

        $footer = $this->report['footer'] ?? [];

        $nSites = count($sites);

        $lastColIdx = 4 + $nSites;

        $lastLetter = Coordinate::stringFromColumnIndex($lastColIdx);



        $sheet->mergeCells('A1:'.$lastLetter.'1');

        $sheet->getStyle('A1')->applyFromArray([

            'font' => ['bold' => true, 'size' => 14],

            'alignment' => [

                'horizontal' => Alignment::HORIZONTAL_CENTER,

                'vertical' => Alignment::VERTICAL_CENTER,

                'wrapText' => true,

            ],

        ]);



        $headerRow = 2;

        $sheet->getStyle('A'.$headerRow.':'.$lastLetter.$headerRow)->applyFromArray([

            'font' => ['bold' => true],

            'fill' => [

                'fillType' => Fill::FILL_SOLID,

                'startColor' => ['rgb' => self::FILL_HEADER_GREEN],

            ],

            'alignment' => [

                'horizontal' => Alignment::HORIZONTAL_CENTER,

                'vertical' => Alignment::VERTICAL_CENTER,

                'wrapText' => true,

            ],

        ]);



        $numData = count($rows);

        if ($numData === 0) {

            $lastBodyRow = $headerRow + 1;

        } else {

            $banner = (string) ($footer['period_days_banner'] ?? '');

            $footerBlockRows = ($banner !== '' ? 7 : 6);

            $lastBodyRow = $headerRow + $numData + $footerBlockRows;

        }



        $sheet->getStyle('A'.$headerRow.':'.$lastLetter.$lastBodyRow)->applyFromArray([

            'borders' => [

                'allBorders' => [

                    'borderStyle' => Border::BORDER_THIN,

                    'color' => ['rgb' => '000000'],

                ],

            ],

        ]);



        for ($c = 1; $c <= $lastColIdx; $c++) {

            $sheet->getColumnDimensionByColumn($c)->setWidth($c <= 2 ? 16 : 14);

        }

    }



    private function setEmployeeColumnWidths(Worksheet $sheet, int $lastColIdx, int $nSites): void

    {

        for ($c = 1; $c <= $lastColIdx; $c++) {

            $width = match (true) {

                $c === 1 => 4.5,

                $c === 2 => 10,

                $c === 3 => 24,

                $c === 4 => 10,

                $c === 5 => 8,

                $c === 6 => 8,

                $c >= 7 && $c <= 10 + $nSites => 5,

                $c === 11 + $nSites => 16,

                $c === 12 + $nSites => 12,

                $c === 13 + $nSites => 25,

                default => 14,

            };

            $sheet->getColumnDimensionByColumn($c)->setWidth($width);

        }

    }



    private function colLetter(int $columnIndex1Based): string

    {

        return Coordinate::stringFromColumnIndex($columnIndex1Based);

    }

}


