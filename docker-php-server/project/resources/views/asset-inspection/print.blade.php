@extends('layouts.app')

@section('page-title')
    {{ __('ใบตรวจอุปกรณ์ประจำสำนักงาน') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-inspection.index') }}">{{ __('ใบตรวจอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var originalTitle = document.title;
        document.title = '{{ __('ใบตรวจอุปกรณ์ประจำสำนักงาน') }}';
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
    <div class="row" id="document-print">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('asset-inspection.show', encrypt($ins->id)) }}" class="avtar avtar-s btn-link-secondary"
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
            @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.8; font-size: 12px; }
                .paper-row { display: flex; align-items: baseline; flex-wrap: wrap; }
                .paper-label { white-space: nowrap; margin-right: 5px; }
                .table-black-border { border-collapse: collapse; width: 100%; }
                .table-black-border th, .table-black-border td { border: 1px solid #000 !important; padding: 4px 8px; }
                .table-black-border thead th { color: #000; }
                .info-table { display: table !important; width: 100%; table-layout: fixed; }
                .info-table tr { display: table-row !important; }
                .info-table td { display: table-cell !important; }
                .sig-table { display: table !important; width: 100%; margin-top: 2rem; table-layout: fixed; }
                .sig-table tr { display: table-row !important; }
                .sig-table td { display: table-cell !important; width: 50%; vertical-align: top; padding: 8px 24px 0; text-align: center; }
                .sig-table .paper-row { justify-content: center; }
                .sig-line { border-bottom: 1px dotted #000; min-width: 180px; display: inline-block; margin: 0 4px; }
                .paper-form table.table-borderless { display: table !important; width: 100%; }
                .paper-form table.table-borderless tr { display: table-row !important; }
                .paper-form table.table-borderless td { display: table-cell !important; }
                @media print { .no-print { display: none !important; } .card { border: none !important; box-shadow: none !important; } .card-body { padding: 0 !important; } }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    <h3 class="form-title" style="text-align: center; text-decoration: underline; font-weight: bold; margin-bottom: 20px;">{{ __('ใบตรวจอุปกรณ์ประจำสำนักงาน') }}</h3>

                    @php $inspectedAt = $ins->inspected_at; @endphp
                    <table class="table table-borderless mb-3 info-table" style="font-size: 12px;">
                        <tr>
                            <td style="width: 33%; padding: 2px 8px 2px 0;">
                                <strong>{{ __('ประจำเดือน') }}</strong> {{ $inspectedAt->locale('th')->translatedFormat('F') }} <strong>{{ __('พ.ศ.') }}</strong> {{ $inspectedAt->copy()->addYears(543)->format('Y') }}
                            </td>
                            <td style="width: 34%; padding: 2px 8px;">
                                <strong>{{ __('รายงาน ณ วันที่') }}</strong> {{ $inspectedAt->format('d') }} {{ __('เดือน') }} {{ $inspectedAt->locale('th')->translatedFormat('F') }} <strong>{{ __('พ.ศ.') }}</strong> {{ $inspectedAt->copy()->addYears(543)->format('Y') }}
                            </td>
                            <td style="width: 33%; padding: 2px 0 2px 8px;">
                                <strong>{{ __('ประจำหน่วยงาน/สังกัด') }}</strong> {{ $ins->requester_affiliation ?? '-' }}
                            </td>
                        </tr>
                    </table>

                    <table class="table table-black-border" style="font-size: 12px; margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width: 40px; text-align: center; vertical-align: middle;">{{ __('ลำดับ') }}</th>
                                <th rowspan="2" style="vertical-align: middle;">{{ __('รายการ') }}</th>
                                <th rowspan="2" style="width: 70px; text-align: center; vertical-align: middle;">{{ __('หน่วยนับ') }}</th>
                                <th rowspan="2" style="width: 60px; text-align: center; vertical-align: middle;">{{ __('จำนวน') }}</th>
                                <th colspan="3" style="text-align: center;">{{ __('สถานภาพ') }}</th>
                                <th rowspan="2" style="width: 60px; text-align: center; vertical-align: middle;">{{ __('จำหน่าย') }}</th>
                                <th rowspan="2" style="width: 60px; text-align: center; vertical-align: middle;">{{ __('คงเหลือ') }}</th>
                                <th rowspan="2" style="width: 100px; vertical-align: middle;">{{ __('หมายเหตุ') }}</th>
                            </tr>
                            <tr>
                                <th style="width: 50px; text-align: center;">{{ __('ปกติ') }}</th>
                                <th style="width: 50px; text-align: center;">{{ __('ชำรุด') }}</th>
                                <th style="width: 50px; text-align: center;">{{ __('ส่งซ่อม') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ins->items as $idx => $i)
                                @php
                                    $si = $i->stockItem;
                                    $total = $i->quantity_normal + $i->quantity_damaged + $i->quantity_repair + $i->quantity_disposed;
                                    $remaining = $i->quantity_normal + $i->quantity_damaged + $i->quantity_repair;
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $si->equipment_code }} - {{ $si->name }}@if($si->size) ({{ $si->size }})@endif</td>
                                    <td class="text-center">{{ $unitMap[$si->id] ?? $si->category?->name ?? __('ชิ้น') }}</td>
                                    <td class="text-center">{{ number_format($total) }}</td>
                                    <td class="text-center">{{ number_format($i->quantity_normal) }}</td>
                                    <td class="text-center">{{ number_format($i->quantity_damaged) }}</td>
                                    <td class="text-center">{{ number_format($i->quantity_repair) }}</td>
                                    <td class="text-center">{{ number_format($i->quantity_disposed) }}</td>
                                    <td class="text-center">{{ number_format($remaining) }}</td>
                                    <td>{{ $i->notes ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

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
                    <table class="sig-table table table-borderless">
                        <tr>
                            <td>
                                <div class="paper-row mb-1" style="justify-content: center; flex-wrap: wrap;">
                                    <span class="paper-label">{{ __('ลงชื่อ') }}</span>
                                    @if ($src = $sigSrc($ins->inspector_signature))
                                        <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 200px; vertical-align: bottom;"></span>
                                    @else
                                        <span class="sig-line">{{ ($ins->status ?? 'draft') === 'completed' ? $ins->inspector?->name : '' }}</span>
                                    @endif
                                    <span>({{ $ins->inspector?->name ?? '-' }})</span>
                                </div>
                                <div class="small" style="text-align: center; color: #000;">{{ __('ผู้ตรวจสอบ') }}</div>
                                <div class="small mt-1" style="text-align: center;">{{ __('วันที่') }} {{ btDate($inspectedAt, 'd/m/Y') }}</div>
                            </td>
                            <td>
                                <div class="paper-row mb-1" style="justify-content: center; flex-wrap: wrap;">
                                    <span class="paper-label">{{ __('ลงชื่อ') }}</span>
                                    @if ($src = $sigSrc($ins->purchaser_signature))
                                        <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 200px; vertical-align: bottom;"></span>
                                    @else
                                        <span class="sig-line">{{ ($ins->status ?? 'draft') === 'completed' ? $ins->purchaser?->name : '' }}</span>
                                    @endif
                                    <span>({{ $ins->purchaser?->name ?? '-' }})</span>
                                </div>
                                <div class="small" style="text-align: center; color: #000;">{{ __('ฝ่ายจัดซื้อ') }}</div>
                                <div class="small mt-1" style="text-align: center;">{{ __('วันที่') }} ...../...../......</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
