@extends('layouts.app')
@section('page-title')
    {{ __('ใบรายงานการตรวจ') }} - {{ $report->inspection_date?->format('d/m/Y') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('guard-inspection-report.index') }}">{{ __('ใบรายงานการตรวจ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบรายงานการตรวจ') }}</h5>
                        </div>
                        <div class="col-auto">
                            @if (Gate::check('edit guard inspection report'))
                            <a href="{{ route('guard-inspection-report.edit', encrypt($report->id)) }}" class="btn btn-secondary btn-sm">
                                <i class="ti ti-edit"></i> {{ __('Edit') }}
                            </a>
                            @endif
                            <a href="{{ route('guard-inspection-report.print', encrypt($report->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('เจ้าหน้าที่ฝ่ายปฏิบัติการ') }}:</strong> {{ $report->operationsOfficerName() ?: '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('หน่วยงาน') }}:</strong> {{ $report->areaDisplay() ?: '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('วันที่') }}:</strong> {{ $report->inspection_date?->format('d/m/Y') ?? '-' }}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th rowspan="2">{{ __('หน่วยงาน') }}</th>
                                    <th colspan="2" class="text-center">{{ __('การปฏิบัติ') }}</th>
                                    <th rowspan="2">{{ __('รายชื่อ รปภ') }}</th>
                                    <th colspan="4" class="text-center">{{ __('รายการตรวจ') }}</th>
                                    <th rowspan="2">{{ __('ลงชื่อ รปภ') }}</th>
                                    <th rowspan="2">{{ __('แนบไฟล์') }}</th>
                                </tr>
                                <tr>
                                    <th>{{ __('เวลาเข้า') }}</th>
                                    <th>{{ __('เวลาออก') }}</th>
                                    <th>{{ __('ทรงผม/หนวด') }}</th>
                                    <th>{{ __('เครื่องแบบ/อุปกรณ์') }}</th>
                                    <th>{{ __('อุปกรณ์ประจำหน่วย') }}</th>
                                    <th>{{ __('หน้าที่ปฏิบัติงาน') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($report->rows as $row)
                                    <tr>
                                        <td>{{ $row->unit_name ?? '' }}</td>
                                        <td>{{ $row->time_in ?? '' }}</td>
                                        <td>{{ $row->time_out ?? '' }}</td>
                                        <td>{{ $row->guard_names ?? '' }}</td>
                                        <td>{{ $row->check_hair ?? '' }}</td>
                                        <td>{{ $row->check_uniform ?? '' }}</td>
                                        <td>{{ $row->check_unit_equipment ?? '' }}</td>
                                        <td>{{ $row->check_duties ?? '' }}</td>
                                        <td class="align-top">
                                            @php
                                                $sigNames = \App\Services\GuardInspectionReportSignatureService::splitGuardNames($row->guard_names ?? '');
                                                $sigPaths = is_array($row->guard_signature_paths) ? $row->guard_signature_paths : [];
                                            @endphp
                                            @forelse ($sigNames as $j => $gLabel)
                                                <div class="mb-2 pb-2 border-bottom border-light">
                                                    <div class="small text-muted">{{ $gLabel }}</div>
                                                    @if (!empty($sigPaths[$j]) && is_string($sigPaths[$j]))
                                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($sigPaths[$j]) }}" alt="" class="img-fluid border rounded bg-white mt-1" style="max-height: 72px;">
                                                    @endif
                                                </div>
                                            @empty
                                                @if (!empty($row->guard_signature))
                                                    {{ $row->guard_signature }}
                                                @else
                                                    —
                                                @endif
                                            @endforelse
                                        </td>
                                        <td class="align-top small">
                                            @if (!empty($row->attachment_path) && is_string($row->attachment_path))
                                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->attachment_path) }}" target="_blank" rel="noopener">{{ __('ดูไฟล์') }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="text-center">{{ __('ไม่มีรายการ') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
