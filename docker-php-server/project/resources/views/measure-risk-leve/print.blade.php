@extends('layouts.app')

@section('page-title')
    {{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }} - {{ $record->survey_date?->format('d/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('measure-risk-leve.index') }}">{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "measure-risk-level-" . ($record->survey_date?->format("Y-m-d") ?? "record") }}';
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
    @php
        $mrlSigPrintSrc = function (?string $path) {
            if ($path === null || $path === '') {
                return null;
            }
            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return null;
            }

            return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        };
    @endphp
    <div id="document-print">
        <div class="print-fit">
        <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('measure-risk-leve.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        @if ($record->signed_attachment)
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ Storage::url('upload/measure-risk-level/' . $record->signed_attachment) }}" target="_blank" class="btn btn-secondary btn-sm"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('ดูไฟล์ที่แนบกลับ') }}">
                                <i class="ti ti-file"></i> {{ __('ไฟล์ที่แนบกลับ') }}
                            </a>
                        </li>
                        @elseif ($record->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($record->signatory_signature))
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->signatory_signature) }}" target="_blank" class="btn btn-secondary btn-sm"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('ลายเซ็นในเอกสาร') }}">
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
            @include('partials.print-company-letterhead')

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.35; font-size: 12px; }
                .report-table { font-size: 12px; margin-bottom: 5px !important; border-collapse: collapse; width: 100%; border: 1px solid #000; }
                .report-table th, .report-table td { vertical-align: middle !important; padding: 5px 8px !important; border: 1px solid #000 !important; }
                .report-table thead th { background: transparent; font-weight: bold; text-align: center; color: #000; }
                @page { size: A4; margin: 10mm; }
                @media print {
                    .no-print { display: none !important; }
                    html, body { margin: 0 !important; padding: 0 !important; }
                    .print-fit { transform: scale(1.0); transform-origin: top left; width: 100%; }
                    .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                    .card-body { padding: 0 !important; }
                    .print-page { page-break-inside: avoid !important; }
                }
            </style>

            <div class="card bg-white print-page">
                <div class="card-body p-2 paper-form">
                    <div class="text-center mb-3 mt-2">
                        <h4 class="fw-bold" style="color: #000; font-size: 16px;">{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</h4>
                    </div>

                    <div class="d-flex justify-content-center mb-2" style="font-size: 12px; position: relative;">
                        <div style="background: #fff; z-index: 2; padding: 0 10px; display: inline-block;">
                            <span class="fw-bold">{{ __('ชื่อหน่วยงาน') }}</span> <span style="display:inline-block; border-bottom: 1px dotted #000; min-width: 220px; text-align: center;">{{ $record->organization_name ?? '' }}</span>
                            <span class="fw-bold ms-2">{{ __('สำรวจวันที่') }}</span> <span style="display:inline-block; border-bottom: 1px dotted #000; min-width: 120px; text-align: center;">{{ $record->survey_date?->format('d/m/Y') ?? '' }}</span>
                        </div>
                    </div>

                    @php
                        $topicGroups = \App\Http\Controllers\MeasureRiskLevelController::TOPIC_GROUPS;
                        $topicItems = \App\Http\Controllers\MeasureRiskLevelController::TOPIC_ITEMS;
                        $entriesByNumber = $record->entries->keyBy('topic_number');
                    @endphp
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th class="text-center align-middle" style="width: 50px;">{{ __('ลำดับ') }}</th>
                                <th class="text-center align-middle" style="min-width: 160px;">{{ __('หัวข้อ') }}</th>
                                <th class="text-center align-middle" style="min-width: 220px;">{{ __('ประเภท') }}</th>
                                <th class="text-center align-middle" style="width: 60px;">{{ __('คะแนน') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $currentGroup = 0; @endphp
                            @foreach ($topicItems as $topic)
                                @if ($topic['group'] != $currentGroup)
                                    @php $currentGroup = $topic['group']; @endphp
                                    <tr style="background-color: transparent;">
                                        <td class="fw-bold" colspan="2" style="padding-left: 10px !important;">{{ $topic['group'] }}. {{ $topicGroups[$topic['group']] ?? '' }}</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                @endif
                                @php $e = $entriesByNumber->get($topic['number']); @endphp
                                <tr>
                                    <td class="text-center">{{ $topic['number'] }}</td>
                                    <td>{{ $topic['label'] }}</td>
                                    <td>{{ $e?->item_type ?? '' }}</td>
                                    <td class="text-center">{{ $e?->score ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="mt-2" style="font-size: 11px;">
                        <div class="d-flex justify-content-end">
                            <div class="text-end me-3" style="padding-right: 40px;">
                                <div class="mb-1">{{ __('ประเมิน 20 ข้อ คะแนนเต็มข้อละ 10 คะแนน คะแนนที่ได้=') }} <span style="display:inline-block; min-width: 50px; border-bottom: 1px solid #000; text-align: right;">{{ $record->total_score ?? '' }}</span></div>
                                <div>{{ __('คำนวณเปอร์เซ็นต์หลักการคิด(คะแนนที่ได้คูณ 100 หาร 200 = ความเสี่ยง)') }}</div>
                                <div class="mb-0">{{ __('สรุป ความเสี่ยงเมื่อคิดเป็นเปอร์เซ็นต์') }} <span style="display:inline-block; min-width: 60px; border-bottom: 1px solid #000; text-align: right;">{{ $record->risk_percentage ?? '' }}</span> %</div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-end" style="margin-top: 16px; padding-left: 80px; padding-right: 40px;">
                            <div class="text-center" style="width: 200px;">
                                @if ($src = $mrlSigPrintSrc($record->signatory_signature))
                                    <div class="mb-1" style="min-height: 56px; display: flex; align-items: flex-end; justify-content: center;">
                                        <img src="{{ $src }}" alt="" class="mrl-print-signature-img" style="max-height: 56px; max-width: 180px;">
                                    </div>
                                    <div>{{ __('ผู้สำรวจ') }}</div>
                                    @if ($record->surveyor_name)
                                        <div class="mt-1" style="font-size: 11px;">{{ $record->surveyor_name }}</div>
                                    @endif
                                @else
                                    <div style="border-bottom: 1px dotted #000; margin-bottom: 5px; min-height: 20px;">{{ $record->surveyor_name ?? '' }}</div>
                                    <div>{{ __('ผู้สำรวจ') }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
        </div>
    </div>
@endsection
