@extends('layouts.app')
@section('page-title')
    {{ __('Satisfaction Assessment') }} - {{ $assessment->customer_name_display }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('satisfaction-assessment.index') }}">{{ __('Satisfaction Assessment') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('View') }}</li>
@endsection

@php
    $settings = settings();
    $saSigSvc = app(\App\Services\SatisfactionAssessmentSignatureImageService::class);
    $saHasSig = $saSigSvc->hasSignatory($assessment);
@endphp

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span></span>
                    <div>
                        <a href="{{ route('satisfaction-assessment.print', encrypt($assessment->id)) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit satisfaction assessment'))
                            <a href="{{ route('satisfaction-assessment.edit', encrypt($assessment->id)) }}" class="btn btn-secondary btn-sm">
                                <i class="ti ti-edit"></i> {{ __('Edit') }}
                            </a>
                        @endif
                        @if (Gate::check('delete satisfaction assessment'))
                            {!! \Collective\Html\FormFacade::open(['method' => 'DELETE', 'route' => ['satisfaction-assessment.destroy', encrypt($assessment->id)], 'class' => 'd-inline']) !!}
                            <a href="#" class="btn btn-outline-danger btn-sm confirm_dialog">{{ __('Delete') }}</a>
                            {!! \Collective\Html\FormFacade::close() !!}
                        @endif
                        <a href="{{ route('satisfaction-assessment.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="ti ti-arrow-left"></i> {{ __('Back') }}
                        </a>
                    </div>
                </div>
                <div class="card-body p-4 d-flex justify-content-center" style="background-color: #f8f9fa;">
                    <style>
                        .assessment-print-box { width: 100%; max-width: 900px; background-color: #fff; border: 1px solid #000; color: #000; font-family: "Sarabun", sans-serif; font-size: 14px; line-height: 1.4; }
                        .assessment-print-box .form-table { width: 100%; border-collapse: collapse; border-top: 1px solid #000; border-bottom: 1px solid #000; }
                        .assessment-print-box .form-table th, .assessment-print-box .form-table td { border: 1px solid #000; padding: 6px 10px; }
                        .assessment-print-box .form-table th { font-weight: bold; text-align: center; }
                        .assessment-print-box .no-border-left { border-left: none !important; }
                        .assessment-print-box .no-border-right { border-right: none !important; }
                        .assessment-print-box .no-border-top { border-top: none !important; }
                        .assessment-print-box .no-border-bottom { border-bottom: none !important; }
                        .assessment-print-box .no-border { border: none !important; }
                    </style>
                    <div class="assessment-print-box">
                        <div class="d-flex align-items-stretch" style="border-bottom: 1px solid #000;">
                            <div style="width: 130px; text-align: center; padding: 15px 10px;">
                                <img src="{{ asset('upload/logo/favicon.png') }}" style="max-height: 115px; width: auto;" alt="Logo">
                            </div>
                            <div class="flex-grow-1" style="padding: 15px 0;">
                                <h5 class="mb-0 fw-bold text-dark" style="font-size: 1.2rem;">{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด' }}</h5>
                                <h6 class="mb-2 fw-bold text-dark text-uppercase" style="font-size: 1rem;">SECURITY ANUPOL INTERGROUP CO., LTD.</h6>
                                <div style="font-size: 0.85rem; line-height: 1.5; color: #000;">
                                    {{ $settings['company_address'] ?? 'สำนักงานใหญ่ 137/2 หมู่ 15 ถนนกลางเมือง ตำบลเมืองเก่า อำเภอเมือง จังหวัดขอนแก่น 40000' }}<br>
                                    โทร. {{ $settings['company_phone'] ?? '043042608' }}<br>
                                    Email: {{ $settings['company_email'] ?? 'anupol2550@hotmail.com' }}
                                </div>
                            </div>
                            <div style="width: 200px; padding: 15px; display: flex; align-items: start; justify-content: flex-end;">
                                <img src="{{ asset('upload/logo/sublogo-header.jpg') }}" style="max-height: 58px; width: auto;" alt="GCL / UKAS Certification">
                                <span class="ms-2 fw-bold" style="font-size: 1rem; padding-top: 15px;">FM-MK01-01</span>
                            </div>
                        </div>
                        <div class="text-center" style="padding: 25px 0 20px 0;">
                            <h4 class="fw-bold mb-0 text-dark" style="font-size: 1.3rem;">{{ __('Satisfaction Assessment') }}</h4>
                        </div>
                        <div class="d-flex justify-content-between px-3 mb-3" style="font-size: 0.95rem;">
                            <div class="d-flex align-items-baseline" style="width: 60%;">
                                <span class="me-2 fw-bold">{{ __('Customer Name') }}</span>
                                <span class="flex-grow-1" style="border: none; border-bottom: 1px dotted #333;">{{ $assessment->customer_name_display }}</span>
                            </div>
                            <div class="d-flex align-items-baseline" style="width: 35%;">
                                <span class="me-2 fw-bold">{{ __('Assessment Date') }}</span>
                                <span class="flex-grow-1 text-center" style="border: none; border-bottom: 1px dotted #333;">{{ btDate($assessment->assessment_date, 'd/m/Y') }}</span>
                            </div>
                        </div>
                        <div class="table-responsive">
                        <table class="form-table">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="no-border-left" style="width: 60px;">{{ __('No.') }}</th>
                                    <th rowspan="2">{{ __('Assessment Items') }}</th>
                                    <th colspan="{{ $assessment->form->ratingLevels->count() }}">{{ __('Assessment Results') }}</th>
                                    <th rowspan="2" class="no-border-right" style="width: 150px;">{{ __('Remarks') }}</th>
                                </tr>
                                <tr>
                                    @foreach ($assessment->form->ratingLevels as $level)
                                        <th style="width: 80px; font-weight: normal; font-size: 0.9rem;">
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
                                    <td colspan="{{ 3 + $assessment->form->ratingLevels->count() }}" class="no-border-left no-border-right no-border-top" style="padding: 15px 20px;">
                                        <div class="d-flex align-items-end mb-3">
                                            <span class="me-3 fw-bold">{{ __('Suggestions') }}</span>
                                            <div class="flex-grow-1" style="border-bottom: 1px solid #000; font-size: 0.9rem; padding-bottom: 2px;">{{ $assessment->suggestions ?? '' }}</div>
                                        </div>
                                        <div style="border-bottom: 1px solid #000; width: 100%; height: 28px;"></div>
                                        <div style="border-bottom: 1px solid #000; width: 100%; height: 28px;"></div>
                                        <div style="border-bottom: 1px solid #000; width: 100%; height: 28px;"></div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                        <div style="padding: 15px 20px;">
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
                            <div style="border-bottom: 1px dotted #000; width: 100%; height: 28px;"></div>
                            <div style="border-bottom: 1px dotted #000; width: 100%; height: 28px;"></div>
                            @php $maxScore = count($assessment->form->items) * (optional($assessment->form->ratingLevels)->max('score') ?: 4); @endphp
                            <div class="table-responsive">
                            <table style="width: 100%; margin-top: 30px; border: none;">
                                <tr>
                                    <td style="width: 280px; vertical-align: top; padding-bottom: 10px;">
                                        <span class="fw-bold">{{ __('Calculation Formula') }}</span> {{ __('Satisfaction Rate') }} =
                                    </td>
                                    <td colspan="4" style="vertical-align: top; padding-bottom: 10px;">
                                        ({{ __('Total Score') }}) / {{ $maxScore }} x 100
                                    </td>
                                </tr>
                                <tr>
                                    <td style="text-align: center; padding-bottom: 25px;">{{ __('Grading') }}</td>
                                    <td style="padding-bottom: 25px;">ช่วงคะแนน 80-100 = A</td>
                                    <td style="padding-bottom: 25px;">70-79 = B</td>
                                    <td style="padding-bottom: 25px;">60-69 = C</td>
                                    <td style="padding-bottom: 25px;">50 - 59 = D</td>
                                </tr>
                            </table>
                            </div>
                            <div class="table-responsive">
                            <table style="width: 100%; border: none;">
                                <tr>
                                    <td style="width: 150px; padding-bottom: 15px;"><span class="fw-bold">{{ __('Assessment Summary') }}</span></td>
                                    <td style="width: 120px; padding-bottom: 15px;">{{ __('Satisfaction Rate') }}</td>
                                    <td style="padding-bottom: 15px; width: 300px;">
                                        <div style="border-bottom: 1px dotted #000; text-align: center; width: 100%;">
                                            {{ $assessment->satisfaction_rate ? number_format($assessment->satisfaction_rate, 1) . '%' : '' }}
                                        </div>
                                    </td>
                                    <td style="padding-bottom: 15px;"></td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 15px;"></td>
                                    <td style="padding-bottom: 15px;">{{ __('Grade Obtained') }}</td>
                                    <td style="padding-bottom: 15px;">
                                        <div style="border-bottom: 1px dotted #000; text-align: center; width: 120px;">
                                            {{ $assessment->grade ?? '' }}
                                        </div>
                                    </td>
                                    <td style="padding-bottom: 15px;"></td>
                                </tr>
                            </table>
                            </div>
                            <div class="d-flex justify-content-center" style="margin-top: 60px; margin-bottom: 30px;">
                                <div class="text-center" style="width: 40%; margin-right: 10%;">
                                    <div style="border-bottom: 1px dotted #000; height: 20px; width: 60%; margin: 0 auto 10px auto;"></div>
                                    {{ __('Customer Signature') }}
                                </div>
                                <div class="text-center" style="width: 40%;">
                                    <div style="border-bottom: 1px dotted #000; height: 20px; width: 60%; margin: 0 auto 10px auto;"></div>
                                    {{ __('Staff Signature (Company Representative)') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @if (Gate::check('edit satisfaction assessment'))
                <div class="card-body border-bottom py-3 bg-white">
                    <h6 class="mb-2">{{ __('ลายเซ็นในเอกสาร') }}</h6>
                    <p class="text-muted small mb-2">{{ __('ลงลายเซ็นแล้วกดบันทึก (จะแทนที่ไฟล์แนบเดิมถ้ามี)') }}</p>
                    {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['satisfaction-assessment.signatures', encrypt($assessment->id)], 'id' => 'sa-sig-form']) }}
                    @include('partials.signature-pad-inline', ['roleKey' => 'signatory', 'existingPath' => $assessment->signatory_signature])
                    <div class="mt-2">
                        {{ \Collective\Html\FormFacade::submit(__('บันทึกลายเซ็น'), ['class' => 'btn btn-primary btn-sm']) }}
                    </div>
                    {{ \Collective\Html\FormFacade::close() }}
                </div>
                @endif
                @if ($assessment->signed_attachment)
                    <div class="alert alert-success mb-0 rounded-0">
                        <strong>{{ __('ไฟล์ที่เซ็นแล้ว') }}:</strong>
                        <a href="{{ Storage::url('upload/satisfaction-assessment/' . $assessment->signed_attachment) }}" target="_blank" class="ms-2">
                            <i class="ti ti-file"></i> {{ __('ดูไฟล์') }}
                        </a>
                    </div>
                @elseif ($saHasSig && $assessment->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($assessment->signatory_signature))
                    <div class="alert alert-success mb-0 rounded-0">
                        <strong>{{ __('ลายเซ็นในเอกสาร') }}:</strong>
                        <span class="ms-2 d-inline-block align-middle">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($assessment->signatory_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                        </span>
                    </div>
                @elseif (Gate::check('edit satisfaction assessment'))
                    <div class="alert alert-warning mb-0 rounded-0">
                        <strong>{{ __('ลายเซ็น') }}:</strong> {{ __('ยังไม่มี — ลงลายเซ็นด้านบน') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

@endsection
