@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือส่งมอบทรัพย์สิน') }} — {{ __('Print') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-handover.index') }}">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    @php
        $ctDisp = '';
        if ($assetHandover->cancellation_time) {
            try {
                $ctDisp = \Carbon\Carbon::parse($assetHandover->cancellation_time)->format('H:i') . ' ' . __('น.');
            } catch (\Throwable $e) {
                $ctDisp = (string) $assetHandover->cancellation_time;
            }
        }
    @endphp
    <div id="document-print" class="anupol-doc" data-filename="asset-handover-{{ $assetHandover->cancellation_date?->format("Y-m-d") ?? "document" }}">
        <div class="print-fit-ah">
            <div class="row">
                <div class="col-12 ah-print-actions d-print-none d-print-none">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <ul class="list-inline mb-0 d-flex justify-content-end flex-wrap">
                                <li class="list-inline-item me-2">
                                    <a href="{{ route('asset-handover.show', encrypt($assetHandover->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                        <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                    </a>
                                </li>
                                <li class="list-inline-item">
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary ah-print-trigger print" title="{{ __('Print') }}">
                                        <i class="ph-duotone ph-printer f-22"></i>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3 print-header',
            ])

            <style>
                /*
                    อย่าใช้ white-space: nowrap บนข้อความยาวใน flex — จะบังคับบรรทัดเดียวแล้วลนถูกตัด
                    และอย่า scale โดย transform เวลาพิมพ์ — ด้านซ้ายมักถูก clip
                */
                #document-print, .print-fit-ah {
                    overflow: visible !important;
                    max-width: 100%;
                    box-sizing: border-box;
                }
                /* แถว .row (หัวจดหมาย / ปุ่มด้านบน) อย่าปล่อย margin ติดลบของ Bootstrap เกินขอบกล่อง */
                #document-print > .print-fit-ah > .row {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                }
                .ah-doc-view {color: #000; font-size: 14pt; line-height: 1.38; max-width: 100%; overflow: visible; }
                .ah-doc-view h3.ah-title { text-align: center; font-weight: 700; font-size: 20pt; margin: 10px 0 20px 0; }
                .print-row { display: flex; flex-wrap: wrap; align-items: flex-end; margin-bottom: 8px; width: 100%; max-width: 100%; gap: 0.25rem 0.75rem; min-width: 0; box-sizing: border-box; }
                .print-label { white-space: normal; flex: 0 1 auto; min-width: 0; max-width: 100%; overflow-wrap: break-word; }
                .print-dot { border-bottom: 1px dotted #000; flex: 1 1 80px; min-width: 0; margin: 0 5px 0 0; text-align: left; padding: 2px 4px; min-height: 20px; color: #000; overflow-wrap: anywhere; word-break: normal; }
                .print-indent { padding-left: 40px; box-sizing: border-box; }
                .ah-sign-grid { display: flex; gap: 32px; flex-wrap: wrap; justify-content: space-between; margin-top: 30px; }
                .ah-sign-col { flex: 1 1 45%; text-align: left; min-width: 0; }
                .additional-notes-title { font-weight: bold; text-decoration: underline; margin-top: 30px; margin-bottom: 15px; }
                .note-line { border-bottom: 1px dotted #000; height: 30px; width: 100%; max-width: 100%; box-sizing: border-box; }
                .ah-full-line {
                    width: 100%;
                    max-width: 100%;
                    box-sizing: border-box;
                    overflow-wrap: break-word;
                    padding-left: 40px;
                    margin-bottom: 0.5rem;
                    text-align: justify;
                    line-height: 1.38;
                }
                @media print {
                    html, body { margin: 0 !important; padding: 0 !important; overflow: visible !important; }
                    .ah-print-actions { display: none !important; }
                }
            </style>

            <div class="ah-doc-view">
                <h3 class="ah-title">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</h3>

                <div class="print-row">
                    <div class="print-label">{{ __('ชื่อลูกค้า') }}</div>
                    <div class="print-dot">{{ $assetHandover->customer_name }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">{{ __('วันที่ยกเลิกสัญญา') }}</div>
                    <div class="print-dot" style="flex-grow: 2;">{{ btDate($assetHandover->cancellation_date, 'd/m/Y') }}</div>
                    <div class="print-label">{{ __('เวลา') }}</div>
                    <div class="print-dot">{{ $ctDisp }}</div>
                </div>

                <div class="print-row print-indent">
                    <div class="print-label">{{ __('ข้าพเจ้า นาย/นาง/นางสาว') }}</div>
                    <div class="print-dot">{{ $assetHandover->employee_name }}</div>
                    <div class="print-label">{{ __('ตำแหน่ง') }}</div>
                    <div class="print-dot">{{ $assetHandover->employee_position }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">{{ __('เป็นพนักงาน บริษัท') }}</div>
                    <div class="print-dot" style="flex-grow: 2;">{{ $assetHandover->company_name }}</div>
                    <div class="print-label">{{ __('ได้ร่วมตรวจสอบและส่งมอบทรัพย์สิน') }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">{{ __('ของผู้ว่าจ้างหน่วยงาน') }}</div>
                    <div class="print-dot">{{ $assetHandover->department_unit }}</div>
                </div>

                <div class="ah-full-line">{{ __('เนื่องจากได้สิ้นสุดสัญญาว่าจ้าง ซึ่งข้าพเจ้า ได้ร่วมตรวจสอบกับเจ้าหน้าที่ผู้รับผิดชอบของฝ่ายผู้ว่าจ้าง') }}</div>

                <div class="print-row">
                    <div class="print-label">{{ __('ชื่อ นาย/นาง/นางสาว') }}</div>
                    <div class="print-dot">{{ $assetHandover->receiver_officer_name }}</div>
                    <div class="print-label">{{ __('ตำแหน่ง') }}</div>
                    <div class="print-dot">{{ $assetHandover->receiver_officer_position }}</div>
                </div>

                <div class="ah-full-line">{{ __('โดยทรัพย์สินที่ได้ส่งมอบอยู่ในความเรียบร้อยทุกรายการ') }}</div>

                <div class="print-row print-indent">
                    <div class="print-label">{{ __('ทั้งนี้หากทรัพย์สินส่วนใด ชำรุด เสียหาย หลังจากที่ได้ส่งมอบทรัพย์สินแล้วบริษัท') }}</div>
                    <div class="print-dot">{{ $assetHandover->disclaimer_company_name }}</div>
                </div>

                <div class="print-row">
                    <div class="print-dot" style="margin-left: 0;"></div>
                    <div class="print-label">{{ __('จะไม่รับผิดชอบใดๆ ทั้งสิ้น') }}</div>
                </div>

                <div class="ah-full-line mt-3">{{ __('ทั้ง 2 ฝ่ายได้ตรวจสอบถูกต้องแล้วจึงได้ลงลายมือชื่อไว้เป็นหลักฐาน') }}</div>

                @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ตัวแทน/ผู้ว่าจ้าง', null, $assetHandover->employer_rep_name, $assetHandover->employer_rep_date, $assetHandover->employer_rep_position),
        \App\Support\DocumentSignatureSlot::paper('ตัวแทน/ผู้รับจ้าง', null, $assetHandover->contractor_rep_name, $assetHandover->contractor_rep_date, $assetHandover->contractor_rep_position),
    ],
])

                <div class="additional-notes-title">{{ __('บันทึกเพิ่มเติม') }}</div>
                @if ($assetHandover->additional_notes)
                    <div class="mb-2" style="white-space: pre-wrap; line-height: 30px;">{{ e($assetHandover->additional_notes) }}</div>
                @endif
                @for ($n = 0; $n < 7; $n++)
                    <div class="note-line"></div>
                @endfor
            </div>
        </div>
    </div>
@endsection
