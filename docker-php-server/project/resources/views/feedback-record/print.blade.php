@extends('layouts.app')

@php
    $fmtD = static fn ($d): string => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '';
    $box = static fn (bool $on): string => '<span class="fr-box">' . ($on ? '&#10003;' : '&nbsp;') . '</span>';
@endphp

@section('page-title')
    {{ __('feedback record title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('feedback-record.index') }}">{{ __('feedback record title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.fr-print-btn', function () {
            $('.fr-print-action').addClass('d-none');
            var printContents = document.getElementById('fr-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.fr-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 fr-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('feedback-record.show', $record->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary fr-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="fr-print-root">                <style>
                    .fr-doc {
                        font-family: 'Sarabun', 'TH Sarabun New', sans-serif;
                        font-size: 12px;
                        color: #000;
                        line-height: 1.45;
                    }
                    .fr-doc .fr-title {
                        text-align: center;
                        font-weight: bold;
                        font-size: 18px;
                        padding: 8px 0;
                    }
                    .fr-box {
                        display: inline-block;
                        width: 14px;
                        height: 14px;
                        border: 1px solid #000;
                        margin-right: 4px;
                        vertical-align: middle;
                        text-align: center;
                        line-height: 12px;
                        font-size: 11px;
                    }
                    .main-layout-table {
                        width: 100% !important;
                        border-collapse: collapse !important;
                        border: 1px solid #000 !important;
                        margin: 0 !important;
                        display: table !important;
                    }
                    .main-layout-table tr {
                        display: table-row !important;
                    }
                    .main-layout-table td, .main-layout-table th {
                        border: 1px solid #000 !important;
                        padding: 4px 8px !important;
                        vertical-align: top;
                        display: table-cell !important;
                    }
                    .main-layout-table td.p-0 { padding: 0 !important; }
                    .inner-table {
                        width: 100% !important;
                        border-collapse: collapse !important;
                        margin: 0 !important;
                        display: table !important;
                    }
                    .inner-table tr {
                        display: table-row !important;
                    }
                    .inner-table td, .inner-table th {
                        border: 1px solid #000 !important;
                        padding: 4px 8px !important;
                        vertical-align: middle;
                        display: table-cell !important;
                    }
                    .inner-table tr:first-child td, .inner-table tr:first-child th { border-top: none !important; }
                    .inner-table tr:last-child td, .inner-table tr:last-child th { border-bottom: none !important; }
                    .inner-table tr td:first-child, .inner-table tr th:first-child { border-left: none !important; }
                    .inner-table tr td:last-child, .inner-table tr th:last-child { border-right: none !important; }

                    .measures-table td { border-bottom: 1px dotted #000 !important; }
                    .measures-table tr:last-child td { border-bottom: none !important; }

                    .dotted-bg {
                        line-height: 28px;
                        min-height: 112px;
                        padding: 0 8px;
                        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='6' height='28'%3E%3Crect x='0' y='27' width='2' height='1' fill='%23000'/%3E%3C/svg%3E");
                        background-repeat: repeat;
                    }
                    @media print {
                        @page { size: A4 portrait; margin: 10mm; }
                        body { background: #fff !important; }
                        .fr-wrapper { box-shadow: none !important; padding: 0 !important; }
                    }
                </style>

                <div class="fr-wrapper mx-auto" style="max-width: 210mm; background: #fff; padding: 10mm; box-shadow: 0 0 8px rgba(0,0,0,0.08);">
                    @include('partials.print-company-letterhead-settings', [
                        'letterheadLogoMaxHeight' => '100px',
                        'letterheadCertMaxHeight' => '64px',
                    ])

                    <div class="fr-doc">
                        <div class="fr-title">{{ __('fr_print_title') }}</div>

                        <table class="main-layout-table">
                            <tr>
                                <td class="p-0">
                                    <table class="inner-table text-center" style="table-layout: fixed;">
                                        <tr>
                                            <td style="width: 10%;">{{ __('fr_field_received_date') }}</td>
                                            <td style="width: 15%;">{{ $fmtD($record->received_date) }}</td>
                                            <td style="width: 10%;">{{ __('fr_field_received_time') }}</td>
                                            <td style="width: 15%;">{{ $record->received_time }}</td>
                                            <td style="width: 10%;">{{ __('fr_field_reporter') }}</td>
                                            <td style="width: 15%;">{{ $record->reporter_name }}</td>
                                            <td style="width: 10%;">{{ __('fr_field_intake_receiver') }}</td>
                                            <td style="width: 15%;">{{ $record->intake_receiver_name }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-center fw-bold">{{ __('fr_field_detail') }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 0;">
                                    <div class="dotted-bg">{!! nl2br(e($record->detail_text)) !!}</div>
                                </td>
                            </tr>
                            <tr>
                                <td class="p-0">
                                    <table class="inner-table">
                                        <tr>
                                            <td style="vertical-align: middle;">
                                                <div class="d-flex align-items-center flex-wrap gap-2">
                                                    <span class="fw-bold">{{ __('fr_section_consideration') }}</span>
                                                    <span>{!! $box((bool) $record->consideration_suggestion) !!} {{ __('fr_type_suggestion') }}</span>
                                                    <span>{!! $box((bool) $record->consideration_complaint) !!} {{ __('fr_type_complaint') }} {{ __('fr_field_reference_car_no') }}</span>
                                                    <span style="display: inline-block; width: 150px; border-bottom: 1px solid #000; text-align: center; height: 20px;">{{ $record->reference_car_no }}</span>
                                                </div>
                                            </td>
                                            <td class="text-center" style="width: 80px; vertical-align: middle;">{{ __('fr_field_reviewer') }}</td>
                                            <td class="text-center" style="width: 150px; vertical-align: middle;">{{ $record->reviewer_name }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-center fw-bold">{{ __('fr_section_measures') }}</td>
                            </tr>
                            <tr>
                                <td class="p-0">
                                    <table class="inner-table text-center measures-table">
                                        <tr>
                                            <th style="width: 40%; border-bottom: 1px solid #000 !important; font-weight: normal;">{{ __('fr_measure_col_measure') }}</th>
                                            <th style="width: 20%; border-bottom: 1px solid #000 !important; font-weight: normal;">{{ __('fr_measure_col_responsible') }}</th>
                                            <th style="width: 20%; border-bottom: 1px solid #000 !important; font-weight: normal;">{{ __('fr_measure_col_completion') }}</th>
                                            <th style="width: 20%; border-bottom: 1px solid #000 !important; font-weight: normal;">{{ __('fr_measure_col_remarks') }}</th>
                                        </tr>
                                        @php
                                            $minMeasureRows = max(5, $record->measures->count());
                                        @endphp
                                        @foreach ($record->measures as $m)
                                            <tr>
                                                <td class="text-start" style="height: 28px;">{{ $m->measure_description }}</td>
                                                <td style="height: 28px;">{{ $m->responsible_person }}</td>
                                                <td style="height: 28px;">{{ $fmtD($m->completion_date) }}</td>
                                                <td style="height: 28px;">{{ $m->remarks }}</td>
                                            </tr>
                                        @endforeach
                                        @for ($i = $record->measures->count(); $i < $minMeasureRows; $i++)
                                            <tr>
                                                <td class="text-start" style="height: 28px;">&nbsp;</td>
                                                <td style="height: 28px;">&nbsp;</td>
                                                <td style="height: 28px;">&nbsp;</td>
                                                <td style="height: 28px;">&nbsp;</td>
                                            </tr>
                                        @endfor
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-center fw-bold">{{ __('fr_section_followup') }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 12px 24px !important;">
                                    <div class="mb-2 ms-4 d-flex align-items-center gap-2">
                                        {!! $box((bool) $record->followup_effective) !!} <span>{{ __('fr_followup_effective') }}</span>
                                    </div>
                                    <div class="ms-4 d-flex align-items-center flex-wrap gap-2">
                                        {!! $box((bool) $record->followup_pending) !!} <span>{{ __('fr_followup_pending') }} {{ __('fr_field_followup_pending_date') }}</span>
                                        <span style="display: inline-block; width: 250px; border-bottom: 1px solid #000; text-align: center; height: 20px;">
                                            {{ $record->followup_pending ? $fmtD($record->followup_pending_date) : '' }}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-center fw-bold">{{ __('fr_field_implementation_evidence') }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 0;">
                                    <div class="dotted-bg">{!! nl2br(e($record->implementation_evidence)) !!}</div>
                                </td>
                            </tr>
                            <tr>
                                <td class="p-0">
                                    <table class="inner-table text-center" style="table-layout: fixed;">
                                        <tr>
                                            <td style="width: 10%;">{{ __('fr_field_follower') }}</td>
                                            <td style="width: 25%;">{{ $record->follower_name }}</td>
                                            <td style="width: 5%;">{{ __('fr_field_date') }}</td>
                                            <td style="width: 10%;">{{ $fmtD($record->follower_date) }}</td>
                                            <td style="width: 10%;">{{ __('fr_field_approver') }}</td>
                                            <td style="width: 25%;">{{ $record->approver_name }}</td>
                                            <td style="width: 5%;">{{ __('fr_field_date') }}</td>
                                            <td style="width: 10%;">{{ $fmtD($record->approver_date) }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
