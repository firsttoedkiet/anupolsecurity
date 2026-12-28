@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบสั่งซื้อ') }}
    @if (in_array($po->status, ['submitted', 'emergency_pending_approval'], true) && Gate::check('approve purchase order'))
    <div class="modal fade" id="closePartialModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.close-partial', encrypt($po->id)]]) }}
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ปิดใบสั่งซื้อแบบรับไม่ครบ') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    {{ \Collective\Html\FormFacade::label('closed_reason', __('เหตุผลการปิดใบสั่งซื้อ'), ['class' => 'form-label']) }} <span class="text-danger">*</span>
                    {{ \Collective\Html\FormFacade::textarea('closed_reason', null, ['class' => 'form-control', 'rows' => 3, 'required' => true, 'placeholder' => __('ระบุเหตุผล เช่น ผู้ขายยกเลิกยอดค้างส่ง')]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-dark">{{ __('ยืนยันปิดใบสั่งซื้อ') }}</button>
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>
    @endif
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-order.index') }}">{{ __('ใบสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ $po->reference_no }}</li>
    </ul>
    @if (in_array($po->status, ['submitted', 'emergency_pending_approval'], true) && Gate::check('approve purchase order'))
    <div class="modal fade" id="closePartialModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.close-partial', encrypt($po->id)]]) }}
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ปิดใบสั่งซื้อแบบรับไม่ครบ') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    {{ \Collective\Html\FormFacade::label('closed_reason', __('เหตุผลการปิดใบสั่งซื้อ'), ['class' => 'form-label']) }} <span class="text-danger">*</span>
                    {{ \Collective\Html\FormFacade::textarea('closed_reason', null, ['class' => 'form-control', 'rows' => 3, 'required' => true, 'placeholder' => __('ระบุเหตุผล เช่น ผู้ขายยกเลิกยอดค้างส่ง')]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-dark">{{ __('ยืนยันปิดใบสั่งซื้อ') }}</button>
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>
    @endif
@endsection

@section('content')
    @php
        $poSigSvc = app(\App\Services\PurchaseOrderSignatureImageService::class);
        $poHasApproverSig = $poSigSvc->hasApproverSignature($po);
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบสั่งซื้อ') }} - {{ $po->reference_no }}</h5>
                        </div>
                        <div class="col-auto">
                            @php
                                $poBadgeClass = match($po->status) {
                                    'submitted' => 'primary',
                                    'pending' => 'warning',
                                    'pending_executive_approval' => 'info',
                                    'emergency_pending_approval' => 'danger',
                                    'closed' => 'dark',
                                    'rejected' => 'danger',
                                    default => 'secondary',
                                };
                                $poStatusLabel = \App\Models\PurchaseOrder::$statuses[$po->status] ?? match($po->status) {
                                    'pending_executive_approval' => __('รอผู้บริหารอนุมัติ'),
                                    'emergency_pending_approval' => __('รอการอนุมัติย้อนหลัง'),
                                    'closed' => __('ปิดใบสั่งซื้อ (รับไม่ครบ)'),
                                    default => $po->status,
                                };
                                $isPoMaker = (int) $po->created_by === (int) Auth::id();
                                $canHeadApprovePo = Gate::check('approve purchase order') && !$isPoMaker;
                                $canExecApprovePo = Gate::check('executive approve purchase order') && !$isPoMaker;
                            @endphp
                            <span class="badge bg-{{ $poBadgeClass }}">
                                {{ $poStatusLabel }}
                            </span>
                        </div>
                        <div class="col-auto">
                            @if ($po->status === 'draft' && Gate::check('edit purchase order'))
                                <a href="{{ route('purchase-order.edit', encrypt($po->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                                {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.submit', encrypt($po->id)], 'class' => 'd-inline']) !!}
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('ส่งใบสั่งซื้อ') }}</button>
                                {!! \Collective\Html\FormFacade::close() !!}
                                <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">{{ __('ปฏิเสธ') }}</button>
                            @endif
                            @if (in_array($po->status, ['draft', 'pending'], true) && $canHeadApprovePo)
                                <form method="POST" action="{{ route('purchase-order.head-approve', $po->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันการอนุมัติใบสั่งซื้อโดยหัวหน้าคลังและส่งต่อผู้บริหาร?') }}');">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="ti ti-check me-1"></i>{{ __('หัวหน้าคลังอนุมัติ') }}
                                    </button>
                                </form>
                            @endif
                            @if ($po->status === 'pending_executive_approval' && $canExecApprovePo)
                                <form method="POST" action="{{ route('purchase-order.executive-approve', $po->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันการอนุมัติใบสั่งซื้อขั้นสุดท้ายโดยผู้บริหาร?') }}');">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="ti ti-shield-check me-1"></i>{{ __('ผู้บริหารอนุมัติ') }}
                                    </button>
                                </form>
                            @endif
                            @if ($po->status === 'pending' && Gate::check('edit purchase order'))
                                <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">{{ __('ปฏิเสธ') }}</button>
                            @endif
                            @if ($po->status === 'emergency_pending_approval' && Gate::check('approve emergency purchase order'))
                                {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.approve-emergency', encrypt($po->id)], 'class' => 'd-inline']) !!}
                                <button type="submit" class="btn btn-success btn-sm">{{ __('อนุมัติย้อนหลัง (ฉุกเฉิน)') }}</button>
                                {!! \Collective\Html\FormFacade::close() !!}
                            @endif
                            @if (in_array($po->status, ['submitted', 'emergency_pending_approval'], true) && (Gate::check('edit goods receipt') || Gate::check('edit purchase order')))
                                {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.confirm-received', encrypt($po->id)], 'class' => 'd-inline', 'onsubmit' => "return confirm('" . addslashes(__('ยืนยันรับของตามยอดคงเหลือของใบสั่งซื้อนี้?')) . "');"]) !!}
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('ยืนยันรับของ') }}</button>
                                {!! \Collective\Html\FormFacade::close() !!}
                            @endif
                            @if (in_array($po->status, ['submitted', 'emergency_pending_approval'], true) && Gate::check('approve purchase order'))
                                <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#closePartialModal">{{ __('ปิด PO รับไม่ครบ') }}</button>
                            @endif
                            <a href="{{ route('purchase-order.print', encrypt($po->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                            @if (Gate::check('delete purchase order'))
                                {!! \Collective\Html\FormFacade::open(['method' => 'DELETE', 'route' => ['purchase-order.destroy', encrypt($po->id)], 'class' => 'd-inline js-void-form']) !!}
                                <a href="#" class="btn btn-outline-danger btn-sm confirm_dialog">{{ __('Delete') }}</a>
                                {!! \Collective\Html\FormFacade::close() !!}
                            @endif
                            <a href="{{ route('purchase-order.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    {{-- Flow 02: 2-Tier PO Approval Stepper --}}
                    @php
                        $poStage = match ($po->status) {
                            'draft' => 1,
                            'pending' => 2,
                            'pending_executive_approval' => 3,
                            'submitted', 'closed', 'emergency_pending_approval' => 4,
                            'rejected' => -1,
                            default => 1,
                        };
                    @endphp
                    <div class="wh-stepper mb-3">
                        <div class="wh-step {{ $poStage >= 2 ? 'is-done' : ($poStage === 1 ? 'is-active' : 'is-alert') }}">
                            <span class="wh-step-dot">1</span>{{ __('จัดทำ PO') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $poStage >= 3 ? 'is-done' : ($poStage === 2 ? 'is-active' : ($poStage === -1 ? 'is-alert' : '')) }}">
                            <span class="wh-step-dot">2</span>{{ __('หัวหน้าคลังอนุมัติ') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $poStage >= 4 ? 'is-done' : ($poStage === 3 ? 'is-active' : '') }}">
                            <span class="wh-step-dot">3</span>{{ __('ผู้บริหารอนุมัติ') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $poStage >= 4 ? 'is-done' : '' }}">
                            <span class="wh-step-dot">4</span>{{ __('ส่งผู้ขาย') }}
                        </div>
                    </div>

                    @if ($po->purchaseRequest)
                    <div class="alert alert-info mb-3">
                        <i class="ti ti-link"></i> {{ __('อ้างอิงจากใบขอสั่งซื้อ') }}:
                        <a href="{{ route('purchase-request.show', encrypt($po->purchaseRequest->id)) }}">{{ $po->purchaseRequest->reference_no ?? $po->purchaseRequest->document_no }}</a>
                    </div>
                    @endif
                    @if ($po->status === 'pending' && Gate::check('edit purchase order'))
                    <div class="card border mb-3">
                        <div class="card-header py-2"><h6 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h6></div>
                        <div class="card-body">
                            <p class="text-muted small">{{ __('ลงลายเซ็นผู้อนุมัติแล้วกดบันทึกเพื่อส่งเอกสาร') }}</p>
                            {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.signatures', encrypt($po->id)], 'id' => 'po-sig-form']) }}
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('ผู้อนุมัติ') }}</label>
                                    @include('partials.signature-pad-inline', ['roleKey' => 'order_approver', 'existingPath' => $po->order_approver_signature])
                                </div>
                            </div>
                            <div class="mt-3">
                                {{ \Collective\Html\FormFacade::submit(__('บันทึกและส่งเอกสาร'), ['class' => 'btn btn-primary btn-sm']) }}
                            </div>
                            {{ \Collective\Html\FormFacade::close() }}
                        </div>
                    </div>
                    @elseif ($po->status === 'submitted' && $poHasApproverSig && $po->order_approver_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($po->order_approver_signature))
                    <div class="alert alert-success mb-3">
                        <strong>{{ __('ลายเซ็นผู้อนุมัติ') }}:</strong>
                        <span class="ms-2 d-inline-block"><img src="{{ asset('storage/' . ltrim($po->order_approver_signature, '/')) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;"></span>
                    </div>
                    @endif
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('เลขเอกสาร') }}:</strong> {{ $po->document_no }}</div>
                        <div class="col-md-4"><strong>{{ __('เลขที่') }}:</strong> {{ $po->reference_no ?? $po->document_no }}</div>
                        <div class="col-md-4"><strong>{{ __('ถึง') }}:</strong> {{ $po->to }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('วันที่') }}:</strong> {{ btDate($po->order_date, 'd/m/Y') ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('กำหนดส่งสินค้า') }}:</strong> {{ btDate($po->delivery_date, 'd/m/Y') ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('ผู้เสนอการสั่งซื้อ') }}:</strong> {{ $po->proposer ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}:</strong>
                            {{ $po->is_vat_applicable ? __('มี VAT') : __('ไม่มี VAT') }}
                            @if ($po->is_vat_applicable)
                                <span class="text-muted">({{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%)</span>
                            @endif
                        </div>
                        <div class="col-md-6">
                            @php
                                $poTermType = $po->payment_term_type ?? 'credit';
                            @endphp
                            <strong>{{ __('ประเภทการชำระเงิน') }}:</strong>
                            @if ($poTermType === 'cod')
                                <span class="badge bg-warning text-dark ms-1">{{ __('ชำระเมื่อรับสินค้า (COD)') }}</span>
                            @else
                                <span class="badge bg-info text-dark ms-1">
                                    {{ __('เครดิต (วางบิล / AP)') }}
                                    @if (!empty($po->credit_days))
                                        ({{ $po->credit_days }} {{ __('วัน') }})
                                    @endif
                                </span>
                            @endif
                        </div>
                    </div>
                    @if ($po->delivery_location || $po->payment_terms || $po->notes || $po->store_address || $po->store_phone)
                    <div class="row mb-3">
                        @if ($po->delivery_location)
                        <div class="col-md-4"><strong>{{ __('สถานที่ส่งสินค้า') }}:</strong> {{ $po->delivery_location }}</div>
                        @endif
                        @if ($po->payment_terms)
                        <div class="col-md-4"><strong>{{ __('เงื่อนไขในการชำระเงิน') }}:</strong> {{ $po->payment_terms }}</div>
                        @endif
                        @if ($po->store_address)
                        <div class="col-md-4"><strong>{{ __('ที่ตั้ง') }}:</strong> {{ $po->store_address }}</div>
                        @endif
                        @if ($po->store_phone)
                        <div class="col-md-4"><strong>{{ __('เบอร์โทร') }}:</strong> {{ $po->store_phone }}</div>
                        @endif
                        @if ($po->notes)
                        <div class="col-md-12"><strong>{{ __('หมายเหตุ') }}:</strong> {{ $po->notes }}</div>
                        @endif
                    </div>
                    @endif
                    @if ($po->status === 'rejected' && $po->reject_reason)
                    <div class="alert alert-danger mb-3">
                        <strong>{{ __('เหตุผลการปฏิเสธ') }}:</strong> {{ $po->reject_reason }}
                    </div>
                    @endif
                    @if (!empty($po->is_emergency) && !empty($po->emergency_reason))
                    <div class="alert alert-warning mb-3">
                        <strong>{{ __('ใบสั่งซื้อฉุกเฉิน — เหตุผล') }}:</strong> {{ $po->emergency_reason }}
                    </div>
                    @endif
                    @if ($po->status === 'closed' && !empty($po->closed_reason))
                    <div class="alert alert-secondary mb-3">
                        <strong>{{ __('เหตุผลการปิด PO แบบรับไม่ครบ') }}:</strong> {{ $po->closed_reason }}
                    </div>
                    @endif

                    <table class="table table-bordered mt-3">
                        <thead>
                            <tr>
                                <th style="width: 50px;">{{ __('ลำดับ') }}</th>
                                <th>{{ __('รายการสินค้า') }}</th>
                                <th class="text-center">{{ __('หน่วยนับ') }}</th>
                                <th class="text-center">{{ __('จำนวน') }}</th>
                                <th class="text-end">{{ __('ราคา/หน่วย') }}</th>
                                <th class="text-end">{{ __('จำนวนเงิน') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($po->items as $idx => $i)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $i->item_name }}</td>
                                    <td class="text-center">{{ $i->unit }}</td>
                                    <td class="text-center">{{ number_format($i->quantity, 2) }}</td>
                                    <td class="text-end">{{ priceFormat($i->unit_price) }}</td>
                                    <td class="text-end">{{ priceFormat($i->quantity * $i->unit_price) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @if ($po->is_vat_applicable)
                                <tr><th colspan="5" class="text-end">{{ __('รวมเงิน (ก่อน VAT)') }}</th><th class="text-end">{{ priceFormat($po->sub_total) }}</th></tr>
                                <tr><th colspan="5" class="text-end">{{ __('ภาษีมูลค่าเพิ่ม') }} ({{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%)</th><th class="text-end">{{ priceFormat($po->vat_amount) }}</th></tr>
                                <tr><th colspan="5" class="text-end">{{ __('จำนวนเงินสุทธิ') }}</th><th class="text-end">{{ priceFormat($po->net_amount) }}</th></tr>
                            @else
                                <tr><th colspan="5" class="text-end">{{ __('รวมทั้งสิ้น') }}</th><th class="text-end">{{ priceFormat($po->sub_total) }}</th></tr>
                            @endif
                        </tfoot>
                    </table>
                    @if (in_array($po->status, ['draft', 'pending', 'rejected'], true) && Gate::check('edit purchase order'))
                    <div class="wh-action-dock">
                        <div class="wh-action-dock-group">
                            @if ($po->status === 'rejected')
                                <form method="POST" action="{{ route('purchase-order.revise', $po->id) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-warning btn-sm">{{ __('นำกลับไปแก้ไขใบสั่งซื้อ') }}</button>
                                </form>
                            @endif
                        </div>
                        <div class="wh-action-dock-group">
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelPoModal">{{ __('ยกเลิกใบสั่งซื้อ') }}</button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (in_array($po->status, ['draft', 'pending']) && Gate::check('edit purchase order'))
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.reject', encrypt($po->id)]]) }}
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ปฏิเสธคำขอ') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    {{ \Collective\Html\FormFacade::label('reject_reason', __('เหตุผลการปฏิเสธ'), ['class' => 'form-label']) }}
                    {{ \Collective\Html\FormFacade::textarea('reject_reason', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('ระบุเหตุผล (ถ้ามี)')]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('ปฏิเสธ') }}</button>
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>
    @endif
    @if (in_array($po->status, ['submitted', 'emergency_pending_approval'], true) && Gate::check('approve purchase order'))
    <div class="modal fade" id="closePartialModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['purchase-order.close-partial', encrypt($po->id)]]) }}
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ปิดใบสั่งซื้อแบบรับไม่ครบ') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    {{ \Collective\Html\FormFacade::label('closed_reason', __('เหตุผลการปิดใบสั่งซื้อ'), ['class' => 'form-label']) }} <span class="text-danger">*</span>
                    {{ \Collective\Html\FormFacade::textarea('closed_reason', null, ['class' => 'form-control', 'rows' => 3, 'required' => true, 'placeholder' => __('ระบุเหตุผล เช่น ผู้ขายยกเลิกยอดค้างส่ง')]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-dark">{{ __('ยืนยันปิดใบสั่งซื้อ') }}</button>
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>
    @endif
    @if (in_array($po->status, ['draft', 'pending', 'rejected'], true) && Gate::check('edit purchase order'))
    <div class="modal fade" id="cancelPoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('purchase-order.cancel', $po->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ยกเลิกใบสั่งซื้อ (PO)') }}</h5>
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
@endsection
