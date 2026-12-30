@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดผู้ขาย') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor.index') }}">{{ __('ข้อมูลผู้ขาย') }}</a></li>
        <li class="breadcrumb-item active">{{ $vendor->code }}</li>
    </ul>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="mb-0">
                            {{ $vendor->name }}
                            <span class="badge bg-light text-dark ms-1">{{ $vendor->code }}</span>
                            @if ($vendor->is_active)
                                <span class="badge bg-success ms-1">{{ __('ใช้งาน') }}</span>
                            @else
                                <span class="badge bg-secondary ms-1">{{ __('ปิดใช้งาน') }}</span>
                            @endif
                        </h5>
                    </div>
                    <div class="d-flex gap-2">
                        @if (Auth::user()->can('edit vendor selection') || Auth::user()->can('edit purchase order'))
                            <a href="{{ route('vendor.edit', $vendor->id) }}" class="btn btn-sm btn-secondary">
                                <i class="ti ti-edit align-text-bottom"></i> {{ __('แก้ไข') }}
                            </a>
                        @endif
                        <a href="{{ route('vendor.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('กลับ') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="wh-kv-grid">
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('เลขประจำตัวผู้เสียภาษี') }}</div>
                            <div class="wh-kv-value wh-num">{{ $vendor->tax_id ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('เงื่อนไขเครดิต') }}</div>
                            <div class="wh-kv-value">{{ $vendor->credit_terms ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('เบอร์โทรศัพท์') }}</div>
                            <div class="wh-kv-value wh-num">{{ $vendor->phone ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('อีเมล') }}</div>
                            <div class="wh-kv-value">{{ $vendor->email ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item" style="grid-column: 1 / -1;">
                            <div class="wh-kv-label">{{ __('ที่อยู่') }}</div>
                            <div class="wh-kv-value">{{ $vendor->address ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ __('ประวัติราคาสินค้า') }}</h5>
                    @if ($canManagePrices)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#vendorItemPriceModal">{{ __('เพิ่มราคาสินค้า') }}</button>
                    @endif
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('สินค้า') }}</th>
                                    @if ($canViewCost)
                                        <th class="text-end">{{ __('ราคาต่อหน่วย') }}</th>
                                    @endif
                                    <th>{{ __('วันที่เริ่มใช้') }}</th>
                                    <th>{{ __('หมายเหตุ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($itemPrices as $price)
                                    <tr>
                                        <td>
                                            @if ($canViewCost && $price->stockItem)
                                                <a href="{{ route('vendor.price-comparison', ['stock_item_id' => $price->stock_item_id]) }}">{{ $price->stockItem->name }}</a>
                                            @else
                                                {{ $price->stockItem?->name ?? '-' }}
                                            @endif
                                        </td>
                                        @if ($canViewCost)
                                            <td class="text-end wh-num">{{ number_format((float) $price->unit_price, 2) }}</td>
                                        @endif
                                        <td>{{ btDate($price->effective_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $price->note ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canViewCost ? 4 : 3 }}" class="text-center text-muted py-3">{{ __('ยังไม่มีประวัติราคาสินค้า') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ประวัติใบสั่งซื้อ (PO)') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่ PO') }}</th>
                                    <th>{{ __('วันที่สั่งซื้อ') }}</th>
                                    @if ($canViewCost)
                                        <th class="text-end">{{ __('ยอดสุทธิ') }}</th>
                                    @endif
                                    <th>{{ __('สถานะ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchaseOrders as $po)
                                    <tr>
                                        <td>
                                            <a href="{{ route('purchase-order.show', encrypt($po->id)) }}" class="text-decoration-none">
                                                {{ $po->reference_no ?? $po->document_no }}
                                            </a>
                                        </td>
                                        <td>{{ btDate($po->order_date, 'd/m/Y') ?? '-' }}</td>
                                        @if ($canViewCost)
                                            <td class="text-end wh-num">{{ number_format((float) $po->net_amount, 2) }}</td>
                                        @endif
                                        <td>
                                            <span class="badge bg-secondary">{{ \App\Models\PurchaseOrder::$statuses[$po->status] ?? $po->status }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canViewCost ? 4 : 3 }}" class="text-center text-muted py-3">{{ __('ยังไม่มีประวัติใบสั่งซื้อ') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @if ($canManagePrices)
        @include('vendor._item-price-form', ['priceVendors' => [$vendor->id => $vendor->name], 'priceVendorId' => $vendor->id])
    @endif
@endsection
