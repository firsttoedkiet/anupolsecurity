@php
    $chartDomId = $chartDomId ?? 'obj-report-chart';
@endphp
<div class="obj-report-doc">
    @include('partials.standard-print-styles')
<style>
        .obj-report-doc {
            color: #111;
            font-size: 14pt;
            line-height: 1.27;
        }

        .obj-report-doc .obj-title {
            text-align: center;
            font-weight: 700;
            font-size: 20pt;
            margin: 8px 0 18px;
        }

        .obj-report-doc .obj-meta-grid {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 6px 12px;
            margin-bottom: 14px;
            align-items: start;
        }

        .obj-report-doc .obj-meta-grid dt {
            font-weight: 600;
            margin: 0;
        }

        .obj-report-doc .obj-meta-grid dd {
            margin: 0;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .obj-report-doc .obj-section-title {
            font-weight: 700;
            margin: 18px 0 8px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 4px;
        }

        .obj-report-doc .obj-print-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 12pt;
        }

        .obj-report-doc .obj-print-table th,
        .obj-report-doc .obj-print-table td {
            border: 1px solid #000;
            padding: 4px 3px;
            vertical-align: middle;
            overflow-wrap: anywhere;
            white-space: normal;
        }

        .obj-report-doc .obj-print-table thead th {
            background: #f4f4f5;
            font-weight: 600;
            text-align: center;
        }

        .obj-report-doc .obj-print-table .obj-num {
            text-align: center;
            width: 36px;
        }

        .obj-report-doc .obj-print-table .obj-left {
            text-align: left;
        }

        .obj-report-doc .obj-chart-mount {
            min-height: 300px;
            margin-top: 8px;
        }
    </style>

    <h3 class="obj-title">{{ __('obj_report doc_title') }}</h3>

    <dl class="obj-meta-grid">
        <dt>{{ __('obj_report quality_objective') }}</dt>
        <dd>{{ $report->quality_objective }}</dd>
        <dt>{{ __('obj_report department') }}</dt>
        <dd>{{ $report->department }}</dd>
    </dl>

    <div class="table-responsive">
    <table class="table table-bordered table-sm mb-3 obj-print-table">
        <tbody>
            <tr>
                <th class="obj-left" style="width: 22%;">{{ __('obj_report indicator') }} (1)</th>
                <td class="obj-left">{{ $report->indicator_1 ?: '—' }}</td>
                <th class="obj-left" style="width: 18%;">{{ __('obj_report target') }} (1)</th>
                <td class="obj-left">{{ $report->target_1 ?: '—' }}</td>
            </tr>
            <tr>
                <th class="obj-left">{{ __('obj_report indicator') }} (2)</th>
                <td class="obj-left">{{ $report->indicator_2 ?: '—' }}</td>
                <th class="obj-left">{{ __('obj_report target') }} (2)</th>
                <td class="obj-left">{{ $report->target_2 ?: '—' }}</td>
            </tr>
        </tbody>
    </table>
    </div>

    <div class="obj-section-title">{{ __('obj_report section_performance') }}</div>
    <div class="table-responsive mb-3">
        <table class="table table-bordered obj-print-table mb-0">
            <thead>
                <tr>
                    <th style="width: 90px;">{{ __('obj_report row_item') }}</th>
                    @for ($m = 1; $m <= 12; $m++)
                        <th style="width: auto;">{{ __('obj_report month_short_'.$m) }}</th>
                    @endfor
                    <th style="width: 56px;">{{ __('obj_report average') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report->performanceRows as $prow)
                    <tr>
                        <td class="obj-left">{{ $prow->item_label }}</td>
                        @foreach ($prow->monthValues() as $mv)
                            <td class="text-center">{{ $mv !== null ? number_format($mv, 2, '.', '') : '' }}</td>
                        @endforeach
                        <td class="text-center">
                            @php $avgCell = $prow->averageNonNullMonths(); @endphp
                            {{ $avgCell !== null ? number_format($avgCell, 2, '.', '') : '—' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="obj-section-title">{{ __('obj_report section_chart') }}</div>
    <div id="{{ $chartDomId }}" class="obj-chart-mount"></div>

    <div class="obj-section-title">{{ __('obj_report section_analysis') }}</div>
    <div class="table-responsive">
        <table class="table table-bordered obj-print-table mb-0">
            <thead>
                <tr>
                    <th class="obj-num">{{ __('No.') }}</th>
                    <th>{{ __('obj_report col_root_cause') }}</th>
                    <th>{{ __('obj_report col_corrective') }}</th>
                    <th style="width: 110px;">{{ __('obj_report col_responsible') }}</th>
                    <th style="width: 92px;">{{ __('obj_report col_target_date') }}</th>
                    <th style="width: 92px;">{{ __('obj_report col_actual_date') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report->analysisRows as $ix => $arow)
                    <tr>
                        <td class="obj-num">{{ $loop->iteration }}</td>
                        <td class="obj-left">{{ $arow->root_cause_analysis ?: '—' }}</td>
                        <td class="obj-left">{{ $arow->corrective_action ?: '—' }}</td>
                        <td class="obj-left">{{ $arow->responsible_person ?: '—' }}</td>
                        <td class="text-center">{{ btDate($arow->target_completion_date, 'd/m/Y') ?: '—' }}</td>
                        <td class="text-center">{{ btDate($arow->actual_completion_date, 'd/m/Y') ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
