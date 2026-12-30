@extends('layouts.app')
@section('page-title')
    {{ __('ใบรับของ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบรับของ') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('ใบรับของ') }}</h5>
                        </div>
                        <div class="col-12 col-lg-auto">
                            <div class="wh-toolbar">
                                {{ Form::open(['method' => 'GET', 'url' => route('goods-receipt.index'), 'class' => 'wh-filter-form']) }}
                                @if (request('filter') === 'billing_issues')
                                    <input type="hidden" name="filter" value="billing_issues">
                                @endif
                                <div class="wh-select-wrap" style="--wh-select-w: 230px;">
                                    {{ Form::select('vendor_return_status', ['' => __('สถานะใบวางบิลทั้งหมด')] + array_map('__', \App\Models\GoodsReceipt::$vendorReturnStatuses), request('vendor_return_status'), ['class' => 'form-control form-select form-select-sm basic-select', 'aria-label' => __('สถานะใบวางบิล')]) }}
                                </div>
                                <div class="wh-select-wrap" style="--wh-select-w: 190px;">
                                    {{ Form::select('status', ['' => __('ทั้งหมด')] + \App\Models\GoodsReceipt::$statuses, request('status'), ['class' => 'form-control form-select form-select-sm basic-select']) }}
                                </div>
                                <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('Filter') }}</button>
                                {{ Form::close() }}
                                @if (Gate::check('create goods receipt'))
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-outline-secondary text-nowrap" href="{{ route('goods-receipt.create-from-po') }}">
                                            <i class="ti ti-file-plus align-text-bottom"></i>
                                            {{ __('สร้างจาก PO') }}
                                        </a>
                                        <a class="btn btn-sm btn-secondary text-nowrap" href="{{ route('goods-receipt.create') }}">
                                            <i class="ti ti-circle-plus align-text-bottom"></i>
                                            {{ __('สร้างใบรับของ') }}
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    @php $onBillingTab = request('filter') === 'billing_issues'; @endphp
                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item"><a class="nav-link {{ $onBillingTab ? '' : 'active' }}" href="{{ route('goods-receipt.index') }}">{{ __('ใบรับของทั้งหมด') }}</a></li>
                        <li class="nav-item"><a class="nav-link {{ $onBillingTab ? 'active' : '' }}" href="{{ route('goods-receipt.index', ['filter' => 'billing_issues']) }}">{{ __('ใบวางบิลมีปัญหา / ส่งกลับผู้ขาย') }} ({{ $billingIssueCount }})</a></li>
                    </ul>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('อ้างอิง PO') }}</th>
                                    <th>{{ __('วันที่รับ') }}</th>
                                    <th>{{ __('ผู้รับ') }}</th>
                                    <th>{{ __('จำนวนรายการ') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('สถานะใบวางบิล') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($goodsReceipts as $gr)
                                    <tr>
                                        <td>{{ $gr->reference_no }}</td>
                                        <td>{{ $gr->purchaseOrder?->reference_no ?? $gr->purchaseOrder?->document_no ?? '-' }}</td>
                                        <td>{{ btDate($gr->receipt_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ $gr->receivedByUser?->name ?? '-' }}</td>
                                        <td>{{ $gr->items->count() }}</td>
                                        <td>
                                            @php
                                                $grBadge = $gr->status === 'received' ? 'primary' : 'secondary';
                                            @endphp
                                            <span class="badge bg-{{ $grBadge }}">{{ __(\App\Models\GoodsReceipt::$statuses[$gr->status] ?? $gr->status) }}</span>
                                        </td>
                                        <td>@include('goods-receipt.partials.vendor-return-badge')</td>
                                        <td>
                                            <a href="{{ route('goods-receipt.show', encrypt($gr->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if ($gr->status === 'draft' && Gate::check('edit goods receipt'))
                                                <a href="{{ route('goods-receipt.edit', encrypt($gr->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['goods-receipt.destroy', encrypt($gr->id)], 'class' => 'd-inline js-void-form']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                            <a href="{{ route('goods-receipt.print', encrypt($gr->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($goodsReceipts->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $goodsReceipts->withQueryString()->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
