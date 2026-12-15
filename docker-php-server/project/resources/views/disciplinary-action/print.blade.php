@extends('layouts.app')

@php
    $daSig = function (?string $path): ?string {
        if ($path === null || $path === '') {
            return null;
        }
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }

        return asset('storage/' . ltrim($path, '/'));
    };
@endphp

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
    <script>
        function daRunPrint() {
            var fileName = '{{ "disciplinary-action-" . ($record->id ?? "doc") }}';
            var styles = document.getElementById('da-print-styles').textContent;
            var content = document.getElementById('da-print-content').innerHTML;
            var printWindow = window.open('', '_blank');

            if (!printWindow) {
                alert('{{ __("Please allow pop-ups to print this document.") }}');
                return;
            }

            printWindow.document.open();
            printWindow.document.write('<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><title>' + fileName + '</title>');
            printWindow.document.write('<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap">');
            printWindow.document.write('<style>@page{size:A4 portrait;margin:4mm}html,body{margin:0;padding:0;width:auto;background:#fff}' + styles + '</style></head><body>');
            printWindow.document.write(content);
            printWindow.document.write('</body></html>');
            printWindow.document.close();

            function triggerPrint() {
                printWindow.focus();
                printWindow.print();
                printWindow.close();
            }

            printWindow.onload = function () {
                var imgs = printWindow.document.images;
                if (!imgs.length) {
                    triggerPrint();
                    return;
                }
                var loaded = 0;
                Array.prototype.forEach.call(imgs, function (img) {
                    if (img.complete) {
                        loaded++;
                        if (loaded === imgs.length) {
                            triggerPrint();
                        }
                        return;
                    }
                    img.onload = img.onerror = function () {
                        loaded++;
                        if (loaded === imgs.length) {
                            triggerPrint();
                        }
                    };
                });
            };
        }

        $(document).on('click', '.da-print-btn', daRunPrint);
    </script>
@endpush

@section('content')
    <style id="da-print-styles">
        * { box-sizing: border-box; }
        .da-page {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 0;
            font-family: "Sarabun", "TH Sarabun New", Tahoma, sans-serif;
            color: #000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .da-doc {
            font-family: "Sarabun", "TH Sarabun New", Tahoma, sans-serif;
            font-size: 12px;
            line-height: 1.52;
            color: #000;
        }
        .da-doc b { font-weight: 700; }
        .da-doc .da-line { margin-bottom: 5px; }
        .da-doc .da-section { margin-top: 8px; margin-bottom: 2px; }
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
            line-height: 1.35;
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
        .da-doc .sign-img {
            max-height: 22px;
            max-width: 92%;
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            display: block;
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
            font-size: 14px;
        }
        .da-doc .da-title-box {
            position: absolute;
            right: 0;
            top: 4px;
            width: 13px;
            height: 13px;
            border: 1px solid #000;
        }
        .da-doc .da-date-row { text-align: right; margin-bottom: 2px; }
        .da-doc .da-accuser-sign-wrap {
            margin-top: 6px;
            padding-right: 40px;
            text-align: right;
        }
        .da-doc .da-accuser-grid {
            display: inline-grid;
            grid-template-columns: auto 180px auto;
            grid-template-rows: auto auto;
            row-gap: 1px;
            align-items: end;
        }
        .da-doc .da-accuser-grid .cell-lbl {
            padding-right: 4px;
            white-space: nowrap;
        }
        .da-doc .da-accuser-grid .cell-role {
            padding-left: 4px;
            white-space: nowrap;
        }
        .da-doc .da-accuser-grid .cell-slot {
            width: 180px;
        }
        .da-doc .da-accuser-grid .cell-name {
            grid-column: 2;
            width: 180px;
            text-align: center;
        }
        .da-doc .da-accuser-grid .cell-name .dotted-line {
            width: 160px;
        }
        .da-doc .da-sign-table {
            width: 100%;
            margin-top: 6px;
            padding-left: 45px;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .da-doc .da-sign-table td {
            width: 50%;
            vertical-align: top;
            padding: 0 6px 0 0;
        }
        .da-doc .da-sign-table td.col-right { padding-left: 12px; }
        .da-doc .da-sign-table .sign-date { margin-top: 1px; }
        .da-doc .da-sign-table .witness-row + .witness-row { margin-top: 10px; }
        .da-doc .da-sign-table .da-role-label {
            display: inline-block;
            white-space: nowrap;
            font-size: 11px;
            line-height: 1.25;
            vertical-align: bottom;
        }
        .da-doc .table-punish {
            width: 100%;
            margin: 2px 0 0;
            padding-left: 16px;
            border-collapse: collapse;
        }
        .da-doc .table-punish td {
            padding: 2px 0;
            vertical-align: middle;
        }
        .da-doc .da-part4 { margin-top: 5px; }
        .da-doc .da-part4-body {
            display: flex;
            align-items: flex-start;
        }
        .da-doc .da-part4-main {
            width: 65%;
            min-width: 0;
        }
        .da-doc .da-part4-side {
            width: 35%;
            text-align: center;
            margin-top: 15px;
        }
        .da-doc .da-part4-punished-sign {
            margin-top: 15px;
            padding-left: 45px;
        }
        .da-doc .da-ack-label { margin-bottom: 0; }
        .da-doc .da-md-gap { height: 36px; }
        .da-doc .da-sign-slot {
            display: inline-block;
            width: 180px;
            height: 26px;
            border-bottom: 1px dotted #000;
            position: relative;
            vertical-align: bottom;
            overflow: hidden;
        }
        .da-doc .da-sign-slot .sign-img {
            max-height: 24px;
            bottom: 1px;
        }
        .da-doc .da-part4 .sign-date {
            margin-top: 1px;
            line-height: 1.2;
        }
        .da-doc .da-md-stack {
            display: block;
            width: 100%;
            text-align: center;
        }
        .da-doc .da-md-stack .da-md-sign-line {
            display: inline-block;
            width: 200px;
            max-width: 100%;
            min-height: 22px;
            vertical-align: bottom;
        }
        .da-doc .da-md-stack .sign-date {
            margin-top: 0;
            line-height: 1.15;
        }

        .quotation-letterhead,
        .quotation-letterhead * {
            font-family: "Sarabun", "TH Sarabun New", Tahoma, sans-serif !important;
        }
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
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary da-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mx-auto" style="width: 100%; max-width: 210mm; background: #fff; padding: 8mm; box-shadow: 0 0 8px rgba(0,0,0,0.08);">
            <div id="da-print-content">
                <div class="da-page">
                    @include('partials.print-company-letterhead-settings', [
                        'letterheadLogoMaxHeight' => '100px',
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
                            ตำแหน่ง <span class="dotted-line" style="width: 220px;">{{ $record->accuser_position }}</span>
                            หน่วยงาน <span class="dotted-line" style="width: 160px;">{{ $record->accuser_department }}</span>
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
                            ซึ่งได้ฝ่าฝืนระเบียบว่าด้วยวินัยและการลงโทษ เมื่อวันที่ <span class="dotted-line" style="width: 120px;">{{ $record->incident_at?->format('d/m/Y') }}</span>
                            เวลา <span class="dotted-line" style="width: 90px;">{{ $record->incident_at?->format('H:i') }}</span>
                        </div>
                        <div class="da-line">
                            ลักษณะ/พฤติกรรมความผิด <span class="dotted-line" style="width: calc(100% - 125px);">{{ mb_substr($record->misconduct_description ?? '', 0, 110) }}</span>
                        </div>
                        @if (mb_strlen($record->misconduct_description ?? '') > 110)
                            <div class="da-line"><span class="dotted-line w-full">{{ mb_substr($record->misconduct_description ?? '', 110) }}</span></div>
                        @endif

                        <div class="da-accuser-sign-wrap">
                            <div class="da-accuser-grid">
                                <span class="cell-lbl">ลงชื่อ</span>
                                <span class="cell-slot dotted-line">
                                    @if ($url = $daSig($record->accuser_signature_image))
                                        <img src="{{ $url }}" class="sign-img" alt="">
                                    @endif
                                </span>
                                <span class="cell-role">ผู้กล่าวโทษ</span>
                                <span class="cell-name">( <span class="dotted-line">{{ $record->accuser_name }}</span> )</span>
                            </div>
                        </div>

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

                        <table class="da-sign-table">
                            <tr>
                                <td>
                                    ลงชื่อ <span class="dotted-line" style="width: 180px;">
                                        @if ($url = $daSig($record->accused_signature_image))
                                            <img src="{{ $url }}" class="sign-img" alt="">
                                        @endif
                                    </span> ผู้ถูกกล่าวโทษ
                                    <div class="sign-date">
                                        วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->accused_response_date?->format('d') }}</span> /
                                        <span class="dotted-line" style="width: 40px;">{{ $record->accused_response_date?->format('m') }}</span> /
                                        <span class="dotted-line" style="width: 50px;">{{ $record->accused_response_date ? $record->accused_response_date->year + 543 : '' }}</span>
                                    </div>
                                </td>
                                <td class="col-right">
                                    <div class="witness-row">
                                        <span class="dotted-line" style="width: 180px;">
                                            @if ($url = $daSig($record->witness1_signature_image))
                                                <img src="{{ $url }}" class="sign-img" alt="">
                                            @endif
                                        </span> พยาน
                                    </div>
                                    <div class="witness-row">
                                        <span class="dotted-line" style="width: 180px;">
                                            @if ($url = $daSig($record->witness2_signature_image))
                                                <img src="{{ $url }}" class="sign-img" alt="">
                                            @endif
                                        </span> พยาน
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <div class="da-section"><b>(ส่วนที่ 3) <u>ผู้บังคับบัญชาผู้มีอำนาจในการพิจารณาลงโทษ</u></b></div>
                        <div class="da-line">
                            1. พนักงานเคยกระทำ ผิดมาแล้ว <span class="dotted-line" style="width: 46px;">{{ $record->prior_offense_count }}</span> ครั้ง
                            ผลการลงโทษครั้งสุดท้ายคือ <span class="dotted-line" style="width: calc(100% - 310px);">{{ $record->last_punishment_result }}</span>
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

                        <table class="da-sign-table">
                            <tr>
                                <td>
                                    ลงชื่อ <span class="dotted-line" style="width: 160px;">
                                        @if ($url = $daSig($record->supervisor_signature_image))
                                            <img src="{{ $url }}" class="sign-img" alt="">
                                        @endif
                                    </span> ผู้พิจารณา(สายตรวจ)
                                    <div class="sign-date">
                                        วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->supervisor_signed_at?->format('d') }}</span> /
                                        <span class="dotted-line" style="width: 40px;">{{ $record->supervisor_signed_at?->format('m') }}</span> /
                                        <span class="dotted-line" style="width: 50px;">{{ $record->supervisor_signed_at ? $record->supervisor_signed_at->year + 543 : '' }}</span>
                                    </div>
                                </td>
                                <td class="col-right">
                                    ลงชื่อ <span class="dotted-line" style="width: 108px;">
                                        @if ($url = $daSig($record->unit_head_signature_image))
                                            <img src="{{ $url }}" class="sign-img" alt="">
                                        @endif
                                    </span>
                                    <span class="da-role-label">หน.ศูนย์ประสานงาน/ผจก.ฝ่ายปฏิบัติการ</span>
                                    <div class="sign-date">
                                        วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->unit_head_signed_at?->format('d') }}</span> /
                                        <span class="dotted-line" style="width: 40px;">{{ $record->unit_head_signed_at?->format('m') }}</span> /
                                        <span class="dotted-line" style="width: 50px;">{{ $record->unit_head_signed_at ? $record->unit_head_signed_at->year + 543 : '' }}</span>
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <div class="da-part4">
                            <div class="da-section"><b>(ส่วนที่ 4) <u>ผู้รับโทษ ข้าพเจ้าฯได้รับผลการพิจารณาตัดสินลงโทษ แล้วและ</u></b></div>
                            <div class="da-part4-body">
                                <div class="da-part4-main">
                                    <div class="da-line">
                                        <span class="box-check">{{ $record->recipient_stance === 'accept' ? '/' : '' }}</span> ยินยอมรับผลการพิจารณา ดังนี้ <span class="dotted-line" style="width: calc(100% - 210px);">{{ $record->recipient_accept_detail }}</span>
                                    </div>
                                    <div class="da-line">
                                        <span class="box-check">{{ $record->recipient_stance === 'appeal' ? '/' : '' }}</span> ขออุทธรณ์ผลการพิจารณาตัดสินลงโทษต่อผู้จัดการฝ่ายบุคคลภายใน 7 วัน
                                    </div>
                                    <div class="da-part4-punished-sign">
                                        ลงชื่อ <span class="dotted-line" style="width: 180px;">
                                            @if ($url = $daSig($record->punished_signature_image))
                                                <img src="{{ $url }}" class="sign-img" alt="">
                                            @endif
                                        </span> ผู้รับโทษ
                                        <div class="sign-date">
                                            วันที่ <span class="dotted-line" style="width: 40px;">{{ $record->punished_signed_at?->format('d') }}</span> /
                                            <span class="dotted-line" style="width: 40px;">{{ $record->punished_signed_at?->format('m') }}</span> /
                                            <span class="dotted-line" style="width: 50px;">{{ $record->punished_signed_at ? $record->punished_signed_at->year + 543 : '' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="da-part4-side">
                                    <div class="da-md-stack">
                                        <div class="da-ack-label">รับทราบ</div>
                                        <div class="da-md-gap"></div>
                                        <span class="dotted-line da-md-sign-line">
                                            @if ($url = $daSig($record->managing_director_signature_image))
                                                <img src="{{ $url }}" class="sign-img" alt="">
                                            @endif
                                        </span>
                                        <div>กรรมการผู้จัดการ</div>
                                        <div class="sign-date">
                                            วันที่ <span class="dotted-line" style="width: 36px;">{{ $record->md_acknowledged_at?->format('d') }}</span> /
                                            <span class="dotted-line" style="width: 36px;">{{ $record->md_acknowledged_at?->format('m') }}</span> /
                                            <span class="dotted-line" style="width: 44px;">{{ $record->md_acknowledged_at ? $record->md_acknowledged_at->year + 543 : '' }}</span>
                                        </div>
                                    </div>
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
