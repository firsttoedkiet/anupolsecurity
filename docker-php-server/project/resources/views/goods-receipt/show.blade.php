{{-- cspell:ignore endsection --}}
@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบรับของ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('goods-receipt.index') }}">{{ __('ใบรับของ') }}</a></li>
        <li class="breadcrumb-item active">{{ $gr->reference_no }}</li>
    </ul>
@endsection

@section('content')
    @php
        $receiverSigUrl = $gr->receiver_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($gr->receiver_signature)
            ? asset('storage/' . ltrim($gr->receiver_signature, '/'))
            : null;
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบรับของ') }} - {{ $gr->reference_no }}</h5>
                        </div>
                        <div class="col-auto">
                            <span class="badge bg-{{ $gr->status === 'received' ? 'primary' : 'secondary' }}">
                                {{ \App\Models\GoodsReceipt::$statuses[$gr->status] ?? $gr->status }}
                            </span>
                        </div>
                        <div class="col-auto">
                            @if ($gr->status === 'draft' && Gate::check('edit goods receipt'))
                                <a href="{{ route('goods-receipt.edit', encrypt($gr->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                                @if (!$receiverSigUrl)
                                    <button type="button" class="btn btn-primary btn-sm" disabled title="{{ __('กรุณาลงลายเซ็นผู้รับของในหน้าแก้ไขก่อนกดรับของ') }}">{{ __('ยืนยันการรับของ') }}</button>
                                @else
                                    {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['goods-receipt.confirm', encrypt($gr->id)], 'class' => 'd-inline']) !!}
                                    <button type="submit" class="btn btn-primary btn-sm">{{ __('ยืนยันการรับของ') }}</button>
                                    {!! \Collective\Html\FormFacade::close() !!}
                                @endif
                            @endif
                            <a href="{{ route('goods-receipt.print', encrypt($gr->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                            <a href="{{ route('goods-receipt.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if ($gr->purchaseOrder)
                    <div class="alert alert-info mb-3">
                        <i class="ti ti-link"></i> {{ __('อ้างอิงจากใบสั่งซื้อ') }}:
                        <a href="{{ route('purchase-order.show', encrypt($gr->purchaseOrder->id)) }}">{{ $gr->purchaseOrder->reference_no ?? $gr->purchaseOrder->document_no }}</a>
                    </div>
                    @endif
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('เลขที่') }}:</strong> {{ $gr->reference_no }}</div>
                        <div class="col-md-4"><strong>{{ __('วันที่รับของ') }}:</strong> {{ $gr->receipt_date?->format('d/m/Y') ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('ผู้รับของ') }}:</strong> {{ $gr->receivedByUser?->name ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('คลัง') }}:</strong> {{ $gr->warehouse?->name ?? '-' }}</div>
                        @if ($gr->notes)
                        <div class="col-md-12"><strong>{{ __('หมายเหตุ') }}:</strong> {{ $gr->notes }}</div>
                        @endif
                        @if (!empty($gr->discrepancy_reason))
                        <div class="col-md-12 mt-2"><div class="alert alert-warning mb-0"><strong>{{ __('เหตุผลรับของไม่ครบ/ผิดรายการ') }}:</strong> {{ $gr->discrepancy_reason }}</div></div>
                        @endif
                        @if (!empty($gr->is_claim_required) || !empty($gr->claim_note))
                        <div class="col-md-12 mt-2">
                            <div class="alert alert-danger mb-0">
                                <span class="badge bg-danger me-1">{{ __('แจ้งเคลม') }}</span>
                                {{ $gr->claim_note ?? __('ต้องดำเนินการเคลมสินค้ากับผู้ขาย') }}
                            </div>
                        </div>
                        @endif
                    </div>

                    @if ($receiverSigUrl)
                    <div class="alert alert-success mb-3">
                        <strong>{{ __('ลายเซ็นผู้รับของ') }}:</strong>
                        <span class="ms-2 d-inline-block align-middle"><img src="{{ $receiverSigUrl }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;"></span>
                    </div>
                    @elseif ($gr->status === 'draft')
                    <div class="alert alert-warning mb-3">
                        <strong>{{ __('ลายเซ็นผู้รับของ') }}:</strong> {{ __('กรุณาลงลายเซ็นในหน้าแก้ไขก่อนกดรับของ') }}
                    </div>
                    @endif

                    <table class="table table-bordered mt-3">
                        <thead>
                            <tr>
                                <th style="width: 50px;">{{ __('ลำดับ') }}</th>
                                <th>{{ __('รายการสินค้า') }}</th>
                                <th class="text-center">{{ __('หน่วยนับ') }}</th>
                                <th class="text-center">{{ __('จำนวนที่สั่ง') }}</th>
                                <th class="text-center">{{ __('จำนวนที่รับ') }}</th>
                                <th class="text-center">{{ __('ค้างส่ง (Backorder)') }}</th>
                                <th class="text-center">{{ __('เคลม') }}</th>
                                <th class="text-end">{{ __('ราคา/หน่วย') }}</th>
                                <th class="text-end">{{ __('จำนวนเงิน') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($gr->items as $idx => $i)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $i->item_name }}</td>
                                    <td class="text-center">{{ $i->unit }}</td>
                                    <td class="text-center">{{ number_format($i->order_quantity, 2) }}</td>
                                    <td class="text-center">{{ number_format($i->received_quantity, 2) }}</td>
                                    <td class="text-center">{{ number_format((float) ($i->backorder_qty ?? 0), 0) }}</td>
                                    <td class="text-center">{{ number_format((float) ($i->claim_qty ?? 0), 0) }}</td>
                                    <td class="text-end">{{ priceFormat($i->unit_price) }}</td>
                                    <td class="text-end">{{ priceFormat($i->received_quantity * $i->unit_price) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><th colspan="8" class="text-end">{{ __('รวมจำนวนเงิน') }}</th><th class="text-end">{{ priceFormat($gr->total_received) }}</th></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
