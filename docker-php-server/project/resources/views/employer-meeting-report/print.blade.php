@extends('layouts.app')

@section('page-title')
    {{ __('รายงานการพบผู้ว่าจ้าง') }} - {{ $report->meeting_date?->format('d/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employer-meeting-report.index') }}">{{ __('รายงานการพบผู้ว่าจ้าง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "employer-meeting-" . ($report->meeting_date?->format("Y-m-d") ?? "report") }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    <div id="document-print">
        <div class="print-fit">
        <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('employer-meeting-report.show', encrypt($report->id)) }}" class="avtar avtar-s btn-link-secondary"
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
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3 print-header',
            ])

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.5; font-size: 14px; }
                .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 5px; }
                .paper-label { white-space: nowrap; margin-right: 5px; font-size: 14px; }
                .paper-input { border-bottom: 1px dotted #000; padding: 0 5px; flex-grow: 1; min-width: 90px; }
                .paper-input.fixed-small { flex-grow: 0; width: 110px; }
                h3.form-title { text-align: center; font-weight: bold; margin-bottom: 15px; font-size: 18px; }
                .report-table { font-size: 14px; margin-bottom: 8px !important; border-collapse: collapse; width: 100%; border: 1px solid #000; }
                .report-table th, .report-table td { vertical-align: top !important; padding: 6px 8px !important; border: 1px solid #000 !important; }
                .report-table thead th { background: transparent; font-weight: bold; text-align: center; color: #000; }
                .dot-line { border-bottom: 1px dotted #000; min-height: 25px; width: 100%; margin-bottom: 5px; word-break: break-word; white-space: pre-line; }
                @page { size: A4; margin: 12mm; }
                @media print {
                    .no-print { display: none !important; }
                    html, body { margin: 0 !important; padding: 0 !important; }
                    .print-fit { transform: scale(1.03); transform-origin: top left; width: 97.08%; }
                    .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                    .card-body { padding: 0 !important; }
                    .print-page { page-break-inside: avoid !important; }
                    .print-header { margin-bottom: 5px !important; padding-bottom: 5px !important; border-bottom: 1px solid #000 !important; }
                    .print-header > .col-auto:first-child img { max-height: 115px !important; width: auto; }
                    .print-header > .col-auto.text-end img { max-height: 58px !important; width: auto; }
                    /* สัดส่วนกับโลโก้ ~115px — อย่าบีบให้เล็กเกินไปเทียบรูป */
                    .print-header h5 { font-size: 15px !important; line-height: 1.2 !important; }
                    .print-header h6 { font-size: 13px !important; line-height: 1.2 !important; }
                    .print-header > .col.ps-0 > div { font-size: 12px !important; line-height: 1.35 !important; }
                }
            </style>

            <div class="card bg-white print-page">
                <div class="card-body p-3 paper-form">
                    <h3 class="form-title">{{ __('รายงานการพบผู้ว่าจ้าง') }}</h3>

                    <div class="d-flex justify-content-center mb-2">
                        <div class="d-flex align-items-baseline" style="width: 70%;">
                            <span class="paper-label">{{ __('หน่วยงาน') }}</span>
                            <div class="paper-input text-center" style="font-weight: 500;">{{ $report->department ?? '' }}</div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-center mb-4">
                        <div class="d-flex align-items-baseline" style="width: 60%;">
                            <span class="paper-label">{{ __('วันที่') }}</span>
                            <div class="paper-input text-center" style="flex: 2; font-weight: 500;">{{ $report->meeting_date?->format('d/m/Y') ?? '' }}</div>
                            <span class="paper-label ms-3">{{ __('เวลา') }}</span>
                            <div class="paper-input text-center" style="flex: 1; font-weight: 500;">{{ $report->meeting_time ?? '' }}</div>
                            <span class="paper-label">น.</span>
                        </div>
                    </div>

                    <div class="mb-2 mt-2">
                        <span class="fw-bold" style="font-size: 14px;">{{ __('ผู้เข้าร่วมประชุมฝ่ายผู้ว่าจ้าง') }}</span>
                    </div>
                    @forelse ($report->employer_attendees ?? [] as $idx => $name)
                    <div class="d-flex align-items-baseline mb-1 mt-1">
                        <span class="paper-label" style="width: 20px;">{{ $idx + 1 }}.</span>
                        <div class="paper-input">{{ $name ?? '' }}</div>
                    </div>
                    @empty
                    <div class="d-flex align-items-baseline mb-1 mt-1">
                        <span class="paper-label" style="width: 20px;">1.</span>
                        <div class="paper-input">&nbsp;</div>
                    </div>
                    <div class="d-flex align-items-baseline mb-1 mt-1">
                        <span class="paper-label" style="width: 20px;">2.</span>
                        <div class="paper-input">&nbsp;</div>
                    </div>
                    @endforelse

                    <div class="mb-2 mt-3">
                        <span class="fw-bold" style="font-size: 14px;">{{ __('ผู้เข้าร่วมประชุมฝ่ายผู้รับจ้าง/บริษัท รปภ.') }}</span>
                    </div>
                    @forelse ($report->contractor_attendees ?? [] as $idx => $name)
                    <div class="d-flex align-items-baseline mb-1 mt-1">
                        <span class="paper-label" style="width: 20px;">{{ $idx + 1 }}.</span>
                        <div class="paper-input">{{ $name ?? '' }}</div>
                    </div>
                    @empty
                    <div class="d-flex align-items-baseline mb-1 mt-1">
                        <span class="paper-label" style="width: 20px;">1.</span>
                        <div class="paper-input">&nbsp;</div>
                    </div>
                    <div class="d-flex align-items-baseline mb-1 mt-1">
                        <span class="paper-label" style="width: 20px;">2.</span>
                        <div class="paper-input">&nbsp;</div>
                    </div>
                    <div class="d-flex align-items-baseline mb-1 mt-1">
                        <span class="paper-label" style="width: 20px;">3.</span>
                        <div class="paper-input">&nbsp;</div>
                    </div>
                    @endforelse

                    <div class="fw-bold mb-2 mt-3" style="font-size: 14px;">{{ __('ปัญหา/ข้อบกพร่องและการติดตามการแก้ไข') }}</div>
                    <table class="table table-bordered report-table mb-3">
                        <thead>
                            <tr>
                                <th style="width: 50%;">{{ __('ปัญหา/ข้อบกพร่อง') }}</th>
                                <th style="width: 50%;">{{ __('การติดตามแก้ไขข้อบกพร่อง') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($report->items && count($report->items) > 0)
                                @foreach ($report->items as $item)
                                <tr>
                                    <td style="height: 32px;">{{ $item->problem ?: '' }}</td>
                                    <td style="height: 32px;">{{ $item->follow_up ?: '' }}</td>
                                </tr>
                                @endforeach
                            @else
                                <tr><td style="height: 32px;"></td><td></td></tr>
                                <tr><td style="height: 32px;"></td><td></td></tr>
                                <tr><td style="height: 32px;"></td><td></td></tr>
                                <tr><td style="height: 32px;"></td><td></td></tr>
                                <tr><td style="height: 32px;"></td><td></td></tr>
                            @endif
                        </tbody>
                    </table>

                    <div class="mb-2 mt-3">
                        <span class="fw-bold" style="font-size: 14px;">{{ __('รายการที่ทางผู้รับจ้างขอความร่วมมือจากผู้ว่าจ้าง') }}</span>
                    </div>
                    @if($report->contractor_requests)
                        <div class="dot-line" style="line-height: 25px;">{{ $report->contractor_requests }}</div>
                        <div class="dot-line">&nbsp;</div>
                        <div class="dot-line mb-3">&nbsp;</div>
                    @else
                        <div class="dot-line">&nbsp;</div>
                        <div class="dot-line">&nbsp;</div>
                        <div class="dot-line mb-3">&nbsp;</div>
                    @endif

                    <div class="mb-2 mt-3 d-flex align-items-baseline">
                        <span class="fw-bold" style="font-size: 14px;">{{ __('ติดตามการดำเนินการครั้งที่ผ่านมา') }}</span>
                        <span class="ms-2">({{ __('เมื่อวันที่') }}</span>
                        <div class="paper-input mx-1" style="width: 60px; text-align: center;">{{ $report->prev_followup_day ?? '' }}</div>
                        <span>{{ __('เดือน') }}</span>
                        <div class="paper-input mx-1" style="width: 120px; text-align: center;">{{ $report->prev_followup_month ?? '' }}</div>
                        <span>พ.ศ.</span>
                        <div class="paper-input mx-1" style="width: 80px; text-align: center;">{{ $report->prev_followup_year ?? '' }}</div>
                        <span>)</span>
                    </div>
                    @if($report->prev_followup)
                        <div class="dot-line" style="line-height: 25px;">{{ $report->prev_followup }}</div>
                        <div class="dot-line">&nbsp;</div>
                        <div class="dot-line mb-3">&nbsp;</div>
                    @else
                        <div class="dot-line">&nbsp;</div>
                        <div class="dot-line">&nbsp;</div>
                        <div class="dot-line mb-3">&nbsp;</div>
                    @endif

                    @php
                        $sigSrc = function (?string $path) {
                            if ($path === null || $path === '') {
                                return null;
                            }
                            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                                return null;
                            }

                            return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
                        };
                    @endphp
                    <div class="d-flex justify-content-end mt-4">
                        <div style="width: 380px;">
                            <div class="d-flex align-items-baseline mb-2 mt-1 flex-wrap">
                                <span style="width: 50px; text-align: center;">ลงชื่อ</span>
                                @if ($src = $sigSrc($report->employer_signature))
                                    <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 200px; vertical-align: bottom;"></span>
                                @else
                                    <div class="paper-input" style="flex: 1;">&nbsp;</div>
                                @endif
                                <span class="ms-2" style="width: 120px;">ตัวแทน/ผู้ว่าจ้าง</span>
                            </div>
                            <div class="d-flex align-items-baseline mb-4 mt-2">
                                <span style="width: 50px; text-align: right; padding-right: 5px;">(</span>
                                <div class="paper-input" style="flex: 1; text-align: center;">&nbsp;</div>
                                <span class="ms-2" style="width: 120px;">)</span>
                            </div>

                            <div class="d-flex align-items-baseline mb-2 mt-1 flex-wrap">
                                <span style="width: 50px; text-align: center;">ลงชื่อ</span>
                                @if ($src = $sigSrc($report->contractor_signature))
                                    <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 200px; vertical-align: bottom;"></span>
                                @else
                                    <div class="paper-input" style="flex: 1;">&nbsp;</div>
                                @endif
                                <span class="ms-2" style="width: 120px;">ตัวแทน/ผู้รับจ้าง</span>
                            </div>
                            <div class="d-flex align-items-baseline mb-2 mt-2">
                                <span style="width: 50px; text-align: right; padding-right: 5px;">(</span>
                                <div class="paper-input" style="flex: 1; text-align: center;">&nbsp;</div>
                                <span class="ms-2" style="width: 120px;">)</span>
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
