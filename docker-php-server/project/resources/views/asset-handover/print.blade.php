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
<script>
    $(document).on('click', '.ah-print-trigger', function() {
        var fileName = 'asset-handover-{{ $assetHandover->cancellation_date?->format("Y-m-d") ?? "document" }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.ah-print-actions').addClass('d-none');
        var printContents = document.getElementById('ah-document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.ah-print-actions').removeClass('d-none');
        if (typeof feather !== 'undefined') { feather.replace(); }
    });
</script>
@endpush

@section('content')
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
    <div id="ah-document-print">
        <div class="print-fit-ah">
            <div class="row">
                <div class="col-12 ah-print-actions d-print-none">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <ul class="list-inline mb-0 d-flex justify-content-end flex-wrap">
                                <li class="list-inline-item me-2">
                                    <a href="{{ route('asset-handover.show', encrypt($assetHandover->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                        <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                    </a>
                                </li>
                                <li class="list-inline-item">
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary ah-print-trigger" title="{{ __('Print') }}">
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
                #ah-document-print, .print-fit-ah {
                    overflow: visible !important;
                    max-width: 100%;
                    box-sizing: border-box;
                }
                /* แถว .row (หัวจดหมาย / ปุ่มด้านบน) อย่าปล่อย margin ติดลบของ Bootstrap เกินขอบกล่อง */
                #ah-document-print > .print-fit-ah > .row {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                }
                .ah-doc-view { font-family: "Sarabun", sans-serif; color: #000; font-size: 13px; line-height: 1.8; max-width: 100%; overflow: visible; }
                .ah-doc-view h3.ah-title { text-align: center; font-weight: 700; font-size: 20px; margin: 10px 0 20px 0; }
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
                    line-height: 1.8;
                }
                @page { size: A4; margin: 12mm; }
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
                    <div class="print-dot" style="flex-grow: 2;">{{ $assetHandover->cancellation_date?->format('d/m/Y') }}</div>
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

                <div class="ah-sign-grid">
                    <div class="ah-sign-col">
                        <div class="print-row">
                            <div class="print-label">{{ __('ลงชื่อ') }}</div>
                            <div class="print-dot"></div>
                            <div class="print-label" style="min-width: 100px;">{{ __('ตัวแทน/ผู้ว่าจ้าง') }}</div>
                        </div>
                        <div class="print-row" style="justify-content: center; margin-bottom: 5px;">
                            <div style="display: inline-flex; align-items: flex-end;">
                                <div>(</div>
                                <div class="print-dot" style="flex-grow: 0; width: 180px;">{{ $assetHandover->employer_rep_name }}</div>
                                <div>)</div>
                            </div>
                        </div>
                        <div class="print-row">
                            <div class="print-label">{{ __('ตำแหน่ง') }}</div>
                            <div class="print-dot">{{ $assetHandover->employer_rep_position }}</div>
                        </div>
                        <div class="print-row">
                            <div class="print-label">{{ __('วันที่') }}</div>
                            <div class="print-dot">{{ $assetHandover->employer_rep_date?->format('d/m/Y') }}</div>
                        </div>
                    </div>
                    <div class="ah-sign-col">
                        <div class="print-row">
                            <div class="print-label">{{ __('ลงชื่อ') }}</div>
                            <div class="print-dot"></div>
                            <div class="print-label" style="min-width: 100px;">{{ __('ตัวแทน/ผู้รับจ้าง') }}</div>
                        </div>
                        <div class="print-row" style="justify-content: center; margin-bottom: 5px;">
                            <div style="display: inline-flex; align-items: flex-end;">
                                <div>(</div>
                                <div class="print-dot" style="flex-grow: 0; width: 180px;">{{ $assetHandover->contractor_rep_name }}</div>
                                <div>)</div>
                            </div>
                        </div>
                        <div class="print-row">
                            <div class="print-label">{{ __('ตำแหน่ง') }}</div>
                            <div class="print-dot">{{ $assetHandover->contractor_rep_position }}</div>
                        </div>
                        <div class="print-row">
                            <div class="print-label">{{ __('วันที่') }}</div>
                            <div class="print-dot">{{ $assetHandover->contractor_rep_date?->format('d/m/Y') }}</div>
                        </div>
                    </div>
                </div>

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
