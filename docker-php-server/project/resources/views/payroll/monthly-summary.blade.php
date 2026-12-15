@extends('layouts.app')
@php
use Collective\Html\FormFacade as Form;
use App\Services\PayrollMonthlySummaryService;
$activeKind = $payrollKind ?? PayrollMonthlySummaryService::KIND_GUARD;
@endphp
@section('page-title')
    {{ __('payroll.monthly_summary.title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        @if ($activeKind === PayrollMonthlySummaryService::KIND_USER)
            <li class="breadcrumb-item"><a href="{{ route('user-payroll.index') }}">{{ __('User payroll accounting') }}</a></li>
        @else
            <li class="breadcrumb-item"><a href="{{ route('payroll.index') }}">{{ __('Payroll') }}</a></li>
        @endif
        <li class="breadcrumb-item active"><a href="#">{{ __('payroll.monthly_summary.title') }}</a></li>
    </ul>
@endsection

@push('css-page')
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
    <script>
        $(document).ready(function() {
            function initMonthlySummaryFilterSelect2(selector, placeholder) {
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

            initMonthlySummaryFilterSelect2('#monthly_summary_guard_id', @json(__('Select Guard')));
            initMonthlySummaryFilterSelect2('#monthly_summary_user_id', @json(__('Select User')));
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('payroll.monthly_summary.title') }}</h5>
                    <p class="text-muted small mb-0">{{ __('payroll.monthly_summary.subtitle') }}</p>
                    <p class="text-muted small mb-0">{{ __('payroll.monthly_summary.subtitle_period_modes') }}</p>
                </div>
                <div class="card-body pt-0">
                    @if (($canGuard ?? false) && ($canUser ?? false))
                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link {{ $activeKind === PayrollMonthlySummaryService::KIND_GUARD ? 'active' : '' }}"
                                    href="{{ route('payroll-monthly-summary.index', array_merge(request()->except('payroll_kind'), ['payroll_kind' => PayrollMonthlySummaryService::KIND_GUARD, 'salary_month' => $salaryMonth])) }}">
                                    {{ __('payroll.monthly_summary.kind_guard') }}
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link {{ $activeKind === PayrollMonthlySummaryService::KIND_USER ? 'active' : '' }}"
                                    href="{{ route('payroll-monthly-summary.index', array_merge(request()->except('payroll_kind'), ['payroll_kind' => PayrollMonthlySummaryService::KIND_USER, 'salary_month' => $salaryMonth])) }}">
                                    {{ __('payroll.monthly_summary.kind_user') }}
                                </a>
                            </li>
                        </ul>
                    @endif

                    <form method="GET" action="{{ route('payroll-monthly-summary.index') }}" class="mb-3">
                        <input type="hidden" name="payroll_kind" value="{{ $activeKind }}">
                        <div class="row g-2 align-items-end">
                            <div class="col-auto">
                                <label class="form-label" for="monthly_summary_salary_month">{{ __('Month') }}</label>
                                <input type="month" name="salary_month" id="monthly_summary_salary_month" class="form-control"
                                    value="{{ $salaryMonth }}" required>
                            </div>
                            @if ($activeKind === PayrollMonthlySummaryService::KIND_USER)
                                <div class="col-auto payroll-filter-select2-wrap">
                                    <label class="form-label" for="monthly_summary_user_id">{{ __('User') }}</label>
                                    {!! Form::select('user_id', $staff, request('user_id'), ['class' => 'form-control hidesearch', 'id' => 'monthly_summary_user_id']) !!}
                                </div>
                            @else
                                <div class="col-auto payroll-filter-select2-wrap">
                                    <label class="form-label" for="monthly_summary_guard_id">{{ __('Guard') }}</label>
                                    {!! Form::select('guard_id', $guard, request('guard_id'), ['class' => 'form-control hidesearch', 'id' => 'monthly_summary_guard_id']) !!}
                                </div>
                                <div class="col-auto">
                                    <label class="form-label" for="monthly_summary_guard_type">{{ __('Guard Type') }}</label>
                                    {!! Form::select('guard_type', $guardType, request('guard_type'), ['class' => 'form-control form-select', 'id' => 'monthly_summary_guard_type']) !!}
                                </div>
                            @endif
                            <div class="col-auto">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="ti ti-filter"></i> {{ __('Search') }}
                                </button>
                            </div>
                            <div class="col-auto">
                                <a href="{{ route('payroll-monthly-summary.index', ['payroll_kind' => $activeKind]) }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-refresh"></i> {{ __('Clear') }}
                                </a>
                            </div>
                            <div class="col-auto">
                                <a class="btn btn-outline-success"
                                    href="{{ route('payroll-monthly-summary.export-excel', request()->query()) }}"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="ti ti-file-export align-text-bottom"></i> {{ __('Export Excel') }}
                                </a>
                            </div>
                        </div>
                    </form>

                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ $activeKind === PayrollMonthlySummaryService::KIND_USER ? __('User') : __('Guard Name') }}</th>
                                    @if ($activeKind === PayrollMonthlySummaryService::KIND_GUARD)
                                        <th>{{ __('Guard Type') }}</th>
                                    @else
                                        <th>{{ __('Type') }}</th>
                                    @endif
                                    <th class="text-center">{{ __('payroll.monthly_summary.period_first') }}</th>
                                    <th class="text-center">{{ __('payroll.monthly_summary.period_second') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                    <th>{{ __('Note') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td>{{ $row['employee_name'] }}</td>
                                        <td>{{ $row['employee_subtitle'] }}</td>
                                        @if (! empty($row['has_full_month']))
                                            <td colspan="2" class="text-center">
                                                <span class="badge bg-primary">{{ __('payroll.monthly_summary.mode_full_month') }}</span>
                                            </td>
                                        @else
                                            <td class="text-center">
                                                @if ($row['has_first'])
                                                    <span class="badge bg-success">{{ __('Yes') }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ __('No') }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($row['has_second'])
                                                    <span class="badge bg-success">{{ __('Yes') }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ __('No') }}</span>
                                                @endif
                                            </td>
                                        @endif
                                        <td class="text-end text-nowrap">{{ priceFormat(formatDecimalDisplay($row['net_salary'])) }}</td>
                                        <td>
                                            @foreach ($row['warnings'] as $warning)
                                                <span class="badge bg-warning text-dark d-block mb-1 text-wrap text-start">{{ $warning }}</span>
                                            @endforeach
                                        </td>
                                        <td>
                                            @if ($row['slip'])
                                                <a class="avtar avtar-xs btn-link-info text-info"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-original-title="{{ __('payroll.monthly_summary.view_slip') }}"
                                                    href="{{ route('payroll-monthly-summary.show', [encrypt($row['employee_user_id']), $salaryMonth, 'payroll_kind' => $activeKind]) }}">
                                                    <i data-feather="eye"></i>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">{{ __('No data found') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($rows->total() > 0)
                                <tfoot>
                                    <tr class="table-light">
                                        <th colspan="4" class="text-end">{{ __('Total amount') }} ({{ __('All') }})</th>
                                        <th class="text-end text-nowrap">{{ priceFormat(formatDecimalDisplay($totalNet)) }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                    @if ($rows->total() > 0)
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <div class="text-muted small">
                                {{ __('Showing') }}
                                {{ $rows->firstItem() }}–{{ $rows->lastItem() }}
                                {{ __('of') }}
                                {{ $rows->total() }}
                            </div>
                            {{ $rows->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
