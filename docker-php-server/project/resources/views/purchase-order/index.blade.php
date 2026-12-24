@extends('layouts.app')
@section('page-title')
    {{ __('ใบสั่งซื้อ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบสั่งซื้อ') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('ใบสั่งซื้อ') }}</h5>
                        </div>
                        <div class="col-12 col-lg-auto">
                            <div class="wh-toolbar">
                                {{ Form::open(['method' => 'GET', 'url' => route('purchase-order.index'), 'class' => 'wh-filter-form']) }}
                                <div class="wh-select-wrap" style="--wh-select-w: 190px;">
                                    {{ Form::select('status', ['' => __('ทั้งหมด')] + \App\Models\PurchaseOrder::$statuses, request('status'), ['class' => 'form-control form-select form-select-sm basic-select']) }}
                                </div>
                                <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('Filter') }}</button>
                                {{ Form::close() }}
                                @if (Gate::check('create purchase order'))
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-outline-secondary text-nowrap" href="{{ route('purchase-order.create-from-pr') }}">
                                            <i class="ti ti-file-plus align-text-bottom"></i>
                                            {{ __('สร้างจาก PR') }}
                                        </a>
                                        <a class="btn btn-sm btn-secondary text-nowrap" href="{{ route('purchase-order.create') }}">
                                            <i class="ti ti-circle-plus align-text-bottom"></i>
                                            {{ __('สร้างใบสั่งซื้อ') }}
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('เลขเอกสาร') }}</th>
                                    <th>{{ __('ถึง') }}</th>
                                    <th>{{ __('วันที่') }}</th>
                                    <th>{{ __('จำนวนรายการ') }}</th>
                                    <th>{{ __('จำนวนเงินสุทธิ') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchaseOrders as $po)
                                    <tr>
                                        <td>{{ $po->reference_no ?? $po->document_no }}</td>
                                        <td>{{ $po->document_no }}</td>
                                        <td>{{ $po->to }}</td>
                                        <td>{{ $po->order_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $po->items->count() }}</td>
                                        <td>{{ priceFormat(formatDecimalDisplay($po->net_amount)) }}</td>
                                        <td>
                                            @php
                                                $poBadge = match($po->status) { 'submitted' => 'primary', 'pending' => 'warning', 'rejected' => 'danger', default => 'secondary' };
                                            @endphp
                                            <span class="badge bg-{{ $poBadge }}">{{ \App\Models\PurchaseOrder::$statuses[$po->status] ?? $po->status }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('purchase-order.show', encrypt($po->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if ($po->status === 'draft' && Gate::check('edit purchase order'))
                                                <a href="{{ route('purchase-order.edit', encrypt($po->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete purchase order'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['purchase-order.destroy', encrypt($po->id)], 'class' => 'd-inline js-void-form']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                            <a href="{{ route('purchase-order.print', encrypt($po->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td></tr>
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
