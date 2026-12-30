@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
    $daSig = static fn (?string $path): ?string => $path ? Storage::disk('public')->url($path) : null;
@endphp

@section('page-title')
    {{ __('View') }} — {{ __('disciplinary action title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('disciplinary-action.index') }}">{{ __('disciplinary action title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card mb-3 d-print-none">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('disciplinary action title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('disciplinary-action.print', $record->id) }}" target="_blank" class="btn btn-sm btn-secondary"><i class="ti ti-printer"></i> {{ __('Print') }}</a>
                        @if (Gate::check('edit disciplinary action'))
                            <a href="{{ route('disciplinary-action.edit', $record->id) }}" class="btn btn-sm btn-secondary"><i class="ti ti-edit"></i> {{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('disciplinary-action.index') }}" class="btn btn-sm btn-light border">{{ __('Back') }}</a>
                    </div>
                </div>
            </div>

            <div id="da-print-root">
                <style>
                    .da-doc {
                        font-family: 'Sarabun', 'TH Sarabun New', sans-serif;
                        font-size: 12px;
                        color: #000;
                        line-height: 1.5;
                    }
                    .da-doc b {
                        font-weight: bold;
                    }
                    .da-doc .dotted-line {
                        border-bottom: 1px dotted #000;
                        display: inline-block;
                        text-align: center;
                        min-height: 18px;
                        position: relative;
                        word-break: break-word;
                    }
                    .da-doc .text-indent {
                        padding-left: 45px;
                    }
                    .da-doc .box-check {
                        display: inline-block;
                        width: 14px;
                        height: 14px;
                        border: 1px solid #000;
                        margin-right: 4px;
                        margin-left: 4px;
                        vertical-align: middle;
                        text-align: center;
                        line-height: 14px;
                        font-size: 14px;
                    }
                    .da-doc .sign-img {
                        max-height: 35px;
                        position: absolute;
                        bottom: 0;
                        left: 50%;
                        transform: translateX(-50%);
                    }
                    .da-doc .table-punish {
                        width: 100%;
                        margin-top: 5px;
                        padding-left: 20px;
                    }
                    .da-doc .table-punish td {
                        padding: 2px 0;
                        vertical-align: middle;
                    }
                </style>

                <div class="da-wrapper mx-auto" style="max-width: 210mm; background: #fff; padding: 10mm; box-shadow: 0 0 8px rgba(0,0,0,0.08);">
                    @include('partials.print-company-letterhead-settings', [
                        'letterheadLogoMaxHeight' => '100px',
                        'letterheadCertMaxHeight' => '64px',
                    ])
                    
                    <div class="da-doc">
                        <!-- Title -->
                        <div style="border-top: 1.5px solid #000; border-bottom: 1px solid #000; padding: 4px 0; position: relative; margin-top: 5px; margin-bottom: 10px;">
                            <div style="text-align: center; font-weight: bold; font-size: 16px;">
                                หนังสือเตือน , หนังสือกล่าวโทษ
                            </div>
                            <div style="position: absolute; right: 0; top: 6px; width: 16px; height: 16px; border: 1px solid #000;"></div>
                        </div>

                        <!-- Part 1 -->
                        <div><b>(ส่วนที่ 1) <u>ผู้กล่าวโทษ</u></b></div>
                        <div style="text-align: right;">
                            วันที่ <span class="dotted-line" style="width: 60px;">{{ $record->document_date?->format('d') }}</span>
                            เดือน <span class="dotted-line" style="width: 120px;">{{ $record->document_date?->translatedFormat('F') }}</span>
                            พ.ศ. <span class="dotted-line" style="width: 80px;">{{ $record->document_date ? $record->document_date->year + 543 : '' }}</span>
                        </div>
                        <div class="text-indent">
                            ข้าพเจ้า <span class="dotted-line" style="width: 250px;">{{ $record->accuser_name }}</span>
                            ตำแหน่ง <span class="dotted-line" style="width: 150px;">{{ $record->accuser_position }}</span>
                            หน่วยงาน <span class="dotted-line" style="width: 150px;">{{ $record->accuser_department }}</span>
                        </div>
                        <div>
                            มีความประสงค์ที่จะกล่าวโทษ นาย/นาง/น.ส. <span class="dotted-line" style="width: 240px;">{{ $record->accused_name }}</span>
                            รหัส <span class="dotted-line" style="width: 180px;">{{ $record->accused_employee_code }}</span>
                        </div>
                        <div>
                            ตำแหน่ง <span class="dotted-line" style="width: 160px;">{{ $record->accused_position }}</span>
                            หน่วยงาน <span class="dotted-line" style="width: 250px;">{{ $record->accused_department }}</span>
                            เป็นพนักงานของบริษัท
                        </div>
                        <div>
                            ซึ่งได้ฝ่าฝืนระเบียบว่าด้วยวินัยและการลงโทษ เมื่อวันที่ <span class="dotted-line" style="width: 150px;">{{ btDate($record->incident_at, 'd/m/Y') }}</span>
                            เวลา <span class="dotted-line" style="width: 120px;">{{ $record->incident_at?->format('H:i') }}</span>
                        </div>
                        <div>
                            ลักษณะ/พฤติกรรมความผิด <span class="dotted-line" style="width: 590px;">{{ mb_substr($record->misconduct_description ?? '', 0, 110) }}</span>
                        </div>
                        <div>
                            <span class="dotted-line" style="width: 100%;">{{ mb_strlen($record->misconduct_description ?? '') > 110 ? mb_substr($record->misconduct_description ?? '', 110) : '' }}</span>
                        </div>

                        <div style="text-align: right; margin-top: 5px; padding-right: 40px;">
                            ลงชื่อ <span class="dotted-line" style="width: 180px;">
                                @if ($url = $daSig($record->accuser_signature_image))
                                    <img src="{{ $url }}" class="sign-img">
                                @endif
                            </span> ผู้กล่าวโทษ<br>
                            ( <span class="dotted-line" style="width: 180px;">{{ $record->accuser_name }}</span> )
                        </div>

                        <!-- Part 2 -->
                        <div style="margin-top: 5px;"><b>(ส่วนที่ 2) <u>ผู้ถูกกล่าวโทษ</u></b></div>
                        <div class="text-indent">
                            ข้าพเจ้า <span class="dotted-line" style="width: 250px;">{{ $record->accused_name }}</span>
                            ขอให้การ
                            <span class="box-check">{{ $record->plea === 'confess' ? '/' : '' }}</span> รับสารภาพ &nbsp;&nbsp;&nbsp;&nbsp;
                            <span class="box-check">{{ $record->plea === 'deny' ? '/' : '' }}</span> ไม่รับสารภาพ
                        </div>
                        <div>
                            และขอชี้แจงว่า <span class="dotted-line" style="width: 660px;">{{ mb_substr($record->accused_explanation ?? '', 0, 120) }}</span>
                        </div>
                        <div>
                            <span class="dotted-line" style="width: 100%;">{{ mb_strlen($record->accused_explanation ?? '') > 120 ? mb_substr($record->accused_explanation ?? '', 120) : '' }}</span>
                        </div>

                        <div style="display: flex; justify-content: space-between; margin-top: 10px; padding-left: 45px;">
                            <div style="width: 50%;">
                                ลงชื่อ <span class="dotted-line" style="width: 180px;">
                                    @if ($url = $daSig($record->accused_signature_image))
                                        <img src="{{ $url }}" class="sign-img">
                                    @endif
                                </span> ผู้ถูกกล่าวโทษ<br>
                                วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->accused_response_date?->format('d') }}</span> /
                                <span class="dotted-line" style="width: 40px;">{{ $record->accused_response_date?->format('m') }}</span> /
                                <span class="dotted-line" style="width: 50px;">{{ $record->accused_response_date ? $record->accused_response_date->year + 543 : '' }}</span>
                            </div>
                            <div style="width: 50%; padding-left: 40px;">
                                <span class="dotted-line" style="width: 180px;">
                                    @if ($url = $daSig($record->witness1_signature_image))
                                        <img src="{{ $url }}" class="sign-img">
                                    @endif
                                </span> พยาน<br>
                                <span class="dotted-line" style="width: 180px;">
                                    @if ($url = $daSig($record->witness2_signature_image))
                                        <img src="{{ $url }}" class="sign-img">
                                    @endif
                                </span> พยาน
                            </div>
                        </div>

                        <!-- Part 3 -->
                        <div style="margin-top: 5px;"><b>(ส่วนที่ 3) <u>ผู้บังคับบัญชาผู้มีอำนาจในการพิจารณาลงโทษ</u></b></div>
                        <div>
                            1. พนักงานเคยกระทำ ผิดมาแล้ว <span class="dotted-line" style="width: 60px;">{{ $record->prior_offense_count }}</span> ครั้ง
                            ผลการลงโทษครั้งสุดท้ายคือ <span class="dotted-line" style="width: 380px;">{{ $record->last_punishment_result }}</span>
                        </div>
                        <div>
                            2. เหตุผลในการพิจารณาโทษและเหตุอันควรแก่การเพิ่มโทษหรือลดโทษมีดังนี้ <span class="dotted-line" style="width: 345px;">{{ mb_substr($record->disciplinary_reasoning ?? '', 0, 60) }}</span>
                        </div>
                        <div>
                            <span class="dotted-line" style="width: 100%;">{{ mb_strlen($record->disciplinary_reasoning ?? '') > 60 ? mb_substr($record->disciplinary_reasoning ?? '', 60) : '' }}</span>
                        </div>
                        
                        <div>
                            3. จึงอาศัยอำนาจตามระเบียบบริษัท <span class="dotted-line" style="width: 220px;"></span> ว่าด้วยระเบียบวินัยและการลงโทษ ลักษณะความผิด
                        </div>
                        <div>
                            ประเภท <span class="dotted-line" style="width: 120px;">{{ $record->violation_type }}</span>
                            ข้อ <span class="dotted-line" style="width: 100px;">{{ $record->violation_clause }}</span>
                            กระทำความผิดครั้งที่ <span class="dotted-line" style="width: 80px;">{{ $record->offense_occurrence_no }}</span>
                            พิจารณาตัดสินลงโทษ ดังนี้
                        </div>
                        
                        <div class="table-responsive">
                        <table class="table-punish">
                            <tr>
                                <td style="width: 28%;"><span class="box-check">{{ $record->punishment_verbal_warning ? '/' : '' }}</span> ตักเตือนด้วยวาจา</td>
                                <td style="width: 28%;"><span class="box-check">{{ $record->punishment_compensation ? '/' : '' }}</span> ชดใช้ค่าเสียหาย</td>
                                <td style="width: 44%;"><span class="box-check">{{ $record->punishment_deduct_insurance ? '/' : '' }}</span> ตัดเงินประกัน <span class="dotted-line" style="width: 160px;"></span></td>
                            </tr>
                            <tr>
                                <td><span class="box-check">{{ $record->punishment_written_warning ? '/' : '' }}</span> ตักเตือนด้วยหนังสือ</td>
                                <td><span class="box-check">{{ $record->punishment_training ? '/' : '' }}</span> ส่งตัวฝึกอบรม</td>
                                <td>
                                    <span class="box-check">{{ $record->punishment_demotion ? '/' : '' }}</span> ลดค่าตำแหน่ง
                                    &nbsp;&nbsp;&nbsp;
                                    <span class="box-check">{{ $record->punishment_dismissal ? '/' : '' }}</span> ให้ออก/ไล่ออก
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3">
                                    <span class="box-check">{{ $record->punishment_probation_bond ? '/' : '' }}</span> ภาคทัณฑ์เงินประกัน <span class="dotted-line" style="width: 100px;">{{ $record->punishment_probation_amount_thb ? number_format((float) $record->punishment_probation_amount_thb, 2) : '' }}</span> บาท หากกระทำความผิดในลักษณะนี้อีกให้นำความผิดครั้งนี้ไปรวมกับครั้งต่อไป
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3">
                                    <span class="box-check">{{ $record->punishment_other ? '/' : '' }}</span> อื่นๆ <span class="dotted-line" style="width: 600px;">{{ $record->punishment_other_detail }}</span>
                                </td>
                            </tr>
                        </table>
                        </div>

                        <div style="display: flex; justify-content: space-between; margin-top: 10px; padding-left: 45px;">
                            <div style="width: 50%;">
                                ลงชื่อ <span class="dotted-line" style="width: 180px;">
                                    @if ($url = $daSig($record->supervisor_signature_image))
                                        <img src="{{ $url }}" class="sign-img">
                                    @endif
                                </span> ผู้พิจารณา(สายตรวจ)<br>
                                วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->supervisor_signed_at?->format('d') }}</span> /
                                <span class="dotted-line" style="width: 40px;">{{ $record->supervisor_signed_at?->format('m') }}</span> /
                                <span class="dotted-line" style="width: 50px;">{{ $record->supervisor_signed_at ? $record->supervisor_signed_at->year + 543 : '' }}</span>
                            </div>
                            <div style="width: 50%;">
                                ลงชื่อ <span class="dotted-line" style="width: 180px;">
                                    @if ($url = $daSig($record->unit_head_signature_image))
                                        <img src="{{ $url }}" class="sign-img">
                                    @endif
                                </span> หน.ศูนย์ประสานงาน/ผจก.ฝ่ายปฏิบัติการ<br>
                                วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->unit_head_signed_at?->format('d') }}</span> /
                                <span class="dotted-line" style="width: 40px;">{{ $record->unit_head_signed_at?->format('m') }}</span> /
                                <span class="dotted-line" style="width: 50px;">{{ $record->unit_head_signed_at ? $record->unit_head_signed_at->year + 543 : '' }}</span>
                            </div>
                        </div>

                        <!-- Part 4 -->
                        <div style="margin-top: 5px;"><b>(ส่วนที่ 4) <u>ผู้รับโทษ ข้าพเจ้าฯได้รับผลการพิจารณาตัดสินลงโทษ แล้วและ</u></b></div>
                        <div style="display: flex;">
                            <div style="width: 65%;">
                                <div>
                                    <span class="box-check">{{ $record->recipient_stance === 'accept' ? '/' : '' }}</span> ยินยอมรับผลการพิจารณา ดังนี้ <span class="dotted-line" style="width: 250px;">{{ $record->recipient_accept_detail }}</span>
                                </div>
                                <div>
                                    <span class="box-check">{{ $record->recipient_stance === 'appeal' ? '/' : '' }}</span> ขออุทธรณ์ผลการพิจารณาตัดสินลงโทษต่อผู้จัดการฝ่ายบุคคลภายใน 7 วัน
                                </div>
                                <div style="margin-top: 15px; padding-left: 45px;">
                                    ลงชื่อ <span class="dotted-line" style="width: 180px;">
                                        @if ($url = $daSig($record->punished_signature_image))
                                            <img src="{{ $url }}" class="sign-img">
                                        @endif
                                    </span> ผู้รับโทษ<br>
                                    วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->punished_signed_at?->format('d') }}</span> /
                                    <span class="dotted-line" style="width: 40px;">{{ $record->punished_signed_at?->format('m') }}</span> /
                                    <span class="dotted-line" style="width: 50px;">{{ $record->punished_signed_at ? $record->punished_signed_at->year + 543 : '' }}</span>
                                </div>
                            </div>
                            <div style="width: 35%; text-align: center; margin-top: 15px;">
                                รับทราบ<br><br><br>
                                <span class="dotted-line" style="width: 200px;">
                                    @if ($url = $daSig($record->managing_director_signature_image))
                                        <img src="{{ $url }}" class="sign-img">
                                    @endif
                                </span><br>
                                กรรมการผู้จัดการ<br>
                                ........ / ........ / ........
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
