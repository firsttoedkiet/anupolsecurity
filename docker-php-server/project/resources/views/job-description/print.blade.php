@extends('layouts.app')

@section('page-title')
    {{ __('ใบกำหนดหน้าที่งาน') }} - {{ __('พิมพ์') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('job-description.index') }}">{{ __('ใบกำหนดหน้าที่งาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('job-description.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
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
                .paper-form {color: #000; line-height: 1.23; font-size: 14pt; }
                .paper-form ol { padding-left: 20px; margin-bottom: 0.75rem; }
                .paper-form li { margin-bottom: 5px; }
                .signature-table { font-size: 13pt; }
                .signature-table th { border-bottom: 1px solid #000 !important; padding: 6px !important; color: #000; }
                .signature-cell-name { min-height: 90px; padding: 10px !important; vertical-align: top; border-bottom: 1px dotted #000 !important; }
                .signature-inline-img { max-height: 72px; max-width: 100%; object-fit: contain; }
                .signature-cell { min-height: 40px; padding: 6px !important; vertical-align: bottom; border-bottom: 1px dotted #000 !important; font-size: 13pt; }
                @media print {
                    .no-print { display: none !important; }
                    .card { border: none !important; box-shadow: none !important; }
                    .card-body { padding: 12px 16px !important; }
                    body { margin: 0; padding: 10px; }
                    .paper-form { font-size: 13pt; line-height: 1.19; }
                    .paper-form ol { margin-bottom: 0.6rem; }
                    .paper-form li { margin-bottom: 4px; }
                    .signature-table-wrap { page-break-inside: avoid; }
                }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    <h3 class="text-center fw-bold mb-2" style="text-decoration: underline; font-size: 21pt;">{{ __('ใบกำหนดหน้าที่งาน') }}</h3>
                    <h5 class="text-center fw-bold mb-3 text-dark" style="font-size: 17pt;">JOB DESCRIPTION</h5>

                    <div class="mb-3">
                        <strong>{{ __('ตำแหน่ง') }}</strong> {{ $jobDescription->position ?? '-' }}
                    </div>
                    <div class="mb-3">
                        <strong>{{ __('ผู้บังคับบัญชา') }}</strong> {{ $jobDescription->superior ?? '-' }}
                    </div>
                    <div class="mb-4">
                        <strong>{{ __('ผู้ใต้บังคับบัญชา') }}</strong> {{ $jobDescription->subordinates ?? '-' }}
                    </div>

                    @if (!empty($jobDescription->responsibilities))
                    <h6 class="fw-bold mb-2" style="font-size: 14pt;">{{ __('หน้าที่ความรับผิดชอบและอำนาจการตัดสินใจ') }}</h6>
                    <ol class="mb-4">
                        @foreach ($jobDescription->responsibilities as $r)
                            @if (!empty(trim($r)))
                            <li class="mb-0">{{ $r }}</li>
                            @endif
                        @endforeach
                    </ol>
                    @endif

                    @if (!empty($jobDescription->qualifications))
                    <h6 class="fw-bold mb-2" style="font-size: 14pt;">{{ __('คุณสมบัติ') }}</h6>
                    <ol class="mb-4">
                        @foreach ($jobDescription->qualifications as $q)
                            @if (!empty(trim($q)))
                            <li class="mb-0">{{ $q }}</li>
                            @endif
                        @endforeach
                    </ol>
                    @endif

                    @if (!empty($jobDescription->essential_abilities))
                    <h6 class="fw-bold mb-2" style="font-size: 14pt;">{{ __('ความสามารถที่จำเป็น (การฝึกอบรมพื้นฐาน)') }}</h6>
                    <ol class="mb-4">
                        @foreach ($jobDescription->essential_abilities as $a)
                            @if (!empty(trim($a)))
                            <li class="mb-0">{{ $a }}</li>
                            @endif
                        @endforeach
                    </ol>
                    @endif

                    @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้จัดทำ', $jobDescription->prepared_signature, $jobDescription->prepared_by_name),
        \App\Support\DocumentSignatureSlot::paper('ผู้ทบทวน', $jobDescription->reviewed_signature, $jobDescription->reviewed_by_name),
        \App\Support\DocumentSignatureSlot::paper('ผู้อนุมัติ', $jobDescription->approved_signature, $jobDescription->approved_by_name),
        \App\Support\DocumentSignatureSlot::paper('รับทราบในตำแหน่ง', $jobDescription->acknowledged_signature, $jobDescription->acknowledged_by_name),
    ],
])
                </div>
            </div>
        </div>
    </div>
@endsection
