@extends('layouts.app')

@section('page-title')
    {{ __('Satisfaction Assessment') }} - {{ $assessment->customer_name_display }} - {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('satisfaction-assessment.index') }}">{{ __('Satisfaction Assessment') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@php
    $settings = settings();
@endphp

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    <div id="document-print" class="anupol-doc" data-filename="{{ "satisfaction-assessment-" . ($assessment->assessment_date?->format("Y-m-d") ?? "assessment") }}">
        <div class="print-fit">
        <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('satisfaction-assessment.show', encrypt($assessment->id)) }}" class="avtar avtar-s btn-link-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        @if ($assessment->signed_attachment)
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ Storage::url('upload/satisfaction-assessment/' . $assessment->signed_attachment) }}" target="_blank" class="btn btn-secondary btn-sm" data-bs-toggle="tooltip" data-bs-original-title="{{ __('ไฟล์ที่แนบกลับ') }}">
                                <i class="ti ti-file"></i> {{ __('ไฟล์ที่แนบกลับ') }}
                            </a>
                        </li>
                        @elseif ($assessment->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($assessment->signatory_signature))
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($assessment->signatory_signature) }}" target="_blank" class="btn btn-secondary btn-sm" data-bs-toggle="tooltip" data-bs-original-title="{{ __('ลายเซ็นในเอกสาร') }}">
                                <i class="ti ti-signature"></i> {{ __('ลายเซ็นในเอกสาร') }}
                            </a>
                        </li>
                        @endif
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <style>
                .assessment-print-box { width: 100%; max-width: 900px; background-color: #fff; border: 1px solid #000; color: #000;font-size: 14pt; line-height: 1.1; margin: 0 auto; }
                .assessment-print-box .form-table { width: 100%; border-collapse: collapse; border-top: 1px solid #000; border-bottom: 1px solid #000; }
                .assessment-print-box .form-table th, .assessment-print-box .form-table td { border: 1px solid #000; padding: 2px 8px; }
                .assessment-print-box .form-table th { font-weight: bold; text-align: center; }
                .assessment-print-box .no-border-left { border-left: none !important; }
                .assessment-print-box .no-border-right { border-right: none !important; }
                .assessment-print-box .no-border-top { border-top: none !important; }
                .assessment-print-box .no-border-bottom { border-bottom: none !important; }
                
                @media print {
                    html, body { margin: 0 !important; padding: 0 !important; background: #fff; }
                    .print-fit { width: 100%; transform: none; }
                    #document-print { padding: 0 !important; }
                }
            </style>
            
            <div class="assessment-print-box mt-3 mb-3">
                <div class="d-flex align-items-stretch" style="border-bottom: 1px solid #000;">
                    <div style="width: 120px; text-align: center; padding: 10px;">
                        <img src="{{ asset('upload/logo/favicon.png') }}" style="max-height: 115px; width: auto;" alt="Logo">
                    </div>
                    <div class="flex-grow-1" style="padding: 10px 0;">
                        <h5 class="mb-0 fw-bold text-dark" style="font-size: 18.5pt;">{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด' }}</h5>
                        <h6 class="mb-1 fw-bold text-dark text-uppercase" style="font-size: 16pt;">SECURITY ANUPOL INTERGROUP CO., LTD.</h6>
                        <div style="font-size: 13.5pt; line-height: 1.1; color: #000;">
                            {{ $settings['company_address'] ?? 'สำนักงานใหญ่ 137/2 หมู่ 15 ถนนกลางเมือง ตำบลเมืองเก่า อำเภอเมือง จังหวัดขอนแก่น 40000' }}<br>
                            โทร. {{ $settings['company_phone'] ?? '043042608' }}<br>
                            Email: {{ $settings['company_email'] ?? 'anupol2550@hotmail.com' }}
                        </div>
                    </div>
                    <div style="width: 180px; padding: 10px; display: flex; align-items: start; justify-content: flex-end;">
                        <img src="{{ asset('upload/logo/sublogo-header.jpg') }}" style="max-height: 58px; width: auto;" alt="GCL / UKAS Certification">
                        <span class="ms-2 fw-bold" style="font-size: 15pt; padding-top: 10px;">FM-MK01-01</span>
                    </div>
                </div>
                <div class="text-center" style="padding: 6px 0 4px 0;">
                    <h4 class="fw-bold mb-0 text-dark" style="font-size: 20pt;">{{ __('Satisfaction Assessment') }}</h4>
                </div>
                <div class="d-flex justify-content-between px-3 mb-2" style="font-size: 15pt;">
                    <div class="d-flex align-items-baseline" style="width: 60%;">
                        <span class="me-2 fw-bold">{{ __('Customer Name') }}</span>
                        <span class="flex-grow-1" style="border: none; border-bottom: 1px dotted #333;">{{ $assessment->customer_name_display }}</span>
                    </div>
                    <div class="d-flex align-items-baseline" style="width: 35%;">
                        <span class="me-2 fw-bold">{{ __('Assessment Date') }}</span>
                        <span class="flex-grow-1 text-center" style="border: none; border-bottom: 1px dotted #333;">{{ btDate($assessment->assessment_date, 'd/m/Y') }}</span>
                    </div>
                </div>
                <table class="form-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="no-border-left" style="width: 50px;">{{ __('No.') }}</th>
                            <th rowspan="2">{{ __('Assessment Items') }}</th>
                            <th colspan="{{ $assessment->form->ratingLevels->count() }}">{{ __('Assessment Results') }}</th>
                            <th rowspan="2" class="no-border-right" style="width: 130px;">{{ __('Remarks') }}</th>
                        </tr>
                        <tr>
                            @foreach ($assessment->form->ratingLevels as $level)
                                <th style="width: 70px; font-weight: normal; font-size: 14.5pt;">
                                    @if($level->score == 4) ดีมาก(4)
                                    @elseif($level->score == 3) ดี (3)
                                    @elseif($level->score == 2) พอใช้ (2)
                                    @elseif($level->score == 1) ปรับปรุง(1)
                                    @else {{ $level->name }}({{ $level->score }})
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assessment->form->items as $idx => $item)
                            @php $result = $assessment->results->firstWhere('satisfaction_assessment_form_item_id', $item->id); @endphp
                            <tr>
                                <td class="text-center no-border-left">{{ $idx + 1 }}</td>
                                <td>{{ $item->title }}</td>
                                @foreach ($assessment->form->ratingLevels as $level)
                                    <td class="text-center">@if ($result && $result->score == $level->score) ✓ @endif</td>
                                @endforeach
                                <td class="no-border-right">{{ $result?->remarks ?? '' }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="2" class="text-center fw-bold no-border-left">{{ __('Total Score') }}</td>
                            <td colspan="{{ $assessment->form->ratingLevels->count() }}" class="text-center fw-bold">{{ $assessment->total_score }}</td>
                            <td class="no-border-right no-border-bottom"></td>
                        </tr>
                        <tr>
                            <td colspan="{{ 3 + $assessment->form->ratingLevels->count() }}" class="no-border-left no-border-right no-border-top" style="padding: 10px 15px;">
                                <div class="d-flex align-items-end mb-2">
                                    <span class="me-3 fw-bold">{{ __('Suggestions') }}</span>
                                    <div class="flex-grow-1" style="border-bottom: 1px solid #000; padding-bottom: 2px;">{{ $assessment->suggestions ?? '' }}</div>
                                </div>
                                <div style="border-bottom: 1px solid #000; width: 100%; height: 20px;"></div>
                                <div style="border-bottom: 1px solid #000; width: 100%; height: 20px;"></div>
                                <div style="border-bottom: 1px solid #000; width: 100%; height: 20px;"></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div style="padding: 10px 15px;">
                    <div class="mb-2 fw-bold">
                        {{ __('Remarks') }} <span class="fw-normal">{{ __('Please provide a reason in the remarks column if the assessment is Needs Improvement.') }}</span>
                    </div>
                    <div class="mb-2 fw-bold">
                        {{ __('Things that the company needs to improve / additional') }}
                    </div>
                    <div class="d-flex align-items-end mb-2">
                        <span class="me-2">{{ __('Details') }}</span>
                        <div class="flex-grow-1" style="border-bottom: 1px dotted #000; padding-bottom: 2px;">{{ $assessment->improvement_details ?? '' }}</div>
                    </div>
                    <div style="border-bottom: 1px dotted #000; width: 100%; height: 20px;"></div>
                    <div style="border-bottom: 1px dotted #000; width: 100%; height: 20px;"></div>
                    @php $maxScore = count($assessment->form->items) * (optional($assessment->form->ratingLevels)->max('score') ?: 4); @endphp
                    <table style="width: 100%; margin-top: 20px; border: none; font-size: 14pt;">
                        <tr>
                            <td style="width: 260px; vertical-align: top; padding-bottom: 8px;">
                                <span class="fw-bold">{{ __('Calculation Formula') }}</span> {{ __('Satisfaction Rate') }} =
                            </td>
                            <td colspan="4" style="vertical-align: top; padding-bottom: 8px;">
                                ({{ __('Total Score') }}) / {{ $maxScore }} x 100
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: center; padding-bottom: 4px;">{{ __('Grading') }}</td>
                            <td style="padding-bottom: 4px;">ช่วงคะแนน 80-100 = A</td>
                            <td style="padding-bottom: 4px;">70-79 = B</td>
                            <td style="padding-bottom: 4px;">60-69 = C</td>
                            <td style="padding-bottom: 4px;">50 - 59 = D</td>
                        </tr>
                    </table>
                    <table style="width: 100%; border: none; font-size: 14pt;">
                        <tr>
                            <td style="width: 140px; padding-bottom: 4px;"><span class="fw-bold">{{ __('Assessment Summary') }}</span></td>
                            <td style="width: 110px; padding-bottom: 4px;">{{ __('Satisfaction Rate') }}</td>
                            <td style="padding-bottom: 4px; width: 280px;">
                                <div style="border-bottom: 1px dotted #000; text-align: center; width: 100%;">
                                    {{ $assessment->satisfaction_rate ? number_format($assessment->satisfaction_rate, 1) . '%' : '' }}
                                </div>
                            </td>
                            <td style="padding-bottom: 4px;"></td>
                        </tr>
                        <tr>
                            <td style="padding-bottom: 4px;"></td>
                            <td style="padding-bottom: 4px;">{{ __('Grade Obtained') }}</td>
                            <td style="padding-bottom: 4px;">
                                <div style="border-bottom: 1px dotted #000; text-align: center; width: 100px;">
                                    {{ $assessment->grade ?? '' }}
                                </div>
                            </td>
                            <td style="padding-bottom: 4px;"></td>
                        </tr>
                    </table>
                    @include('partials.standard-signature-block', [
    'compact' => true,
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ลูกค้า'),
        \App\Support\DocumentSignatureSlot::paper('พนักงาน (ตัวแทนบริษัท)'),
    ],
])
                </div>
            </div>
        </div>
        </div>
    </div>
@endsection
