@extends('layouts.app')

@php
    $fmtD = static fn ($d): string => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '';
    $box = static fn (bool $on): string => '<span class="fr-box">' . ($on ? '&#10003;' : '&nbsp;') . '</span>';
@endphp

@section('page-title')
    {{ __('View') }} — {{ __('feedback record title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('feedback-record.index') }}">{{ __('feedback record title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card mb-3 d-print-none">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('feedback record title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('feedback-record.print', $record->id) }}" target="_blank" class="btn btn-sm btn-secondary"><i class="ti ti-printer"></i> {{ __('Print') }}</a>
                        @if (Gate::check('edit feedback record'))
                            <a href="{{ route('feedback-record.edit', $record->id) }}" class="btn btn-sm btn-secondary"><i class="ti ti-edit"></i> {{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('feedback-record.index') }}" class="btn btn-sm btn-light border">{{ __('Back') }}</a>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body p-0 overflow-auto">
                    <style>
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
                            width: 100%;
                            border-collapse: collapse;
                            border: 1px solid #000;
                        }
                        .main-layout-table td, .main-layout-table th {
                            border: 1px solid #000;
                            padding: 4px 8px;
                            vertical-align: top;
                        }
                        .main-layout-table td.p-0 { padding: 0 !important; }
                        .inner-table {
                            width: 100%;
                            border-collapse: collapse;
                        }
                        .inner-table td, .inner-table th {
                            border: 1px solid #000;
                            padding: 4px 8px;
                            vertical-align: middle;
                        }
                        .inner-table tr:first-child td, .inner-table tr:first-child th { border-top: none; }
                        .inner-table tr:last-child td, .inner-table tr:last-child th { border-bottom: none; }
                        .inner-table tr td:first-child, .inner-table tr th:first-child { border-left: none; }
                        .inner-table tr td:last-child, .inner-table tr th:last-child { border-right: none; }

                        .measures-table td { border-bottom: 1px dotted #000 !important; }
                        .measures-table tr:last-child td { border-bottom: none !important; }

                        .dotted-bg {
                            position: relative;
                            z-index: 2;
                            min-height: 24px;
                        }
                        .dotted-lines-container {
                            position: relative;
                        }
                        .dotted-lines-bg {
                            position: absolute;
                            top: 0; left: 8px; right: 8px;
                            z-index: 1;
                        }
                        .dotted-line-row {
                            border-bottom: 1px dotted #000;
                            height: 28px;
                        }
                    </style>
                    <div class="fr-wrapper mx-auto" style="min-width: 800px; max-width: 210mm; background: #fff; padding: 10mm;">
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
                                    <td style="height: 120px; padding: 0 8px;" class="dotted-lines-container">
                                        <div class="dotted-bg" style="line-height: 28px;">{!! nl2br(e($record->detail_text)) !!}</div>
                                        <div class="dotted-lines-bg">
                                            <div class="dotted-line-row"></div>
                                            <div class="dotted-line-row"></div>
                                            <div class="dotted-line-row"></div>
                                            <div class="dotted-line-row"></div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="p-0">
                                        <table class="inner-table">
                                            <tr>
                                                <td style="vertical-align: middle;">
                                                    <span class="fw-bold me-3">{{ __('fr_section_consideration') }}</span>
                                                    <span class="me-4">{!! $box((bool) $record->consideration_suggestion) !!} {{ __('fr_type_suggestion') }}</span>
                                                    <span>{!! $box((bool) $record->consideration_complaint) !!} {{ __('fr_type_complaint') }} {{ __('fr_field_reference_car_no') }}</span>
                                                    <span style="display: inline-block; width: 150px; border-bottom: 1px solid #000; text-align: center; height: 20px;">{{ $record->reference_car_no }}</span>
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
                                    <td style="padding: 12px 24px;">
                                        <div class="mb-2 ms-4">
                                            {!! $box((bool) $record->followup_effective) !!} {{ __('fr_followup_effective') }}
                                        </div>
                                        <div class="ms-4">
                                            {!! $box((bool) $record->followup_pending) !!} {{ __('fr_followup_pending') }} {{ __('fr_field_followup_pending_date') }}
                                            <span style="display: inline-block; width: 250px; border-bottom: 1px solid #000; text-align: center; margin-left: 4px; height: 20px;">
                                                {{ $record->followup_pending ? $fmtD($record->followup_pending_date) : '' }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">{{ __('fr_field_implementation_evidence') }}</td>
                                </tr>
                                <tr>
                                    <td style="height: 120px; padding: 0 8px;" class="dotted-lines-container">
                                        <div class="dotted-bg" style="line-height: 28px;">{!! nl2br(e($record->implementation_evidence)) !!}</div>
                                        <div class="dotted-lines-bg">
                                            <div class="dotted-line-row"></div>
                                            <div class="dotted-line-row"></div>
                                            <div class="dotted-line-row"></div>
                                            <div class="dotted-line-row"></div>
                                        </div>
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
    </div>
@endsection
