@extends('layouts.app')

@section('page-title')
    {{ __('View') }} — {{ __('internal audit plan title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('internal-audit-plan.index') }}">{{ __('internal audit plan title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card mb-3 d-print-none">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('internal audit plan title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('internal-audit-plan.print', $record->id) }}" target="_blank" class="btn btn-sm btn-secondary"><i class="ti ti-printer"></i> {{ __('Print') }}</a>
                        @if (Gate::check('edit internal audit plan'))
                            <a href="{{ route('internal-audit-plan.edit', $record->id) }}" class="btn btn-sm btn-secondary"><i class="ti ti-edit"></i> {{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('internal-audit-plan.index') }}" class="btn btn-sm btn-light border">{{ __('Back') }}</a>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body iap-show-preview">
                    <style>
                        .iap-show-preview .iap-show-split td {
                            border-bottom: 1px dotted #dee2e6 !important;
                        }
                    </style>
                    <dl class="row mb-3 small">
                        <dt class="col-sm-3">{{ __('iap_field_year_be') }}</dt>
                        <dd class="col-sm-9">{{ $record->fiscal_year_be ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('iap_field_prepared_date') }}</dt>
                        <dd class="col-sm-9">{{ $record->prepared_date_display ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('iap_field_approved_date') }}</dt>
                        <dd class="col-sm-9">{{ $record->approved_date_display ?: '—' }}</dd>
                    </dl>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2" style="width:48px" class="text-center">{{ __('iap_col_no') }}</th>
                                    <th rowspan="2" style="min-width:160px">{{ __('iap_col_department') }}</th>
                                    <th rowspan="2" style="width:52px" class="text-center small"></th>
                                    <th colspan="12" class="text-center">{{ __('iap_col_duration_months') }}</th>
                                    <th rowspan="2" style="min-width:120px">{{ __('iap_col_remarks') }}</th>
                                </tr>
                                <tr>
                                    @for ($m = 1; $m <= 12; $m++)
                                        <th class="text-center small" style="width:36px">{{ $m }}</th>
                                    @endfor
                                </tr>
                            </thead>
                            @include('internal-audit-plan.partials.matrix-rows', [
                                'record' => $record,
                                'splitRowClass' => 'iap-show-split',
                                'deptCellClass' => '',
                                'remarkCellClass' => '',
                            ])
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
