@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือส่งมอบทรัพย์สิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-handover.index') }}">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($assetHandover->id); @endphp
    @php
        $ctDisp = '—';
        if ($assetHandover->cancellation_time) {
            try {
                $ctDisp = \Carbon\Carbon::parse($assetHandover->cancellation_time)->format('H:i') . ' ' . __('น.');
            } catch (\Throwable $e) {
                $ctDisp = (string) $assetHandover->cancellation_time;
            }
        }
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</h5>
                    <div class="btn-group gap-2">
                        <a href="{{ route('asset-handover.print', $encId) }}" target="_blank" class="btn btn-primary btn-sm">{{ __('Print') }}</a>
                        @if (Gate::check('edit asset handover'))
                            <a href="{{ route('asset-handover.edit', $encId) }}" class="btn btn-outline-secondary btn-sm">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body" style="overflow: visible;">
                    <div class="document-preview" style="max-width: 800px; margin: 0 auto; background: #fff; padding: 40px; box-shadow: 0 0 10px rgba(0,0,0,0.1); overflow: visible;">
                        @include('partials.print-company-letterhead', [
                            'letterheadRowClass' => 'row align-items-start mb-3 pb-3 border-bottom',
                        ])

                        <style>
                            /*
                                nowrap + flex เคยทำให้ข้อความยาวล้นถูกตัดที่ขอบซ้าย และ margin ติดลบของ .row เกินขอบการ์ด
                            */
                            .document-preview > .row { margin-left: 0 !important; margin-right: 0 !important; }
                            #asset-handover-doc, .document-preview .ah-doc-view { overflow: visible; max-width: 100%; }
                            .ah-doc-view { font-family: "Sarabun", sans-serif; color: #000; font-size: 13px; line-height: 1.8; }
                            .ah-doc-view h3.ah-title { text-align: center; font-weight: 700; font-size: 20px; margin: 10px 0 20px 0; }
                            .print-row { display: flex; flex-wrap: wrap; align-items: flex-end; margin-bottom: 8px; width: 100%; max-width: 100%; gap: 0.25rem 0.75rem; min-width: 0; box-sizing: border-box; }
                            .print-label { white-space: normal; flex: 0 1 auto; min-width: 0; max-width: 100%; overflow-wrap: break-word; }
                            .print-dot { border-bottom: 1px dotted #000; flex: 1 1 80px; min-width: 0; margin: 0 5px 0 0; text-align: left; padding: 2px 4px; min-height: 20px; color: #000; overflow-wrap: anywhere; }
                            .print-indent { padding-left: 40px; box-sizing: border-box; }
                            .ah-sign-grid { display: flex; gap: 32px; flex-wrap: wrap; justify-content: space-between; margin-top: 30px; }
                            .ah-sign-col { flex: 1 1 45%; text-align: left; min-width: 0; }
                            .additional-notes-title { font-weight: bold; text-decoration: underline; margin-top: 30px; margin-bottom: 15px; }
                            .note-line { border-bottom: 1px dotted #000; height: 30px; width: 100%; max-width: 100%; box-sizing: border-box; }
                            .ah-full-line { width: 100%; max-width: 100%; box-sizing: border-box; overflow-wrap: break-word; padding-left: 40px; margin-bottom: 0.5rem; text-align: justify; line-height: 1.8; }
                        </style>

                        <div id="asset-handover-doc" class="ah-doc-view">
                            <h3 class="ah-title">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</h3>

                            <div class="print-row">
                                <div class="print-label">{{ __('ชื่อลูกค้า') }}</div>
                                <div class="print-dot">{{ $assetHandover->customer_name }}</div>
                            </div>

                            <div class="print-row">
                                <div class="print-label">{{ __('วันที่ยกเลิกสัญญา') }}</div>
                                <div class="print-dot" style="flex-grow: 2;">{{ $assetHandover->cancellation_date?->format('d/m/Y') }}</div>
                                <div class="print-label">{{ __('เวลา') }}</div>
                                <div class="print-dot">{{ $ctDisp !== '—' ? $ctDisp : '' }}</div>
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
            </div>
        </div>
    </div>
@endsection
