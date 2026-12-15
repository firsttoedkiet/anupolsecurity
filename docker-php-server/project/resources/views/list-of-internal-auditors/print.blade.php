@extends('layouts.app')

@section('page-title')
    {{ __('internal auditor list title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('list-of-internal-auditors.index') }}">{{ __('internal auditor list title') }}</a></li>
        @isset($internalAuditorList)
            <li class="breadcrumb-item"><a href="{{ route('list-of-internal-auditors.show', $internalAuditorList->id) }}">{{ __('View') }}</a></li>
        @endisset
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.internal-auditor-list-print-btn', function () {
            $('.internal-auditor-list-action').addClass('d-none');
            var printContents = document.getElementById('internal-auditor-list-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.internal-auditor-list-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 internal-auditor-list-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ isset($internalAuditorList) ? route('list-of-internal-auditors.show', $internalAuditorList->id) : route('list-of-internal-auditors.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary internal-auditor-list-print-btn" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="internal-auditor-list-print-root">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .internal-auditor-doc {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    font-size: 12px;
                }
                .internal-auditor-doc .doc-title {
                    text-align: center;
                    font-weight: 700;
                    font-size: 1.15rem;
                    margin-bottom: 0.85rem;
                }
                .internal-auditor-doc .doc-header-row {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    gap: 0.5rem 1rem;
                    margin-bottom: 0.85rem;
                }
                .internal-auditor-doc .doc-header-cell .lbl {
                    display: block;
                    font-weight: 600;
                    font-size: 11px;
                    margin-bottom: 0.15rem;
                }
                .internal-auditor-doc .doc-header-cell .val {
                    border-bottom: 1px dotted #000;
                    min-height: 1.25em;
                    font-size: 11px;
                }
                .internal-auditor-doc table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .internal-auditor-doc th,
                .internal-auditor-doc td {
                    border: 1px solid #000;
                    padding: 4px 5px;
                    vertical-align: top;
                    word-wrap: break-word;
                }
                .internal-auditor-doc th {
                    text-align: center;
                    font-weight: 600;
                    font-size: 11px;
                }
                .internal-auditor-doc td {
                    min-height: 1.5rem;
                    font-size: 11px;
                }
                @page {
                    size: portrait;
                    margin: 12mm;
                }
                @media print {
                    body {
                        margin: 0;
                        padding: 8px;
                    }
                    .internal-auditor-doc {
                        font-size: 11px;
                    }
                }
            </style>

            <div class="internal-auditor-doc">
                <div class="doc-title">{{ __('internal auditor list doc title') }}</div>

                <div class="doc-header-row">
                    <div class="doc-header-cell">
                        <span class="lbl">{{ __('internal auditor list prepared by') }}</span>
                        <div class="val">{{ $prepared_by }}</div>
                    </div>
                    <div class="doc-header-cell">
                        <span class="lbl">{{ __('internal auditor list approved by') }}</span>
                        <div class="val">{{ $approved_by }}</div>
                    </div>
                    <div class="doc-header-cell">
                        <span class="lbl">{{ __('internal auditor list document date') }}</span>
                        <div class="val">{{ $document_date instanceof \Carbon\CarbonInterface ? $document_date->format('d/m/Y') : ($document_date ?: '') }}</div>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 6%;">{{ __('internal auditor list col no') }}</th>
                            <th style="width: 18%;">{{ __('internal auditor list col full name') }}</th>
                            <th style="width: 14%;">{{ __('internal auditor list col department') }}</th>
                            <th style="width: 28%;">{{ __('internal auditor list col qualification') }}</th>
                            <th style="width: 14%;">{{ __('internal auditor list col certification date') }}</th>
                            <th style="width: 20%;">{{ __('internal auditor list col remarks') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($auditors as $row)
                            @php
                                $certRaw = $row['certification_date'] ?? '';
                                $certCell = '';
                                if ($certRaw !== '') {
                                    try {
                                        $certCell = \Carbon\Carbon::parse($certRaw)->format('d/m/Y');
                                    } catch (\Throwable $e) {
                                        $certCell = (string) $certRaw;
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td>{{ $row['full_name'] }}</td>
                                <td>{{ $row['department'] }}</td>
                                <td>{!! nl2br(e($row['qualification_details'])) !!}</td>
                                <td class="text-center">{{ $certCell }}</td>
                                <td>{!! nl2br(e($row['remarks'])) !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
