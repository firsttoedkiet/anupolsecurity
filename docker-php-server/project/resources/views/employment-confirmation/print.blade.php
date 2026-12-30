@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือยืนยันการว่าจ้าง') }} — {{ __('Print') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employment-confirmation.index') }}">{{ __('หนังสือยืนยันการว่าจ้าง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    @php
        $months = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        $issue = $employmentConfirmation->letter_issued_date;
        $work = $employmentConfirmation->work_start_date;
        $issueNum = $issue ? (int) $issue->format('j') : null;
        $issueMonth = $issue ? $months[(int) $issue->format('n')] : '';
        $issueBe = $issue ? $issue->year + 543 : null;
        $workNum = $work ? (int) $work->format('j') : null;
        $workMonth = $work ? $months[(int) $work->format('n')] : '';
        $workBe = $work ? $work->year + 543 : null;
        $workBe = $work ? $work->year + 543 : null;
    @endphp
    <div id="document-print" class="anupol-doc" data-filename="employment-confirmation-{{ $employmentConfirmation->letter_issued_date?->format("Y-m-d") ?? "document" }}">
        <div class="print-fit-ec">
            <div class="row">
                <div class="col-12 ec-print-actions d-print-none d-print-none">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                                <li class="list-inline-item me-2">
                                    <a href="{{ route('employment-confirmation.show', encrypt($employmentConfirmation->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                        <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                    </a>
                                </li>
                                <li class="list-inline-item">
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary ec-print-trigger print" title="{{ __('Print') }}">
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
                .ec-doc-print {color: #000; font-size: 16pt; line-height: 1.2; }
                .ec-doc-print h3.ec-title { text-align: center; font-weight: 700; font-size: 20pt; margin: 4px 0 10px 0; }
                .print-row { display: flex; align-items: flex-end; margin-bottom: 5px; width: 100%; }
                .print-label { white-space: nowrap; }
                .print-dot { border-bottom: 1px dotted #000; flex-grow: 1; margin: 0 5px; text-align: center; min-height: 20px; color: #000; }
                .print-indent { padding-left: 18px; }
                .ec-sign-grid { display: flex; gap: 32px; flex-wrap: wrap; justify-content: space-between; margin-top: 40px; }
                .ec-sign-col { flex: 1 1 45%; text-align: center; min-width: 220px; }
                @media print {
                    html, body { margin: 0 !important; padding: 0 !important; }
                    .ec-print-actions { display: none !important; }
                    .print-fit-ec { width: 100%; }
                }
            </style>

            <div class="ec-doc-print">
                <h3 class="ec-title">หนังสือยืนยันการว่าจ้าง</h3>
                
                <div class="print-row" style="justify-content: flex-end; margin-bottom: 15px;">
                    <div class="print-label">วันที่</div>
                    <div class="print-dot" style="flex-grow: 0; width: 60px;">{{ $issueNum }}</div>
                    <div class="print-label">เดือน</div>
                    <div class="print-dot" style="flex-grow: 0; width: 140px;">{{ $issueMonth }}</div>
                    <div class="print-label">พ.ศ.</div>
                    <div class="print-dot" style="flex-grow: 0; width: 80px; margin-right: 0;">{{ $issueBe }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">1. วันที่เริ่มลงงาน</div>
                    <div class="print-dot">
                        @if($workNum) วันที่ {{ $workNum }} เดือน {{ $workMonth }} พ.ศ. {{ $workBe }} @endif
                    </div>
                </div>

                <div class="print-row">
                    <div class="print-label">2. ชื่อหน่วยงาน</div>
                    <div class="print-dot">{{ $employmentConfirmation->agency_name }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">3. ทำสัญญาในนาม</div>
                    <div class="print-dot">{{ $employmentConfirmation->contract_party_name }}</div>
                </div>
                <div class="print-row print-indent">
                    <div class="print-label">ตั้งอยู่ที่</div>
                    <div class="print-dot">{{ $employmentConfirmation->contract_party_address }}</div>
                </div>
                <div class="print-row print-indent">
                    <div class="print-label">โทรศัพท์</div>
                    <div class="print-dot">{{ $employmentConfirmation->contract_party_phone }}</div>
                    <div class="print-label">แฟ็กซ์</div>
                    <div class="print-dot" style="margin-right: 0;">{{ $employmentConfirmation->contract_party_fax }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">4. ชื่อผู้ลงนามในสัญญา</div>
                    <div class="print-dot">{{ $employmentConfirmation->contract_signatory_name }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">5. ชื่อตัวแทนผู้ว่าจ้าง</div>
                    <div class="print-dot">{{ $employmentConfirmation->employer_representative_name }}</div>
                </div>

                <div class="print-row">
                    <div class="print-label">6. วันวางบิล</div>
                    <div class="print-dot">{{ $employmentConfirmation->billing_submit_detail }}</div>
                    <div class="print-label">สถานที่</div>
                    <div class="print-dot" style="margin-right: 0;">{{ $employmentConfirmation->billing_place }}</div>
                </div>
                <div class="print-row print-indent">
                    <div class="print-label">โทรศัพท์</div>
                    <div class="print-dot">{{ $employmentConfirmation->billing_contact }}</div>
                    <div class="print-label">แฟ็กซ์</div>
                    <div class="print-dot" style="margin-right: 0;"></div>
                </div>
                <div class="print-row print-indent">
                    <div class="print-label">วันรับเช็ค</div>
                    <div class="print-dot">{{ $employmentConfirmation->cheque_collect_detail }}</div>
                    <div class="print-label">สถานที่</div>
                    <div class="print-dot" style="margin-right: 0;">{{ $employmentConfirmation->cheque_collect_place }}</div>
                </div>
                <div class="print-row print-indent">
                    <div class="print-label">โทรศัพท์</div>
                    <div class="print-dot">{{ $employmentConfirmation->cheque_collect_contact }}</div>
                    <div class="print-label">แฟ็กซ์</div>
                    <div class="print-dot"></div>
                    <div class="print-label">เครดิต</div>
                    <div class="print-dot" style="flex-grow: 0; width: 60px;">{{ $employmentConfirmation->credit_days }}</div>
                    <div class="print-label">วัน</div>
                </div>

                <div class="print-row">
                    <div class="print-label">7. จำนวนกำลังพลที่ว่าจ้าง รปภ.</div>
                    <div class="print-dot">{{ $employmentConfirmation->manpower_guards ? number_format((int) $employmentConfirmation->manpower_guards) : '' }}</div>
                    <div class="print-label">คน / หัวหน้าชุด</div>
                    <div class="print-dot" style="flex-grow: 0; width: 60px;">{{ $employmentConfirmation->manpower_team_leaders ? number_format((int) $employmentConfirmation->manpower_team_leaders) : '' }}</div>
                    <div class="print-label">คน</div>
                </div>

                <div class="print-row">
                    <div class="print-label">8. อัตราค่าบริการ รปภ.</div>
                    <div class="print-dot" style="flex-grow: 0; width: 80px;">{{ $employmentConfirmation->rate_guard_baht_month ? number_format((float) $employmentConfirmation->rate_guard_baht_month, 2) : '' }}</div>
                    <div class="print-label">บาท/คน/เดือน หัวหน้า</div>
                    <div class="print-dot" style="flex-grow: 0; width: 80px;">{{ $employmentConfirmation->rate_leader_baht_month ? number_format((float) $employmentConfirmation->rate_leader_baht_month, 2) : '' }}</div>
                    <div class="print-label">บาท/คน/เดือน (ไม่รวมภาษีมูลค่าเพิ่ม)</div>
                </div>

                <div class="print-row" style="margin-top: 15px;">
                    <div class="print-label">9. ลักษณะหน่วยงาน</div>
                    <div class="print-dot">{{ $employmentConfirmation->agency_nature }}</div>
                </div>
                <div class="print-row">
                    <div class="print-label">10. หน้าที่โดยสังเขป</div>
                    <div class="print-dot">{{ $employmentConfirmation->duties_summary }}</div>
                </div>

                <div style="margin-top: 20px; line-height: 1.23;">
                    หมายเหตุ : ทางบริษัทฯขอความร่วมมือจากท่านผู้ว่าจ้าง กรุณายืนยันการบริการกลับมายังบริษัทฯ ก่อนวันลง งานอย่างน้อย 15 วัน
                </div>

                @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้รับจ้าง', null, $employmentConfirmation->contractor_print_name),
        \App\Support\DocumentSignatureSlot::paper('ผู้ว่าจ้าง', null, $employmentConfirmation->employer_print_name),
    ],
    'variant' => 'clean',
])
            </div>
        </div>
    </div>
@endsection
