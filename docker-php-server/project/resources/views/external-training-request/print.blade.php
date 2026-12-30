@extends('layouts.app')

@section('page-title')
    {{ __('ขออนุมัติอบรมภายนอก') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('external-training-request.index') }}">{{ __('ขออนุมัติอบรมภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
@php
    $settings = settings();
    $sym = $settings['CURRENCY_SYMBOL'] ?? '';
    $total = $record->participantsTotalCost();
@endphp
    <div id="document-print" class="anupol-doc" data-filename="{{ 'etr-' . ($record->document_no ?? $record->id) }}">
        <div class="print-fit">
        <div class="row">
            <div class="col-sm-12">
                <div class="d-print-none card mb-3 action">
                    <div class="card-body p-3">
                        <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                            <li class="list-inline-item me-2">
                                <a href="{{ route('external-training-request.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                    <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                </a>
                            </li>
                            <li class="list-inline-item">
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
                    'letterheadRowClass' => 'row align-items-start mb-3 pb-3 print-header',
                ])
                <style>
                    .paper-form {color: #000; line-height: 1.12; font-size: 15pt; }
                    .paper-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 14pt; }
                    .paper-table th, .paper-table td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
                    .paper-table thead th { text-align: center; font-weight: 700; }
                    .paper-table tfoot td { font-weight: 700; }
                    h3.form-title { text-align: center; font-weight: 700; margin: 10px 0 16px; font-size: 20pt; }
                    .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 8px; gap: 6px; }
                    .paper-label { white-space: nowrap; font-weight: 600; }
                    .paper-val { border-bottom: 1px dotted #000; flex: 1; min-width: 120px; min-height: 22px; word-break: break-word; }
                    .sig-box { min-height: 70px; margin-top: 6px; text-align: center; }
                    .sig-line { border-top: 1px solid #000; margin: 0 8px; padding-top: 4px; font-size: 14pt; }
                    .chk { display: inline-block; width: 14px; height: 14px; border: 1px solid #000; margin-right: 6px; vertical-align: middle; text-align: center; line-height: 12px; font-size: 11px; }
                    .objective-num { width: 22px; display: inline-block; font-weight: 600; }
                    @media print {
                        .no-print { display: none !important; }
                        html, body { margin: 0 !important; padding: 0 !important; }
                        .print-fit { width: 100%; }
                        .print-header { margin-bottom: 6px !important; padding-bottom: 6px !important; }
                    }
                </style>
                <div class="card border-0 shadow-none bg-transparent">
                    <div class="card-body p-0 paper-form">
                        <h3 class="form-title">{{ __('ขออนุมัติอบรมภายนอก') }}</h3>

                        <div class="paper-row">
                            <span class="paper-label">{{ __('external training field requester name') }}</span>
                            <div class="paper-val">{{ $record->requester_name }}</div>
                            <span class="paper-label">{{ __('external training field request date') }}</span>
                            <div class="paper-val" style="flex:0 0 140px">{{ btDate($record->request_date, 'd/m/Y') }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('external training field course name') }}</span>
                            <div class="paper-val">{{ $record->course_name }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('external training field organizing agency') }}</span>
                            <div class="paper-val">{{ $record->organizing_agency }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('external training field venue') }}</span>
                            <div class="paper-val">{{ $record->venue }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('external training field training dates') }}</span>
                            <div class="paper-val">{{ $record->training_dates_text }}</div>
                        </div>

                        <p class="fw-bold mt-3 mb-1">{{ __('external training field objectives') }}</p>
                        @foreach ($record->objectivesList() as $i => $line)
                            <div class="mb-1"><span class="objective-num">{{ $i + 1 }}.</span> {{ $line }}</div>
                        @endforeach

                        <p class="fw-bold mt-3 mb-1">{{ __('external training field participants') }}</p>
                        <table class="paper-table">
                            <thead>
                                <tr>
                                    <th style="width:36px">#</th>
                                    <th>{{ __('external training col participant name') }}</th>
                                    <th style="width:18%">{{ __('external training col department') }}</th>
                                    <th style="width:15%">{{ __('external training col cost per person') }}</th>
                                    <th style="width:22%">{{ __('external training col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($record->participants as $p)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ $p->participant_name }}</td>
                                        <td>{{ $p->department }}</td>
                                        <td class="text-end">{{ $sym }}{{ number_format((float) $p->cost_per_person, 2) }}</td>
                                        <td>{{ $p->remarks }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end">{{ __('external training total cost') }}</td>
                                    <td class="text-end">{{ $sym }}{{ number_format($total, 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>

                        @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper(__('external training signer requester', [], 'thai'), $record->signer_requester_signature, $record->signer_requester_name),
        \App\Support\DocumentSignatureSlot::paper(__('external training signer reviewer', [], 'thai'), $record->signer_reviewer_signature, $record->signer_reviewer_name),
        \App\Support\DocumentSignatureSlot::paper(__('external training signer approver', [], 'thai'), $record->signer_approver_signature, $record->signer_approver_name),
    ],
])

                        <p class="fw-bold mt-4 mb-1">{{ __('external training field post summary') }}</p>
                        <div class="border border-dark p-2 mb-3" style="min-height:100px; white-space: pre-wrap;">{{ $record->post_training_summary }}</div>

                        <p class="fw-bold mb-2">{{ __('external training eval checklist title') }}</p>
                        <div class="mb-1"><span class="chk">{{ $record->eval_certification ? '✓' : '' }}</span> {{ __('external training eval certification') }}</div>
                        <div class="mb-1"><span class="chk">{{ $record->eval_post_training_report ? '✓' : '' }}</span> {{ __('external training eval post report') }}</div>
                        <div class="mb-1"><span class="chk">{{ $record->eval_supervisor_evaluation ? '✓' : '' }}</span> {{ __('external training eval supervisor') }}</div>
                        <div class="mb-1"><span class="chk">{{ $record->eval_work_output ? '✓' : '' }}</span> {{ __('external training eval work output') }}</div>
                        <div class="mb-3">
                            <span class="chk">{{ $record->eval_other ? '✓' : '' }}</span> {{ __('external training eval other') }}
                            @if ($record->eval_other_text)<span> — {{ $record->eval_other_text }}</span>@endif
                        </div>

                        @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper(__('external training signer evidence checker', [], 'thai'), $record->signer_evidence_checker_signature, $record->signer_evidence_checker_name),
        \App\Support\DocumentSignatureSlot::paper(__('external training signer final approver', [], 'thai'), $record->signer_final_approver_signature, $record->signer_final_approver_name),
    ],
])
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
@endsection
