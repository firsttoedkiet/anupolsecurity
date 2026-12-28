@extends('layouts.app')
@section('page-title')
    {{ __('รายงานแจ้งเหตุทรัพย์สิน') }} - {{ $report->report_date?->format('d/m/Y') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-incident-report.index') }}">{{ __('รายงานแจ้งเหตุทรัพย์สิน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card mb-4 border-0" style="box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                <div class="card-header bg-white border-bottom-0 pb-0 pt-3">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0 text-primary"><i class="ph-duotone ph-file-text me-2"></i>{{ __('รายงานแจ้งเหตุทรัพย์สินสูญหายเสียหาย') }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2 flex-wrap justify-content-end">
                            <a href="{{ route('asset-incident-report.print', encrypt($report->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ph-duotone ph-printer"></i> {{ __('Print') }}</a>
                            @if (Gate::check('edit asset incident report'))
                            <a href="{{ route('asset-incident-report.edit', encrypt($report->id)) }}" class="btn btn-primary btn-sm"><i class="ph-duotone ph-pencil-simple"></i> {{ __('Edit') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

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
            
            <style>
                .paper-container { display: flex; justify-content: center; background: #eef1f6; padding: 25px 0; border-radius: 8px; border: 1px solid #e1e5ee; margin-bottom: 30px; }
                .paper-form { 
                    font-family: "Sarabun", sans-serif; color: #000;
                    background: #fff; width: 210mm; min-height: 297mm; padding: 15mm; 
                    box-shadow: 0 5px 15px rgba(0,0,0,0.08); 
                }
                /* เนื้อหาเอกสารเท่านั้น — ไม่ลดขนาดหัวกระดาษบริษัท */
                .paper-form-body { font-size: 11px; line-height: 1.55; color: #000; }
                .paper-form-body .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 4px; }
                .paper-form-body .paper-label { white-space: nowrap; margin-right: 5px; }
                .paper-form-body .paper-input { 
                    border-bottom: 1px dotted #000; 
                    padding: 0 3px; 
                    flex-grow: 1; 
                    min-width: 50px; 
                    word-break: break-word; 
                    display: inline-block;
                    min-height: 19px;
                    line-height: 19px;
                }
                .paper-form-body .paper-input.fixed-sm { flex-grow: 0; text-align: center; }
                .paper-form-body h3.form-title { text-align: center; font-weight: bold; margin-bottom: 14px; margin-top: 8px; font-size: 13px; }
                .paper-form-body .p-check { font-size: 12px; margin-right: 3px; font-weight: normal; vertical-align: text-bottom; }
                
                .paper-form-body .dotted-lines {
                    position: relative;
                    line-height: 20px;
                    min-height: 80px;
                    margin-bottom: 4px;
                }
                .paper-form-body .dotted-lines-bg {
                    position: absolute;
                    top: 0; left: 0; width: 100%; height: 100%;
                    z-index: 0;
                }
                .paper-form-body .dotted-lines-bg .d-line {
                    border-bottom: 1px dotted #000;
                    height: 20px;
                    width: 100%;
                }
                .paper-form-body .dotted-lines-text {
                    position: relative;
                    z-index: 1;
                    padding-left: 5px;
                    word-break: break-word;
                }
                @media (max-width: 768px) {
                    .paper-form { width: 100%; padding: 15px; min-height: auto; }
                    .paper-container { padding: 0; border: none; background: transparent; }
                }
            </style>

            <div class="paper-container">
                <div class="paper-form rounded">
                    @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])
                    <div class="paper-form-body">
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
@endsection
