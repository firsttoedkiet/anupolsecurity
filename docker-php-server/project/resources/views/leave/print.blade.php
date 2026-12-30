{{-- cspell:ignore endsection --}}
@extends('layouts.app')

@section('page-title')
    {{ __('ใบลา') }} #{{ $leave->id }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('leave.index') }}">{{ __('Leave List') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์ใบลา') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
@php
    $formDate = $leave->created_at ?? now();
    $day = $formDate->format('d');
    $year = $formDate->format('Y') + 543;
    $months = [
        '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม', '04' => 'เมษายน',
        '05' => 'พฤษภาคม', '06' => 'มิถุนายน', '07' => 'กรกฎาคม', '08' => 'สิงหาคม',
        '09' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม',
    ];
    $month = $months[$formDate->format('m')] ?? $formDate->format('m');
    $guardName = $leave->guards->name ?? '-';
    $guardPhone = $leave->guards->phone_number ?? '';
    $isHourly = ($leave->leave_unit ?? 'day') === 'hour';
    $fromTime = $leave->hourly_from_time ? substr($leave->hourly_from_time, 0, 5) : '';
    $toTime = $leave->hourly_to_time ? substr($leave->hourly_to_time, 0, 5) : '';
    $leaveSlot = fn (string $label, string $column, ?string $name = null): array =>
        \App\Support\DocumentSignatureSlot::paper($label, $leave->{$column}, $name);
    // บรรทัดอนุมัติ 4 ระดับเป็นส่วนหนึ่งของแบบฟอร์ม มีช่องติ๊กและวงเงินวันลา จึงไม่ใช้ช่องลงนามมาตรฐาน
    $approverSignature1 = $leaveSlot('', 'sign_approver_level1')['src'];
    $approverSignature2 = $leaveSlot('', 'sign_approver_level2')['src'];
    $approverSignature3 = $leaveSlot('', 'sign_approver_level3')['src'];
    $approverSignature4 = $leaveSlot('', 'sign_approver_level4')['src'];
    $hasApproverSignature = $approverSignature1 || $approverSignature2 || $approverSignature3 || $approverSignature4;
    $reviewHistory = app(\App\Services\LeaveReviewService::class)->history($leave);
@endphp
    <div class="anupol-doc row" id="document-print" data-filename="{{ __('ใบลา') }} #{{ $leave->id }}">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('leave.index') }}" class="avtar avtar-s btn-link-secondary"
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
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-2 pb-2 leave-print-header',
            ])

            <style>
                .leave-paper-form {color: #000; line-height: 1.15; font-size: 16pt; }
                .leave-paper-dots { border-bottom: 1px dotted #333; flex-grow: 1; min-height: 18px; }
                .leave-paper-sig-slot {
                    border-bottom: 1px dotted #333;
                    flex: 1 1 120px;
                    min-width: 100px;
                    max-width: 220px;
                    min-height: 18px;
                    display: inline-flex;
                    align-items: flex-end;
                    justify-content: center;
                    padding: 0 4px;
                    box-sizing: border-box;
                }
                .leave-paper-sig-img {
                    max-height: 36px;
                    width: auto;
                    max-width: 100%;
                    display: block;
                    object-fit: contain;
                }
                .leave-review-table { width: 100%; border-collapse: collapse; }
                .leave-review-table th, .leave-review-table td { border: 1px solid #333; padding: 1px 8px 2px; text-align: center; }
                .leave-checkbox { display: inline-flex; align-items: center; justify-content: center; width: 14px; height: 14px; border: 1px solid #333; margin-right: 3px; vertical-align: middle; font-size: 10px; line-height: 1; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                .leave-checkbox.checked { background: #333 !important; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                .leave-section { margin-bottom: 8px !important; }
                .leave-section-sm { margin-bottom: 4px !important; }
                .leave-form-subtitle { font-size: 15pt; }
                @media print {
                    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
                    .no-print { display: none !important; }
                    .card { border: none !important; box-shadow: none !important; }
                    .card-body { padding: 0 !important; }
                    body { margin: 0 !important; padding: 0 !important; }
                    .leave-print-page { padding: 2mm 0 !important; }
                    .leave-print-header { margin-bottom: 4px !important; padding-bottom: 4px !important; }
                    .leave-print-header > .col-auto:first-child img { max-height: 88px !important; width: auto; }
                    .leave-print-header > .col-auto.text-end img { max-height: 58px !important; width: auto; }
                    .leave-paper-form { font-size: 14pt !important; line-height: 1.1 !important; }
                    .leave-paper-dots { min-height: 14px !important; }
                    .leave-paper-sig-slot { min-height: 14px !important; }
                    .leave-paper-sig-img { max-height: 32px !important; }
                    .leave-section { margin-bottom: 3px !important; }
                    .leave-section-sm { margin-bottom: 1px !important; }
                    .leave-form-title { font-size: 18pt !important; padding-top: 42px !important; }
                    .leave-form-subtitle { font-size: 15pt !important; }
                    .leave-print-header h5, .leave-print-header h6 { margin-bottom: 0.25rem !important; }
                    .leave-print-header .col.ps-0 { font-size: 16pt !important; }
                }
            </style>

            <div class="card bg-white mt-2 leave-print-page">
                <div class="card-body p-3 leave-paper-form" style="max-width: 210mm; margin: 0 auto;">
                    
                    <div class="leave-section" style="position: relative; width: 100%;">
                        <div style="position: absolute; right: 0; top: 0; font-size: 15pt;">
                            <div class="d-flex align-items-end leave-section-sm">
                                <span style="width: 65px;">เลขที่รับ</span>
                                <span class="leave-paper-dots text-center" style="min-width: 110px;">{{ $leave->document_number ?? '' }}</span>
                            </div>
                            <div class="d-flex align-items-end leave-section-sm">
                                <span style="width: 65px;">ผู้รับ</span>
                                <span class="leave-paper-dots text-center" style="min-width: 110px;">{{ $leave->received_by ?? '' }}</span>
                            </div>
                            <div class="d-flex align-items-end leave-section-sm">
                                <span style="width: 65px;">วันที่</span>
                                <span class="leave-paper-dots text-center" style="min-width: 110px;">{{ btDate($leave->received_at, 'd/m/Y') ?? '' }}</span>
                            </div>
                        </div>
                        <div class="text-center leave-form-title" style="padding-top: 42px; font-size: 20pt;">
                            <h5 class="fw-bold mb-2" style="font-size: inherit;">ใบลากิจ, กิจฉุกเฉิน, ลาป่วย/ลาที่รับ</h5>
                            <div class="d-flex justify-content-center flex-wrap gap-2 pt-2 leave-form-subtitle">
                                <span class="me-1">วันที่</span>
                                <span class="leave-paper-dots text-center" style="width: 50px; flex-grow: 0;">{{ $day }}</span>
                                <span class="mx-1">เดือน</span>
                                <span class="leave-paper-dots text-center" style="width: 120px; flex-grow: 0;">{{ $month }}</span>
                                <span class="mx-1">พ.ศ.</span>
                                <span class="leave-paper-dots text-center" style="width: 60px; flex-grow: 0;">{{ $year }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-end leave-section flex-wrap">
                        <span class="me-3">เรื่อง ขออนุญาตลา</span>
                        @foreach (\App\Support\LeaveTypeCatalog::options((int) $leave->parent_id) as $ltValue => $ltLabel)
                            <span class="d-inline-flex align-items-center me-3">
                                <span class="leave-checkbox mb-1 {{ $leave->leave_type === $ltValue ? 'checked' : '' }}">{{ $leave->leave_type === $ltValue ? '✓' : '' }}</span>
                                <span>{{ $ltLabel }}</span>
                            </span>
                        @endforeach
                    </div>

                    <div class="leave-section">
                        <span>เรียน ผู้จัดการฝ่ายปฏิบัติการ ผ่านเจ้าหน้าที่สายตรวจ</span>
                    </div>

                    <div class="d-flex align-items-end leave-section ms-5">
                        <span class="me-2">ด้วยข้าพเจ้า</span>
                        <span class="leave-paper-dots text-center">{{ $guardName }}</span>
                        <span class="mx-2">ตำแหน่ง</span>
                        <span class="leave-paper-dots text-center" style="width: 180px; flex-grow: 0;">{{ $leave->position ?? '' }}</span>
                        <span class="mx-2">รหัส</span>
                        <span class="leave-paper-dots text-center" style="width: 150px; flex-grow: 0;">{{ $leave->employee_code ?? '' }}</span>
                    </div>

                    <div class="d-flex align-items-end leave-section">
                        <span class="me-2">หน่วยงาน</span>
                        <span class="leave-paper-dots text-center">{{ $leave->department ?? '' }}</span>
                        <span class="mx-2">ฝ่าย</span>
                        <span class="leave-paper-dots text-center" style="width: 180px; flex-grow: 0;">{{ $leave->division ?? '' }}</span>
                        <span class="mx-2">เบอร์โทร</span>
                        <span class="leave-paper-dots text-center" style="width: 150px; flex-grow: 0;">{{ $guardPhone }}</span>
                    </div>

                    <div class="d-flex align-items-end leave-section flex-wrap">
                        <span class="me-2">มีความประสงค์ขอลาตั้งแต่วันที่</span>
                        <span class="leave-paper-dots text-center" style="width: 90px; flex-grow: 0;">{{ !$isHourly && $leave->start_date ? btDate(\Carbon\Carbon::parse($leave->start_date), 'd/m/Y') : '' }}</span>
                        <span class="mx-2">ถึง</span>
                        <span class="leave-paper-dots text-center" style="width: 90px; flex-grow: 0;">{{ !$isHourly && $leave->end_date ? btDate(\Carbon\Carbon::parse($leave->end_date), 'd/m/Y') : '' }}</span>
                        <span class="mx-2">จำนวน</span>
                        <span class="leave-paper-dots text-center" style="width: 50px; flex-grow: 0;">{{ $isHourly ? '0' : ($leave->total_days ?? '') }}</span>
                        <span class="ms-2">วัน</span>
                    </div>

                    <div class="d-flex align-items-end leave-section flex-wrap">
                        <span class="me-2">ลาชั่วโมงวันที่</span>
                        <span class="leave-paper-dots text-center" style="width: 100px; flex-grow: 0;">{{ $leave->hourly_leave_date ? btDate(\Carbon\Carbon::parse($leave->hourly_leave_date), 'd/m/Y') : '' }}</span>
                        <span class="mx-2">ตั้งแต่เวลา</span>
                        <span class="leave-paper-dots text-center" style="width: 70px; flex-grow: 0;">{{ $fromTime }}</span>
                        <span class="mx-2">ถึง</span>
                        <span class="leave-paper-dots text-center" style="width: 70px; flex-grow: 0;">{{ $toTime }}</span>
                        <span class="mx-2">จำนวน</span>
                        <span class="leave-paper-dots text-center" style="width: 60px; flex-grow: 0;">{{ $leave->hourly_hours ? number_format((float) $leave->hourly_hours, 1) : '' }}</span>
                        <span class="ms-2">ชั่วโมง</span>
                    </div>

                    <div class="d-flex align-items-end leave-section">
                        <span class="me-2">เมื่อครบกำหนดการลาข้าพเจ้าจะกลับเข้าปฏิบัติหน้าที่ตามปกติ วันที่</span>
                        <span class="leave-paper-dots text-center">{{ btDate($leave->return_to_work_date, 'd/m/Y') ?? '' }}</span>
                    </div>

                    <div class="d-flex align-items-end leave-section ms-5">
                        <span class="me-2">เหตุผลการลาในครั้งนี้</span>
                        <span class="leave-paper-dots">{{ $leave->reason ?? '' }}</span>
                    </div>

                    <div class="d-flex align-items-end leave-section">
                        <span class="me-2">ระหว่างที่ลาข้าพเจ้าพักอยู่ที่</span>
                        <span class="leave-paper-dots">{{ $leave->contact_during_leave ?? '' }}</span>
                    </div>

                    <div class="leave-section ms-5 mt-2">
                        <span>จึงเรียนมาเพื่อพิจารณาอนุมัติ</span>
                    </div>

                    <div class="text-center" style="width: 50%; margin-left: 50%;">ขอแสดงความนับถือ</div>
@include('partials.standard-signature-block', ['variant' => 'clean', 'compact' => true, 'slots' => [$leaveSlot('ผู้ขอลา', 'sign_applicant', $guardName)]])

                    <div class="leave-section-sm fw-bold leave-form-subtitle">ความเห็นผู้บังคับบัญชาชั้นต้น</div>
                    <div class="d-flex align-items-end leave-section-sm">
                        <span style="width: 80px;">เห็นควร</span>
                        <span class="leave-checkbox mb-1"></span><span class="me-2">อนุมัติ</span>
                        <span class="me-2">เหตุผล</span>
                        <span class="leave-paper-dots"></span>
                    </div>
                    <div class="d-flex align-items-end leave-section-sm">
                        <span style="width: 80px;"></span>
                        <span class="leave-checkbox mb-1"></span><span class="me-2">ไม่อนุมัติ</span>
                        <span class="me-2">เหตุผล</span>
                        <span class="leave-paper-dots"></span>
                    </div>
                    <div class="d-flex align-items-end leave-section-sm">
                        <span style="width: 80px;">จัดคนแทน</span>
                        <span class="leave-checkbox mb-1"></span><span class="me-2">ได้</span>
                        <span class="me-2">เหตุผล</span>
                        <span class="leave-paper-dots"></span>
                    </div>
                    <div class="d-flex align-items-end leave-section">
                        <span style="width: 80px;"></span>
                        <span class="leave-checkbox mb-1"></span><span class="me-2">ไม่ได้</span>
                        <span class="me-2">เหตุผล</span>
                        <span class="leave-paper-dots"></span>
                    </div>

                    @include('partials.standard-signature-block', ['variant' => 'clean', 'compact' => true, 'slots' => [$leaveSlot('สายตรวจ', 'sign_inspector_line')]])

                    <div class="leave-section-sm fw-bold leave-form-subtitle mt-2">ผู้มีอำนาจอนุมัติ</div>
                    @if ($reviewHistory)
                        <table class="leave-review-table">
                            <thead>
                                <tr><th>ขั้นอนุมัติ</th><th>ผู้อนุมัติ</th><th>ผล</th><th>วันเวลา</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($reviewHistory as $step)
                                    <tr>
                                        <td>{{ $step['stage'] }}</td>
                                        <td>{{ $step['name'] }}</td>
                                        <td>{{ $step['approved'] === null ? 'รออนุมัติ' : ($step['approved'] ? 'อนุมัติ' : 'ไม่อนุมัติ') }}</td>
                                        <td>{{ $step['at'] ? $step['at']->format('d/m/') . ($step['at']->year + 543) . $step['at']->format(' H:i') . ' น.' : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="small mt-1">บันทึกจากระบบอนุมัติใบลา</div>
                    @endif
                    {{-- ช่องเซ็นบนกระดาษ ใช้กับใบที่ไม่ได้อนุมัติผ่านระบบ หรือมีภาพลายเซ็นอยู่แล้ว --}}
                    @if (!$reviewHistory || $hasApproverSignature)
                    <div class="d-flex align-items-end leave-section-sm flex-wrap gap-1">
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">อนุมัติ</span>
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">ไม่อนุมัติ สายตรวจ</span>
                        @if ($approverSignature1)
                            <span class="leave-paper-sig-slot"><img src="{{ $approverSignature1 }}" alt="" class="leave-paper-sig-img"></span>
                        @else
                            <span class="leave-paper-dots"></span>
                        @endif
                        <span class="ms-2 me-1">วันที่</span>
                        <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span>
                        <span class="ms-2">(อนุมัติได้ไม่เกิน 3 วัน)</span>
                    </div>
                    <div class="d-flex align-items-end leave-section-sm flex-wrap gap-1">
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">อนุมัติ</span>
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">ไม่อนุมัติ ผช.ผจก.ฝ่าย</span>
                        @if ($approverSignature2)
                            <span class="leave-paper-sig-slot"><img src="{{ $approverSignature2 }}" alt="" class="leave-paper-sig-img"></span>
                        @else
                            <span class="leave-paper-dots"></span>
                        @endif
                        <span class="ms-2 me-1">วันที่</span>
                        <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span>
                        <span class="ms-2">(อนุมัติได้ไม่เกิน 5 วัน)</span>
                    </div>
                    <div class="d-flex align-items-end leave-section-sm flex-wrap gap-1">
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">อนุมัติ</span>
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">ไม่อนุมัติ ผจก.ฝ่าย</span>
                        @if ($approverSignature3)
                            <span class="leave-paper-sig-slot"><img src="{{ $approverSignature3 }}" alt="" class="leave-paper-sig-img"></span>
                        @else
                            <span class="leave-paper-dots"></span>
                        @endif
                        <span class="ms-2 me-1">วันที่</span>
                        <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span>
                        <span class="ms-2">(อนุมัติได้ไม่เกิน 7 วัน)</span>
                    </div>
                    <div class="d-flex align-items-end leave-section-sm flex-wrap gap-1">
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">อนุมัติ</span>
                        <span class="leave-checkbox mb-1"></span> <span class="me-2">ไม่อนุมัติ กรรมการฯ</span>
                        @if ($approverSignature4)
                            <span class="leave-paper-sig-slot"><img src="{{ $approverSignature4 }}" alt="" class="leave-paper-sig-img"></span>
                        @else
                            <span class="leave-paper-dots"></span>
                        @endif
                        <span class="ms-2 me-1">วันที่</span>
                        <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span> <span class="mx-1">/</span> <span class="leave-paper-dots" style="width: 40px; flex-grow: 0;"></span>
                        <span class="ms-2">(อนุมัติได้เกิน 10 วัน)</span>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
@endsection
