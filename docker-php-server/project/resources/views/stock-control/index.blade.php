@extends('layouts.app')
@section('page-title')
    {{ __('ทะเบียนคุมสต๊อก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock.index') }}">{{ __('ระบบคลัง') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('ทะเบียนคุมสต๊อก') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ทะเบียนคุมสต๊อก') }}</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">{{ __('เลือกคลังและเดือนเพื่อส่งออก Excel ทะเบียนคุมสต๊อก (รับเข้าแยกวันที่ / เบิกแยกวันในเดือน)') }}</p>
                    <form method="GET" action="{{ route('stock-control.export-excel') }}" class="row g-3 align-items-end">
                        <div class="col-12 col-sm-6 col-md-4">
                            <label class="form-label">{{ __('คลัง') }}</label>
                            <select name="warehouse_id" class="form-select basic-select">
                                <option value="" {{ ($warehouseId === null || $warehouseId === '') ? 'selected' : '' }}>{{ __('ทุกคลัง') }}</option>
                                @foreach ($warehouses ?? [] as $wid => $wname)
                                    <option value="{{ $wid }}" {{ (string) ($warehouseId ?? '') === (string) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-sm-3 col-md-2">
                            <label class="form-label">{{ __('เดือน') }}</label>
                            <select name="month" class="form-select basic-select">
                                @foreach (range(1, 12) as $m)
                                    <option value="{{ $m }}" {{ (int) ($month ?? now()->month) === $m ? 'selected' : '' }}>{{ now()->startOfYear()->month($m)->locale(app()->getLocale() === 'thai' ? 'th' : 'en')->translatedFormat('F') }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-sm-3 col-md-3">
                            <label class="form-label">{{ __('ปี (ค.ศ.)') }}</label>
                            <select name="year" class="form-select basic-select">
                                @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                                    <option value="{{ $y }}" {{ (int) ($year ?? now()->year) === $y ? 'selected' : '' }}>{{ $y }} ({{ __('พ.ศ.') }} {{ $y + 543 }})</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <button type="submit" class="btn btn-primary w-100 text-nowrap" style="min-height: 43px;">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('ส่งออก Excel') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('บัตรคุมสต๊อก (Stock Card / Register)') }}</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('stock-control.index') }}" class="row g-3 align-items-end mb-4">
                        <div class="col-md-3">
                            <label class="form-label">{{ __('คลัง') }}</label>
                            <select name="warehouse_id" class="form-select basic-select">
                                <option value="">{{ __('ทุกคลัง') }}</option>
                                @foreach ($warehouses ?? [] as $wid => $wname)
                                    <option value="{{ $wid }}" {{ (string) ($warehouseId ?? '') === (string) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('สินค้า / อุปกรณ์') }}</label>
                            <select name="stock_item_id" class="form-select basic-select">
                                <option value="">{{ __('ทุกรายการ') }}</option>
                                @foreach ($stockItems ?? [] as $si)
                                    <option value="{{ $si->id }}" {{ (int) ($stockItemId ?? 0) === (int) $si->id ? 'selected' : '' }}>
                                        {{ $si->equipment_code }} - {{ $si->name }}{{ $si->size ? ' (' . $si->size . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-2">
                            <label class="form-label">{{ __('ตั้งแต่วันที่') }}</label>
                            <input type="date" name="start_date" class="form-control" value="{{ $startDate ?? '' }}">
                        </div>
                        <div class="col-12 col-sm-6 col-md-2">
                            <label class="form-label">{{ __('ถึงวันที่') }}</label>
                            <input type="date" name="end_date" class="form-control" value="{{ $endDate ?? '' }}">
                        </div>
                        <div class="col-12 col-md-2">
                            <button type="submit" class="btn btn-secondary w-100 text-nowrap" style="min-height: 43px;">
                                <i class="ti ti-search align-text-bottom"></i>
                                {{ __('ค้นหา') }}
                            </button>
                        </div>
                    </form>

                    @if ($selectedItem)
                        <div class="wh-summary-strip mb-3">
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('สินค้า:') }}</div>
                                <div class="wh-kv-value">{{ $selectedItem->equipment_code }} - {{ $selectedItem->name }}</div>
                            </div>
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('ยอดยกมา:') }}</div>
                                <div class="wh-kv-value wh-num">{{ number_format((int) ($openingBalance ?? 0)) }}</div>
                            </div>
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('ยอดยกไป:') }}</div>
                                <div class="wh-kv-value wh-num">{{ number_format((int) ($closingBalance ?? 0)) }}</div>
                            </div>
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('ยอดคงเหลือปัจจุบันในระบบ:') }}</div>
                                <div class="wh-kv-value wh-num text-primary">{{ number_format((int) $selectedItem->quantity) }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('วันที่/เวลา') }}</th>
                                    <th>{{ __('เลขที่เอกสารอ้างอิง') }}</th>
                                    <th>{{ __('ประเภท') }}</th>
                                    <th>{{ __('สินค้า') }}</th>
                                    <th class="text-end">{{ __('รับเข้า') }}</th>
                                    <th class="text-end">{{ __('จ่ายออก') }}</th>
                                    <th class="text-end">{{ __('คงเหลือสะสม') }}</th>
                                    @if ($canViewCost ?? false)
                                        <th class="text-end">{{ __('ต้นทุน/หน่วย') }}</th>
                                        <th class="text-end">{{ __('มูลค่าคงเหลือ') }}</th>
                                    @endif
                                    <th>{{ __('หมายเหตุ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($stockCardRows ?? [] as $row)
                                    @php
                                        $typeLabels = [
                                            'receive' => __('รับเข้า'),
                                            'issue' => __('จ่ายออก'),
                                            'sell' => __('ขายออก'),
                                            'dispose' => __('ตัดจำหน่าย'),
                                            'adjustment' => __('ปรับยอด'),
                                            'transfer_in' => __('โอนเข้า'),
                                            'transfer_out' => __('โอนออก'),
                                        ];
                                    @endphp
                                    <tr>
                                        <td>{{ $row['movement']->created_at?->format('Y-m-d H:i') }}</td>
                                        <td>{{ $row['doc_reference'] }}</td>
                                        <td>{{ $typeLabels[$row['type']] ?? $row['type'] }}</td>
                                        <td>{{ $row['item']?->equipment_code }} {{ $row['item']?->name }}</td>
                                        <td class="text-end text-success wh-num">{{ $row['in_qty'] > 0 ? '+' . number_format($row['in_qty']) : '-' }}</td>
                                        <td class="text-end text-danger wh-num">{{ $row['out_qty'] > 0 ? '-' . number_format($row['out_qty']) : '-' }}</td>
                                        <td class="text-end fw-semibold wh-num">{{ number_format($row['running_balance']) }}</td>
                                        @if ($canViewCost ?? false)
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($row['unit_price'] ?? 0)) }}</td>
                                            <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($row['total_value'] ?? 0)) }}</td>
                                        @endif
                                        <td>{{ $row['movement']->note ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ ($canViewCost ?? false) ? 10 : 8 }}" class="text-center text-muted py-4">
                                            {{ __('ไม่พบรายการเคลื่อนไหวตามเงื่อนไขที่เลือก') }}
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
