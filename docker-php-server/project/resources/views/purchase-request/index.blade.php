@extends('layouts.app')
@section('page-title')
    {{ __('ใบขอสั่งซื้อ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบขอสั่งซื้อ') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('ใบขอสั่งซื้อ') }}</h5>
                        </div>
                        <div class="col-12 col-lg-auto">
                            <div class="wh-toolbar">
                                {{ Form::open(['method' => 'GET', 'url' => route('purchase-request.index'), 'class' => 'wh-filter-form']) }}
                                <div class="wh-select-wrap" style="--wh-select-w: 190px;">
                                    {{ Form::select('status', ['' => __('ทั้งหมด')] + \App\Models\PurchaseRequest::$statuses, request('status'), ['class' => 'form-control form-select form-select-sm basic-select']) }}
                                </div>
                                <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('Filter') }}</button>
                                {{ Form::close() }}
                                @if (Gate::check('create purchase request'))
                                    <a class="btn btn-sm btn-secondary text-nowrap" href="{{ route('purchase-request.create') }}">
                                        <i class="ti ti-circle-plus align-text-bottom"></i>
                                        {{ __('สร้างใบขอสั่งซื้อ') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        @include('partials.list-search-form', ['action' => route('purchase-request.index'), 'placeholder' => 'เลขเอกสาร / ผู้ขอซื้อ / แผนก', 'keep' => array_filter(['status' => request('status')])])
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    @include('partials.sortable-th', ['col' => 'id', 'label' => __('เลขที่')])
                                    @include('partials.sortable-th', ['col' => 'document_no', 'label' => __('เลขเอกสาร')])
                                    @include('partials.sortable-th', ['col' => 'department', 'label' => __('แผนกที่ขอซื้อ')])
                                    @include('partials.sortable-th', ['col' => 'requester_name', 'label' => __('ผู้ขอซื้อ')])
                                    @include('partials.sortable-th', ['col' => 'request_date', 'label' => __('วันที่ขอซื้อ')])
                                    <th>{{ __('จำนวนรายการ') }}</th>
                                    @include('partials.sortable-th', ['col' => 'total_amount', 'label' => __('รวมเงิน'), 'class' => 'text-end'])
                                    @include('partials.sortable-th', ['col' => 'status', 'label' => __('สถานะ')])
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchaseRequests as $pr)
                                    <tr>
                                        <td>{{ $pr->reference_no ?? $pr->document_no }}</td>
                                        <td>{{ $pr->document_no }}</td>
                                        <td>{{ $pr->department }}</td>
                                        <td>{{ $pr->requester_name ?? $pr->requester?->name }}</td>
                                        <td>{{ btDate($pr->request_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $pr->items->count() }}</td>
                                        <td class="text-end wh-num">{{ priceFormat(formatDecimalDisplay($pr->grand_total)) }}</td>
                                        <td>
                                            @php
                                                $prBadge = match($pr->status) { 'submitted' => 'primary', 'pending' => 'warning', 'rejected' => 'danger', default => 'secondary' };
                                            @endphp
                                            <span class="badge bg-{{ $prBadge }}">{{ __(\App\Models\PurchaseRequest::$statuses[$pr->status] ?? $pr->status) }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('purchase-request.show', encrypt($pr->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if ($pr->status === 'draft' && Gate::check('edit purchase request'))
                                                <a href="{{ route('purchase-request.edit', encrypt($pr->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['purchase-request.destroy', encrypt($pr->id)], 'class' => 'd-inline js-void-form']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                            <a href="{{ route('purchase-request.print', encrypt($pr->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($purchaseRequests->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $purchaseRequests->withQueryString()->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
