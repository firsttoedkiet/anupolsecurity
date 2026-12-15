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
                            <h5>{{ __('ใบรับของ') }}</h5>
                        </div>
                        <div class="col-auto">
                            {{ Form::open(['method' => 'GET', 'url' => route('goods-receipt.index'), 'class' => 'd-inline-flex gap-2']) }}
                            {{ Form::select('status', ['' => __('ทั้งหมด')] + \App\Models\GoodsReceipt::$statuses, request('status'), ['class' => 'form-control form-select form-select-sm', 'style' => 'width: auto;']) }}
                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Filter') }}</button>
                            {{ Form::close() }}
                        </div>
                        @if (Gate::check('create goods receipt'))
                            <div class="col-auto">
                                <a class="btn btn-outline-secondary" href="{{ route('goods-receipt.create-from-po') }}">
                                    <i class="ti ti-file-plus align-text-bottom"></i>
                                    {{ __('สร้างจาก PO') }}
                                </a>
                                <a class="btn btn-secondary" href="{{ route('goods-receipt.create') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('สร้างใบรับของ') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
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
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($goodsReceipts as $gr)
                                    <tr>
                                        <td>{{ $gr->reference_no }}</td>
                                        <td>{{ $gr->purchaseOrder?->reference_no ?? $gr->purchaseOrder?->document_no ?? '-' }}</td>
                                        <td>{{ $gr->receipt_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $gr->receivedByUser?->name ?? '-' }}</td>
                                        <td>{{ $gr->items->count() }}</td>
                                        <td>
                                            @php
                                                $grBadge = $gr->status === 'received' ? 'primary' : 'secondary';
                                            @endphp
                                            <span class="badge bg-{{ $grBadge }}">{{ \App\Models\GoodsReceipt::$statuses[$gr->status] ?? $gr->status }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('goods-receipt.show', encrypt($gr->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if ($gr->status === 'draft' && Gate::check('edit goods receipt'))
                                                <a href="{{ route('goods-receipt.edit', encrypt($gr->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['goods-receipt.destroy', encrypt($gr->id)], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                            <a href="{{ route('goods-receipt.print', encrypt($gr->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td></tr>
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
