@extends('layouts.app')

@section('page-title')
    {{ __('รายงานเหตุการณ์ประจำวัน') }} - {{ $report->report_date?->format('d/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('daily-incident-report.index') }}">{{ __('รายงานเหตุการณ์ประจำวัน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "daily-incident-" . ($report->report_date?->format("Y-m-d") ?? "report") }}';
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
                            <a href="{{ route('daily-incident-report.show', encrypt($report->id)) }}" class="avtar avtar-s btn-link-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
            ])

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.4; font-size: 12px; }
                .paper-label { white-space: nowrap; font-size: 12px; }
                .paper-input { border-bottom: 1px dotted #000; padding: 0 4px; flex-grow: 1; }
                .report-table { font-size: 12px; margin-bottom: 6px !important; border-collapse: collapse; width: 100%; border: 1px solid #000; }
                .report-table th, .report-table td { vertical-align: top !important; padding: 4px 6px !important; border: 1px solid #000 !important; }
                .report-table thead th { background: transparent; font-weight: normal; text-align: center; color: #000; }
                .report-header-td { padding: 3px 6px !important; background: transparent; }
                @page { size: A4; margin: 12mm; }
                @media print {
                    .no-print { display: none !important; }
                    html, body { margin: 0 !important; padding: 0 !important; }
                    .print-fit { transform: scale(1.0); transform-origin: top left; width: 100%; }
                    .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                    .card-body { padding: 0 !important; }
                    .print-page { page-break-inside: avoid !important; }
                }
            </style>

            <div class="card bg-white print-page">
                <div class="card-body p-2 paper-form">
                    <table class="report-table mb-2">
                        <thead>
                            <tr>
                                <td colspan="3" class="report-header-td">
                                    <div class="d-flex align-items-end">
                                        <span class="paper-label me-2">เรื่อง</span>
                                        <span class="paper-label">รายงานเหตุการณ์ประจำวัน ประจำหน่วยงาน</span>
                                        <div class="paper-input">{{ $report->unit_name ?? '' }}</div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3" class="report-header-td">
                                    <div class="d-flex align-items-end">
                                        <span class="paper-label me-2">เรียน</span>
                                        <div class="paper-input">{{ $report->recipient ?? '' }}</div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3" class="report-header-td">
                                    <div class="d-flex align-items-end">
                                        <span class="paper-label me-2">กระผม</span>
                                        <div class="paper-input">{{ $report->reporter_name ?? '' }}</div>
                                        <span class="paper-label mx-2">ตำแหน่ง</span>
                                        <div class="paper-input">{{ $report->reporter_position ?? '' }}</div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3" class="report-header-td">
                                    <div class="d-flex align-items-end">
                                        <span class="paper-label me-2">ซึ่งได้ปฏิบัติหน้าที่ตั้งแต่เวลา</span>
                                        <div class="paper-input text-center" style="width: 120px; flex: inherit;">{{ $report->duty_start_time ?? '' }}</div>
                                        <span class="paper-label mx-2">น. ถึงเวลา</span>
                                        <div class="paper-input text-center" style="width: 120px; flex: inherit;">{{ $report->duty_end_time ?? '' }}</div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3" class="report-header-td">
                                    <span class="paper-label">ขอรายงานเหตุการณ์ประจำวันดังมีรายละเอียดดังนี้</span>
                                </td>
                            </tr>
                            <tr>
                                <th style="width: 110px;">วัน เดือน ปี</th>
                                <th style="width: 90px;">เวลา</th>
                                <th>รายงานเหตุการณ์</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($report->entries && count($report->entries) > 0)
                                @foreach ($report->entries as $item)
                                <tr>
                                    <td class="text-center" style="height: 22px;">{{ $item->incident_date?->format('d/m/Y') ?? '' }}</td>
                                    <td class="text-center">{{ $item->incident_time ?? '' }}</td>
                                    <td>{{ $item->description ?? '' }}</td>
                                </tr>
                                @endforeach
                                @if (count($report->entries) < 18)
                                    @for ($i = 0; $i < (18 - count($report->entries)); $i++)
                                    <tr>
                                        <td style="height: 22px;"></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    @endfor
                                @endif
                            @else
                                @for ($i = 0; $i < 18; $i++)
                                <tr>
                                    <td style="height: 22px;"></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                @endfor
                            @endif
                        </tbody>
                    </table>

                    <div class="mt-1 text-start paper-label mb-1">จึงเรียนมาเพื่อทราบ และมีรายชื่อพนักงานปฏิบัติหน้าที่ดังนี้</div>
                    @if ($report->staff_names && count($report->staff_names) > 0)
                        @foreach ($report->staff_names as $name)
                        <div class="d-flex w-100 mb-1">
                            <div style="border-bottom: 1px dotted #000; width: 100%; min-height: 18px;">{{ $name ?? '&nbsp;' }}</div>
                        </div>
                        @endforeach
                        @if (count($report->staff_names) < 3)
                            @for ($i = 0; $i < (3 - count($report->staff_names)); $i++)
                            <div class="d-flex w-100 mb-2">
                                <div style="border-bottom: 1px dotted #000; width: 100%; min-height: 18px;">&nbsp;</div>
                            </div>
                            @endfor
                        @endif
                    @else
                        @for ($i = 0; $i < 3; $i++)
                        <div class="d-flex w-100 mb-2">
                            <div style="border-bottom: 1px dotted #000; width: 100%; min-height: 18px;">&nbsp;</div>
                        </div>
                        @endfor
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
                    <div class="row mt-3">
                        <div class="col-6">
                            <div class="mb-3 text-center">
                                <div class="d-flex justify-content-center align-items-end mb-1 flex-wrap">
                                    <span class="paper-label">ลงชื่อ</span>
                                    @if ($src = $sigSrc($report->team_leader_signature))
                                        <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 200px; vertical-align: bottom;"></span>
                                    @else
                                        <div style="border-bottom: 1px dotted #000; width: 180px; margin: 0 4px;"></div>
                                    @endif
                                </div>
                                <div class="paper-label">( หัวหน้าชุด/ฝ่ายปฏิบัติการ )</div>
                            </div>
                            <div class="text-center">
                                <div class="d-flex justify-content-center align-items-end mb-1 flex-wrap">
                                    <span class="paper-label">ลงชื่อ</span>
                                    @if ($src = $sigSrc($report->employer_manager_signature))
                                        <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 200px; vertical-align: bottom;"></span>
                                    @else
                                        <div style="border-bottom: 1px dotted #000; width: 180px; margin: 0 4px;"></div>
                                    @endif
                                </div>
                                <div class="paper-label">( ผู้จัดการ/ผู้มีอำนาจผู้ว่าจ้าง )</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-3 text-center">
                                <div class="d-flex justify-content-center align-items-end mb-1 flex-wrap">
                                    <span class="paper-label">ลงชื่อ</span>
                                    @if ($src = $sigSrc($report->duty_sender_signature))
                                        <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 180px; vertical-align: bottom;"></span>
                                    @else
                                        <div style="border-bottom: 1px dotted #000; width: 150px; margin: 0 4px;"></div>
                                    @endif
                                    <span class="paper-label">ผู้ส่งหน้าที่</span>
                                </div>
                                <div class="d-flex justify-content-center align-items-end mt-1 flex-wrap">
                                    <span class="paper-label">(</span>
                                    <div style="border-bottom: 1px dotted #000; width: 150px; margin: 0 4px;"></div>
                                    <span class="paper-label">)</span>
                                </div>
                            </div>
                            <div class="text-center">
                                <div class="d-flex justify-content-center align-items-end mb-1 flex-wrap">
                                    <span class="paper-label">ลงชื่อ</span>
                                    @if ($src = $sigSrc($report->duty_receiver_signature))
                                        <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 180px; vertical-align: bottom;"></span>
                                    @else
                                        <div style="border-bottom: 1px dotted #000; width: 150px; margin: 0 4px;"></div>
                                    @endif
                                    <span class="paper-label">ผู้รับหน้าที่</span>
                                </div>
                                <div class="d-flex justify-content-center align-items-end mt-1 flex-wrap">
                                    <span class="paper-label">(</span>
                                    <div style="border-bottom: 1px dotted #000; width: 150px; margin: 0 4px;"></div>
                                    <span class="paper-label">)</span>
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
