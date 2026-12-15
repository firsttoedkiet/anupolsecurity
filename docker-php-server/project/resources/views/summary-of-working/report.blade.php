@extends('layouts.app')



@section('page-title')

    {{ __('employee_working_summary.report_title') }}

@endsection



@section('breadcrumb')

    <ul class="breadcrumb mb-0">

        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>

        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>

        <li class="breadcrumb-item active">{{ __('employee_working_summary.report_title') }}</li>

    </ul>

@endsection



@push('css-page')

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/style.css">

@endpush



@section('content')

    <div class="row">

        <div class="col-12">

            <div class="card mb-3">

                <div class="card-header">

                    <div class="row align-items-center g-2">

                        <div class="col">

                            <h5 class="mb-0">{{ __('employee_working_summary.report_title') }}</h5>

                        </div>

                    </div>

                </div>

                <div class="card-body">

                    <p class="small text-muted mb-3">{{ __('employee_working_summary.report_intro_hint') }}</p>

                    @php

                        $scopeCurrent = old('period_scope', request('period_scope', $periodScope ?? \App\Models\EmployeeWorkingSummary::PERIOD_SCOPE_HALF));

                        $rangeStartVal = old('range_start', request('range_start'));

                        $rangeEndVal = old('range_end', request('range_end'));

                        $periodMonthVal = (int) old('period_month', request('period_month', $periodMonth));

                        $periodYearBeVal = (int) old('period_year_be', request('period_year_be', $periodYearBe));

                    @endphp

                    {{ Form::open(['route' => 'summary-of-working.report', 'method' => 'GET', 'id' => 'ews-report-form']) }}
                    {{ Form::hidden('run', '1') }}



                    <div class="row g-3 mb-1">

                        <div class="col-lg-5">

                            {{ Form::label('period_scope', __('employee_working_summary.period_scope'), ['class' => 'form-label mb-1']) }}

                            {{ Form::select('period_scope', \App\Models\EmployeeWorkingSummary::periodScopeLabels(), $scopeCurrent, ['class' => 'form-select ews-select2', 'id' => 'ews-period-scope', 'onchange' => 'window.ewsApplyReportScope && window.ewsApplyReportScope()']) }}

                            <div class="form-text">{{ __('employee_working_summary.period_scope_help') }}</div>

                        </div>

                        <div class="col-lg-7">

                            {{ Form::label('report_view', __('employee_working_summary.report_view'), ['class' => 'form-label mb-1']) }}

                            {{ Form::select('report_view', \App\Models\EmployeeWorkingSummary::reportViewLabels(), old('report_view', request('report_view', $reportView ?? \App\Models\EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE)), ['class' => 'form-select ews-select2', 'id' => 'ews-report-view']) }}

                            <div class="form-text">{{ __('employee_working_summary.report_view_help') }}</div>

                        </div>

                    </div>



                    <div class="rounded border bg-light p-3 mt-3">

                        <div class="fw-semibold small text-muted mb-3 text-uppercase">{{ __('employee_working_summary.section_calendar') }}</div>



                        <div class="ews-scope-panel mb-0" data-show-for="range">

                            <div class="row g-3 align-items-end">

                                <div class="col-md-6">

                                    {{ Form::label('range_start', __('employee_working_summary.range_start'), ['class' => 'form-label']) }}

                                    {{ Form::text('range_start', $rangeStartVal, ['class' => 'form-control', 'id' => 'ews-range-start', 'autocomplete' => 'off', 'placeholder' => __('employee_working_summary.date_placeholder')]) }}

                                </div>

                                <div class="col-md-6">

                                    {{ Form::label('range_end', __('employee_working_summary.range_end'), ['class' => 'form-label']) }}

                                    {{ Form::text('range_end', $rangeEndVal, ['class' => 'form-control', 'id' => 'ews-range-end', 'autocomplete' => 'off', 'placeholder' => __('employee_working_summary.date_placeholder')]) }}

                                </div>

                            </div>

                        </div>



                        <div class="ews-scope-panel mb-0" id="ews-panel-calendar" data-show-for="half month year">

                            <input type="hidden" name="period_year_be" id="ews-h-year-be" value="{{ $periodYearBeVal }}">

                            <div class="row g-3 align-items-end">

                                <div class="col-md-6 col-lg-5 ews-cal-field" data-cal-for="half month">

                                    <input type="hidden" name="period_month" id="ews-h-month" value="{{ $periodMonthVal }}">

                                    {{ Form::label('ews-fp-monthyear', __('employee_working_summary.month_year_picker'), ['class' => 'form-label']) }}

                                    <input type="text" class="form-control" id="ews-fp-monthyear" autocomplete="off"

                                           placeholder="{{ __('employee_working_summary.month_year_placeholder') }}"

                                           readonly>

                                </div>

                                <div class="col-md-6 col-lg-4 ews-cal-field" data-cal-for="year">

                                    {{ Form::label('ews-fp-yearonly', __('employee_working_summary.year_picker_label'), ['class' => 'form-label']) }}

                                    <input type="text" class="form-control" id="ews-fp-yearonly" autocomplete="off"

                                           placeholder="{{ __('employee_working_summary.year_picker_placeholder') }}"

                                           readonly>

                                </div>

                                <div class="col-md-12 col-lg-5 ews-cal-field" data-cal-for="half">

                                    {{ Form::label('period_half', __('employee_working_summary.period_half'), ['class' => 'form-label']) }}

                                    {{ Form::select('period_half', \App\Models\EmployeeWorkingSummary::periodHalfLabels(), old('period_half', request('period_half', $periodHalf)), ['class' => 'form-select ews-select2', 'id' => 'ews-period-half']) }}

                                </div>

                            </div>

                        </div>

                    </div>



                    <div class="mt-4">

                        <div class="fw-semibold small text-muted mb-2 text-uppercase">{{ __('employee_working_summary.section_filters') }}</div>

                        <div class="row g-3">

                            <div class="col-lg-6">

                                {{ Form::label('guard_user_id', __('employee_working_summary.filter_guard'), ['class' => 'form-label']) }}

                                {{ Form::select('guard_user_id', ['' => ''] + $guards->pluck('name', 'id')->all(), old('guard_user_id', request('guard_user_id')), ['class' => 'form-select ews-select2', 'id' => 'ews-guard-user-id']) }}

                            </div>

                            <div class="col-lg-6">

                                {{ Form::label('client_id', __('employee_working_summary.filter_client'), ['class' => 'form-label']) }}

                                {{ Form::select('client_id', ['' => ''] + $clients->pluck('name', 'id')->all(), old('client_id', request('client_id')), ['class' => 'form-select ews-select2', 'id' => 'ews-client-id']) }}

                                <div class="form-text">{{ __('employee_working_summary.filter_client_help') }}</div>

                            </div>

                            <div class="col-md-6 col-lg-4">

                                {{ Form::label('min_total_days', __('employee_working_summary.min_total_days'), ['class' => 'form-label']) }}

                                {{ Form::number('min_total_days', old('min_total_days', request('min_total_days')), ['class' => 'form-control', 'step' => '0.01', 'min' => 0, 'placeholder' => __('employee_working_summary.optional')]) }}

                            </div>

                            <div class="col-md-6 col-lg-4">

                                {{ Form::label('max_total_days', __('employee_working_summary.max_total_days'), ['class' => 'form-label']) }}

                                {{ Form::number('max_total_days', old('max_total_days', request('max_total_days')), ['class' => 'form-control', 'step' => '0.01', 'min' => 0, 'placeholder' => __('employee_working_summary.optional')]) }}

                            </div>

                        </div>

                    </div>



                    <div class="mt-3">

                        <button type="submit" class="btn btn-primary">{{ __('employee_working_summary.apply_filters') }}</button>

                        <a href="{{ route('summary-of-working.report-export-excel', request()->query()) }}" class="btn btn-outline-success">{{ __('ส่งออก Excel') }}</a>

                    </div>

                </div>

            </div>



            <div class="card">

                <div class="card-body">

                    @include('summary-of-working.partials.report-table', [
                        'report' => $report,
                        'editable_row_remarks' => true,
                        'editable_footer_cells' => true,
                        'remark_form_id' => 'ews-report-form',
                    ])

                </div>

            </div>

            {{ Form::close() }}

        </div>

    </div>

@endsection



@push('script-page')

    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/index.js"></script>

    <script>

        (function () {

            function modes(el, attr) {

                return (el.getAttribute(attr) || '').trim().split(/\s+/).filter(Boolean);

            }



            function pad2(n) {

                return n < 10 ? '0' + n : String(n);

            }



            function beToCe(be) {

                return parseInt(be, 10) - 543;

            }

            var ewsFallbackMonth = {{ max(1, min(12, $periodMonthVal)) }};

            var ewsFallbackYearBe = {{ max(2460, min(2700, $periodYearBeVal)) }};



            function syncMonthYearDisplayInput() {

                var hm = document.getElementById('ews-h-month');

                var hy = document.getElementById('ews-h-year-be');

                var vis = document.getElementById('ews-fp-monthyear');

                if (!hm || !hy || !vis) {

                    return '';

                }

                var m = parseInt(hm.value, 10);

                var be = parseInt(hy.value, 10);

                if (!m || m < 1 || m > 12) {

                    m = ewsFallbackMonth;

                }

                if (!be || be < 2460) {

                    be = ewsFallbackYearBe;

                }

                var ce = beToCe(be);

                vis.value = ce + '-' + pad2(m) + '-01';

                return vis.value;

            }



            function syncYearOnlyDisplayInput() {

                var hy = document.getElementById('ews-h-year-be');

                var vis = document.getElementById('ews-fp-yearonly');

                if (!hy || !vis) {

                    return '';

                }

                var be = parseInt(hy.value, 10);

                if (!be || be < 2460) {

                    be = ewsFallbackYearBe;

                }

                vis.value = beToCe(be) + '-06-01';

                return vis.value;

            }



            function applyEwsScope() {

                var sel = document.getElementById('ews-period-scope');

                if (!sel) {

                    return;

                }

                var scope = String(sel.value || '').trim();

                document.querySelectorAll('.ews-scope-panel').forEach(function (panel) {

                    var show = modes(panel, 'data-show-for').indexOf(scope) !== -1;

                    panel.style.display = show ? '' : 'none';

                    panel.querySelectorAll('input,select,textarea').forEach(function (field) {

                        field.disabled = !show;

                    });

                });

                var cal = document.getElementById('ews-panel-calendar');

                if (cal && cal.style.display !== 'none') {

                    cal.querySelectorAll('.ews-cal-field').forEach(function (box) {

                        var showCal = modes(box, 'data-cal-for').indexOf(scope) !== -1;

                        box.style.display = showCal ? '' : 'none';

                        box.querySelectorAll('input,select,textarea').forEach(function (field) {

                            field.disabled = !showCal;

                        });

                    });

                }

                if (window.ewsReportFp && typeof window.ewsReportFp.syncFromHidden === 'function') {

                    window.ewsReportFp.syncFromHidden();

                }

            }



            function initEwsSelect2() {

                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {

                    return;

                }

                var $ = jQuery;

                var $form = $('#ews-report-form');

                var allPh = @json(__('employee_working_summary.filter_all'));

                var pairs = [

                    { sel: '#ews-period-scope', clear: false, ph: '' },

                    { sel: '#ews-report-view', clear: false, ph: '' },

                    { sel: '#ews-period-half', clear: false, ph: '' },

                    { sel: '#ews-guard-user-id', clear: true, ph: allPh },

                    { sel: '#ews-client-id', clear: true, ph: allPh }

                ];

                pairs.forEach(function (p) {

                    var $el = $(p.sel);

                    if (!$el.length) {

                        return;

                    }

                    if ($el.hasClass('select2-hidden-accessible')) {

                        $el.select2('destroy');

                    }

                    $el.select2({

                        width: '100%',

                        allowClear: p.clear,

                        placeholder: p.ph,

                        dropdownParent: $form,

                    });

                });

            }



            function initEwsFlatpickr() {

                if (typeof flatpickr === 'undefined' || typeof monthSelectPlugin !== 'function') {

                    return;

                }

                var thLoc = (flatpickr.l10ns && flatpickr.l10ns.th) ? flatpickr.l10ns.th : undefined;



                var rs = document.getElementById('ews-range-start');

                var re = document.getElementById('ews-range-end');

                var fpRangeOpts = {

                    dateFormat: 'Y-m-d',

                    allowInput: false,

                    disableMobile: true,

                };

                if (thLoc) {

                    fpRangeOpts.locale = thLoc;

                }

                if (rs && !rs._flatpickr) {

                    flatpickr(rs, fpRangeOpts);

                }

                if (re && !re._flatpickr) {

                    flatpickr(re, fpRangeOpts);

                }



                var myIn = document.getElementById('ews-fp-monthyear');

                var yoIn = document.getElementById('ews-fp-yearonly');

                var hm = document.getElementById('ews-h-month');

                var hy = document.getElementById('ews-h-year-be');



                var fpMonthOpts = {

                    disableMobile: true,

                    allowInput: false,

                    plugins: [

                        monthSelectPlugin({

                            shorthand: true,

                            dateFormat: 'Y-m-d',

                            altFormat: 'F Y',

                        })

                    ],

                    onChange: function (dates) {

                        if (!dates.length || !hm || !hy) {

                            return;

                        }

                        var d = dates[0];

                        hm.value = String(d.getMonth() + 1);

                        hy.value = String(d.getFullYear() + 543);

                    }

                };

                if (thLoc) {

                    fpMonthOpts.locale = thLoc;

                }

                var fpMy = null;

                if (myIn && !myIn._flatpickr) {

                    var myDefault = syncMonthYearDisplayInput();

                    fpMonthOpts.defaultDate = myDefault || undefined;

                    fpMy = flatpickr(myIn, fpMonthOpts);

                }



                var fpYearOpts = {

                    disableMobile: true,

                    allowInput: false,

                    plugins: [

                        monthSelectPlugin({

                            shorthand: true,

                            dateFormat: 'Y-m-d',

                            altFormat: 'Y',

                        })

                    ],

                    onChange: function (dates) {

                        if (!dates.length || !hy) {

                            return;

                        }

                        hy.value = String(dates[0].getFullYear() + 543);

                    }

                };

                if (thLoc) {

                    fpYearOpts.locale = thLoc;

                }

                var fpYo = null;

                if (yoIn && !yoIn._flatpickr) {

                    var yoDefault = syncYearOnlyDisplayInput();

                    fpYearOpts.defaultDate = yoDefault || undefined;

                    fpYo = flatpickr(yoIn, fpYearOpts);

                }



                window.ewsReportFp = {

                    syncFromHidden: function () {

                        var myStr = syncMonthYearDisplayInput();

                        var yoStr = syncYearOnlyDisplayInput();

                        if (fpMy && myStr) {

                            fpMy.setDate(myStr, false);

                        }

                        if (fpYo && yoStr) {

                            fpYo.setDate(yoStr, false);

                        }

                    }

                };

            }



            var ewsPeriodScopeBusy = false;



            function runEwsPeriodScopeChange() {

                if (ewsPeriodScopeBusy) {

                    return;

                }

                ewsPeriodScopeBusy = true;

                try {

                    applyEwsScope();

                    initEwsSelect2();

                    if (window.ewsReportFp && window.ewsReportFp.syncFromHidden) {

                        window.ewsReportFp.syncFromHidden();

                    }

                } finally {

                    ewsPeriodScopeBusy = false;

                }

            }



            function bindPeriodScopeWatcher() {

                if (typeof jQuery === 'undefined') {

                    return;

                }

                var $s = jQuery('#ews-period-scope');

                if (!$s.length) {

                    return;

                }

                $s.off('.ewsPeriodScope');

                $s.on('change.ewsPeriodScope select2:select.ewsPeriodScope', runEwsPeriodScopeChange);

            }



            window.ewsApplyReportScope = runEwsPeriodScopeChange;



            document.addEventListener('DOMContentLoaded', function () {

                initEwsSelect2();

                bindPeriodScopeWatcher();

                applyEwsScope();

                initEwsFlatpickr();

                if (window.ewsReportFp && window.ewsReportFp.syncFromHidden) {

                    window.ewsReportFp.syncFromHidden();

                }

            });

        })();

    </script>

@endpush

