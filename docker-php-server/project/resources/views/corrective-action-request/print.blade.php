@extends('layouts.app')

@php
    $fmt = static fn ($d): string => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '';
    $box = static fn (bool $on): string => '<span class="car-box">' . ($on ? '&#10003;' : '&nbsp;') . '</span>';
@endphp

@section('page-title')
    {{ __('car request document title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('corrective-action-request.index') }}">{{ __('car request document title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.car-print-btn', function () {
            $('.car-print-action').addClass('d-none');
            var printContents = document.getElementById('car-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.car-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 car-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('corrective-action-request.show', $record->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary car-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="car-print-root">
                <style>
                    .car-doc {
                        font-family: 'Sarabun', 'TH Sarabun New', sans-serif;
                        font-size: 14px;
                        color: #000;
                        line-height: 1.5;
                    }
                    .car-doc .car-title {
                        text-align: center;
                        font-weight: bold;
                        font-size: 18px;
                        margin-bottom: 15px;
                    }
                    .car-box {
                        display: inline-block;
                        width: 14px;
                        height: 14px;
                        border: 1px solid #000;
                        margin-right: 4px;
                        vertical-align: middle;
                        text-align: center;
                        line-height: 12px;
                        font-size: 12px;
                    }
                    .dotted-line {
                        border-bottom: 1px dotted #000;
                        display: inline-block;
                        min-height: 20px;
                        vertical-align: bottom;
                    }
                    .no-border-table {
                        width: 100%;
                        border-collapse: collapse;
                    }
                    .no-border-table td {
                        padding: 4px 0;
                        vertical-align: top;
                    }
                    .signature-table {
                        width: 100%;
                        border-collapse: collapse;
                        border: 1px solid #000;
                    }
                    .signature-table td {
                        border: 1px solid #000;
                        padding: 4px 8px;
                        vertical-align: middle;
                    }
                    .dotted-row {
                        width: 100%;
                        border-bottom: 1px dotted #000;
                        min-height: 24px;
                        line-height: 24px;
                    }
                    .section-divider {
                        border-top: 1px solid #000;
                        margin-top: 8px;
                        padding-top: 8px;
                    }
                    @media print {
                        @page { size: A4 portrait; margin: 10mm; }
                        body { background: #fff !important; }
                        .car-wrapper { box-shadow: none !important; padding: 0 !important; max-width: 100% !important; }
                    }
                </style>

                <div class="car-wrapper mx-auto" style="max-width: 210mm; background: #fff; padding: 10mm; box-shadow: 0 0 8px rgba(0,0,0,0.08);">
                    @include('partials.print-company-letterhead-settings', [
                        'letterheadLogoMaxHeight' => '100px',
                        'letterheadCertMaxHeight' => '64px',
                    ])

                    <div class="car-doc">
                        <div class="car-title">{{ __('car_print_form_title') }}</div>

                        <div class="d-flex justify-content-between mb-2 align-items-end">
                            <div style="flex:1"><b>CAR ถึง :</b> <span class="dotted-line" style="width: 80%;">{{ $record->car_to }}</span></div>
                            <div><b>เลขที่</b> <span class="dotted-line" style="width: 100px; text-align: center;">{{ $record->document_no }}</span></div>
                        </div>

                        <div class="section-divider">
                            <table class="no-border-table">
                                <tr>
                                    <td style="width: 55%;">
                                        <div>{!! $box((bool) $record->source_complaint) !!} การร้องเรียนจาก <span class="dotted-line" style="width: 60%;">{{ $record->source_complaint_detail }}</span></div>
                                        <div class="mt-2">{!! $box((bool) $record->source_internal_audit) !!} การตรวจติดตามภายใน</div>
                                        <div class="mt-2">{!! $box((bool) $record->source_non_conformity) !!} จากความไม่สอดคล้อง(ปัญหาในการทำงาน) เรื่อง <span class="dotted-line" style="width: 30%;">{{ $record->source_non_conformity_detail }}</span></div>
                                    </td>
                                    <td style="width: 45%;">
                                        <div>{!! $box((bool) $record->source_ncr) !!} จากNCR <span class="dotted-line" style="width: 60%;">{{ $record->source_ncr_reference }}</span></div>
                                        <div class="mt-2">{!! $box((bool) $record->source_procurement) !!} จากกระบวนจัดซื้อ/จัดจ้าง <span class="dotted-line" style="width: 30%;">{{ $record->source_procurement_detail }}</span></div>
                                        <div class="mt-2">{!! $box((bool) $record->source_other) !!} อื่นๆ <span class="dotted-line" style="width: 70%;">{{ $record->source_other_detail }}</span></div>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="section-divider">
                            <div class="d-flex align-items-center mb-2">
                                <span class="me-5">สภาพความไม่สอดคล้อง</span>
                                <span class="me-4">{!! $box($record->nc_severity === 'major') !!} Major</span>
                                <span>{!! $box($record->nc_severity === 'minor') !!} Minor</span>
                            </div>
                            <div class="dotted-row">{{ $record->nc_description }}</div>
                            <div class="dotted-row"></div>
                        </div>

                        <table class="signature-table mt-1">
                            <tr>
                                <td style="width: 30%;">ผู้เสนอเปิดเรื่อง : <span style="margin-left: 10px;">{{ $record->proposed_by_name }}</span></td>
                                <td style="width: 25%;">ผู้รับ <span style="margin-left: 10px;">{{ $record->receiver_name }}</span></td>
                                <td style="width: 15%;">วันที่ <span style="margin-left: 10px;">{{ $fmt($record->initiation_date) }}</span></td>
                                <td style="width: 15%;">MR: <span style="margin-left: 10px;">{{ $record->mr_name }}</span></td>
                                <td style="width: 15%;">วันที่ <span style="margin-left: 10px;">{{ $fmt($record->mr_ack_date) }}</span></td>
                            </tr>
                        </table>

                        <div style="padding-top: 8px;">
                            <div>วิเคราะห์สาเหตุ</div>
                            <div class="dotted-row">{{ $record->cause_analysis }}</div>
                            <div class="dotted-row"></div>
                            <div class="dotted-row"></div>
                        </div>

                        <table class="signature-table mt-1">
                            <tr>
                                <td style="width: 70%;">ผู้รับผิดชอบแก้ไข / ป้องกันปัญหา : <span style="margin-left: 10px;">{{ $record->responsible_person_name }}</span></td>
                                <td style="width: 30%;">วันที่ : <span style="margin-left: 10px;">{{ $fmt($record->cap_plan_date) }}</span></td>
                            </tr>
                        </table>

                        <div style="padding-top: 8px;">
                            <div>แนวทางการแก้ไข / ป้องกันการเกิดซ้ำ</div>
                            <div class="dotted-row">{{ $record->correction_plan }}</div>
                            <div class="dotted-row"></div>
                            <div class="dotted-row"></div>
                            <div class="text-end mt-2 mb-2">กำหนดวันที่แล้วเสร็จ <span class="dotted-line" style="width: 150px; text-align:center;">{{ $fmt($record->target_completion_date) }}</span></div>
                        </div>

                        <table class="signature-table mt-1">
                            <tr>
                                <td style="width: 70%;">ผู้รับผิดชอบแก้ไข / ป้องกันปัญหา : <span style="margin-left: 10px;">{{ $record->responsible_confirm_name }}</span></td>
                                <td style="width: 30%;">วันที่ : <span style="margin-left: 10px;">{{ $fmt($record->responsible_confirm_date) }}</span></td>
                            </tr>
                        </table>

                        <div class="section-divider">
                            <div>ติดตามผลการแก้ไข / ป้องกันปัญหา</div>
                            <div class="dotted-row">{{ $record->follow_up_result }}</div>
                            <div class="dotted-row"></div>
                            <div class="d-flex align-items-center justify-content-center mt-2 mb-2" style="position: relative;">
                                <span class="me-4">{!! $box($record->closure_status === 'closed') !!} ปิดเรื่องได้</span>
                                <span>{!! $box($record->closure_status === 'not_closed') !!} ปิดเรื่องไม่ได้</span>
                                <span style="position: absolute; right: 0;">กำหนดวันที่แล้วเสร็จครั้งที่ 2 <span class="dotted-line" style="width: 150px; text-align:center;">{{ $fmt($record->target_completion_date_second) }}</span></span>
                            </div>
                        </div>

                        <table class="signature-table mt-1">
                            <tr>
                                <td style="width: 30%;">ผู้เสนอปิดเรื่อง : <span style="margin-left: 10px;">{{ $record->closing_proposed_by_name }}</span></td>
                                <td style="width: 25%;">วันที่ <span style="margin-left: 10px;">{{ $fmt($record->closing_proposed_date) }}</span></td>
                                <td style="width: 15%;">MR: <span style="margin-left: 10px;">{{ $record->closing_mr_name }}</span></td>
                                <td style="width: 30%;">วันที่ <span style="margin-left: 10px;">{{ $fmt($record->closing_mr_date) }}</span></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
