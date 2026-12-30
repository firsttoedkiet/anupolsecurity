@extends('layouts.app')
@php
use Collective\Html\FormFacade as Form;
@endphp
@section('page-title')
    {{ __('Payroll') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                {{ __('Payroll') }}
            </a>
        </li>
    </ul>
@endsection

@push('css-page')
    <link rel="stylesheet" href="{{ asset('assets/css/daterangepicker/daterangepicker.css') }}" />
    <style>
        .payroll-filter-select2-wrap {
            min-width: 220px;
        }
        .payroll-filter-select2-wrap .select2-container {
            width: 100% !important;
        }
    </style>
@endpush

@push('script-page')
    <script src="{{ asset('assets/js/momentjs/moment.min.js') }}"></script>
    <script src="{{ asset('assets/js/daterangepicker/daterangepicker.min.js') }}"></script>
    <script>
        $(document).ready(function() {

            // 🔹 Helper: set hidden inputs
            function setDates(start, end) {
                $('input[name="start_date"]').val(moment(start).format("YYYY-MM-DD"));
                $('input[name="end_date"]').val(moment(end).format("YYYY-MM-DD"));
            }

            // 🔹 Date Range Picker
            $('#date_range').daterangepicker({
                autoApply: true,
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear'
                }
            }, function(start, end) {
                $('#date_range').val(start.format('YYYY-MM-DD') + ' - ' + end.format('YYYY-MM-DD'));
                setDates(start, end);
            });

            function applyPayrollPeriodFromMonth() {
                let month = $('#salary_month').val();
                if (!month) {
                    return;
                }

                let base = moment(month, 'YYYY-MM', true);
                if (!base.isValid()) {
                    return;
                }

                let scope = $('#payroll_period_scope').val() || 'month';
                let start;
                let end;

                if (scope === 'first') {
                    start = base.clone().startOf('month');
                    end = base.clone().date(15);
                } else if (scope === 'second') {
                    start = base.clone().date(16);
                    end = base.clone().endOf('month');
                } else if (scope === 'period_26_25') {
                    start = base.clone().subtract(1, 'month').date(26);
                    end = base.clone().date(25);
                } else {
                    start = base.clone().startOf('month');
                    end = base.clone().endOf('month');
                }

                setDates(start, end);
            }

            // 🔹 Month / period picker
            $('#salary_month, #payroll_period_scope').on('change', function() {
                applyPayrollPeriodFromMonth();
            });

            // 🔹 Payroll Type Toggle (month vs custom date range)
            $(document).on('change', '.payroll_type', function() {
                let useDateRange = $(this).prop('checked');

                $('#salary_month_wrap').toggleClass('d-none', useDateRange);
                $('#payroll_period_scope_wrap').toggleClass('d-none', useDateRange);
                $('#date_range').toggleClass('d-none', !useDateRange);

                if (useDateRange) {
                    let val = $('#date_range').val();
                    if (val) {
                        let [start, end] = val.split(" - ").map(s => s.trim());
                        setDates(start, end);
                    }
                } else {
                    applyPayrollPeriodFromMonth();
                }
            });

            // 🔹 Generate Mode Toggle (All vs Individual vs Unit)
            $(document).on('change', '.generate_mode', function() {
                let mode = $(this).val() || 'all';
                let isAll = mode === 'all';
                let isIndividual = mode === 'individual';
                let isUnit = mode === 'unit';

                $('.guard_type_block').toggleClass('d-none', !isAll);
                $('.guard_individual_block').toggleClass('d-none', !isIndividual);
                $('.guard_unit_block').toggleClass('d-none', !isUnit);

                $('select[name="guardType"]').prop('disabled', !isAll);
                $('.guard_individual_block select[name="guard_id"]').prop('disabled', !isIndividual);
                $('.guard_unit_block select[name="client_id"]').prop('disabled', !isUnit);

                if (isIndividual) {
                    $('select[name="guardType"]').val('');
                    $('.guard_unit_block select[name="client_id"]').val('');
                } else if (isUnit) {
                    $('select[name="guardType"]').val('');
                    $('.guard_individual_block select[name="guard_id"]').val('').trigger('change');
                } else {
                    $('.guard_individual_block select[name="guard_id"]').val('').trigger('change');
                    $('.guard_unit_block select[name="client_id"]').val('');
                }
            });
            $('.generate_mode').trigger('change');

            function initPayrollFilterSelect2(selector, placeholder) {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $sel = jQuery(selector);
                if (!$sel.length) {
                    return;
                }
                if ($sel.hasClass('select2-hidden-accessible')) {
                    $sel.select2('destroy');
                }
                $sel.select2({
                    width: '100%',
                    placeholder: placeholder,
                    allowClear: true,
                    dropdownParent: $sel.closest('form'),
                });
            }

            initPayrollFilterSelect2('#payroll_filter_guard_id', @json(__('Select Guard')));
            initPayrollFilterSelect2('#payroll_filter_client_id', @json('เลือกหน่วยงาน'));

            $('#payroll_filter_client_id').on('change', function() {
                $('#payroll_filter_guard_id').val('').trigger('change');
                $(this).closest('form').submit();
            });

            // 🔹 Auto-trigger on load
            $('.item_type').trigger('click');
            applyPayrollPeriodFromMonth();
        });

        (function() {
            function initPayrollBulkSelectAll() {
                var master = document.getElementById('payroll-bulk-select-all');
                if (!master) {
                    return;
                }
                var boxes = function() {
                    return Array.prototype.slice.call(document.querySelectorAll('input.payroll-bulk-cb'));
                };
                master.addEventListener('change', function() {
                    boxes().forEach(function(b) {
                        b.checked = master.checked;
                    });
                });
                boxes().forEach(function(b) {
                    b.addEventListener('change', function() {
                        var list = boxes();
                        var allChecked = list.length > 0;
                        list.forEach(function(item) {
                            if (!item.checked) {
                                allChecked = false;
                            }
                        });
                        master.checked = allChecked;
                    });
                });
                var form = document.getElementById('payroll-bulk-delete-form');
                if (form) {
                    form.addEventListener('submit', function(e) {
                        var checked = document.querySelectorAll('input.payroll-bulk-cb:checked');
                        if (checked.length === 0) {
                            e.preventDefault();
                            alert('กรุณาเลือกอย่างน้อย 1 รายการ');
                        }
                    });
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPayrollBulkSelectAll);
            } else {
                initPayrollBulkSelectAll();
            }
        })();
    </script>
@endpush

@section('content')
    @php
        $payrollShowBulkDelete = Gate::check('delete payroll') && \Auth::user()->type !== 'security guard';
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">

                <div class="card-header">
                    <div class="row align-items-center g-2 flex-wrap">
                        <div class="col-12 col-md">
                            <h5>{{ __('Generated Payroll List') }}</h5>
                        </div>
                        @if (Gate::check('genarate payroll'))
                            <div class="col-12 col-md-auto">
                                <form action="{{ route('payroll.store') }}" method="post">
                                    @csrf
                                    <div class="d-flex flex-wrap gap-2 align-items-end">
                                        <div>
                                            <b>{{ Form::label('generate_mode', __('Generate Mode'), ['class' => 'form-label']) }}</b>
                                            {!! Form::select(
                                                'generate_mode',
                                                [
                                                    'all' => __('All'),
                                                    'individual' => __('Individual'),
                                                    'unit' => __('หน่วยงาน'),
                                                ],
                                                'all',
                                                ['class' => 'form-control form-select generate_mode', 'id' => 'generateModeSelect'],
                                            ) !!}
                                        </div>
                                        <div class="guard_type_block">
                                            <b>{{ Form::label('guardType', __('Guard Type'), ['class' => 'form-label']) }}</b>
                                            {!! Form::select('guardType', $guardType, null, ['class' => 'form-control hidesearch']) !!}
                                        </div>
                                        <div class="guard_individual_block d-none">
                                            <b>{{ Form::label('guard_id', __('Guard'), ['class' => 'form-label']) }}</b>
                                            {!! Form::select('guard_id', $guard, null, ['class' => 'form-control hidesearch']) !!}
                                        </div>
                                        <div class="guard_unit_block d-none">
                                            <b>{{ Form::label('client_id', __('หน่วยงาน'), ['class' => 'form-label']) }}</b>
                                            {!! Form::select('client_id', $unit, null, ['class' => 'form-control hidesearch']) !!}
                                        </div>
                                        <div>
                                            <b>{{ Form::label('Month', __('Month'), ['class' => 'form-label']) }}</b>
                                            <div class="form-check form-switch custom-switch-v1 form-check-inline">
                                                {!! Form::hidden('payroll_type', 'monthly') !!}
                                                {!! Form::checkbox('payroll_type', 'manually', false, [
                                                    'class' => 'form-check-input input-primary payroll_type',
                                                    'id' => 'customCheckinl2',
                                                ]) !!}
                                                <b>{{ Form::label('manually', __('Manually'), ['class' => 'form-label']) }}</b>
                                            </div>
                                            <div id="salary_month_wrap">
                                                {!! Form::month('salary_month', now(), [
                                                    'class' => 'form-control',
                                                    'required' => true,
                                                    'id' => 'salary_month',
                                                ]) !!}
                                            </div>
                                            <div id="payroll_period_scope_wrap" class="mt-2">
                                                <label class="form-label mb-1" for="payroll_period_scope">{{ __('Period') }}</label>
                                                {!! Form::select(
                                                    'period_scope_generate',
                                                    \App\Services\PayRollService::indexPeriodScopeLabels(),
                                                    \App\Services\PayRollService::INDEX_PERIOD_MONTH,
                                                    ['class' => 'form-control form-select', 'id' => 'payroll_period_scope'],
                                                ) !!}
                                            </div>
                                            {{ Form::text('date_range', null, ['class' => 'form-control d-none', 'placeholder' => __('Select Date Range'), 'id' => 'date_range']) }}
                                        </div>
                                        <div>
                                            <input type="hidden" name="start_date">
                                            <input type="hidden" name="end_date">
                                            <button type="submit" class="btn btn-secondary">
                                                <i class="ti ti-receipt-2 align-text-bottom"></i> {{ __('Generate') }}
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card-body pt-0">
                    @if (\Auth::user()->type !== 'security guard')
                        <form method="GET" action="{{ route('payroll.index') }}" class="mb-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-auto payroll-filter-select2-wrap">
                                    <label class="form-label" for="payroll_filter_guard_id">{{ __('Guard') }}</label>
                                    {!! Form::select('guard_id', $guard, request('guard_id'), ['class' => 'form-control hidesearch', 'id' => 'payroll_filter_guard_id']) !!}
                                </div>
                                <div class="col-auto payroll-filter-select2-wrap">
                                    <label class="form-label" for="payroll_filter_client_id">{{ __('หน่วยงาน') }}</label>
                                    {!! Form::select('client_id', $unit, request('client_id'), ['class' => 'form-control hidesearch', 'id' => 'payroll_filter_client_id']) !!}
                                </div>
                                <div class="col-auto">
                                    <label class="form-label" for="payroll_filter_guard_type">{{ __('Guard Type') }}</label>
                                    {!! Form::select('guard_type', $guardType, request('guard_type'), ['class' => 'form-control form-select', 'id' => 'payroll_filter_guard_type']) !!}
                                </div>
                                <div class="col-auto">
                                    <label class="form-label" for="payroll_filter_status">{{ __('Status') }}</label>
                                    <select name="status" id="payroll_filter_status" class="form-control form-select">
                                        <option value="">{{ __('All') }}</option>
                                        <option value="Unpaid" {{ request('status') === 'Unpaid' ? 'selected' : '' }}>{{ __('Unpaid') }}</option>
                                        <option value="Paid" {{ request('status') === 'Paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                                    </select>
                                </div>
                                @include('payroll.partials.index-period-filter', [
                                    'filterMonthId' => 'payroll_filter_salary_month',
                                    'filterScopeId' => 'payroll_filter_period_scope',
                                ])
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-outline-secondary">
                                        <i class="ti ti-filter"></i> {{ __('Search') }}
                                    </button>
                                </div>
                                <div class="col-auto">
                                    <a href="{{ route('payroll.index') }}" class="btn btn-outline-secondary">
                                        <i class="ti ti-refresh"></i> {{ __('Clear') }}
                                    </a>
                                </div>
                                <div class="col-auto">
                                    <a class="btn btn-outline-success" href="{{ route('payroll.export-excel', request()->query()) }}" target="_blank" rel="noopener noreferrer">
                                        <i class="ti ti-file-export align-text-bottom"></i> {{ __('Export Excel') }}
                                    </a>
                                </div>
                            </div>
                        </form>
                    @else
                        <form method="GET" action="{{ route('payroll.index') }}" class="mb-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-auto">
                                    <label class="form-label" for="payroll_filter_status">{{ __('Status') }}</label>
                                    <select name="status" id="payroll_filter_status" class="form-control form-select">
                                        <option value="">{{ __('All') }}</option>
                                        <option value="Unpaid" {{ request('status') === 'Unpaid' ? 'selected' : '' }}>{{ __('Unpaid') }}</option>
                                        <option value="Paid" {{ request('status') === 'Paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                                    </select>
                                </div>
                                @include('payroll.partials.index-period-filter', [
                                    'filterMonthId' => 'payroll_filter_sg_salary_month',
                                    'filterScopeId' => 'payroll_filter_sg_period_scope',
                                ])
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-outline-secondary">
                                        <i class="ti ti-filter"></i> {{ __('Search') }}
                                    </button>
                                </div>
                                <div class="col-auto">
                                    <a href="{{ route('payroll.index') }}" class="btn btn-outline-secondary">
                                        <i class="ti ti-refresh"></i> {{ __('Clear') }}
                                    </a>
                                </div>
                                <div class="col-auto">
                                    <a class="btn btn-outline-success" href="{{ route('payroll.export-excel', request()->query()) }}" target="_blank" rel="noopener noreferrer">
                                        <i class="ti ti-file-export align-text-bottom"></i> {{ __('Export Excel') }}
                                    </a>
                                </div>
                            </div>
                        </form>
                    @endif
                    @if ($payrollShowBulkDelete)
                        <form id="payroll-bulk-delete-form" action="{{ route('payroll.bulk-destroy') }}" method="POST"
                            class="mb-3 d-flex flex-wrap align-items-center gap-2">
                            @csrf
                            <span class="text-muted small">เลือกรายการแล้วกดลบ</span>
                            <button type="submit" class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('ต้องการซ่อนรายการที่เลือกจากหน้าเว็บหรือไม่? (ข้อมูลยังอยู่ในระบบ)');">
                                <i class="ti ti-trash"></i> ลบที่เลือก
                            </button>
                        </form>
                    @endif
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @if ($payrollShowBulkDelete)
                                        <th class="text-center" style="width: 1%">
                                            <input type="checkbox" id="payroll-bulk-select-all" class="form-check-input"
                                                title="เลือกทั้งหมด" aria-label="เลือกทั้งหมด">
                                        </th>
                                    @endif
                                    <th>{{ __('ID') }}</th>
                                    <th>{{ __('Guard Name') }}</th>
                                    <th>{{ __('Guard Type') }}</th>
                                    <th>{{ __('Pay Start Date') }}</th>
                                    <th>{{ __('Pay End Date') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    @if (Gate::check('edit payroll') || Gate::check('show payroll') || Gate::check('delete payroll'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($PayRolls as $item)
                                    <tr>
                                        @if ($payrollShowBulkDelete)
                                            <td class="text-center">
                                                <input type="checkbox" form="payroll-bulk-delete-form" name="ids[]"
                                                    value="{{ encrypt($item->id) }}"
                                                    class="form-check-input payroll-bulk-cb"
                                                    aria-label="{{ __('Detete') }}">
                                            </td>
                                        @endif
                                        <td>{{ payrollPrefix().$item->payroll_id }}</td>
                                        <td>{{ optional($item->UserData)->name }}</td>
                                        <td>{{ optional(optional(optional($item->UserData)->guards)->types)->name ?? '' }}
                                        </td>
                                        <td>{{ dateFormat($item->start_date) }}</td>
                                        <td>{{ dateFormat($item->end_date) }}</td>
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($item->salary)) }}</td>
                                        <td>
                                            @if ($item->status == 'Unpaid')
                                                <span class="badge text-bg-danger">{{ __('Unpaid') }}</span>
                                            @elseif ($item->status == 'Paid')
                                                <span class="badge text-bg-success">{{ __('Paid') }}</span>
                                            @else
                                                <span class="badge text-bg-inof">{{ $item->status }}</span>
                                            @endif
                                        </td>
                                        @if (Gate::check('edit payroll') || Gate::check('show payroll') || Gate::check('delete payroll'))
                                            <td>
                                                @if (Gate::check('show payroll'))
                                                    <a class="avtar avtar-xs btn-link-info text-info customModal"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Show Payroll') }}"
                                                        href="{{ route('payroll.show', encrypt($item->id)) }}"> <i
                                                            data-feather="eye"></i></a>
                                                @endif
                                                @if (Gate::check('edit payroll'))
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Edit') }}" href="#!"
                                                        data-url="{{ route('payroll.edit', encrypt($item->id)) }}?v={{ $item->updated_at?->timestamp ?? time() }}"
                                                        data-title="{{ __('Edit payroll') }}"
                                                        data-size="xl"> <i
                                                            data-feather="edit"></i></a>
                                                @endif
                                                @if (Gate::check('delete payroll'))
                                                    {!! Form::open([
                                                        'method' => 'DELETE',
                                                        'class' => 'd-inline',
                                                        'route' => ['payroll.destroy', encrypt($item->id)],
                                                    ]) !!}
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                            data-feather="trash-2"></i></a>
                                                    {!! Form::close() !!}
                                                @endif

                                            </td>
                                        @endif
                                    </tr>
                                @endforeach

                            </tbody>
                            @php
                                $payrollHasActionColumn = Gate::check('edit payroll') || Gate::check('show payroll') || Gate::check('delete payroll');
                                $payrollTotalLabelColspan = $payrollShowBulkDelete ? 6 : 5;
                            @endphp
                            <tfoot>
                                <tr class="table-light">
                                    <th scope="row" colspan="{{ $payrollTotalLabelColspan }}" class="text-end">{{ __('Total amount') }}</th>
                                    <th class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($payrollsTotalSalary)) }}</th>
                                    <th></th>
                                    @if ($payrollHasActionColumn)
                                        <th></th>
                                    @endif
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $PayRolls])

                </div>
            </div>
        </div>
    </div>
@endsection
