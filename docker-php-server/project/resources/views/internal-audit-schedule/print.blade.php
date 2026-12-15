@php
    use App\Models\InternalAuditSchedule as Ias;
@endphp
@extends('layouts.app')

@section('page-title')
    {{ __('internal audit schedule title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('internal-audit-schedule.index') }}">{{ __('internal audit schedule title') }}</a></li>
        @isset($schedule)
            <li class="breadcrumb-item"><a href="{{ route('internal-audit-schedule.show', $schedule->id) }}">{{ __('View') }}</a></li>
        @endisset
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.internal-audit-schedule-print-btn', function () {
            $('.internal-audit-schedule-action').addClass('d-none');
            var printContents = document.getElementById('internal-audit-schedule-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.internal-audit-schedule-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 internal-audit-schedule-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ isset($schedule) ? route('internal-audit-schedule.show', $schedule->id) : route('internal-audit-schedule.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary internal-audit-schedule-print-btn" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="internal-audit-schedule-print-root">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .ias-doc {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    font-size: 12px;
                }
                .ias-doc .doc-title {
                    text-align: center;
                    font-weight: 700;
                    font-size: 1.08rem;
                    margin-bottom: 0.85rem;
                }
                .ias-doc .ias-type-row {
                    margin-bottom: 0.85rem;
                    font-size: 11px;
                }
                .ias-doc .ias-type-row span {
                    margin-inline-end: 1.35rem;
                }
                .ias-doc .ias-footer {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 0.5rem 1.25rem;
                    margin-top: 1rem;
                    font-size: 11px;
                }
                .ias-doc .ias-footer .cell .lbl {
                    display: block;
                    font-weight: 600;
                    margin-bottom: 0.15rem;
                }
                .ias-doc .ias-footer .cell .val {
                    border-bottom: 1px dotted #000;
                    min-height: 1.35em;
                }
                .ias-doc table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .ias-doc th,
                .ias-doc td {
                    border: 1px solid #000;
                    padding: 4px 5px;
                    vertical-align: top;
                    word-wrap: break-word;
                    font-size: 10px;
                }
                .ias-doc th {
                    text-align: center;
                    font-weight: 600;
                }
                @media print {
                    body {
                        margin: 0;
                        padding: 8px;
                    }
                    .ias-doc {
                        font-size: 11px;
                    }
                    .ias-doc th,
                    .ias-doc td {
                        font-size: 9px;
                    }
                }
            </style>

            <div class="ias-doc">
                <div class="doc-title">{{ __('internal audit schedule doc title') }}</div>

                <div class="ias-type-row">
                    <span>{{ __('internal audit schedule type label') }}:</span>
                    <span>
                        @if ($audit_type === Ias::AUDIT_TYPE_ANNUAL_PLAN)
                            ☑
                        @else
                            ☐
                        @endif
                        {{ __('internal audit schedule type annual') }}
                    </span>
                    <span>
                        @if ($audit_type === Ias::AUDIT_TYPE_SPECIAL)
                            ☑
                        @else
                            ☐
                        @endif
                        {{ __('internal audit schedule type special') }}
                    </span>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 4%;">{{ __('internal audit schedule col no') }}</th>
                            <th style="width: 9%;">{{ __('internal audit schedule col audit date') }}</th>
                            <th style="width: 8%;">{{ __('internal audit schedule col time') }}</th>
                            <th style="width: 10%;">{{ __('internal audit schedule col department') }}</th>
                            <th style="width: 17%;">{{ __('internal audit schedule col audit topics') }}</th>
                            <th style="width: 13%;">{{ __('internal audit schedule col related docs') }}</th>
                            <th style="width: 13%;">{{ __('internal audit schedule col auditee') }}</th>
                            <th style="width: 13%;">{{ __('internal audit schedule col auditor') }}</th>
                            <th style="width: 13%;">{{ __('internal audit schedule col remarks') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedule_rows as $row)
                            @php
                                $dRaw = $row['audit_date'] ?? '';
                                $dCell = '';
                                if ($dRaw !== '') {
                                    try {
                                        $dCell = \Carbon\Carbon::parse($dRaw)->format('d/m/Y');
                                    } catch (\Throwable $e) {
                                        $dCell = (string) $dRaw;
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td class="text-center">{{ $dCell }}</td>
                                <td>{{ $row['time_range'] }}</td>
                                <td>{{ $row['department'] }}</td>
                                <td>{!! $row['audit_topics'] !== '' ? nl2br(e($row['audit_topics'])) : '' !!}</td>
                                <td>{!! $row['related_documents'] !== '' ? nl2br(e($row['related_documents'])) : '' !!}</td>
                                <td>{!! $row['auditee'] !== '' ? nl2br(e($row['auditee'])) : '' !!}</td>
                                <td>{!! $row['auditor'] !== '' ? nl2br(e($row['auditor'])) : '' !!}</td>
                                <td>{!! $row['remarks'] !== '' ? nl2br(e($row['remarks'])) : '' !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="ias-footer">
                    <div class="cell">
                        <span class="lbl">{{ __('internal auditor list prepared by') }}</span>
                        <div class="val">{{ $prepared_by }}</div>
                    </div>
                    <div class="cell">
                        <span class="lbl">{{ __('internal audit schedule footer date prepared') }}</span>
                        <div class="val">{{ $prepared_date instanceof \Carbon\CarbonInterface ? $prepared_date->format('d/m/Y') : ($prepared_date ? (string) $prepared_date : '') }}</div>
                    </div>
                    <div class="cell">
                        <span class="lbl">{{ __('internal auditor list approved by') }}</span>
                        <div class="val">{{ $approved_by }}</div>
                    </div>
                    <div class="cell">
                        <span class="lbl">{{ __('internal audit schedule footer date approved') }}</span>
                        <div class="val">{{ $approval_date instanceof \Carbon\CarbonInterface ? $approval_date->format('d/m/Y') : ($approval_date ? (string) $approval_date : '') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
