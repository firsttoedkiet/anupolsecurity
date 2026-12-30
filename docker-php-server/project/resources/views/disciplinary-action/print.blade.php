@extends('layouts.app')


@section('page-title')
    {{ __('disciplinary action title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('disciplinary-action.index') }}">{{ __('disciplinary action title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('disciplinary-action.show', $record->id) }}">{{ __('View') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    <style id="da-print-styles">
        * { box-sizing: border-box; }
        .da-sheet { width: 100%; max-width: 210mm; background: #fff; padding: 8mm; box-shadow: 0 0 8px rgba(0,0,0,0.08); }
        @media print { .da-sheet { max-width: none; padding: 0; box-shadow: none; } }
        .da-page {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 0;
            color: #000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .da-doc {
            font-size: 13pt;
            line-height: 1.05;
            color: #000;
        }
        .da-doc b { font-weight: 700; }
        .da-doc .da-line { margin-bottom: 0; }
        .da-doc .da-section { margin-top: 2px; margin-bottom: 0; }
        .da-doc .text-indent { padding-left: 45px; }
        .da-doc .dotted-line {
            border-bottom: 1px dotted #000;
            display: inline-block;
            text-align: center;
            min-height: 16px;
            position: relative;
            vertical-align: bottom;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.1;
        }
        .da-doc .dotted-line.w-full { width: 100%; display: block; }
        .da-doc .box-check {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1px solid #000;
            margin: 0 3px;
            vertical-align: middle;
            text-align: center;
            line-height: 10px;
            font-size: 10px;
        }
        .da-doc .da-title-bar {
            border-top: 1.5px solid #000;
            border-bottom: 1px solid #000;
            padding: 4px 0;
            position: relative;
            margin: 5px 0 7px;
        }
        .da-doc .da-title {
            text-align: center;
            font-weight: 700;
            font-size: 15pt;
        }
        .da-doc .da-title-box {
            position: absolute;
            right: 0;
            top: 4px;
            width: 13px;
            height: 13px;
            border: 1px solid #000;
        }
        .da-doc .da-date-row { text-align: right; margin-bottom: 0; }
        .da-doc .table-punish {
            width: 100%;
            margin: 2px 0 0;
            padding-left: 16px;
            border-collapse: collapse;
        }
        .da-doc .table-punish td {
            padding: 0;
            vertical-align: middle;
        }
        .da-doc .da-part4 { margin-top: 5px; }
    </style>

    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 da-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('disciplinary-action.show', $record->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary da-print-btn print" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mx-auto da-sheet">
            <div id="document-print" class="anupol-doc" data-filename="{{ "disciplinary-action-" . ($record->id ?? "doc") }}">
                <div class="da-page">
                    @include('partials.print-company-letterhead-settings', [
                        'letterheadLogoMaxHeight' => '72px',
                        'letterheadCertMaxHeight' => '64px',
                    ])

                    <div class="da-doc">
                        <div class="da-title-bar">
                            <div class="da-title">หนังสือเตือน , หนังสือกล่าวโทษ</div>
                            <div class="da-title-box"></div>
                        </div>

                        <div class="da-section"><b>(ส่วนที่ 1) <u>ผู้กล่าวโทษ</u></b></div>
                        <div class="da-date-row">
                            วันที่ <span class="dotted-line" style="width: 48px;">{{ $record->document_date?->format('d') }}</span>
                            เดือน <span class="dotted-line" style="width: 96px;">{{ $record->document_date?->translatedFormat('F') }}</span>
                            พ.ศ. <span class="dotted-line" style="width: 64px;">{{ $record->document_date ? $record->document_date->year + 543 : '' }}</span>
                        </div>
                        <div class="da-line text-indent">
                            ข้าพเจ้า <span class="dotted-line" style="width: 180px;">{{ $record->accuser_name }}</span>
                            ตำแหน่ง <span class="dotted-line" style="width: 160px;">{{ $record->accuser_position }}</span>
                            หน่วยงาน <span class="dotted-line" style="width: 140px;">{{ $record->accuser_department }}</span>
                        </div>
                        <div class="da-line">
                            มีความประสงค์ที่จะกล่าวโทษ นาย/นาง/น.ส. <span class="dotted-line" style="width: 200px;">{{ $record->accused_name }}</span>
                            รหัส <span class="dotted-line" style="width: 140px;">{{ $record->accused_employee_code }}</span>
                        </div>
                        <div class="da-line">
                            ตำแหน่ง <span class="dotted-line" style="width: 130px;">{{ $record->accused_position }}</span>
                            หน่วยงาน <span class="dotted-line" style="width: 210px;">{{ $record->accused_department }}</span>
                            เป็นพนักงานของบริษัท
                        </div>
                        <div class="da-line">
                            ซึ่งได้ฝ่าฝืนระเบียบว่าด้วยวินัยและการลงโทษ เมื่อวันที่ <span class="dotted-line" style="width: 120px;">{{ btDate($record->incident_at, 'd/m/Y') }}</span>
                            เวลา <span class="dotted-line" style="width: 90px;">{{ $record->incident_at?->format('H:i') }}</span>
                        </div>
                        <div class="da-line">
                            ลักษณะ/พฤติกรรมความผิด <span class="dotted-line" style="width: calc(100% - 165px);">{{ mb_substr($record->misconduct_description ?? '', 0, 110) }}</span>
                        </div>
                        @if (mb_strlen($record->misconduct_description ?? '') > 110)
                            <div class="da-line"><span class="dotted-line w-full">{{ mb_substr($record->misconduct_description ?? '', 110) }}</span></div>
                        @endif

                        @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้กล่าวโทษ', $record->accuser_signature_image, $record->accuser_name),
    ],
    'variant' => 'clean',
    'compact' => true,
])

                        <div class="da-section"><b>(ส่วนที่ 2) <u>ผู้ถูกกล่าวโทษ</u></b></div>
                        <div class="da-line text-indent">
                            ข้าพเจ้า <span class="dotted-line" style="width: 210px;">{{ $record->accused_name }}</span>
                            ขอให้การ
                            <span class="box-check">{{ $record->plea === 'confess' ? '/' : '' }}</span> รับสารภาพ
                            <span class="box-check">{{ $record->plea === 'deny' ? '/' : '' }}</span> ไม่รับสารภาพ
                        </div>
                        <div class="da-line">
                            และขอชี้แจงว่า <span class="dotted-line" style="width: calc(100% - 95px);">{{ mb_substr($record->accused_explanation ?? '', 0, 120) }}</span>
                        </div>
                        @if (mb_strlen($record->accused_explanation ?? '') > 120)
                            <div class="da-line"><span class="dotted-line w-full">{{ mb_substr($record->accused_explanation ?? '', 120) }}</span></div>
                        @endif

                        @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้ถูกกล่าวโทษ', $record->accused_signature_image, $record->accused_name, $record->accused_response_date),
        \App\Support\DocumentSignatureSlot::paper('พยาน', $record->witness1_signature_image),
        \App\Support\DocumentSignatureSlot::paper('พยาน', $record->witness2_signature_image),
    ],
    'variant' => 'clean',
    'compact' => true,
])

                        <div class="da-section"><b>(ส่วนที่ 3) <u>ผู้บังคับบัญชาผู้มีอำนาจในการพิจารณาลงโทษ</u></b></div>
                        <div class="da-line">
                            1. พนักงานเคยกระทำ ผิดมาแล้ว <span class="dotted-line" style="width: 46px;">{{ $record->prior_offense_count }}</span> ครั้ง
                            ผลการลงโทษครั้งสุดท้ายคือ <span class="dotted-line" style="width: calc(100% - 390px);">{{ $record->last_punishment_result }}</span>
                        </div>
                        <div class="da-line">
                            2. เหตุผลในการพิจารณาโทษและเหตุอันควรแก่การเพิ่มโทษหรือลดโทษมีดังนี้ <span class="dotted-line" style="width: calc(100% - 370px);">{{ mb_substr($record->disciplinary_reasoning ?? '', 0, 60) }}</span>
                        </div>
                        @if (mb_strlen($record->disciplinary_reasoning ?? '') > 60)
                            <div class="da-line"><span class="dotted-line w-full">{{ mb_substr($record->disciplinary_reasoning ?? '', 60) }}</span></div>
                        @endif
                        <div class="da-line">
                            3. จึงอาศัยอำนาจตามระเบียบบริษัท <span class="dotted-line" style="width: 170px;"></span> ว่าด้วยระเบียบวินัยและการลงโทษ ลักษณะความผิด
                        </div>
                        <div class="da-line">
                            ประเภท <span class="dotted-line" style="width: 90px;">{{ $record->violation_type }}</span>
                            ข้อ <span class="dotted-line" style="width: 70px;">{{ $record->violation_clause }}</span>
                            กระทำความผิดครั้งที่ <span class="dotted-line" style="width: 64px;">{{ $record->offense_occurrence_no }}</span>
                            พิจารณาตัดสินลงโทษ ดังนี้
                        </div>

                        <table class="table-punish">
                            <tr>
                                <td style="width: 28%;"><span class="box-check">{{ $record->punishment_verbal_warning ? '/' : '' }}</span> ตักเตือนด้วยวาจา</td>
                                <td style="width: 28%;"><span class="box-check">{{ $record->punishment_compensation ? '/' : '' }}</span> ชดใช้ค่าเสียหาย</td>
                                <td style="width: 44%;"><span class="box-check">{{ $record->punishment_deduct_insurance ? '/' : '' }}</span> ตัดเงินประกัน <span class="dotted-line" style="width: 130px;"></span></td>
                            </tr>
                            <tr>
                                <td><span class="box-check">{{ $record->punishment_written_warning ? '/' : '' }}</span> ตักเตือนด้วยหนังสือ</td>
                                <td><span class="box-check">{{ $record->punishment_training ? '/' : '' }}</span> ส่งตัวฝึกอบรม</td>
                                <td>
                                    <span class="box-check">{{ $record->punishment_demotion ? '/' : '' }}</span> ลดค่าตำแหน่ง
                                    &nbsp;
                                    <span class="box-check">{{ $record->punishment_dismissal ? '/' : '' }}</span> ให้ออก/ไล่ออก
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3">
                                    <span class="box-check">{{ $record->punishment_probation_bond ? '/' : '' }}</span> ภาคทัณฑ์เงินประกัน <span class="dotted-line" style="width: 84px;">{{ $record->punishment_probation_amount_thb ? number_format((float) $record->punishment_probation_amount_thb, 2) : '' }}</span> บาท หากกระทำความผิดในลักษณะนี้อีกให้นำความผิดครั้งนี้ไปรวมกับครั้งต่อไป
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3">
                                    <span class="box-check">{{ $record->punishment_other ? '/' : '' }}</span> อื่นๆ <span class="dotted-line" style="width: calc(100% - 48px);">{{ $record->punishment_other_detail }}</span>
                                </td>
                            </tr>
                        </table>

                        @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้พิจารณา (สายตรวจ)', $record->supervisor_signature_image, null, $record->supervisor_signed_at),
        \App\Support\DocumentSignatureSlot::paper('หน.ศูนย์ประสานงาน/ผจก.ฝ่ายปฏิบัติการ', $record->unit_head_signature_image, null, $record->unit_head_signed_at),
    ],
    'variant' => 'clean',
    'compact' => true,
])

                        <div class="da-part4">
                            <div class="da-section"><b>(ส่วนที่ 4) <u>ผู้รับโทษ ข้าพเจ้าฯได้รับผลการพิจารณาตัดสินลงโทษ แล้วและ</u></b></div>
                            <div class="da-line">
                                        <span class="box-check">{{ $record->recipient_stance === 'accept' ? '/' : '' }}</span> ยินยอมรับผลการพิจารณา ดังนี้ <span class="dotted-line" style="width: calc(100% - 210px);">{{ $record->recipient_accept_detail }}</span>
                                    </div>
                                    <div class="da-line">
                                        <span class="box-check">{{ $record->recipient_stance === 'appeal' ? '/' : '' }}</span> ขออุทธรณ์ผลการพิจารณาตัดสินลงโทษต่อผู้จัดการฝ่ายบุคคลภายใน 7 วัน
                                    </div>
@include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้รับโทษ', $record->punished_signature_image, null, $record->punished_signed_at),
        \App\Support\DocumentSignatureSlot::paper('กรรมการผู้จัดการ (รับทราบ)', $record->managing_director_signature_image, null, $record->md_acknowledged_at),
    ],
    'variant' => 'clean',
    'compact' => true,
])
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </div>
@endsection
