@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบขอสั่งซื้อ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-request.index') }}">{{ __('ใบขอสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ $pr->document_no }}</li>
    </ul>
@endsection

@section('content')
    @php
        $isPrMaker = $pr->isMaker((int) Auth::id());
        $canReturnPr = $pr->status === 'pending' && Gate::check('approve purchase request') && !$isPrMaker;
        // คนที่กดส่งใบลงนามช่องผู้จัดทำแล้ว จึงอนุมัติใบเดียวกันไม่ได้
        $canApprovePr = $canReturnPr && (int) $pr->preparer_signed_by !== (int) Auth::id();
        $canEditPr = Gate::check('edit purchase request');
        $canCancelPr = in_array($pr->status, ['draft', 'pending', 'rejected'], true)
            && ($canEditPr || Gate::check('delete purchase request'))
            && !$pr->purchaseOrders()->exists();
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบขอสั่งซื้อ') }} - {{ $pr->document_no }}</h5>
                        </div>
                        <div class="col-auto">
                            @php
                                $badgeClass = match($pr->status) {
                                    'submitted' => 'primary',
                                    'pending' => 'warning',
                                    'rejected' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp
                            <span class="badge bg-{{ $badgeClass }}">
                                {{ __(\App\Models\PurchaseRequest::$statuses[$pr->status] ?? $pr->status) }}
                            </span>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('purchase-request.print', encrypt($pr->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                            <a href="{{ route('purchase-request.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>{{ __('แผนกที่ขอซื้อ') }}:</strong> {{ $pr->department }}</div>
                        <div class="col-md-6"><strong>{{ __('ผู้ขอซื้อ') }}:</strong> {{ $pr->requester_name ?? $pr->requester?->name }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>{{ __('เลขที่') }}:</strong> {{ $pr->reference_no ?? $pr->document_no }}</div>
                        <div class="col-md-6"><strong>{{ __('วันที่ขอซื้อ') }}:</strong> {{ btDate($pr->request_date, 'd/m/Y') ?? '-' }}</div>
                        <div class="col-12"><strong>{{ __('เหตุผลในการจัดซื้อ') }}:</strong> {{ $pr->purchase_reason ?: '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}:</strong>
                            {{ $pr->is_vat_applicable ? __('มี VAT') : __('ไม่มี VAT') }}
                            @if ($pr->is_vat_applicable)
                                <span class="text-muted">({{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%)</span>
                            @endif
                        </div>
                    </div>

                    @if ($pr->status === 'rejected' && $pr->reject_reason)
                        <div class="alert alert-danger mb-3">
                            <strong>{{ __('เหตุผลที่ส่งกลับแก้ไข') }}:</strong> {{ $pr->reject_reason }}
                        </div>
                    @endif
                    @if ($pr->status === 'cancelled' && $pr->cancel_reason)
                        <div class="alert alert-secondary mb-3">
                            <strong>{{ __('เหตุผลการยกเลิก') }}:</strong> {{ $pr->cancel_reason }}
                        </div>
                    @endif

                    <div class="table-responsive">
                    <table class="table table-bordered mt-3">
                        <thead>
                            <tr>
                                <th style="width: 50px;">{{ __('ลำดับ') }}</th>
                                <th>{{ __('รายการสินค้า') }}</th>
                                <th class="text-center">{{ __('หน่วยนับ') }}</th>
                                <th class="text-center">{{ __('จำนวน') }}</th>
                                <th class="text-end">{{ __('ราคา/หน่วย') }}</th>
                                <th class="text-center">{{ __('วันที่ต้องการ') }}</th>
                                <th class="text-end">{{ __('รวมเงิน') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pr->items as $idx => $i)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $i->item_name }}</td>
                                    <td class="text-center">{{ $i->unit }}</td>
                                    <td class="text-center">{{ number_format($i->quantity, 0) }}</td>
                                    <td class="text-end">{{ priceFormat($i->unit_price) }}</td>
                                    <td class="text-center">{{ btDate($i->required_date, 'd/m/Y') ?? '-' }}</td>
                                    <td class="text-end">{{ priceFormat($i->total_amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @if ($pr->is_vat_applicable)
                                <tr><th colspan="6" class="text-end">{{ __('รวมเงิน (ก่อน VAT)') }}</th><th class="text-end">{{ priceFormat($pr->total_amount) }}</th></tr>
                                <tr><th colspan="6" class="text-end">{{ __('ภาษีมูลค่าเพิ่ม') }} ({{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%)</th><th class="text-end">{{ priceFormat($pr->vat_amount) }}</th></tr>
                                <tr><th colspan="6" class="text-end">{{ __('รวมสุทธิ') }}</th><th class="text-end">{{ priceFormat($pr->grand_total) }}</th></tr>
                            @else
                                <tr><th colspan="6" class="text-end">{{ __('รวมทั้งสิ้น') }}</th><th class="text-end">{{ priceFormat($pr->total_amount) }}</th></tr>
                            @endif
                        </tfoot>
                    </table>
                    </div>
                    {{-- ลายเซ็นของผู้ทำรายการจริง ดึงจากโปรไฟล์อัตโนมัติ ตรงกับหน้าพิมพ์ --}}
                    @if ($pr->status !== 'draft')
                        @include('warehouse.partials.signer-table', ['tableId' => 'purchase-request-signers'])
                    @endif
                    @if ($canApprovePr)
                        @include('warehouse.partials.my-signature-bar')
                    @endif
                    {{-- Flow 02: ยกเลิกอยู่ล่างซ้าย ปุ่มดำเนินการหลักอยู่ล่างขวา --}}
                    @if ($canCancelPr || $canReturnPr || ($canEditPr && in_array($pr->status, ['draft', 'rejected'], true)))
                    <div class="wh-action-dock">
                        <div class="wh-action-dock-group">
                            @if ($canCancelPr)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelPrModal">{{ __('ยกเลิกใบขอสั่งซื้อ') }}</button>
                            @endif
                        </div>
                        <div class="wh-action-dock-group">
                            @if ($pr->status === 'draft' && $canEditPr)
                                <a href="{{ route('purchase-request.edit', encrypt($pr->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('purchase-request.submit', encrypt($pr->id)) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm">{{ __('ส่งใบขอสั่งซื้อ') }}</button>
                                </form>
                            @endif
                            @if ($canReturnPr)
                                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">{{ __('ส่งกลับแก้ไข') }}</button>
                            @endif
                            @if ($canApprovePr)
                                <form method="POST" action="{{ route('purchase-request.signatures', encrypt($pr->id)) }}" id="pr-sig-form" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="ti ti-check"></i>{{ __('อนุมัติใบขอสั่งซื้อ') }}</button>
                                </form>
                            @endif
                            @if ($pr->status === 'rejected' && $canEditPr)
                                <form method="POST" action="{{ route('purchase-request.revise', $pr->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-warning btn-sm">{{ __('นำกลับไปแก้ไขใบขอซื้อ') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($canCancelPr)
    <div class="modal fade" id="cancelPrModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('purchase-request.cancel', $pr->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ยกเลิกใบขอสั่งซื้อ') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">{{ __('เหตุผลการยกเลิก') }}</label>
                        <textarea name="cancel_reason" rows="3" class="form-control" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('ยืนยันยกเลิก') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @if ($canReturnPr)
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-request.reject', encrypt($pr->id)]]) }}
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ส่งกลับแก้ไขใบขอสั่งซื้อ') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    {{ \Collective\Html\FormFacade::label('reject_reason', __('หมายเหตุ / เหตุผลที่ส่งกลับแก้ไข'), ['class' => 'form-label']) }}
                    {{ \Collective\Html\FormFacade::textarea('reject_reason', null, ['class' => 'form-control', 'rows' => 3, 'maxlength' => 2000, 'required' => 'required', 'placeholder' => __('กรุณาระบุหมายเหตุ / เหตุผลที่ส่งกลับแก้ไข')]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-warning">{{ __('ยืนยันส่งกลับแก้ไข') }}</button>
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>
    @endif
@endsection
