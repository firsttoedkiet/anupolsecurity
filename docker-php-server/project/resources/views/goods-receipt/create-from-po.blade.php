@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบรับของจาก PO') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('goods-receipt.index') }}">{{ __('ใบรับของ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้างจาก PO') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('เลือกใบสั่งซื้อ (PO) เพื่อสร้างใบรับของ') }}</h5>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('goods-receipt.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                            <a href="{{ route('goods-receipt.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus"></i>
                                {{ __('สร้างแบบปกติ') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่ PO') }}</th>
                                    <th>{{ __('ถึง') }}</th>
                                    <th>{{ __('วันที่') }}</th>
                                    <th>{{ __('จำนวนรายการ') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchaseOrders as $po)
                                    <tr>
                                        <td>{{ $po->reference_no ?? $po->document_no }}</td>
                                        <td>{{ $po->to }}</td>
                                        <td>{{ $po->order_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $po->items->count() }}</td>
                                        <td>
                                            <a href="{{ route('goods-receipt.create', ['from_po' => encrypt($po->id)]) }}" class="btn btn-sm btn-secondary">
                                                <i class="ti ti-file-plus"></i> {{ __('สร้างใบรับของ') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4">{{ __('ไม่พบ PO ที่ส่งแล้ว กรุณาส่ง PO ก่อนสร้างใบรับของ') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($purchaseOrders->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $purchaseOrders->withQueryString()->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
