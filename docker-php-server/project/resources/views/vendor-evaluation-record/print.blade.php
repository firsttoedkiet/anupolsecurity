@extends('layouts.app')

@section('page-title')
    {{ __('vendor_eval_document_title') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor-evaluation-record.index') }}">{{ __('vendor_eval_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
    <div id="document-print" data-filename="ver-{{ $record->document_no ?? $record->id }}">
        <div class="row">
            <div class="col-12 mb-2 action d-print-none">
                <div class="card">
                    <div class="card-body py-2">
                        <ul class="list-inline mb-0 d-flex justify-content-end">
                            <li class="list-inline-item me-2">
                                <a href="{{ route('vendor-evaluation-record.show', encrypt($record->id)) }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                            </li>
                            <li class="list-inline-item">
                                <button type="button" class="btn btn-sm btn-primary print"><i class="ti ti-printer"></i> {{ __('Print') }}</button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12">
                @include('partials.print-company-letterhead', [
                    'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
                ])
                @include('partials.standard-print-styles', ['paperOrientation' => 'landscape'])
                <style>
                    .ver-paper { font-size: 14pt; line-height: 1.2; }
                    .ver-paper h3 { text-align: center; font-weight: 700; font-size: 20pt; margin: 8px 0 12px; }
                    .ver-meta { display: flex; flex-wrap: wrap; gap: 12px 24px; margin-bottom: 10px; }
                    .ver-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; }
                    .ver-tbl th, .ver-tbl td { border: 1px solid #000; padding: 3px 4px; vertical-align: top; word-break: break-word; }
                    .ver-tbl thead th { text-align: center; font-weight: 700; font-size: 13pt; }
                    @media print {
                        html, body { margin: 0 !important; padding: 0 !important; }
                        .action { display: none !important; }
                    }
                </style>
                <div class="ver-paper anupol-doc">
                    <h3>{{ __('vendor_eval_document_title') }}</h3>
                    <p class="text-center small mb-2">{{ __('เลขที่') }}: {{ $record->document_no }}</p>
                    <div class="ver-meta">
                        <span><strong>{{ __('vendor_eval_period_from') }}:</strong> {{ btDate($record->period_from, 'd/m/Y') }}</span>
                        <span><strong>{{ __('vendor_eval_period_to') }}:</strong> {{ btDate($record->period_to, 'd/m/Y') }}</span>
                        <span><strong>{{ __('vendor_eval_report_year') }}:</strong> {{ $record->report_year_label ?: '—' }}</span>
                    </div>
                    <table class="ver-tbl">
                        <thead>
                            <tr>
                                <th style="width:3%" rowspan="2">#</th>
                                <th style="width:12%" rowspan="2">{{ __('vendor_eval_col_vendor') }}</th>
                                <th style="width:14%" rowspan="2">{{ __('vendor_eval_col_products') }}</th>
                                <th style="width:5%" rowspan="2">{{ __('vendor_eval_col_base_count') }}</th>
                                <th colspan="2">{{ __('vendor_eval_quality_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_QUALITY]) }}</th>
                                <th colspan="2">{{ __('vendor_eval_delivery_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_DELIVERY]) }}</th>
                                <th colspan="2">{{ __('vendor_eval_price_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_PRICE]) }}</th>
                                <th style="width:5%" rowspan="2">{{ __('vendor_eval_col_total') }}</th>
                                <th style="width:10%" rowspan="2">{{ __('vendor_eval_col_remarks') }}</th>
                            </tr>
                            <tr>
                                <th style="width:5%">{{ __('vendor_eval_col_pass_count') }}</th>
                                <th style="width:5%">{{ __('vendor_eval_col_score') }}</th>
                                <th style="width:5%">{{ __('vendor_eval_col_ontime_count') }}</th>
                                <th style="width:5%">{{ __('vendor_eval_col_score') }}</th>
                                <th style="width:5%">{{ __('vendor_eval_col_price_stable_count') }}</th>
                                <th style="width:5%">{{ __('vendor_eval_col_score') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($record->lines as $ln)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td>{{ $ln->company_name }}</td>
                                    <td>{{ str_replace(["\r\n", "\r", "\n"], ' ', strip_tags((string) ($ln->products_services ?? ''))) }}</td>
                                    <td class="text-center">{{ $ln->deliveries_count }}</td>
                                    <td class="text-center">{{ $ln->quality_pass_count }}</td>
                                    <td class="text-center">{{ number_format((float) $ln->quality_score, 2) }}</td>
                                    <td class="text-center">{{ $ln->delivery_ontime_count }}</td>
                                    <td class="text-center">{{ number_format((float) $ln->delivery_score, 2) }}</td>
                                    <td class="text-center">{{ $ln->price_stable_count }}</td>
                                    <td class="text-center">{{ number_format((float) $ln->price_score, 2) }}</td>
                                    <td class="text-center fw-bold">{{ number_format((float) $ln->total_score, 2) }}</td>
                                    <td class="small">{{ $ln->remarks }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
