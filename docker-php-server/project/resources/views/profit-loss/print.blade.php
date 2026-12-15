@extends('layouts.app')

@section('page-title')
    {{ __('profit_loss.page_title') }} — {{ __('พิมพ์') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('profit-loss.index', ['month' => $month, 'year' => $year]) }}">{{ __('profit_loss.page_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
@php
    $r = $report ?? [];
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
    <div class="row" id="document-print">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('profit-loss.index', ['month' => $month, 'year' => $year]) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])

            <style>
                .paper-form {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    line-height: 1.8;
                    position: relative;
                    font-size: 12px;
                }
                .paper-form table thead th { color: #000; }
                h3.form-title {
                    text-align: center;
                    text-decoration: underline;
                    font-weight: bold;
                    margin-bottom: 20px;
                }
                .meta-center { text-align: center; margin-bottom: 6px; font-size: 11px; color: #000; }
                @media print {
                    .no-print { display: none !important; }
                    .card { border: none !important; box-shadow: none !important; }
                    .card-body { padding: 0 !important; }
                }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    <h3 class="form-title">{{ __('profit_loss.statement_title') }}</h3>

                    @if (!empty(trim((string) ($companyName ?? ''))))
                        <div class="meta-center">{{ $companyName }}</div>
                    @endif
                    <div class="meta-center">{{ __('profit_loss.for_period_end') }} {{ $periodEndThai ?? '' }}</div>
                    <div class="meta-center">{{ __('profit_loss.unit_baht') }}</div>

                    <table class="table table-bordered mt-3" style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th>{{ __('profit_loss.excel_col_label') }}</th>
                                <th style="width: 160px;" class="text-end">{{ __('profit_loss.excel_col_amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-light"><th colspan="2">{{ __('profit_loss.section_revenue') }}</th></tr>
                            <tr>
                                <td class="ps-4">{{ __('profit_loss.service_revenue') }}</td>
                                <td class="text-end">{{ $fmt($r['service_revenue'] ?? 0) }}</td>
                            </tr>
                            @if (!empty($r['other_revenue_rows']))
                                @foreach ($r['other_revenue_rows'] as $row)
                                    <tr>
                                        <td class="ps-4">{{ $row['label'] ?? '' }}</td>
                                        <td class="text-end">{{ $fmt($row['amount'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="fw-semibold">
                                    <td class="ps-3">{{ __('profit_loss.other_revenue_subtotal') }}</td>
                                    <td class="text-end">{{ $fmt($r['other_revenue_total'] ?? 0) }}</td>
                                </tr>
                            @endif
                            <tr class="fw-bold border-top border-2">
                                <td>{{ __('profit_loss.total_revenue') }}</td>
                                <td class="text-end">{{ $fmt($r['total_revenue'] ?? 0) }}</td>
                            </tr>

                            <tr class="table-light"><th colspan="2">{{ __('profit_loss.section_direct_labor') }}</th></tr>
                            @foreach (($r['direct_labor_rows'] ?? []) as $row)
                                <tr>
                                    <td class="ps-4">{{ $row['label'] ?? '' }}</td>
                                    <td class="text-end">{{ $fmt($row['amount'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                            <tr class="fw-bold border-top border-2">
                                <td>{{ __('profit_loss.total_direct_labor') }}</td>
                                <td class="text-end">{{ $fmt($r['direct_labor_total'] ?? 0) }}</td>
                            </tr>

                            <tr class="fw-bold table-success">
                                <td>{{ __('profit_loss.gross_profit') }}</td>
                                <td class="text-end">{{ $fmt($r['gross_profit'] ?? 0) }}</td>
                            </tr>

                            <tr class="table-light"><th colspan="2">{{ __('profit_loss.section_operating') }}</th></tr>
                            @foreach (($r['operating_rows'] ?? []) as $row)
                                <tr>
                                    <td class="ps-4">{{ $row['label'] ?? '' }}</td>
                                    <td class="text-end">{{ $fmt($row['amount'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                            <tr class="fw-bold border-top border-2">
                                <td>{{ __('profit_loss.total_operating') }}</td>
                                <td class="text-end">{{ $fmt($r['operating_total'] ?? 0) }}</td>
                            </tr>

                            <tr class="fw-bold border-top border-3">
                                <td>{{ __('profit_loss.net_profit') }}</td>
                                <td class="text-end">{{ $fmt($r['net_profit'] ?? 0) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
