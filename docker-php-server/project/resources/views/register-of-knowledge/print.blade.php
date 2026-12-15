@extends('layouts.app')

@section('page-title')
    {{ __('knowledge register title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-knowledge.index') }}">{{ __('knowledge register title') }}</a></li>
        @isset($knowledgeRegister)
            <li class="breadcrumb-item"><a href="{{ route('register-of-knowledge.show', $knowledgeRegister->id) }}">{{ __('View') }}</a></li>
        @endisset
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.knowledge-register-print-btn', function () {
            $('.knowledge-register-action').addClass('d-none');
            var printContents = document.getElementById('knowledge-register-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.knowledge-register-action').removeClass('d-none');
        });
    </script>
@endpush

@php use Illuminate\Support\Facades\Storage; @endphp
@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 knowledge-register-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ isset($knowledgeRegister) ? route('register-of-knowledge.show', $knowledgeRegister->id) : route('register-of-knowledge.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary knowledge-register-print-btn" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="knowledge-register-print-root">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .knowledge-register-doc {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    font-size: 12px;
                }
                .knowledge-register-doc .doc-title {
                    text-align: center;
                    font-weight: 700;
                    font-size: 1.1rem;
                    margin-bottom: 0.75rem;
                }
                .knowledge-register-doc .doc-meta {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 0.35rem 1.5rem;
                    margin-bottom: 0.75rem;
                }
                .knowledge-register-doc .doc-meta-line {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: baseline;
                    gap: 0.25rem 0.5rem;
                }
                .knowledge-register-doc .doc-meta-line .lbl {
                    white-space: nowrap;
                }
                .knowledge-register-doc .doc-meta-line .val {
                    flex: 1;
                    min-width: 120px;
                    border-bottom: 1px dotted #000;
                    min-height: 1.1em;
                }
                .knowledge-register-doc table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                }
                .knowledge-register-doc th,
                .knowledge-register-doc td {
                    border: 1px solid #000;
                    padding: 4px 5px;
                    vertical-align: top;
                    word-wrap: break-word;
                }
                .knowledge-register-doc th {
                    text-align: center;
                    font-weight: 600;
                    font-size: 11px;
                }
                .knowledge-register-doc td {
                    min-height: 1.6rem;
                    font-size: 11px;
                }
                .knowledge-register-doc .signature-block {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 1.5rem;
                    margin-top: 1rem;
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
                    .knowledge-register-doc {
                        font-size: 11px;
                    }
                }
            </style>

            <div class="knowledge-register-doc">
                <div class="doc-title">{{ __('knowledge register title') }}</div>

                <div class="doc-meta">
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('knowledge register review no') }}</span>
                        <span class="val">{{ $review_number }}</span>
                    </div>
                    <div class="doc-meta-line">
                        <span class="lbl">{{ __('knowledge register year') }}</span>
                        <span class="val">{{ $year }}</span>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 4%;">{{ __('knowledge register col no') }}</th>
                            <th style="width: 18%;">{{ __('knowledge register col topic') }}</th>
                            <th style="width: 9%;">{{ __('knowledge register col format') }}</th>
                            <th style="width: 11%;">{{ __('knowledge register col learner') }}</th>
                            <th style="width: 6%;">{{ __('knowledge register instructor internal') }}</th>
                            <th style="width: 6%;">{{ __('knowledge register instructor external') }}</th>
                            <th style="width: 10%;">{{ __('knowledge register col action date') }}</th>
                            <th style="width: 21%;">{{ __('knowledge register col remarks') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td>{{ $row['topic'] }}</td>
                                <td>{{ $row['format'] }}</td>
                                <td>{{ $row['learner'] }}</td>
                                <td class="text-center">{{ ! empty($row['instructor_internal']) ? '✓' : '' }}</td>
                                <td class="text-center">{{ ! empty($row['instructor_external']) ? '✓' : '' }}</td>
                                <td>{{ $row['action_date'] }}</td>
                                <td>{{ $row['remarks'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="signature-block">
                    <div>
                        <div class="fw-semibold mb-2">{{ __('knowledge register prepared by') }}</div>
                        <div class="mb-2">
                            @if ($knowledgeRegister->prepared_by_signature)
                                <img src="{{ Storage::url($knowledgeRegister->prepared_by_signature) }}" alt="" style="max-height: 72px; max-width: 100%;">
                            @else
                                <div class="doc-meta-line mb-1">
                                    <span class="lbl">{{ __('ลายมือชื่อ') }}</span>
                                    <span class="val"></span>
                                </div>
                            @endif
                        </div>
                        <div>{{ __('Name') }} ({{ $prepared_by_name ?: '………………' }})</div>
                        <div>{{ __('knowledge register position label') }}: {{ $prepared_by_position }}</div>
                    </div>
                    <div>
                        <div class="fw-semibold mb-2">{{ __('knowledge register approved by') }}</div>
                        <div class="mb-2">
                            @if ($knowledgeRegister->approved_by_signature)
                                <img src="{{ Storage::url($knowledgeRegister->approved_by_signature) }}" alt="" style="max-height: 72px; max-width: 100%;">
                            @else
                                <div class="doc-meta-line mb-1">
                                    <span class="lbl">{{ __('ลายมือชื่อ') }}</span>
                                    <span class="val"></span>
                                </div>
                            @endif
                        </div>
                        <div>{{ __('Name') }} ({{ $approved_by_name ?: '………………' }})</div>
                        <div>{{ __('knowledge register position label') }}: {{ $approved_by_position }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
