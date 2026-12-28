@extends('layouts.app')
@section('page-title')
    {{ __('รายงานอายุสต็อกและสินค้าค้างนาน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock.index') }}">{{ __('ระบบคลัง') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('รายงานอายุสต็อก') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('stock-reports.aging') }}" class="row g-3 align-items-end">
                        <div class="col-12 col-md-3">
                            <label class="form-label">{{ __('คลัง') }}</label>
                            <select name="warehouse_id" class="form-select basic-select">
                                <option value="">{{ __('ทุกคลัง') }}</option>
                                @foreach ($warehouses ?? [] as $wid => $wname)
                                    <option value="{{ $wid }}" {{ (string) ($warehouseId ?? '') === (string) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">{{ __('ไม่มีการเคลื่อนไหว (วัน)') }}</label>
                            <input type="number" name="idle_days" min="1" class="form-control" value="{{ $idleDays }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">{{ __('ช่วงวันที่เริ่มต้น') }}</label>
                            <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label">{{ __('ถึงวันที่') }}</label>
                            <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                        </div>
                        <div class="col-12 col-md-3 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-secondary text-nowrap flex-fill">
                                <i class="ti ti-filter align-text-bottom"></i>
                                {{ __('กรองข้อมูล') }}
                            </button>
                            <a href="{{ route('stock-reports.aging.export', request()->query()) }}" class="btn btn-outline-primary text-nowrap flex-fill">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export CSV') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @php
        $kpiCol = $canViewCost ? 'col-sm-6 col-lg-3' : 'col-sm-6 col-lg-4';
    @endphp
    <div class="row g-3 mb-3">
        <div class="{{ $kpiCol }}">
            <div class="card wh-stat-card h-100 mb-0" style="--wh-accent: #64748b;">
                <div class="card-body">
                    <div class="wh-stat-label">{{ __('จำนวนรายการสินค้า (SKU)') }}</div>
                    <div class="wh-stat-value">{{ number_format($totalSkuCount) }}</div>
                </div>
            </div>
        </div>
        <div class="{{ $kpiCol }}">
            <div class="card wh-stat-card h-100 mb-0" style="--wh-accent: #16a34a;">
                <div class="card-body">
                    <div class="wh-stat-label">{{ __('จำนวนคงเหลือรวม') }}</div>
                    <div class="wh-stat-value">{{ number_format($totalQty) }}</div>
                </div>
            </div>
        </div>
        <div class="{{ $kpiCol }}">
            <div class="card wh-stat-card h-100 mb-0" style="--wh-accent: #dc2626;">
                <div class="card-body">
                    <div class="wh-stat-label">{{ __('สินค้าค้างนาน (Dead Stock)') }}</div>
                    <div class="wh-stat-value text-danger">{{ number_format($deadStockItems->count()) }}</div>
                </div>
            </div>
        </div>
        @if ($canViewCost)
            <div class="{{ $kpiCol }}">
                <div class="card wh-stat-card h-100 mb-0" style="--wh-accent: #2563eb;">
                    <div class="card-body">
                        <div class="wh-stat-label">{{ __('มูลค่าสินค้าคงเหลือรวม (ต้นทุน)') }}</div>
                        <div class="wh-stat-value text-primary">{{ priceFormat(formatDecimalDisplay($totalValuation ?? 0)) }}</div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('สินค้าค้างนาน (Dead Stock — ไม่มีการเคลื่อนไหวเกิน :days วัน)', ['days' => $idleDays]) }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('รหัสสินค้า') }}</th>
                                    <th>{{ __('ชื่อสินค้า') }}</th>
                                    <th>{{ __('คลัง') }}</th>
                                    <th>{{ __('หมวดหมู่') }}</th>
                                    <th class="text-end">{{ __('คงเหลือ') }}</th>
                                    <th>{{ __('เคลื่อนไหวล่าสุด') }}</th>
                                    <th class="text-end">{{ __('ค้าง (วัน)') }}</th>
                                    @if ($canViewCost)
                                        <th class="text-end">{{ __('ต้นทุน/หน่วย') }}</th>
                                        <th class="text-end">{{ __('มูลค่าคงเหลือ') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($deadStockItems as $row)
                                    <tr>
                                        <td>{{ $row['item']->equipment_code }}</td>
                                        <td>{{ $row['item']->name }}</td>
                                        <td>{{ $row['item']->warehouse?->name ?? '-' }}</td>
                                        <td>{{ $row['item']->category?->name ?? '-' }}</td>
                                        <td class="text-end wh-num">{{ number_format($row['item']->quantity) }}</td>
                                        <td class="wh-num">{{ $row['last_movement_at'] ? $row['last_movement_at']->format('Y-m-d') : __('ไม่เคยเคลื่อนไหว') }}</td>
                                        <td class="text-end wh-num">{{ $row['days_idle'] !== null ? number_format($row['days_idle']) : '-' }}</td>
                                        @if ($canViewCost)
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($row['item']->unit_price)) }}</td>
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($row['stock_value'] ?? 0)) }}</td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canViewCost ? 9 : 7 }}" class="text-center text-muted py-4">
                                            {{ __('ไม่พบสินค้าค้างนานตามเงื่อนไข') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('สินค้าเคลื่อนไหวต่ำ (Slow-Moving :start ถึง :end)', ['start' => $startDate, 'end' => $endDate]) }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('รหัสสินค้า') }}</th>
                                    <th>{{ __('ชื่อสินค้า') }}</th>
                                    <th>{{ __('คลัง') }}</th>
                                    <th>{{ __('หมวดหมู่') }}</th>
                                    <th class="text-end">{{ __('คงเหลือ') }}</th>
                                    <th class="text-end">{{ __('จำนวนครั้งที่เคลื่อนไหว') }}</th>
                                    <th class="text-end">{{ __('ปริมาณที่เคลื่อนไหว') }}</th>
                                    @if ($canViewCost)
                                        <th class="text-end">{{ __('ต้นทุน/หน่วย') }}</th>
                                        <th class="text-end">{{ __('มูลค่าคงเหลือ') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($slowMovingItems as $row)
                                    <tr>
                                        <td>{{ $row['item']->equipment_code }}</td>
                                        <td>{{ $row['item']->name }}</td>
                                        <td>{{ $row['item']->warehouse?->name ?? '-' }}</td>
                                        <td>{{ $row['item']->category?->name ?? '-' }}</td>
                                        <td class="text-end wh-num">{{ number_format($row['item']->quantity) }}</td>
                                        <td class="text-end wh-num">{{ number_format($row['movement_count']) }}</td>
                                        <td class="text-end wh-num">{{ number_format($row['moved_qty']) }}</td>
                                        @if ($canViewCost)
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($row['item']->unit_price)) }}</td>
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($row['stock_value'] ?? 0)) }}</td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canViewCost ? 9 : 7 }}" class="text-center text-muted py-4">
                                            {{ __('ไม่พบข้อมูลสินค้า') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
