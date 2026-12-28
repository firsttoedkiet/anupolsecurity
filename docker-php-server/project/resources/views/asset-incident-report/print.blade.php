@extends('layouts.app')

@section('page-title')
    {{ __('รายงานแจ้งเหตุทรัพย์สิน') }} - {{ $report->report_date?->format('d/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-incident-report.index') }}">{{ __('รายงานแจ้งเหตุทรัพย์สิน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "asset-incident-report-" . ($report->report_date?->format("Y-m-d") ?? "doc") }}';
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
        <div class="print-fit">
        <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('asset-incident-report.show', encrypt($report->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @php
                $rd = $report->report_date;
                $bd = $rd ? \Carbon\Carbon::parse($rd)->format('d') : '';
                $bm = $rd ? \Carbon\Carbon::parse($rd)->locale('th')->translatedFormat('F') : '';
                $by = $rd ? (string) (\Carbon\Carbon::parse($rd)->year + 543) : '';
                $related = $report->normalizedRelatedPersons();
                $sigUrl = $report->reporter_signature_path
                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($report->reporter_signature_path)
                    : null;
            @endphp

            @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])

            <style>
                /* เนื้อหาใน card — ไม่รวมหัวกระดาษบริษัท (อยู่นอก .paper-form) */
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.55; font-size: 11px; }
                .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 4px; }
                .paper-label { white-space: nowrap; margin-right: 5px; }
                .paper-input { 
                    border-bottom: 1px dotted #000; 
                    padding: 0 3px; 
                    flex-grow: 1; 
                    min-width: 50px; 
                    word-break: break-word; 
                    display: inline-block;
                    min-height: 19px;
                    line-height: 19px;
                }
                .paper-input.fixed-sm { flex-grow: 0; text-align: center; }
                h3.form-title { text-align: center; font-weight: bold; margin-bottom: 14px; margin-top: 8px; font-size: 13px; }
                .p-check { font-size: 12px; margin-right: 3px; font-weight: normal; vertical-align: text-bottom; }
                
                .dotted-lines {
                    position: relative;
                    line-height: 20px;
                    min-height: 80px;
                    margin-bottom: 4px;
                }
                .dotted-lines-bg {
                    position: absolute;
                    top: 0; left: 0; width: 100%; height: 100%;
                    z-index: 0;
                }
                .dotted-lines-bg .d-line {
                    border-bottom: 1px dotted #000;
                    height: 20px;
                    width: 100%;
                }
                .dotted-lines-text {
                    position: relative;
                    z-index: 1;
                    padding-left: 5px;
                    word-break: break-word;
                }
                @page { size: A4; margin: 15mm; }
                @media print {
                    .no-print { display: none !important; }
                    html, body { margin: 0 !important; padding: 0 !important; background: #fff; }
                    .print-fit { transform: scale(1.0); width: 100%; }
                    .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                    .card-body { padding: 0 !important; }
                    .print-page { page-break-inside: avoid !important; }
                }
            </style>

            <div class="card bg-white print-page">
                <div class="card-body p-4 paper-form">
                    <h3 class="form-title">{{ __('รายงานแจ้งเหตุทรัพย์สินสูญหายเสียหาย') }}</h3>

                    <div class="row mb-3">
                        <div class="col-5"></div>
                        <div class="col-7">
                            <div class="paper-row justify-content-end">
                                <span class="paper-label">{{ __('วันที่') }}</span>
                                <span class="paper-input fixed-sm" style="width: 50px;">{{ $bd }}</span>
                                <span class="paper-label ms-2">{{ __('เดือน') }}</span>
                                <span class="paper-input" style="min-width: 120px; text-align: center;">{{ $bm }}</span>
                                <span class="paper-label ms-2">{{ __('พ.ศ.') }}</span>
                                <span class="paper-input fixed-sm" style="width: 50px;">{{ substr($by, -2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('สถานที่เกิดเหตุ') }}</span>
                        <span class="paper-input">{{ $report->incidentLocationDisplay() }}</span>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">{{ __('วันที่เกิดเหตุ') }}</span>
                        <span class="paper-input" style="text-align: center;">{{ $report->incident_date?->format('d/m/Y') }}</span>
                        <span class="paper-label" style="margin-left: 15px;">{{ __('เวลา') }}</span>
                        <span class="paper-input fixed-sm" style="min-width: 150px;">{{ $report->incident_time }}</span>
                        <span class="paper-label">{{ __('น.') }}</span>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">{{ __('วันที่รับแจ้งเหตุ') }}</span>
                        <span class="paper-input" style="text-align: center;">{{ $report->notification_received_date?->format('d/m/Y') }}</span>
                        <span class="paper-label" style="margin-left: 15px;">{{ __('เวลา') }}</span>
                        <span class="paper-input fixed-sm" style="min-width: 150px;">{{ $report->notification_received_time }}</span>
                        <span class="paper-label">{{ __('น.') }}</span>
                    </div>

                    <div class="paper-row mt-1 mb-0">
                        <span class="paper-label">{{ __('ทรัพย์สินที่สูญหาย / เสียหาย จำนวน') }}</span>
                        <span class="paper-input fixed-sm" style="width: 120px;">{{ $report->lost_items_count ?? '' }}</span>
                        <span class="paper-label">{{ __('รายการ ดังนี้') }}</span>
                    </div>

                    <div class="dotted-lines">
                        <div class="dotted-lines-bg">
                            <div class="d-line"></div>
                            <div class="d-line"></div>
                            <div class="d-line"></div>
                            <div class="d-line"></div>
                        </div>
                        <div class="dotted-lines-text">{!! nl2br(e($report->assets_description)) !!}</div>
                    </div>

                    <div class="d-flex flex-wrap align-items-baseline mt-2" style="row-gap: 5px;">
                        <span class="paper-label">{{ __('รวมราคาทรัพย์สินที่สูญหาย / เสียหายเป็นเงินทั้งสิ้น') }}</span>
                        <span class="paper-input text-center mx-1" style="flex: 1 1 100px; max-width: 150px;">{{ $report->total_amount !== null ? number_format((float) $report->total_amount, 2) : '' }}</span>
                        <span class="paper-label me-3">{{ __('บาท') }}</span>
                        <div class="d-flex flex-grow-1 align-items-baseline" style="min-width: 250px;">
                            <span class="paper-label">(</span>
                            <span class="paper-input text-center mx-1">{{ $report->total_amount_thai_words }}</span>
                            <span class="paper-label">)</span>
                        </div>
                    </div>

                    <p class="mt-3 mb-1" style="font-weight: bold;">{{ __('รายงานการสืบสวนเบื้องต้น') }}</p>
                    <div class="paper-row">
                        <span class="paper-label">1. {{ __('ผู้เสียหาย') }}</span>
                        <span class="paper-input px-3">{{ $report->victim_name }}</span>
                        <span class="paper-label" style="margin-left: 15px;">{{ __('เบอร์โทร') }}</span>
                        <span class="paper-input px-3" style="max-width: 280px;">{{ $report->victim_phone }}</span>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">2. {{ __('ร้อยเวรคดี') }}</span>
                        <span class="paper-input px-3">{{ $report->case_officer_name }}</span>
                        <span class="paper-label" style="margin-left: 15px;">{{ __('เบอร์โทร') }}</span>
                        <span class="paper-input px-3" style="max-width: 280px;">{{ $report->case_officer_phone }}</span>
                    </div>

                    <div class="paper-row"><span class="paper-label">3. {{ __('ผู้เกี่ยวข้องในเหตุการณ์') }}</span></div>
                    @if(!$related || count($related) == 0)
                        @for($i=0; $i<3; $i++)
                        <div class="paper-row ps-4 ms-2">
                            <span class="paper-input"></span>
                            <span class="paper-label mx-2">{{ __('เบอร์โทร') }}</span>
                            <span class="paper-input" style="max-width: 160px;"></span>
                            <span class="paper-label mx-2">{{ __('เกี่ยวข้อง') }}</span>
                            <span class="paper-input" style="max-width: 200px;"></span>
                        </div>
                        @endfor
                    @else
                        @foreach ($related as $rp)
                        <div class="paper-row ps-4 ms-2">
                            <span class="paper-input px-3">{{ $rp['name'] ?? '' }}</span>
                            <span class="paper-label mx-2">{{ __('เบอร์โทร') }}</span>
                            <span class="paper-input px-2" style="max-width: 160px;">{{ $rp['phone'] ?? '' }}</span>
                            <span class="paper-label mx-2">{{ __('เกี่ยวข้อง') }}</span>
                            <span class="paper-input px-2" style="max-width: 200px;">{{ $rp['involvement'] ?? '' }}</span>
                        </div>
                        @endforeach
                        @for($i=count($related); $i<3; $i++)
                        <div class="paper-row ps-4 ms-2">
                            <span class="paper-input"></span>
                            <span class="paper-label mx-2">{{ __('เบอร์โทร') }}</span>
                            <span class="paper-input" style="max-width: 160px;"></span>
                            <span class="paper-label mx-2">{{ __('เกี่ยวข้อง') }}</span>
                            <span class="paper-input" style="max-width: 200px;"></span>
                        </div>
                        @endfor
                    @endif

                    <div class="paper-row mt-2"><span class="paper-label">4. {{ __('การแสวงหาพยานที่ต้องนำส่งดังนี้') }}</span></div>
                    <div class="d-flex flex-wrap align-items-center ms-3 mb-2" style="column-gap: 30px; row-gap: 8px;">
                        <div class="d-flex align-items-center" style="white-space: nowrap;">
                            <span class="p-check">{!! $report->evidence_daily_report ? '&#9745;' : '&#9744;' !!}</span> {{ __('รายงานประจำวัน') }}
                        </div>
                        <div class="d-flex align-items-center" style="white-space: nowrap;">
                            <span class="p-check">{!! $report->evidence_special_report ? '&#9745;' : '&#9744;' !!}</span> {{ __('รายงานพิเศษ') }}
                        </div>
                        <div class="d-flex align-items-center" style="white-space: nowrap;">
                            <span class="p-check">{!! $report->evidence_patrol_report ? '&#9745;' : '&#9744;' !!}</span> {{ __('รายงานการตรวจตรา') }}
                        </div>
                        <div class="d-flex align-items-center" style="white-space: nowrap;">
                            <span class="p-check">{!! $report->evidence_entry_exit_log ? '&#9745;' : '&#9744;' !!}</span> {{ __('บันทึกการผ่านเข้า-ออก') }}
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center ms-3 mb-2" style="column-gap: 30px; row-gap: 8px;">
                        <div class="d-flex align-items-center" style="white-space: nowrap;">
                            <span class="paper-label mb-0" style="width: 105px;">{{ __('แผนที่เกิดเหตุ') }}</span>
                        </div>
                        <div class="d-flex align-items-center" style="white-space: nowrap;">
                            <span class="p-check">{!! $report->evidence_photos ? '&#9745;' : '&#9744;' !!}</span> {{ __('ภาพถ่าย') }}
                        </div>
                        <div class="d-flex align-items-center" style="white-space: nowrap;">
                            <span class="p-check">{!! $report->evidence_cctv ? '&#9745;' : '&#9744;' !!}</span> {{ __('ภาพจาก CCTV') }}
                        </div>
                        <div class="d-flex flex-wrap align-items-baseline" style="white-space: nowrap; flex: 1; min-width: 200px;">
                            <span class="p-check" style="margin-top: 3px;">{!! $report->evidence_other ? '&#9745;' : '&#9744;' !!}</span> 
                            <span class="paper-label">{{ __('อื่นๆ') }}</span>
                            <span class="paper-input">{{ $report->evidence_other_detail }}</span>
                        </div>
                    </div>

                    <div class="paper-row mt-2 mb-0">
                        <span class="paper-label" style="font-weight: bold;">5. {{ __('สรุปผลการดำเนินงานเบื้องต้น') }}</span>
                    </div>
                    <div class="dotted-lines" style="min-height: 60px; margin-bottom: 12px;">
                        <div class="dotted-lines-bg">
                            <div class="d-line"></div>
                            <div class="d-line"></div>
                            <div class="d-line"></div>
                        </div>
                        <div class="dotted-lines-text" style="padding-left: 15px;">
                            <span style="white-space: pre-wrap; word-break: break-word;">{{ $report->preliminary_summary ?? '' }}</span>
                        </div>
                    </div>

                    <div class="row mt-4 pt-2 pb-5">
                        <div class="col-5"></div>
                        <div class="col-7 text-center">
                            <p class="mb-2">{{ __('ขอแสดงความนับถือ') }}</p>
                            <div class="d-flex align-items-end justify-content-center mt-5 mb-2">
                                <span class="paper-label mb-0">{{ __('ลงชื่อ') }}</span>
                                <div style="width: 250px; position: relative;" class="mx-2">
                                    @if ($sigUrl)
                                        <img src="{{ $sigUrl }}" alt="" style="max-height: 50px; position: absolute; bottom: 2px; left: 50%; transform: translateX(-50%); z-index: 1;">
                                    @endif
                                    <div style="border-bottom: 1px dotted #000; width: 100%; position: relative; z-index: 0;"></div>
                                </div>
                                <span class="paper-label mb-0">{{ __('ผู้บันทึกรายงาน') }}</span>
                            </div>
                            <div class="d-flex align-items-end justify-content-center mt-3">
                                <span class="paper-label mb-0">(</span>
                                <div style="width: 250px; text-align: center;" class="mx-2">
                                    <div style="border-bottom: 1px dotted #000; width: 100%; height: 26px; line-height: 20px;">
                                        {{ $report->reporterNameDisplay() }}
                                    </div>
                                </div>
                                <span class="paper-label mb-0">)</span>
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
