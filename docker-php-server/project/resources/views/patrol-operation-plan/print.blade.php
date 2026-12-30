@extends('layouts.app')

@section('page-title')
    {{ __('patrol operation plan menu') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('patrol-operation-plan.index') }}">{{ __('patrol operation plan menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles', ['paperOrientation' => 'landscape'])
<div id="document-print" class="anupol-doc" data-filename="patrol-operation-plan-{{ $plan->period_year_be }}-{{ $plan->period_month }}">
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('patrol-operation-plan.show', encrypt($plan->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
            ])

            <style>
                .pop-paper {color: #000; font-size: 13pt; }
                .pop-title { text-align: center; font-weight: bold; margin-bottom: 12px; font-size: 20pt; }
                .pop-table { border-collapse: collapse; width: 100%; table-layout: fixed; }
                .pop-table th, .pop-table td { border: 1px solid #000; padding: 4px 5px; vertical-align: middle; word-wrap: break-word; }
                .pop-table th { font-weight: bold; text-align: center; background: #f5f5f5; }
                .pop-unit { text-align: left; font-size: 12pt; width: 12%; line-height: 1.1; }
                .pop-cell { text-align: center; font-size: 12pt; line-height: 1.1; }
                .pop-cell-day { padding: 0 !important; min-height: 16px; }
                .pop-cell-filled { background: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                .pop-cell-empty { background: #fff; }
                .pop-weekend { color: #c00; }
                .pop-sign { margin-top: 24px; display: flex; justify-content: space-between; gap: 24px; font-size: 13pt; line-height: 1.12; }
                .pop-sign-block { flex: 1; text-align: center; }
                .pop-sign-line { border-top: 1px solid #000; margin: 40px 16px 6px; }
                .pop-sign-img { max-height: 48px; margin: 0 auto 4px; display: block; }
                @media print { .no-print { display: none !important; } }
            </style>

            <div class="pop-paper">
                <h2 class="pop-title">{{ __('patrol operation plan document title') }} {{ $plan->periodLine() }}</h2>

                <table class="pop-table">
                    <thead>
                        <tr>
                            <th class="pop-unit">{{ __('หน่วยงาน') }}</th>
                            @for ($d = 1; $d <= \App\Services\SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                                @php
                                    $red = $d <= $effectiveDays && $calendar->isCalendarRedDay($yearAd, (int) $plan->period_month, $d);
                                @endphp
                                <th class="pop-cell @if($red) pop-weekend @endif" style="width: 2.2%;">{{ $d }}</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($plan->rows as $row)
                            <tr>
                                <td class="pop-unit">{{ $row->displayUnitName() }}</td>
                                @for ($d = 1; $d <= \App\Services\SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                                    @php $cell = trim($row->dayValue($d)); @endphp
                                    <td
                                        class="pop-cell pop-cell-day @if ($cell !== '') pop-cell-filled @else pop-cell-empty @endif"
                                        @if ($cell !== '') aria-label="{{ __('Selected') }}" @endif
                                    ></td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @include('partials.standard-signature-block', [
    'compact' => true,
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper(__('patrol operation plan preparer role', [], 'thai'), $plan->prepared_signature, $plan->prepared_by_name, $plan->prepared_at),
        \App\Support\DocumentSignatureSlot::paper(__('patrol operation plan approver role', [], 'thai'), $plan->approved_signature, $plan->approved_by_name, $plan->approved_at),
    ],
])
            </div>
        </div>
    </div>
</div>
@endsection
