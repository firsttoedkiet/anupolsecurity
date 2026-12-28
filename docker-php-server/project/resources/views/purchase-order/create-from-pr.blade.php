@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบสั่งซื้อจากใบขอสั่งซื้อ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-order.index') }}">{{ __('ใบสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้างจาก PR') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5>{{ __('เลือกใบขอสั่งซื้อ (PR) ที่ส่งแล้ว') }}</h5>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('purchase-order.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                            @if (config('warehouse.emergency_po_enabled'))
                            <a href="{{ route('purchase-order.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('สร้างใบสั่งซื้อฉุกเฉิน') }}
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('แผนกที่ขอซื้อ') }}</th>
                                    <th>{{ __('ผู้ขอซื้อ') }}</th>
                                    <th>{{ __('วันที่ขอซื้อ') }}</th>
                                    <th>{{ __('จำนวนรายการ') }}</th>
                                    <th>{{ __('VAT') }}</th>
                                    <th>{{ __('รวมเงิน') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchaseRequests as $pr)
                                    <tr>
                                        <td>{{ $pr->reference_no ?? $pr->document_no }}</td>
                                        <td>{{ $pr->department }}</td>
                                        <td>{{ $pr->requester_name ?? $pr->requester?->name }}</td>
                                        <td>{{ $pr->request_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $pr->items->count() }}</td>
                                        <td>{{ $pr->is_vat_applicable ? __('มี') : __('ไม่มี') }}</td>
                                        <td>{{ priceFormat($pr->grand_total) }}</td>
                                        <td>
                                            <a href="{{ route('purchase-order.create', ['from_pr' => encrypt($pr->id)]) }}" class="btn btn-sm btn-secondary">
                                                <i class="ti ti-file-plus align-text-bottom"></i>
                                                {{ __('สร้าง PO') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">{{ __('ไม่พบใบขอสั่งซื้อที่ส่งแล้ว') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($purchaseRequests->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $purchaseRequests->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
