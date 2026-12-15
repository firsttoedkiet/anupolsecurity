@extends('layouts.app')

@section('page-title')
    {{ __('Calibration history record') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('calibration-history.index') }}">{{ __('Calibration history record') }}</a></li>
        @isset($calibrationHistory)
            <li class="breadcrumb-item"><a href="{{ route('calibration-history.show', $calibrationHistory->id) }}">{{ __('View') }}</a></li>
        @endisset
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.calibration-history-print-btn', function () {
            $('.calibration-history-action').addClass('d-none');
            var printContents = document.getElementById('calibration-history-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.calibration-history-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 calibration-history-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ isset($calibrationHistory) ? route('calibration-history.show', $calibrationHistory->id) : route('calibration-history.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary calibration-history-print-btn" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="calibration-history-print-root">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .calibration-history-doc {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    font-size: 12px;
                }
                .calibration-history-doc .doc-title {
                    text-align: center;
                    font-weight: 700;
                    font-size: 1.1rem;
                    margin-bottom: 0.75rem;
                }
                .calibration-history-doc .doc-meta {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 0.35rem 1.5rem;
                    margin-bottom: 0.5rem;
                }
                .calibration-history-doc .doc-meta-line {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: baseline;
                    gap: 0.25rem 0.5rem;
                }
                .calibration-history-doc .doc-meta-line .lbl {
                    white-space: nowrap;
                }
                .calibration-history-doc .doc-meta-line .val {
                    flex: 1;
                    min-width: 120px;
                    border-bottom: 1px dotted #000;
                    min-height: 1.1em;
                }
                .calibration-history-doc table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .calibration-history-doc th,
                .calibration-history-doc td {
                    border: 1px solid #000;
                    padding: 4px 5px;
                    vertical-align: top;
                    word-wrap: break-word;
                }
                .calibration-history-doc th {
                    text-align: center;
                    font-weight: 600;
                    font-size: 11px;
                }
                .calibration-history-doc td {
                    min-height: 1.6rem;
                    font-size: 11px;
                }
                @page {
                    size: landscape;
                    margin: 10mm;
                }
                @media print {
                    body {
                        margin: 0;
                        padding: 8px;
                    }
                    .calibration-history-doc {
                        font-size: 11px;
                    }
                }
            </style>

            <div class="calibration-history-doc">
                <div class="doc-title">{{ __('Calibration history record') }}</div>

                <div class="doc-meta">
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('calibration history page no') }}</span>
                        <span class="val">{{ $page_no }}</span>
                    </div>
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('calibration history department') }}</span>
                        <span class="val">{{ $department }}</span>
                    </div>
                    <div class="doc-meta-line" style="grid-column: 1 / -1;">
                        <span class="lbl">{{ __('calibration history equipment type') }}</span>
                        <span class="val">{{ $equipment_type }}</span>
                    </div>
                    <div class="doc-meta-line" style="grid-column: 1 / -1;">
                        <span class="lbl">{{ __('calibration history equipment name') }}</span>
                        <span class="val">{{ $equipment_name }}</span>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 7%;">{{ __('calibration history col date') }}</th>
                            <th style="width: 7%;">{{ __('calibration history col code') }}</th>
                            <th style="width: 14%;">{{ __('calibration history col brand') }}</th>
                            <th style="width: 9%;">{{ __('calibration history col registration') }}</th>
                            <th style="width: 8%;">{{ __('calibration history col price') }}</th>
                            <th style="width: 10%;">{{ __('calibration history col acquisition') }}</th>
                            <th style="width: 10%;">{{ __('calibration history col stationed') }}</th>
                            <th style="width: 9%;">{{ __('calibration history col payment') }}</th>
                            <th style="width: 13%;">{{ __('calibration history col changes') }}</th>
                            <th style="width: 13%;">{{ __('calibration history col remarks') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['date'] }}</td>
                                <td>{{ $row['code_no'] }}</td>
                                <td>{{ $row['brand_model'] }}</td>
                                <td>{{ $row['registration_no'] }}</td>
                                <td>{{ $row['unit_price_baht'] }}</td>
                                <td>{{ $row['acquisition_method'] }}</td>
                                <td>{{ $row['stationed_at'] }}</td>
                                <td>{{ $row['payment_proof'] }}</td>
                                <td>{{ $row['changes'] }}</td>
                                <td>{{ $row['remarks'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
