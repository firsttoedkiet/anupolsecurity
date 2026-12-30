@php
    $sites = $report['sites'] ?? [];
    $rows = $report['rows'] ?? [];
    $footer = $report['footer'] ?? [];
    $editableRowRemarks = $editableRowRemarks ?? false;
    $editableFooterCells = $editableFooterCells ?? false;
    $remarkFormId = $remarkFormId ?? null;
    $rv = $report['report_view'] ?? \App\Models\EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;
    $isEmployee = $rv === \App\Models\EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;
    $leadCols = $isEmployee ? 6 : 2;
    $trailCols = $isEmployee ? 7 : 0;
    $pivotRemarkCol = $isEmployee ? 0 : 1;
    $tableMinCols = $leadCols + count($sites) + 1 + $trailCols + $pivotRemarkCol;
@endphp

<style>
    .ews-table { border-collapse: collapse; width: 100%; table-layout: auto; font-size: 11px; }
    .ews-table th, .ews-table td { border: 1px solid #000; padding: 4px 5px; vertical-align: middle; word-wrap: break-word; }
    .ews-table th { font-weight: 700; text-align: center; background: #e8f0fe; }
    .ews-num { text-align: center; white-space: nowrap; }
    .ews-str { text-align: left; }
    .ews-footer-label { font-weight: 600; background: #f5f5f5; }
    .ews-title { text-align: center; font-weight: 700; font-size: 16px; margin-bottom: 10px; }
    .ews-sub { text-align: center; font-size: 12px; margin-bottom: 12px; }
    .ews-note-red { color: #c00; font-size: 11px; margin-top: 8px; white-space: pre-wrap; }
    .ews-footer-period { color: #c00; font-weight: 600; text-align: center; font-size: 11px; }
    .ews-footer-period-label { text-align: left; background: #fff; }
    .ews-table input.form-control.form-control-sm,
    .ews-table textarea.form-control { font-size: 11px; padding: 2px 4px; width: 100%; box-sizing: border-box; }
</style>

<div class="ews-title">{{ __('employee_working_summary.report_title') }}</div>
<div class="ews-sub">{{ $report['title_dates'] ?? '' }}</div>

<div class="table-responsive">
    <table class="ews-table">
        <thead>
            @if ($isEmployee)
                <tr>
                    <th>{{ __('employee_working_summary.col_no') }}</th>
                    <th>{{ __('employee_working_summary.col_position') }}</th>
                    <th>{{ __('employee_working_summary.col_name') }}</th>
                    <th>{{ __('employee_working_summary.col_join_date') }}</th>
                    <th>{{ __('employee_working_summary.col_rights') }}</th>
                    <th>{{ __('employee_working_summary.col_wage') }}</th>
                    @foreach ($sites as $site)
                        <th>{{ $site['label'] }}</th>
                    @endforeach
                    <th>{{ __('employee_working_summary.col_total') }}</th>
                    <th>{{ __('employee_working_summary.col_ot_holiday') }}</th>
                    <th>{{ __('employee_working_summary.col_supervisor') }}</th>
                    <th>{{ __('employee_working_summary.col_overtime') }}</th>
                    <th>{{ __('employee_working_summary.col_bank_account') }}</th>
                    <th>{{ __('employee_working_summary.col_bank') }}</th>
                    <th>{{ __('employee_working_summary.col_remarks') }}</th>
                </tr>
            @else
                <tr>
                    <th>{{ __('employee_working_summary.col_no') }}</th>
                    <th>{{ __('employee_working_summary.col_row_label') }}</th>
                    @foreach ($sites as $site)
                        <th>{{ $site['label'] }}</th>
                    @endforeach
                    <th>{{ __('employee_working_summary.col_total') }}</th>
                    <th>{{ __('employee_working_summary.col_remarks') }}</th>
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @if ($isEmployee)
                    <tr>
                        <td class="ews-num">{{ $row['index'] }}</td>
                        <td class="ews-str">{{ $row['position'] }}</td>
                        <td class="ews-str">{{ $row['name'] }}</td>
                        <td class="ews-num">{{ $row['join_date_display'] }}</td>
                        <td class="ews-str">{{ $row['benefits'] }}</td>
                        <td class="ews-num">{{ $row['wage'] }}</td>
                        @foreach ($sites as $site)
                            @php $d = (float) ($row['sites'][$site['key']] ?? 0); @endphp
                            <td class="ews-num">{{ $d == floor($d) ? (string) (int) $d : number_format($d, 2, '.', '') }}</td>
                        @endforeach
                        @php $t = (float) ($row['total_days'] ?? 0); @endphp
                        <td class="ews-num">{{ $t == floor($t) ? (string) (int) $t : number_format($t, 2, '.', '') }}</td>
                        <td class="ews-num">{{ $row['holiday_ot'] }}</td>
                        <td class="ews-num">{{ $row['supervisor_fee'] }}</td>
                        <td class="ews-str">{{ $row['overtime_note'] }}</td>
                        <td class="ews-str">{{ $row['bank_account'] }}</td>
                        <td class="ews-str">{{ $row['bank_name'] }}</td>
                        <td class="ews-str">
                            @if ($editableRowRemarks)
                                @php
                                    $rk = (string) ($row['remark_key'] ?? '');
                                    $remarkAttrs = ['class' => 'form-control form-control-sm', 'autocomplete' => 'off'];
                                    if (! empty($remarkFormId)) {
                                        $remarkAttrs['form'] = $remarkFormId;
                                    }
                                @endphp
                                {{ Form::text('row_remarks['.$rk.']', (string) ($row['remarks'] ?? ''), $remarkAttrs) }}
                            @else
                                {{ $row['remarks'] ?? '' }}
                            @endif
                        </td>
                    </tr>
                @else
                    <tr>
                        <td class="ews-num">{{ $row['index'] }}</td>
                        <td class="ews-str">{{ $row['label'] ?? '' }}</td>
                        @foreach ($sites as $site)
                            @php $d = (float) ($row['sites'][$site['key']] ?? 0); @endphp
                            <td class="ews-num">{{ $d == floor($d) ? (string) (int) $d : number_format($d, 2, '.', '') }}</td>
                        @endforeach
                        @php $t = (float) ($row['total_days'] ?? 0); @endphp
                        <td class="ews-num">{{ $t == floor($t) ? (string) (int) $t : number_format($t, 2, '.', '') }}</td>
                        <td class="ews-str">
                            @if ($editableRowRemarks)
                                @php
                                    $rk = (string) ($row['remark_key'] ?? '');
                                    $remarkAttrs = ['class' => 'form-control form-control-sm', 'autocomplete' => 'off'];
                                    if (! empty($remarkFormId)) {
                                        $remarkAttrs['form'] = $remarkFormId;
                                    }
                                @endphp
                                {{ Form::text('row_remarks['.$rk.']', (string) ($row['remarks'] ?? ''), $remarkAttrs) }}
                            @else
                                {{ $row['remarks'] ?? '' }}
                            @endif
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="{{ $tableMinCols }}" class="text-center py-3">{{ __('ไม่พบข้อมูล') }}</td>
                </tr>
            @endforelse
        </tbody>
        @if (count($rows) > 0)
            <tbody>
                @php
                    $cash = $footer['cash_by_site'] ?? [];
                    $actual = $footer['actual_labor_by_site'] ?? [];
                    $diff = $footer['difference_by_site'] ?? [];
                    $totals = $footer['totals_by_site'] ?? [];
                    $empCt = $footer['employee_count_by_site'] ?? [];
                    $wageContract = $footer['wage_contract_by_site'] ?? [];
                    $footerCountLabel = $footer['footer_count_label'] ?? __('employee_working_summary.footer_employee_labor_count');
                    $periodBySite = is_array($footer['period_days_by_site'] ?? null) ? $footer['period_days_by_site'] : [];
                    $periodDayCountVal = (int) ($footer['period_day_count'] ?? 0);
                    $periodColsTotal = (int) ($footer['period_days_columns_total'] ?? ($periodDayCountVal * count($sites)));
                    $footerInputValue = static function (string $field, mixed $stored): string {
                        $r = request($field);
                        if ($r !== null && $r !== '') {
                            return (string) $r;
                        }
                        if ($stored !== null && $stored !== '') {
                            $f = (float) $stored;

                            return $f == floor($f) ? (string) (int) $f : number_format($f, 2, '.', '');
                        }

                        return '';
                    };
                    $footerNumAttrsBase = ['class' => 'form-control form-control-sm', 'step' => 'any'];
                    if (! empty($remarkFormId)) {
                        $footerNumAttrsBase['form'] = $remarkFormId;
                    }
                @endphp
                <tr>
                    <td class="ews-footer-label" colspan="{{ $leadCols }}">{{ __('employee_working_summary.footer_total_labor') }}</td>
                    @foreach ($sites as $site)
                        @php $k = $site['key']; $v = (float) ($totals[$k] ?? 0); @endphp
                        <td class="ews-num">{{ $v == floor($v) ? (string) (int) $v : number_format($v, 2, '.', '') }}</td>
                    @endforeach
                    @php $gt = (float) ($footer['grand_total_days'] ?? 0); @endphp
                    <td class="ews-num">{{ $gt == floor($gt) ? (string) (int) $gt : number_format($gt, 2, '.', '') }}</td>
                    @if ($isEmployee && $trailCols > 0)
                        <td colspan="{{ $trailCols }}"></td>
                    @elseif ($pivotRemarkCol > 0)
                        <td></td>
                    @endif
                </tr>
                <tr>
                    <td class="ews-footer-label" colspan="{{ $leadCols }}">{{ __('employee_working_summary.footer_cash_paid') }}</td>
                    @foreach ($sites as $site)
                        @php
                            $k = $site['key'];
                            $fieldCash = 'cash_'.$k;
                            $v = isset($cash[$k]) ? (float) $cash[$k] : null;
                        @endphp
                        <td class="ews-num">
                            @if ($editableFooterCells)
                                {{ Form::number($fieldCash, $footerInputValue($fieldCash, $v), $footerNumAttrsBase) }}
                            @else
                                {{ $v === null ? '' : ($v == floor($v) ? (string) (int) $v : number_format($v, 2, '.', '')) }}
                            @endif
                        </td>
                    @endforeach
                    <td></td>
                    @if ($isEmployee && $trailCols > 0)
                        <td colspan="{{ $trailCols }}"></td>
                    @elseif ($pivotRemarkCol > 0)
                        <td></td>
                    @endif
                </tr>
                <tr>
                    <td class="ews-footer-label" colspan="{{ $leadCols }}">{{ $footerCountLabel }}</td>
                    @foreach ($sites as $site)
                        @php $k = $site['key']; @endphp
                        <td class="ews-num">{{ $empCt[$k] ?? 0 }}</td>
                    @endforeach
                    <td></td>
                    @if ($isEmployee && $trailCols > 0)
                        <td colspan="{{ $trailCols }}"></td>
                    @elseif ($pivotRemarkCol > 0)
                        <td></td>
                    @endif
                </tr>
                <tr>
                    <td class="ews-footer-label" colspan="{{ $leadCols }}">{{ __('employee_working_summary.footer_wage_contract_unit') }}</td>
                    @foreach ($sites as $site)
                        @php $k = $site['key']; @endphp
                        <td class="ews-num">{{ $wageContract[$k] ?? 0 }}</td>
                    @endforeach
                    <td></td>
                    @if ($isEmployee && $trailCols > 0)
                        <td colspan="{{ $trailCols }}"></td>
                    @elseif ($pivotRemarkCol > 0)
                        <td></td>
                    @endif
                </tr>
                <tr>
                    <td class="ews-footer-period ews-footer-period-label" colspan="{{ $leadCols }}">{{ $footer['period_days_banner'] ?? '' }}</td>
                    @foreach ($sites as $site)
                        @php
                            $pk = $site['key'];
                            $pd = (int) ($periodBySite[$pk] ?? $periodDayCountVal);
                        @endphp
                        <td class="ews-num ews-footer-period">{{ $pd }}</td>
                    @endforeach
                    <td class="ews-num ews-footer-period">{{ $periodColsTotal }}</td>
                    @if ($isEmployee && $trailCols > 0)
                        <td colspan="{{ $trailCols }}"></td>
                    @elseif ($pivotRemarkCol > 0)
                        <td></td>
                    @endif
                </tr>
                <tr>
                    <td class="ews-footer-label" colspan="{{ $leadCols }}">{{ __('employee_working_summary.footer_actual_labor') }}</td>
                    @foreach ($sites as $site)
                        @php
                            $k = $site['key'];
                            $fieldActual = 'actual_'.$k;
                            $v = isset($actual[$k]) ? (float) $actual[$k] : null;
                        @endphp
                        <td class="ews-num">
                            @if ($editableFooterCells)
                                {{ Form::number($fieldActual, $footerInputValue($fieldActual, $v), $footerNumAttrsBase) }}
                            @else
                                {{ $v === null ? '' : ($v == floor($v) ? (string) (int) $v : number_format($v, 2, '.', '')) }}
                            @endif
                        </td>
                    @endforeach
                    <td></td>
                    @if ($isEmployee && $trailCols > 0)
                        <td colspan="{{ $trailCols }}"></td>
                    @elseif ($pivotRemarkCol > 0)
                        <td></td>
                    @endif
                </tr>
                <tr>
                    <td class="ews-footer-label" colspan="{{ $leadCols }}">{{ __('employee_working_summary.footer_difference') }}</td>
                    @foreach ($sites as $site)
                        @php
                            $k = $site['key'];
                            $fieldDiff = 'diff_'.$k;
                            $v = isset($diff[$k]) ? (float) $diff[$k] : null;
                        @endphp
                        <td class="ews-num">
                            @if ($editableFooterCells)
                                {{ Form::number($fieldDiff, $footerInputValue($fieldDiff, $v), $footerNumAttrsBase) }}
                            @else
                                {{ $v === null ? '' : ($v == floor($v) ? (string) (int) $v : number_format($v, 2, '.', '')) }}
                            @endif
                        </td>
                    @endforeach
                    <td></td>
                    @if ($isEmployee && $trailCols > 0)
                        <td colspan="{{ $trailCols }}"></td>
                    @elseif ($pivotRemarkCol > 0)
                        <td></td>
                    @endif
                </tr>
            </tbody>
        @endif
    </table>
</div>

@if (! empty($footer['cash_labor_rows']))
    <div class="mt-3">
        <strong>{{ __('employee_working_summary.cash_labor_summary') }}</strong>
        <div class="table-responsive">
        <table class="ews-table mt-1" style="max-width:480px;">
            <thead>
                <tr>
                    <th>{{ __('client') }}</th>
                    <th>{{ __('employee_working_summary.footer_cash_paid') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($footer['cash_labor_rows'] as $clr)
                    <tr>
                        <td>{{ $clr['unit'] ?? '' }}</td>
                        <td class="ews-num">{{ isset($clr['cash']) && $clr['cash'] !== null ? $clr['cash'] : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
@endif

@if (! empty($footer['footer_notes']))
    <div class="ews-note-red">{{ $footer['footer_notes'] }}</div>
@endif
