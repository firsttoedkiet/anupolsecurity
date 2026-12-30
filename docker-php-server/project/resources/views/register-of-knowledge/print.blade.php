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
@include('partials.document-print-script')
@endpush

@php use Illuminate\Support\Facades\Storage; @endphp
@section('content')
@include('partials.standard-print-styles', ['paperOrientation' => 'landscape'])
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 knowledge-register-action d-print-none">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ isset($knowledgeRegister) ? route('register-of-knowledge.show', $knowledgeRegister->id) : route('register-of-knowledge.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary knowledge-register-print-btn print" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="anupol-doc col-sm-12" id="document-print">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .knowledge-register-doc {
                    color: #000;
                    font-size: 13pt;
                }
                .knowledge-register-doc .doc-title {
                    text-align: center;
                    font-weight: 700;
                    font-size: 18.5pt;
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
                    line-height: 1.15;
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
                    font-size: 12pt;
                }
                .knowledge-register-doc td {

                    font-size: 12pt;
                }
                .knowledge-register-doc .signature-block {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 1.5rem;
                    margin-top: 1rem;
                }
                @media print {
                    body {
                        margin: 0;
                        padding: 0;
                    }
                    .knowledge-register-doc {
                        font-size: 12pt;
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

                @include('partials.standard-signature-block', [
    'compact' => true,
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper(__('knowledge register prepared by', [], 'thai'), $knowledgeRegister->prepared_by_signature, $prepared_by_name, null, $prepared_by_position),
        \App\Support\DocumentSignatureSlot::paper(__('knowledge register approved by', [], 'thai'), $knowledgeRegister->approved_by_signature, $approved_by_name, null, $approved_by_position),
    ],
])
            </div>
        </div>
    </div>
@endsection
