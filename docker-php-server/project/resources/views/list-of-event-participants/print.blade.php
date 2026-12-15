@extends('layouts.app')

@section('page-title')
    {{ __('event participant list title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('list-of-event-participants.index') }}">{{ __('event participant list title') }}</a></li>
        @isset($eventParticipantList)
            <li class="breadcrumb-item"><a href="{{ route('list-of-event-participants.show', $eventParticipantList->id) }}">{{ __('View') }}</a></li>
        @endisset
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.event-participant-list-print-btn', function () {
            $('.event-participant-list-action').addClass('d-none');
            var printContents = document.getElementById('event-participant-list-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.event-participant-list-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 event-participant-list-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ isset($eventParticipantList) ? route('list-of-event-participants.show', $eventParticipantList->id) : route('list-of-event-participants.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary event-participant-list-print-btn" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="event-participant-list-print-root">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .event-participant-doc {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    font-size: 12px;
                }
                .event-participant-doc .doc-title {
                    text-align: center;
                    font-weight: 700;
                    font-size: 1.15rem;
                    margin-bottom: 0.85rem;
                }
                .event-participant-doc .doc-meta {
                    display: grid;
                    grid-template-columns: 1fr;
                    gap: 0.35rem;
                    margin-bottom: 0.75rem;
                }
                .event-participant-doc .doc-meta-line {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: baseline;
                    gap: 0.25rem 0.5rem;
                }
                .event-participant-doc .doc-meta-line .lbl {
                    white-space: nowrap;
                    font-weight: 600;
                }
                .event-participant-doc .doc-meta-line .val {
                    flex: 1;
                    min-width: 120px;
                    border-bottom: 1px dotted #000;
                    min-height: 1.1em;
                }
                .event-participant-doc table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .event-participant-doc th,
                .event-participant-doc td {
                    border: 1px solid #000;
                    padding: 4px 5px;
                    vertical-align: top;
                    word-wrap: break-word;
                }
                .event-participant-doc th {
                    text-align: center;
                    font-weight: 600;
                    font-size: 11px;
                }
                .event-participant-doc td {
                    min-height: 1.5rem;
                    font-size: 11px;
                }
                .event-participant-doc .eval-foot {
                    margin-top: 0.75rem;
                    font-size: 11px;
                }
                .event-participant-doc .eval-foot .lbl-main {
                    font-weight: 600;
                    margin-bottom: 0.35rem;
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
                    .event-participant-doc {
                        font-size: 11px;
                    }
                }
            </style>

            <div class="event-participant-doc">
                <div class="doc-title">{{ __('event participant list doc title') }}</div>

                <div class="doc-meta">
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('event participant list course name') }}</span>
                        <span class="val">{{ $course_name }}</span>
                    </div>
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('event participant list event date') }}</span>
                        <span class="val">{{ $event_date instanceof \Carbon\CarbonInterface ? $event_date->format('d/m/Y') : $event_date }}</span>
                    </div>
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('event participant list event time') }}</span>
                        <span class="val">{{ $event_time }}</span>
                    </div>
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('event participant list location') }}</span>
                        <span class="val">{{ $location }}</span>
                    </div>
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('event participant list instructor') }}</span>
                        <span class="val">{{ $instructor_name }}</span>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 5%;">{{ __('event participant list col no') }}</th>
                            <th rowspan="2" style="width: 22%;">{{ __('event participant list col name') }}</th>
                            <th rowspan="2" style="width: 18%;">{{ __('event participant list col position') }}</th>
                            <th colspan="2" style="width: 14%;">{{ __('event participant list col signature') }}</th>
                            <th rowspan="2" style="width: 23%;">{{ __('event participant list col evaluation') }}</th>
                        </tr>
                        <tr>
                            <th style="width: 7%;">{{ __('event participant list morning') }}</th>
                            <th style="width: 7%;">{{ __('event participant list afternoon') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($participants as $row)
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td>{{ $row['full_name'] }}</td>
                                <td>{{ $row['position'] }}</td>
                                <td class="text-center">{{ ! empty($row['attendance_morning']) ? '✓' : '' }}</td>
                                <td class="text-center">{{ ! empty($row['attendance_afternoon']) ? '✓' : '' }}</td>
                                <td>{{ $row['evaluation_result'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="eval-foot">
                    <div class="lbl-main">{{ __('event participant list eval note title') }}</div>
                    <div>
                        <span>{{ __('event participant list eval exam') }}</span>
                        <span class="ms-1">{{ $eval_method_exam ? '☑' : '☐' }}</span>
                        <span class="ms-3">{{ __('event participant list eval practical') }}</span>
                        <span class="ms-1">{{ $eval_method_practical ? '☑' : '☐' }}</span>
                        <span class="ms-3">{{ __('event participant list eval activity') }}</span>
                        <span class="ms-1">{{ $eval_method_activity ? '☑' : '☐' }}</span>
                    </div>
                    <div class="doc-meta-line mt-2">
                        <span class="lbl">{{ __('event participant list eval other') }}</span>
                        <span class="val">{{ $eval_method_other_detail }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
