@extends('layouts.app')
@php use Collective\Html\FormFacade as Form; @endphp
@section('page-title')
    {{ __('User payroll accounting') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('user-payroll.index') }}">{{ __('Payroll accounting') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">
                {{ __('User payroll accounting') }}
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

            function setDates(start, end) {
                $('input[name="start_date"]').val(moment(start).format("YYYY-MM-DD"));
                $('input[name="end_date"]').val(moment(end).format("YYYY-MM-DD"));
            }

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

            $('#salary_month').on('change', function() {
                let month = $(this).val();
                if (month) {
                    let start = moment(month, "YYYY-MM").startOf('month');
                    let end = moment(month, "YYYY-MM").endOf('month');
                    setDates(start, end);
                }
            });

            $(document).on('change', '.payroll_type', function() {
                let useDateRange = $(this).prop('checked');

                $('#salary_month').toggleClass('d-none', useDateRange);
                $('#date_range').toggleClass('d-none', !useDateRange);

                if (useDateRange) {
                    let val = $('#date_range').val();
                    if (val) {
                        let parts = val.split(" - ").map(s => s.trim());
                        if (parts.length === 2) {
                            setDates(parts[0], parts[1]);
                        }
                    }
                } else {
                    $('#salary_month').trigger('change');
                }
            });

            $(document).on('change', '.generate_mode', function() {
                let isIndividual = $(this).prop('checked');
                $('.staff_individual_block').toggleClass('d-none', !isIndividual);
                $('.staff_individual_block select[name="user_id"]').prop('disabled', !isIndividual);
                if (!isIndividual) {
                    $('.staff_individual_block select[name="user_id"]').val('').trigger('change');
                }
            });
            $('.generate_mode').trigger('change');

            function initUserPayrollFilterSelect2(selector, placeholder) {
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

            initUserPayrollFilterSelect2('#user_payroll_filter_user_id', @json(__('Select User')));

            $('.item_type').trigger('click');
            $('#salary_month').trigger('change');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">

                <div class="card-header">
                    <div class="row align-items-center g-2 flex-wrap">
                        <div class="col-12 col-md">
                            <h5>{{ __('Generated Payroll List') }}</h5>
                        </div>
                        @if (Gate::check('generate user payroll') || Gate::check('manage user payroll') || Gate::check('manage user time attendance'))
                            <div class="col-12 col-md-auto">
                                <form action="{{ route('user-payroll.store') }}" method="post">
                                    @csrf
                                    <div class="d-flex flex-wrap gap-2 align-items-end">
                                        <div>
                                            <b>{{ Form::label('generate_mode', __('Generate Mode'), ['class' => 'form-label']) }}</b>
                                            <div class="form-check form-switch custom-switch-v1 form-check-inline">
                                                {!! Form::checkbox('generate_mode', 'individual', false, [
                                                    'class' => 'form-check-input input-primary generate_mode',
                                                    'id' => 'generateModeUserIndividual',
                                                ]) !!}
                                                <b>{{ Form::label('generateModeUserIndividual', __('Individual'), ['class' => 'form-label']) }}</b>
                                            </div>
                                        </div>
                                        <div class="staff_individual_block d-none">
                                            <b>{{ Form::label('user_id', __('User'), ['class' => 'form-label']) }}</b>
                                            {!! Form::select('user_id', $staff, null, ['class' => 'form-control hidesearch']) !!}
                                        </div>
                                        <div>
                                            <b>{{ Form::label('Month', __('Month'), ['class' => 'form-label']) }}</b>
                                            <div class="form-check form-switch custom-switch-v1 form-check-inline">
                                                {!! Form::hidden('payroll_type', 'monthly') !!}
                                                {!! Form::checkbox('payroll_type', 'manually', false, [
                                                    'class' => 'form-check-input input-primary payroll_type',
                                                    'id' => 'customCheckUserPayroll',
                                                ]) !!}
                                                <b>{{ Form::label('customCheckUserPayroll', __('Manually'), ['class' => 'form-label']) }}</b>
                                            </div>
                                            {!! Form::month('salary_month', now(), [
                                                'class' => 'form-control',
                                                'required' => true,
                                                'id' => 'salary_month',
                                            ]) !!}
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
                    @if (Gate::check('show patrol work') || Gate::check('manage patrol work'))
                        <div class="alert alert-light border mb-3" role="alert">
                            <small class="text-muted">
                                {{ __('Payroll includes completed patrol check-in/out (สายตรวจ) in the selected period, combined with assignment time attendance.') }}
                                <a href="{{ route('patrol-work.index') }}" class="ms-1">{{ __('Patrol work') }}</a>
                            </small>
                        </div>
                    @endif
                    <form method="GET" action="{{ route('user-payroll.index') }}" class="mb-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-auto payroll-filter-select2-wrap">
                                <label class="form-label" for="user_payroll_filter_user_id">{{ __('User') }}</label>
                                {!! Form::select('user_id', $staff, request('user_id'), ['class' => 'form-control hidesearch', 'id' => 'user_payroll_filter_user_id']) !!}
                            </div>
                            <div class="col-auto">
                                <label class="form-label" for="user_payroll_filter_status">{{ __('Status') }}</label>
                                <select name="status" id="user_payroll_filter_status" class="form-control form-select">
                                    <option value="">{{ __('All') }}</option>
                                    <option value="Unpaid" {{ request('status') === 'Unpaid' ? 'selected' : '' }}>{{ __('Unpaid') }}</option>
                                    <option value="Paid" {{ request('status') === 'Paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                                </select>
                            </div>
                            @include('payroll.partials.index-period-filter', [
                                'filterMonthId' => 'user_payroll_filter_salary_month',
                                'filterScopeId' => 'user_payroll_filter_period_scope',
                            ])
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter"></i> {{ __('Search') }}
                                </button>
                            </div>
                            <div class="col-auto">
                                <a href="{{ route('user-payroll.index') }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-refresh"></i> {{ __('Clear') }}
                                </a>
                            </div>
                        </div>
                    </form>
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('ID') }}</th>
                                    <th>{{ __('User name') }}</th>
                                    <th>{{ __('Type') }}</th>
                                    <th>{{ __('Pay Start Date') }}</th>
                                    <th>{{ __('Pay End Date') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    @if (Gate::check('edit user payroll') || Gate::check('show user payroll') || Gate::check('delete user payroll') || Gate::check('edit user time attendance') || Gate::check('show user time attendance') || Gate::check('delete user time attendance'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($PayRolls as $item)
                                    <tr>
                                        <td>{{ payrollPrefix().$item->payroll_id }}</td>
                                        <td>{{ optional($item->UserData)->name }}</td>
                                        <td>{{ optional($item->UserData)->type ?? '' }}</td>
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
                                        @if (Gate::check('edit user payroll') || Gate::check('show user payroll') || Gate::check('delete user payroll') || Gate::check('edit user time attendance') || Gate::check('show user time attendance') || Gate::check('delete user time attendance'))
                                            <td>
                                                @if (Gate::check('show user payroll') || Gate::check('show user time attendance'))
                                                    <a class="avtar avtar-xs btn-link-info text-info customModal"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Show Payroll') }}"
                                                        href="{{ route('user-payroll.show', encrypt($item->id)) }}"> <i
                                                            data-feather="eye"></i></a>
                                                @endif
                                                @if (Gate::check('edit user payroll') || Gate::check('edit user time attendance'))
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Edit') }}" href="#!"
                                                        data-url="{{ route('user-payroll.edit', encrypt($item->id)) }}"
                                                        data-title="{{ __('Edit user payroll') }}"
                                                        data-size="xl"> <i
                                                            data-feather="edit"></i></a>
                                                @endif
                                                @if (Gate::check('delete user payroll') || Gate::check('delete user time attendance'))
                                                    {!! Form::open([
                                                        'method' => 'DELETE',
                                                        'class' => 'd-inline',
                                                        'route' => ['user-payroll.destroy', encrypt($item->id)],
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
                                $userPayrollHasActionColumn = Gate::check('edit user payroll') || Gate::check('show user payroll') || Gate::check('delete user payroll') || Gate::check('edit user time attendance') || Gate::check('show user time attendance') || Gate::check('delete user time attendance');
                                $userPayrollTotalLabelColspan = 5;
                            @endphp
                            <tfoot>
                                <tr class="table-light">
                                    <th scope="row" colspan="{{ $userPayrollTotalLabelColspan }}" class="text-end">{{ __('Total amount') }}</th>
                                    <th class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($payrollsTotalSalary)) }}</th>
                                    <th></th>
                                    @if ($userPayrollHasActionColumn)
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
