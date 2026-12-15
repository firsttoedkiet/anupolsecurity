@extends('layouts.app')

@section('page-title')
    {{ __('patrol operation record menu') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('patrol-operation-record.index') }}">{{ __('patrol operation record menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = 'patrol-operation-record-{{ $record->period_year_be }}-{{ $record->period_month }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
<div id="document-print">
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('patrol-operation-record.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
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
                .pop-paper { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; font-size: 12px; }
                .pop-title { text-align: center; font-weight: bold; margin-bottom: 12px; font-size: 18px; }
                .pop-table { border-collapse: collapse; width: 100%; table-layout: fixed; }
                .pop-table th, .pop-table td { border: 1px solid #000; padding: 4px 5px; vertical-align: middle; word-wrap: break-word; }
                .pop-table th { font-weight: bold; text-align: center; background: #f5f5f5; }
                .pop-unit { text-align: left; font-size: 11px; width: 12%; line-height: 1.35; }
                .pop-cell { text-align: center; font-size: 11px; line-height: 1.25; }
                .pop-cell-day { padding: 0 !important; min-height: 16px; }
                .pop-cell-filled { background: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                .pop-cell-empty { background: #fff; }
                .pop-weekend { color: #c00; }
                .pop-sign { margin-top: 24px; display: flex; justify-content: space-between; gap: 24px; font-size: 12px; line-height: 1.45; }
                .pop-sign-block { flex: 1; text-align: center; }
                .pop-sign-line { border-top: 1px solid #000; margin: 40px 16px 6px; }
                .pop-sign-img { max-height: 48px; margin: 0 auto 4px; display: block; }
                @page { size: A4 landscape; margin: 7mm; }
                @media print { .no-print { display: none !important; } }
            </style>

            <div class="pop-paper">
                <h2 class="pop-title">{{ __('patrol operation record document title') }} {{ $record->periodLine() }}</h2>

                <table class="pop-table">
                    <thead>
                        <tr>
                            <th class="pop-unit">{{ __('หน่วยงาน') }}</th>
                            @for ($d = 1; $d <= \App\Services\SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                                @php
                                    $red = $d <= $effectiveDays && $calendar->isCalendarRedDay($yearAd, (int) $record->period_month, $d);
                                @endphp
                                <th class="pop-cell @if($red) pop-weekend @endif" style="width: 2.2%;">{{ $d }}</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($record->rows as $row)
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

                <div class="pop-sign">
                    <div class="pop-sign-block">
                        <div>{{ __('patrol operation record signature') }}</div>
                        @if ($record->prepared_signature)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->prepared_signature) }}" alt="" class="pop-sign-img">
                        @endif
                        <div class="pop-sign-line"></div>
                        <div>( {{ $record->prepared_by_name ?: '................................' }} )</div>
                        <div>{{ __('patrol operation record preparer role') }}</div>
                        <div>{{ __('patrol operation record date') }}
                            @if ($record->prepared_at)
                                {{ $record->prepared_at->format('d/m/') }}{{ $record->prepared_at->year + 543 }}
                            @else
                                ....../....../........
                            @endif
                        </div>
                    </div>
                    <div class="pop-sign-block">
                        <div>{{ __('patrol operation record signature') }}</div>
                        @if ($record->approved_signature)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->approved_signature) }}" alt="" class="pop-sign-img">
                        @endif
                        <div class="pop-sign-line"></div>
                        <div>( {{ $record->approved_by_name ?: '................................' }} )</div>
                        <div>{{ __('patrol operation record approver role') }}</div>
                        <div>{{ __('patrol operation record date') }}
                            @if ($record->approved_at)
                                {{ $record->approved_at->format('d/m/') }}{{ $record->approved_at->year + 543 }}
                            @else
                                ....../....../........
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
