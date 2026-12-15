@extends('layouts.app')

@section('page-title')
    {{ __('Security Guard Employee History') }} — {{ $guardUser->name }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('guard.index') }}">{{ __('Guard') }}</a></li>
        <li class="breadcrumb-item">
            <a href="{{ route('guard.show', encrypt($guardUser->id)) }}">{{ guardPrefix() . (optional($guardUser->guards)->guard_id ?? $guardUser->id) }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Employee History Document') }}</li>
    </ul>
@endsection

@push('css-page')
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
@endpush

@section('content')
    @if ($fromJobApplication)
        <div class="row" id="document-print">
            <div class="col-sm-12">
                <div class="d-print-none card mb-3 action">
                    <div class="card-body p-3">
                        <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                            <li class="list-inline-item align-bottom me-2">
                                <a href="{{ route('guard.show', encrypt($guardUser->id)) }}" class="avtar avtar-s btn-link-secondary"
                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                    <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                </a>
                            </li>
                            <li class="list-inline-item align-bottom me-2">
                                <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print-history-doc"
                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                    <i class="ph-duotone ph-printer f-22"></i>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-sm-12">
                @include('job_application.partials.application-letterhead')
                @include('job_application.partials.application-document-body', [
                    'paperFormTitle' => __('Guard employee history document heading'),
                    'historyDocumentEndAtEducation' => true,
                    'hideApplicationApplyFields' => true,
                ])
            </div>
        </div>
    @else
        @php
            $g = $guardUser->guards;
        @endphp
        <div class="row">
            <div class="col-sm-12">
                <div class="d-print-none card mb-3 action">
                    <div class="card-body p-3">
                        <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                            <li class="list-inline-item align-bottom me-2">
                                <a href="{{ route('guard.show', encrypt($guardUser->id)) }}" class="avtar avtar-s btn-link-secondary"
                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                    <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                </a>
                            </li>
                            <li class="list-inline-item align-bottom me-2">
                                <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print-history-doc"
                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                    <i class="ph-duotone ph-printer f-22"></i>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-sm-12" id="document-print">
                @php
                    $ghFullName = !empty($g) && $g->display_name ? $g->display_name : $guardUser->name;
                    $ghAddress = '-';
                    if (!empty($g)) {
                        if ($g->address_no || $g->address_moo || $g->address_soi || $g->address_road || $g->subdistrict || $g->district || $g->province) {
                            $ghAddress = $g->full_address_detail ?: ($g->address ?: '-');
                        } else {
                            $ghAddress = $g->address ?: '-';
                        }
                    }
                    $ghHeightWeight = '-';
                    if (!empty($g)) {
                        $hRaw = $g->height;
                        $wRaw = $g->weight;
                        $hDisp = is_numeric($hRaw) ? (string) (int) round((float) $hRaw) : ($hRaw ?? '-');
                        $wDisp = is_numeric($wRaw) ? (string) (int) round((float) $wRaw) : ($wRaw ?? '-');
                        $ghHeightWeight = $hDisp . ' / ' . $wDisp;
                    }
                @endphp
                <style>
                    .guard-history-doc {
                        font-family: "Sarabun", "Angsana New", sans-serif;
                        color: #000;
                        line-height: 1.6;
                        font-size: 15px;
                    }
                    .guard-history-doc .gh-doc-title {
                        text-align: center;
                        font-weight: 700;
                        margin: 25px 0 15px;
                        font-size: 1.3rem;
                        text-decoration: underline;
                    }
                    .guard-history-doc .gh-section-title {
                        font-weight: 700;
                        font-size: 1.1rem;
                        margin: 20px 0 12px;
                        padding-bottom: 5px;
                        border-bottom: 2px solid #000;
                    }
                    .guard-history-doc .gh-grid {
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        column-gap: 40px;
                        row-gap: 12px;
                        margin-bottom: 10px;
                    }
                    .guard-history-doc .gh-grid-full {
                        grid-column: 1 / -1;
                    }
                    .guard-history-doc .gh-paper-row {
                        display: flex;
                        align-items: baseline;
                    }
                    .guard-history-doc .gh-paper-label {
                        white-space: nowrap;
                        margin-right: 8px;
                        font-weight: 600;
                    }
                    .guard-history-doc .gh-paper-value {
                        border-bottom: 1px dotted #000;
                        padding: 0 5px;
                        flex-grow: 1;
                        min-width: 50px;
                    }
                    .guard-history-doc .gh-table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 15px;
                    }
                    .guard-history-doc .gh-table th,
                    .guard-history-doc .gh-table td {
                        border: 1px solid #000;
                        padding: 6px 10px;
                        text-align: left;
                    }
                    .guard-history-doc .gh-table th {
                        background-color: #f0f0f0 !important;
                        font-weight: 600;
                        text-align: center;
                    }
                    .guard-history-doc .text-center {
                        text-align: center !important;
                    }
                    .guard-history-doc .history-document-signature {
                        margin-top: 2rem;
                    }
                    .guard-history-doc .history-document-signature__cert {
                        text-align: center;
                        margin-bottom: 1.75rem;
                    }
                    .guard-history-doc .history-document-signature__block {
                        text-align: center;
                        max-width: 320px;
                        margin-left: auto;
                    }
                    .guard-history-doc .history-document-signature__line {
                        min-height: 52px;
                        border-bottom: none;
                        margin-bottom: 0.5rem;
                        position: relative;
                    }
                    .guard-history-doc .history-document-signature__name,
                    .guard-history-doc .history-document-signature__title {
                        margin: 0.35rem 0;
                        line-height: 1.4;
                    }
                    @media print {
                        @page {
                            margin: 0.5in;
                        }
                        .no-print,
                        .action {
                            display: none !important;
                        }
                        .guard-history-doc .card {
                            border: none !important;
                            box-shadow: none !important;
                        }
                        .guard-history-doc .card-body {
                            padding: 0 !important;
                        }
                        .guard-history-doc .gh-table th {
                            background-color: #f0f0f0 !important;
                            -webkit-print-color-adjust: exact;
                            print-color-adjust: exact;
                        }
                    }
                </style>

                <div class="guard-history-doc">
                    @include('partials.print-company-letterhead', [
                        'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
                    ])

                    <div class="card bg-white border-0 shadow-none">
                        <div class="card-body p-0 p-md-1">
                            <h3 class="gh-doc-title">{{ __('Guard employee history document heading') }}</h3>

                            <div class="gh-section-title">ข้อมูลส่วนตัว</div>
                            <div class="gh-grid">
                                @if (!empty($settings['company_tax_id']))
                                    <div class="gh-paper-row gh-grid-full">
                                        <span class="gh-paper-label">เลขประจำตัวผู้เสียภาษีอากรบริษัท:</span>
                                        <div class="gh-paper-value">{{ $settings['company_tax_id'] }}</div>
                                    </div>
                                @endif
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">รหัสพนักงาน:</span>
                                    <div class="gh-paper-value">{{ formatGuardNumber(optional($g)->guard_id ?? $guardUser->id) }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">ชื่อ-นามสกุล:</span>
                                    <div class="gh-paper-value">{{ $ghFullName }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">วันเกิด:</span>
                                    <div class="gh-paper-value">{{ (!empty($g) && $g->dob) ? dateFormat($g->dob) : '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">เพศ:</span>
                                    <div class="gh-paper-value">{{ optional($g)->gender ?? '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">อีเมล:</span>
                                    <div class="gh-paper-value">{{ $guardUser->email }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">เบอร์โทรศัพท์:</span>
                                    <div class="gh-paper-value">{{ $guardUser->phone_number ?? '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">วันที่เริ่มงาน:</span>
                                    <div class="gh-paper-value">{{ (!empty($g) && $g->join_date) ? dateFormat($g->join_date) : '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">ประเภท / ตำแหน่ง:</span>
                                    <div class="gh-paper-value">{{ !empty($g) ? optional($g->types)->name ?? '-' : '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">ภาษาที่ได้:</span>
                                    <div class="gh-paper-value">{{ !empty($g) ? $g->language : '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">ส่วนสูง / น้ำหนัก:</span>
                                    <div class="gh-paper-value">{{ $ghHeightWeight }} ซม./กก.</div>
                                </div>
                                <div class="gh-paper-row gh-grid-full">
                                    <span class="gh-paper-label">ค่าจ้างต่อชั่วโมง:</span>
                                    <div class="gh-paper-value">{{ (!empty($g) && $g->pay_per_hour) ? number_format($g->pay_per_hour, 2) : '-' }} บาท</div>
                                </div>
                                <div class="gh-paper-row gh-grid-full">
                                    <span class="gh-paper-label">ค่าโอทีต่อวัน:</span>
                                    <div class="gh-paper-value">{{ (!empty($g) && ($g->ot_pay_per_day ?? 0) > 0) ? number_format($g->ot_pay_per_day, 2) : '-' }} บาท</div>
                                </div>
                            </div>

                            <div class="gh-section-title">ข้อมูลที่อยู่</div>
                            <div class="gh-grid">
                                <div class="gh-paper-row gh-grid-full">
                                    <span class="gh-paper-label">ที่อยู่ปัจจุบัน:</span>
                                    <div class="gh-paper-value">{{ $ghAddress }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">ตำบล / แขวง:</span>
                                    <div class="gh-paper-value">{{ !empty($g) ? ($g->subdistrict ?? $g->city) : '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">อำเภอ / เขต:</span>
                                    <div class="gh-paper-value">{{ !empty($g) ? ($g->district ?? $g->state) : '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">จังหวัด:</span>
                                    <div class="gh-paper-value">{{ !empty($g) ? ($g->province ?? $g->state) : '-' }}</div>
                                </div>
                                <div class="gh-paper-row">
                                    <span class="gh-paper-label">รหัสไปรษณีย์:</span>
                                    <div class="gh-paper-value">{{ !empty($g) ? $g->zip_code : '-' }}</div>
                                </div>
                                <div class="gh-paper-row gh-grid-full">
                                    <span class="gh-paper-label">ประเทศ:</span>
                                    <div class="gh-paper-value">{{ !empty($g) ? $g->country : '-' }}</div>
                                </div>
                            </div>

                            @if ((!empty($g) && ($g->bank_name || $g->bank_account_number || $g->bank_account_holder)) || (!empty($g) && $g->tax_id))
                                <div class="gh-section-title">ข้อมูลทางการเงิน</div>
                                <div class="gh-grid">
                                    @if (!empty($g) && $g->bank_name)
                                        <div class="gh-paper-row">
                                            <span class="gh-paper-label">ธนาคาร:</span>
                                            <div class="gh-paper-value">{{ $g->bank_name }}</div>
                                        </div>
                                    @endif
                                    @if (!empty($g) && $g->bank_account_number)
                                        <div class="gh-paper-row">
                                            <span class="gh-paper-label">เลขที่บัญชี:</span>
                                            <div class="gh-paper-value">{{ formatBankAccountNumber($g->bank_account_number) }}</div>
                                        </div>
                                    @endif
                                    @if (!empty($g) && $g->bank_account_holder)
                                        <div class="gh-paper-row">
                                            <span class="gh-paper-label">ชื่อบัญชี:</span>
                                            <div class="gh-paper-value">{{ $g->bank_account_holder }}</div>
                                        </div>
                                    @endif
                                    @if (!empty($g) && $g->tax_id)
                                        <div class="gh-paper-row">
                                            <span class="gh-paper-label">เลขประจำตัวผู้เสียภาษี:</span>
                                            <div class="gh-paper-value">{{ formatTaxId($g->tax_id) }}</div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if (!empty($g) && $g->notes)
                                <div class="gh-section-title">ข้อมูลอื่นๆ</div>
                                <div class="gh-grid">
                                    <div class="gh-paper-row gh-grid-full">
                                        <span class="gh-paper-label">หมายเหตุ:</span>
                                        <div class="gh-paper-value">{{ $g->notes }}</div>
                                    </div>
                                </div>
                            @endif

                            @if ($guardUser->trainings->count() > 0)
                                <div class="gh-section-title">ประวัติการอบรม</div>
                                <table class="gh-table">
                                    <thead>
                                        <tr>
                                            <th width="5%">ลำดับ</th>
                                            <th width="45%">หัวข้อการอบรม</th>
                                            <th width="20%">ตั้งแต่วันที่</th>
                                            <th width="20%">ถึงวันที่</th>
                                            <th width="10%">สถานะ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($guardUser->trainings as $ti => $training)
                                            <tr>
                                                <td class="text-center">{{ $ti + 1 }}</td>
                                                <td>{{ $training->title }}</td>
                                                <td class="text-center">{{ dateFormat($training->start_date) }}</td>
                                                <td class="text-center">{{ dateFormat($training->end_date) }}</td>
                                                <td class="text-center">{{ \App\Models\Guard::$trainingStatus[$training->status] ?? $training->status }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif

                            @if ($guardUser->arms->count() > 0)
                                <div class="gh-section-title">อาวุธและอุปกรณ์ที่ได้รับอนุญาต</div>
                                <table class="gh-table">
                                    <thead>
                                        <tr>
                                            <th width="5%">ลำดับ</th>
                                            <th width="55%">รายการ</th>
                                            <th width="20%">ตั้งแต่วันที่</th>
                                            <th width="20%">ถึงวันที่</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($guardUser->arms as $ai => $arms)
                                            <tr>
                                                <td class="text-center">{{ $ai + 1 }}</td>
                                                <td>{{ $arms->title }}</td>
                                                <td class="text-center">{{ dateFormat($arms->start_date) }}</td>
                                                <td class="text-center">{{ dateFormat($arms->end_date) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif

                            @include('guard.partials.history-document-signature')
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.print-history-doc', function() {
            $('.action').addClass('d-none');
            var printContents = document.getElementById('document-print').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.action').removeClass('d-none');
        });
    </script>
@endpush
