@extends('layouts.app')

@section('page-title')
    {{ __('abnormal incident report menu') }} #{{ $report->id }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('abnormal-incident.index') }}">{{ __('abnormal incident report menu') }}</a></li>
        <li class="breadcrumb-item active">#{{ $report->id }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('abnormal incident report menu') }} #{{ $report->id }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-1">
                            <a href="{{ route('abnormal-incident.print', $report->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            @can('edit abnormal incident report')
                                <a href="{{ route('abnormal-incident.edit', $report->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            @endcan
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <style>
                        .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.6; font-size: 15px; }
                        .paper-table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
                        .paper-table td { border: 1px solid #000; padding: 6px 10px; vertical-align: top; }
                        .dotted-line { border-bottom: 1px dotted #000; width: 100%; display: block; min-height: 1.6em; }
                        .inline-dotted { border-bottom: 1px dotted #000; display: inline-block; }
                        .text-center { text-align: center; }
                        .text-right { text-align: right; }
                        .font-weight-bold { font-weight: bold; }
                        .empty-row td { height: 2em; }
                        .flex-row-form { display: flex; align-items: flex-end; width: 100%; }
                        .flex-row-form > div { padding-bottom: 2px; }
                        .flex-grow-dotted { border-bottom: 1px dotted #000; flex-grow: 1; padding-left: 10px; min-height: 1.5em; word-break: break-word; }
                    </style>

                    <div class="paper-form" style="background-color: #fff; overflow-x: auto;">
                        <div style="min-width: 800px;">
                            <table class="paper-table">
                                <tr>
                                    <td class="text-center font-weight-bold" style="font-size: 18px; padding: 10px;">แบบบันทึกรายงานเหตุการณ์ผิดปกติ</td>
                                </tr>
                                <tr class="empty-row"><td></td></tr>
                                <tr>
                                    <td>
                                        <div style="display: flex; justify-content: flex-end; width: 100%; align-items: flex-end;">
                                            @php
                                                $day = ''; $month = ''; $year = '';
                                                if ($report->report_date) {
                                                    $parts = explode(' ', dateFormatThaiBuddhist($report->report_date));
                                                    if (count($parts) >= 3) {
                                                        $day = $parts[0];
                                                        $month = $parts[1];
                                                        $year = $parts[2];
                                                    }
                                                }
                                            @endphp
                                            <div style="white-space: nowrap;">วันที่&nbsp;</div>
                                            <div class="inline-dotted text-center" style="width: 50px;">{{ $day }}</div>
                                            <div style="white-space: nowrap;">&nbsp;เดือน&nbsp;</div>
                                            <div class="inline-dotted text-center" style="width: 120px;">{{ $month }}</div>
                                            <div style="white-space: nowrap;">&nbsp;พ.ศ.&nbsp;</div>
                                            <div class="inline-dotted text-center" style="width: 80px;">{{ $year }}</div>
                                            <div style="white-space: nowrap;">&nbsp;&nbsp;&nbsp;&nbsp;</div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">เรียน&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->recipient }}</div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">ข้าพเจ้า(นาย/นาง/นางสาว)&nbsp;</div>
                                            <div class="inline-dotted" style="width: 35%; padding-left: 10px; min-height: 1.5em;">{{ $report->displayReporterTitle() }} {{ $report->reporter_name }}</div>
                                            <div style="white-space: nowrap;">&nbsp;หน่วยงานรักษาความปลอดภัย&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->department }}</div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">อาคาร/พื้นที่&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->building_area }}</div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>ขอรายงานเหตุการณ์ผิดปกติ ดังมีรายละเอียดดังนี้ (ใคร ทำอะไร ที่ไหน เมื่อใด อย่างไร ทำไม)</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="flex-row-form">
                                            @php
                                                $inc_date_str = '';
                                                if ($report->incident_date) {
                                                    $inc_date_str = dateFormatThaiBuddhist($report->incident_date);
                                                }
                                            @endphp
                                            <div style="white-space: nowrap;">วันที่เกิดเหตุ&nbsp;</div>
                                            <div class="inline-dotted" style="width: 45%; padding-left: 10px; min-height: 1.5em;">{{ $inc_date_str }}</div>
                                            <div style="white-space: nowrap;">&nbsp;เวลาที่เกิดเหตุ&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->incident_time ? date('H:i', strtotime($report->incident_time)) . ' น.' : '' }}</div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">สถานที่เกิดเหตุ&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->incident_location }}</div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 10px;">
                                        <div>รายละเอียดการเกิดเหตุ</div>
                                        <div style="margin-top: 5px; line-height: 1.8;">
                                            @if($report->incident_details)
                                                <div style="white-space: pre-wrap; padding-left: 10px;">{{ $report->incident_details }}</div>
                                            @else
                                                <div class="dotted-line"></div>
                                                <div class="dotted-line"></div>
                                                <div class="dotted-line"></div>
                                                <div class="dotted-line"></div>
                                                <div class="dotted-line"></div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">สิ่งที่แนบมาด้วย&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->attachments_description }}</div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 10px;">
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">ข้อมูลความเสียหาย&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->damage_info }}</div>
                                        </div>
                                        @if(!$report->damage_info)
                                            <div class="dotted-line"></div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 10px;">
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">ข้อมูลการแก้ไขเบื้องต้น&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->preliminary_action }}</div>
                                        </div>
                                        @if(!$report->preliminary_action)
                                            <div class="dotted-line"></div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 10px;">
                                        <div class="flex-row-form">
                                            <div style="white-space: nowrap;">การแก้ไขในอนาคต&nbsp;</div>
                                            <div class="flex-grow-dotted">{{ $report->future_action }}</div>
                                        </div>
                                        @if(!$report->future_action)
                                            <div class="dotted-line"></div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><div class="dotted-line"></div></td>
                                </tr>
                                <tr>
                                    <td style="padding-top: 15px; padding-bottom: 15px;">
                                        @php
                                            $abnormalSigUrl = function (?string $path) {
                                                if ($path === null || $path === '') {
                                                    return null;
                                                }
                                                if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                                                    return null;
                                                }

                                                return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
                                            };
                                        @endphp
                                        <div style="font-weight: bold; margin-bottom: 10px; margin-left: 20px;">จึงเรียนมาเพื่อโปรดทราบ</div>
                                        <table style="width: 100%; border: none;">
                                            <tr>
                                                <td style="border: none; width: 15%;"></td>
                                                <td style="border: none; width: 85%; padding: 0;">
                                                    <div class="flex-row-form" style="margin-bottom: 10px; align-items: flex-end; flex-wrap: wrap;">
                                                        <div style="white-space: nowrap;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ลงชื่อ&nbsp;</div>
                                                        @if ($u = $abnormalSigUrl($report->reporter_signature))
                                                            <span style="display: inline-block; margin: 0 6px;"><img src="{{ $u }}" alt="" style="max-height: 48px; max-width: 220px; vertical-align: bottom;"></span>
                                                        @else
                                                            <div class="inline-dotted text-center" style="width: 350px;">&nbsp;</div>
                                                        @endif
                                                        <div style="white-space: nowrap;">&nbsp;(รปภ.ผู้รายงาน)</div>
                                                    </div>
                                                    <div class="flex-row-form" style="margin-bottom: 10px; align-items: flex-end; flex-wrap: wrap;">
                                                        <div style="white-space: nowrap;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ลงชื่อ&nbsp;</div>
                                                        @if ($u = $abnormalSigUrl($report->supervisor_signature))
                                                            <span style="display: inline-block; margin: 0 6px;"><img src="{{ $u }}" alt="" style="max-height: 48px; max-width: 220px; vertical-align: bottom;"></span>
                                                        @else
                                                            <div class="inline-dotted text-center" style="width: 350px;">&nbsp;</div>
                                                        @endif
                                                        <div style="white-space: nowrap;">&nbsp;(หัวหน้าชุด รปภ. รับรองรายงาน)</div>
                                                    </div>
                                                    <div class="flex-row-form" style="margin-bottom: 10px; align-items: flex-end; flex-wrap: wrap;">
                                                        <div style="white-space: nowrap;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ลงชื่อ&nbsp;</div>
                                                        @if ($u = $abnormalSigUrl($report->security_admin_signature))
                                                            <span style="display: inline-block; margin: 0 6px;"><img src="{{ $u }}" alt="" style="max-height: 48px; max-width: 220px; vertical-align: bottom;"></span>
                                                        @else
                                                            <div class="inline-dotted text-center" style="width: 350px;">&nbsp;</div>
                                                        @endif
                                                        <div style="white-space: nowrap;">&nbsp;(ตรวจสอบโดยผู้ดูแลระบบรักษาความปลอดภัย)</div>
                                                    </div>
                                                    <div class="flex-row-form" style="align-items: flex-end; flex-wrap: wrap;">
                                                        <div style="white-space: nowrap;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ลงชื่อ&nbsp;</div>
                                                        @if ($u = $abnormalSigUrl($report->management_signature))
                                                            <span style="display: inline-block; margin: 0 6px;"><img src="{{ $u }}" alt="" style="max-height: 48px; max-width: 220px; vertical-align: bottom;"></span>
                                                        @else
                                                            <div class="inline-dotted text-center" style="width: 350px;">&nbsp;</div>
                                                        @endif
                                                        <div style="white-space: nowrap;">&nbsp;(รับทราบ โดยผู้จัดการทั่วไป ฝ่ายบริหาร)</div>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr class="empty-row"><td></td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
