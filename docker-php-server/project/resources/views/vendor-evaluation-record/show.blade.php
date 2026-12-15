@extends('layouts.app')

@section('page-title')
    {{ __('vendor_eval_menu') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor-evaluation-record.index') }}">{{ __('vendor_eval_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ $record->document_no }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ $record->document_no }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('vendor-evaluation-record.print', encrypt($record->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit vendor evaluation record'))
                            <a href="{{ route('vendor-evaluation-record.edit', encrypt($record->id)) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('vendor-evaluation-record.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <p class="small text-muted">{{ __('vendor_eval_document_title') }}</p>
                    <dl class="row mb-3">
                        <dt class="col-sm-3">{{ __('vendor_eval_period_from') }}</dt>
                        <dd class="col-sm-9">{{ $record->period_from?->format('d/m/Y') }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_eval_period_to') }}</dt>
                        <dd class="col-sm-9">{{ $record->period_to?->format('d/m/Y') }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_eval_report_year') }}</dt>
                        <dd class="col-sm-9">{{ $record->report_year_label ?: '—' }}</dd>
                    </dl>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2">#</th>
                                    <th rowspan="2">{{ __('vendor_eval_col_vendor') }}</th>
                                    <th rowspan="2">{{ __('vendor_eval_col_products') }}</th>
                                    <th rowspan="2">{{ __('vendor_eval_col_base_count') }}</th>
                                    <th colspan="2">{{ __('vendor_eval_quality_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_QUALITY]) }}</th>
                                    <th colspan="2">{{ __('vendor_eval_delivery_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_DELIVERY]) }}</th>
                                    <th colspan="2">{{ __('vendor_eval_price_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_PRICE]) }}</th>
                                    <th rowspan="2">{{ __('vendor_eval_col_total') }}</th>
                                    <th rowspan="2">{{ __('vendor_eval_col_remarks') }}</th>
                                </tr>
                                <tr>
                                    <th>{{ __('vendor_eval_col_pass_count') }}</th>
                                    <th>{{ __('vendor_eval_col_score') }}</th>
                                    <th>{{ __('vendor_eval_col_ontime_count') }}</th>
                                    <th>{{ __('vendor_eval_col_score') }}</th>
                                    <th>{{ __('vendor_eval_col_price_stable_count') }}</th>
                                    <th>{{ __('vendor_eval_col_score') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($record->lines as $ln)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="text-start">
                                            @if ($ln->vendor_selection_id && Gate::check('manage vendor selection'))
                                                <a href="{{ route('vendor-selection.show', encrypt($ln->vendor_selection_id)) }}">{{ $ln->company_name }}</a>
                                            @else
                                                {{ $ln->company_name }}
                                            @endif
                                        </td>
                                        <td class="text-start small">{{ $ln->products_services }}</td>
                                        <td>{{ $ln->deliveries_count }}</td>
                                        <td>{{ $ln->quality_pass_count }}</td>
                                        <td>{{ number_format((float) $ln->quality_score, 2) }}</td>
                                        <td>{{ $ln->delivery_ontime_count }}</td>
                                        <td>{{ number_format((float) $ln->delivery_score, 2) }}</td>
                                        <td>{{ $ln->price_stable_count }}</td>
                                        <td>{{ number_format((float) $ln->price_score, 2) }}</td>
                                        <td class="fw-semibold">{{ number_format((float) $ln->total_score, 2) }}</td>
                                        <td class="text-start small">{{ $ln->remarks ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
