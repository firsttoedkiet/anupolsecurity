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
                                        <button type="button" class="btn btn-sm btn-secondary text-nowrap" data-bs-toggle="modal" data-bs-target="#createPoFromPrModal">
                                            <i class="ti ti-circle-plus align-text-bottom"></i>
                                            {{ __('สร้างใบสั่งซื้อ') }}
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        @include('partials.list-search-form', ['action' => route('purchase-order.index'), 'placeholder' => 'เลขเอกสาร / ผู้ขาย', 'keep' => array_filter(['status' => request('status')])])
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    @include('partials.sortable-th', ['col' => 'id', 'label' => __('เลขที่')])
                                    @include('partials.sortable-th', ['col' => 'document_no', 'label' => __('เลขเอกสาร')])
                                    @include('partials.sortable-th', ['col' => 'to', 'label' => __('ถึง')])
                                    @include('partials.sortable-th', ['col' => 'order_date', 'label' => __('วันที่')])
                                    <th>{{ __('จำนวนรายการ') }}</th>
                                    @include('partials.sortable-th', ['col' => 'sub_total', 'label' => __('จำนวนเงินสุทธิ'), 'class' => 'text-end'])
                                    @include('partials.sortable-th', ['col' => 'status', 'label' => __('สถานะ')])
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchaseOrders as $po)
                                    <tr>
                                        <td>{{ $po->reference_no ?? $po->document_no }}</td>
                                        <td>{{ $po->document_no }}</td>
                                        <td>{{ $po->to }}</td>
                                        <td>{{ btDate($po->order_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $po->items->count() }}</td>
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($po->net_amount)) }}</td>
                                        <td>
                                            @php
                                                $poBadge = match($po->status) { 'submitted' => 'primary', 'approved' => 'info', 'pending' => 'warning', 'rejected' => 'danger', default => 'secondary' };
                                            @endphp
                                            <span class="badge bg-{{ $poBadge }}">{{ __(\App\Models\PurchaseOrder::$statuses[$po->status] ?? $po->status) }}</span>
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

    @if (Gate::check('create purchase order'))
        <div class="modal fade wh-modal-safe" id="createPoFromPrModal" tabindex="-1" aria-labelledby="createPoFromPrTitle" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="createPoFromPrTitle">{{ __('เลือกใบขอสั่งซื้อ (PR) ที่ส่งแล้ว') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
                    </div>
                    <div class="modal-body" id="createPoFromPrBody" data-url="{{ route('purchase-order.create-from-pr', ['modal' => 1]) }}" data-fallback="{{ route('purchase-order.create-from-pr') }}">
                        <div class="text-center text-muted py-4">{{ __('กำลังโหลด...') }}</div>
                    </div>
                </div>
            </div>
        </div>
        @include('purchase-order.partials.pr-preview-modal')

        @push('script-page')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var body = document.getElementById('createPoFromPrBody');
                document.getElementById('createPoFromPrModal').addEventListener('show.bs.modal', function () {
                    if (body.dataset.loaded) return;
                    fetch(body.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                        .then(function (response) {
                            if (!response.ok || response.redirected) throw new Error();
                            return response.text();
                        })
                        .then(function (html) {
                            body.innerHTML = html;
                            body.dataset.loaded = '1';
                        })
                        .catch(function () {
                            // โหลดในหน้าต่างไม่ได้ ให้เปิดหน้าเลือกใบขอซื้อแทน
                            window.location.href = body.dataset.fallback;
                        });
                });
            });
        </script>
        @endpush
    @endif
@endsection
