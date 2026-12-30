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
                                {{ __(\App\Models\GoodsReceipt::$statuses[$gr->status] ?? $gr->status) }}
                            </span>
                        </div>
                        <div class="col-auto">
                            @if ($gr->status === 'draft' && Gate::check('edit goods receipt'))
                                <a href="{{ route('goods-receipt.edit', encrypt($gr->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                                {!! \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['goods-receipt.confirm', encrypt($gr->id)], 'class' => 'd-inline']) !!}
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('ยืนยันการรับของ') }}</button>
                                {!! \Collective\Html\FormFacade::close() !!}
                            @endif
                            <a href="{{ route('goods-receipt.print', encrypt($gr->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#grPreviewModal"><i class="ti ti-eye me-1"></i>{{ __('ดูตัวอย่างใบรับของ (Preview)') }}</button>
                            @can('manage goods receipt')
                                <a href="{{ route('goods-receipt.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                            @endcan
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
                        <div class="col-md-4"><strong>{{ __('วันที่รับของ') }}:</strong> {{ btDate($gr->receipt_date, 'd/m/Y') ?? '-' }}</div>
                        <div class="col-md-4"><strong>{{ __('ผู้รับของ') }}:</strong> {{ $gr->receivedByUser?->name ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>{{ __('คลัง') }}:</strong> {{ $gr->warehouse?->name ?? '-' }}</div>
                        <div class="col-md-8"><strong>{{ __('ใบแจ้งหนี้ผู้ขาย') }}:</strong> {{ $gr->invoice_no ?: '-' }}
                            @if ($gr->vendorInvoiceUrl())
                                <span class="ms-2"><a href="{{ $gr->vendorInvoiceUrl() }}" target="_blank" rel="noopener"><i class="ti ti-paperclip me-1"></i>{{ __('ดูไฟล์ใบแจ้งหนี้') }}</a></span>
                            @endif
                        </div>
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

                    <div class="table-responsive">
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
                                <th class="text-center">{{ __('แยกกัก (ไม่ผ่าน)') }}</th>
                                <th class="text-end">{{ __('ราคา/หน่วย') }}</th>
                                <th class="text-end">{{ __('จำนวนเงิน') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($gr->items as $idx => $i)
                                @php
                                    $itemQuarantineQty = (float) ($i->quarantine_qty ?? 0);
                                    $itemInspStatus = $i->inspection_status ?? ($itemQuarantineQty > 0 ? ((float) $i->received_quantity > 0 ? 'partial' : 'quarantined') : 'passed');
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $i->item_name }}</td>
                                    <td class="text-center">{{ $i->unit }}</td>
                                    <td class="text-center">{{ number_format($i->order_quantity, 0) }}</td>
                                    <td class="text-center">{{ number_format($i->received_quantity, 0) }}</td>
                                    <td class="text-center">{{ number_format((float) ($i->backorder_qty ?? 0), 0) }}</td>
                                    <td class="text-center">{{ number_format((float) ($i->claim_qty ?? 0), 0) }}</td>
                                    <td class="text-center">
                                        @if ($itemQuarantineQty > 0)
                                            <span class="badge bg-warning text-dark">{{ number_format($itemQuarantineQty, 0) }}</span>
                                            <div class="small text-muted">{{ $itemInspStatus === 'quarantined' ? __('กักกันทั้งหมด') : __('ผ่านบางส่วน') }}</div>
                                        @else
                                            0
                                        @endif
                                    </td>
                                    <td class="text-end">{{ priceFormat($i->unit_price) }}</td>
                                    <td class="text-end">{{ priceFormat($i->received_quantity * $i->unit_price) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        @php
                            $grIsVat = (bool) ($gr->purchaseOrder?->is_vat_applicable ?? false);
                            $grVatRate = (float) config('vat.rate', 0.07);
                            $grSubTotal = round((float) ($gr->total_received ?? 0), 2);
                            $grVatAmount = $grIsVat ? round($grSubTotal * $grVatRate, 2) : 0.0;
                            $grGrandTotal = round($grSubTotal + $grVatAmount, 2);
                        @endphp
                        <tfoot>
                            @if ($grIsVat)
                                <tr><th colspan="9" class="text-end">{{ __('รวมเงิน (ก่อน VAT)') }}</th><th class="text-end">{{ priceFormat($grSubTotal) }}</th></tr>
                                <tr><th colspan="9" class="text-end">{{ __('ภาษีมูลค่าเพิ่ม') }} ({{ number_format($grVatRate * 100, 0) }}%)</th><th class="text-end">{{ priceFormat($grVatAmount) }}</th></tr>
                                <tr><th colspan="9" class="text-end">{{ __('จำนวนเงินสุทธิ') }}</th><th class="text-end">{{ priceFormat($grGrandTotal) }}</th></tr>
                            @else
                                <tr><th colspan="9" class="text-end">{{ __('รวมจำนวนเงิน') }}</th><th class="text-end">{{ priceFormat($grSubTotal) }}</th></tr>
                            @endif
                        </tfoot>
                    </table>
                    </div>
                    @if ($receiverSigUrl)
                    <div class="alert alert-success mb-3">
                        <strong>{{ __('ลายเซ็นผู้รับของ') }}:</strong>
                        <span class="ms-2 d-inline-block align-middle"><img src="{{ $receiverSigUrl }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;"></span>
                    </div>
                    @elseif ($gr->status === 'draft')
                    <div class="alert alert-light border mb-3">
                        <strong>{{ __('ลายเซ็นผู้รับของ') }}:</strong> {{ __('ถ้าผู้รับของกดยืนยันเอง ระบบใช้ลายเซ็นในโปรไฟล์ ถ้าไม่มีลายเซ็นจะแสดงชื่อแทน') }}
                    </div>
                    @elseif ($gr->receivedByUser)
                    <div class="alert alert-success mb-3" id="receiver-name-instead">
                        <strong>{{ __('ลายเซ็นผู้รับของ') }}:</strong> <span class="ms-2 fw-semibold">{{ $gr->receivedByUser->name }}</span>
                    </div>
                    @endif

                    {{-- Flow 02: Vendor Return / Replacement Tracking --}}
                    @php
                        $grUserForRepl = Auth::user();
                        $canPurchasingRepl = $grUserForRepl && ($grUserForRepl->can('manage purchase order') || $grUserForRepl->can('edit purchase order') || $grUserForRepl->can('create purchase order'));
                        $totalFailedQty = $gr->items->sum(fn ($it) => (float) $it->claim_qty + (float) $it->quarantine_qty);
                        $totalUndeliveredQty = $gr->items->sum(fn ($it) => $it->undeliveredQty());
                        $replPoOpen = $gr->purchaseOrder && in_array($gr->purchaseOrder->status, ['submitted', 'emergency_pending_approval'], true);
                        $canOpenReplacementGr = $replPoOpen && $gr->status === 'received' && Gate::check('create goods receipt');
                        $vendorReplStatus = $gr->vendor_replacement_status ?? 'none';
                        $showVendorReplPanel = !empty($gr->is_claim_required) || $totalFailedQty > 0 || ($totalUndeliveredQty > 0 && $replPoOpen) || $vendorReplStatus !== 'none' || !empty($gr->parent_gr_id);
                        $vendorReplBadge = match ($vendorReplStatus) {
                            'purchasing_contacted' => ['warning text-dark', __('จัดซื้อประสานผู้ขายแล้ว')],
                            'vendor_reshipped' => ['info text-dark', __('ผู้ขายจัดส่งสินค้าทดแทนแล้ว')],
                            'resolved' => ['success', __('รับของที่ค้างครบแล้ว')],
                            default => ['secondary', __('รอจัดซื้อประสานผู้ขาย')],
                        };
                    @endphp
                    @if ($showVendorReplPanel)
                        <div class="wh-3way-card wh-repl-card mb-3">
                            <div class="wh-3way-header">
                                <h5 class="wh-3way-title">
                                    <i class="ti ti-truck-return text-warning"></i>
                                    {{ __('ติดตามของค้างส่ง ส่งคืน และรับสินค้าทดแทนจากผู้ขาย') }}
                                </h5>
                                <span class="badge bg-{{ $vendorReplBadge[0] }}">{{ $vendorReplBadge[1] }}</span>
                            </div>
                            <div class="wh-3way-body">
                                <div class="wh-summary-strip mb-3">
                                    <div class="wh-kv-item">
                                        <div class="wh-kv-label">{{ __('ไม่ผ่านตรวจ (ส่งคืน/เปลี่ยน)') }}</div>
                                        <div class="wh-kv-value wh-num">{{ number_format($totalFailedQty, 0) }}</div>
                                    </div>
                                    <div class="wh-kv-item">
                                        <div class="wh-kv-label">{{ __('ค้างส่ง') }}</div>
                                        <div class="wh-kv-value wh-num">{{ number_format($totalUndeliveredQty, 0) }}</div>
                                    </div>
                                    <div class="wh-kv-item">
                                        <div class="wh-kv-label">{{ __('วันที่ผู้ขายส่งทดแทน') }}</div>
                                        <div class="wh-kv-value wh-num">
                                            {{ $gr->vendor_reshipped_at ? \Carbon\Carbon::parse($gr->vendor_reshipped_at)->format('d/m/Y H:i') : '-' }}
                                        </div>
                                    </div>
                                    <div class="wh-kv-item">
                                        <div class="wh-kv-label">{{ __('บันทึกการประสานงาน') }}</div>
                                        <div class="wh-kv-value">{{ $gr->vendor_replacement_notes ?? '-' }}</div>
                                    </div>
                                    @if (!empty($gr->parent_gr_id))
                                        <div class="wh-kv-item">
                                            <div class="wh-kv-label">{{ __('อ้างอิงใบรับของเดิม') }}</div>
                                            <div class="wh-kv-value">
                                                <a href="{{ route('goods-receipt.show', encrypt($gr->parent_gr_id)) }}">
                                                    {{ $gr->parentReceipt?->reference_no ?? ('GR #' . $gr->parent_gr_id) }}
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                @if ($canPurchasingRepl && $vendorReplStatus !== 'resolved')
                                    <div class="wh-3way-form-box">
                                        <form method="POST" action="{{ route('goods-receipt.vendor-replacement', $gr->id) }}">
                                            @csrf
                                            <div class="row g-3 align-items-end">
                                                <div class="col-md-12">
                                                    <label for="vendor_replacement_notes" class="form-label">{{ __('บันทึกการติดตามผู้ขาย / เลขพัสดุส่งทดแทน') }}</label>
                                                    <input type="text" class="form-control" id="vendor_replacement_notes" name="vendor_replacement_notes" value="{{ old('vendor_replacement_notes', $gr->vendor_replacement_notes) }}" placeholder="{{ __('ระบุรายละเอียดการติดต่อผู้ขายหรือกำหนดส่งสินค้าทดแทน') }}">
                                                </div>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2 mt-3">
                                                @if ($vendorReplStatus === 'none')
                                                    <button type="submit" name="action" value="contact_vendor" class="btn btn-warning btn-sm text-dark">
                                                        <i class="ti ti-phone-call me-1"></i>{{ __('ประสานผู้ขายส่งคืน/เปลี่ยนสินค้า') }}
                                                    </button>
                                                @endif
                                                @if (in_array($vendorReplStatus, ['none', 'purchasing_contacted'], true))
                                                    <button type="submit" name="action" value="mark_reshipped" class="btn btn-primary btn-sm">
                                                        <i class="ti ti-truck-delivery me-1"></i>{{ __('ผู้ขายจัดส่งสินค้าทดแทนแล้ว') }}
                                                    </button>
                                                @endif
                                            </div>
                                        </form>
                                    </div>
                                @elseif (!$canPurchasingRepl && $vendorReplStatus !== 'resolved')
                                    <div class="alert alert-light border mb-0 text-muted small">
                                        <i class="ti ti-lock me-1"></i>{{ __('รอฝ่ายจัดซื้อประสานผู้ขายเพื่อส่งสินค้าทดแทน') }}
                                    </div>
                                @endif
                                @if ($canOpenReplacementGr && $vendorReplStatus !== 'resolved')
                                    <a href="{{ route('goods-receipt.create-from-po', ['po_id' => $gr->purchase_order_id, 'parent_gr_id' => $gr->id]) }}" class="btn btn-outline-success btn-sm mt-3">
                                        <i class="ti ti-package-import me-1"></i>{{ __('เปิดใบรับของทดแทน/ค้างส่ง (GR ใหม่)') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Flow 02: Finance 3-Way Match & Payment Settlement --}}
                    @php
                        $paymentTermType = $gr->payment_term_type ?? $gr->purchaseOrder?->payment_term_type ?? 'credit';
                        $creditDays = $gr->purchaseOrder?->credit_days;
                        $matchStatus = $gr->three_way_match_status ?? 'pending';
                        $paymentStatus = $gr->payment_status ?? 'unpaid';
                        $acceptedIsVat = isset($acceptedBreakdown) ? (bool) ($acceptedBreakdown['is_vat_applicable'] ?? false) : (bool) ($gr->purchaseOrder?->is_vat_applicable ?? false);
                        $acceptedVatRate = isset($acceptedBreakdown) ? (float) ($acceptedBreakdown['vat_rate'] ?? config('vat.rate', 0.07)) : (float) config('vat.rate', 0.07);
                        $acceptedSubtotalVal = isset($acceptedBreakdown) ? (float) ($acceptedBreakdown['subtotal'] ?? 0) : round((float) ($gr->total_received ?? 0), 2);
                        $acceptedVatVal = isset($acceptedBreakdown) ? (float) ($acceptedBreakdown['vat_amount'] ?? 0) : ($acceptedIsVat ? round($acceptedSubtotalVal * $acceptedVatRate, 2) : 0.0);
                        $acceptedAmountVal = isset($acceptedAmount) ? (float) $acceptedAmount : round($acceptedSubtotalVal + $acceptedVatVal, 2);
                        $poTotalVal = $gr->purchaseOrder
                            ? (float) ($gr->purchaseOrder->is_vat_applicable
                                ? ($gr->purchaseOrder->net_amount ?? $gr->purchaseOrder->sub_total ?? 0)
                                : ($gr->purchaseOrder->sub_total ?? 0))
                            : 0.0;
                        $invoiceAmountVal = $gr->invoice_amount !== null ? (float) $gr->invoice_amount : null;
                        $invoiceVariance = $invoiceAmountVal !== null ? round($invoiceAmountVal - $acceptedAmountVal, 2) : null;
                        $paymentProofUrl = $gr->payment_proof && \Illuminate\Support\Facades\Storage::disk('public')->exists($gr->payment_proof)
                            ? asset('storage/' . ltrim($gr->payment_proof, '/'))
                            : null;

                        $step1Class = $matchStatus === 'pending' ? 'is-active' : 'is-done';
                        $step2Class = $matchStatus === 'on_hold' ? 'is-hold' : ($matchStatus === 'matched' ? 'is-done' : '');
                        $step3Class = $paymentStatus === 'paid'
                            ? 'is-done'
                            : ($paymentStatus === 'ap_recorded'
                                ? 'is-done'
                                : ($matchStatus === 'matched' && $paymentTermType === 'credit' ? 'is-active' : ''));
                        $step4Class = $paymentStatus === 'paid'
                            ? 'is-done'
                            : (($paymentStatus === 'ap_recorded') || ($matchStatus === 'matched' && $paymentTermType === 'cod') ? 'is-active' : '');
                    @endphp

                    @if ($gr->status === 'draft')
                        <div class="alert alert-info mb-0 mt-3">
                            <i class="ti ti-info-circle me-1"></i>{{ __('กรุณายืนยันรับสินค้าเข้าคลังก่อนตรวจเอกสาร') }}
                        </div>
                    @else
                    <div class="wh-3way-card">
                        <div class="wh-3way-header">
                            <h5 class="wh-3way-title">
                                <i class="ti ti-file-check text-primary"></i>
                                {{ __('การตรวจเอกสาร (ใบสั่งซื้อ ใบรับของ ใบแจ้งหนี้) และการชำระเงิน (การเงิน)') }}
                            </h5>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if ($paymentTermType === 'cod')
                                    <span class="badge bg-warning text-dark">{{ __('ชำระเมื่อรับสินค้า (COD)') }}</span>
                                @else
                                    <span class="badge bg-info text-dark">
                                        {{ __('เครดิต (วางบิล)') }}
                                        @if (!empty($creditDays))
                                            ({{ $creditDays }} {{ __('วัน') }})
                                        @endif
                                    </span>
                                @endif

                                @if ($paymentStatus === 'paid')
                                    <span class="badge bg-success">{{ __('ชำระเงินแล้ว') }}</span>
                                @elseif ($paymentStatus === 'ap_recorded')
                                    <span class="badge bg-primary">{{ __('บันทึกเจ้าหนี้แล้ว') }}</span>
                                @elseif ($matchStatus === 'matched')
                                    <span class="badge bg-success">{{ __('เอกสารตรงกันแล้ว') }}</span>
                                @elseif ($matchStatus === 'on_hold')
                                    <span class="badge bg-danger">{{ __('พักการจ่าย') }}</span>
                                @else
                                    <span class="badge bg-secondary">{{ __('รอตรวจเอกสาร') }}</span>
                                @endif
                                @if (in_array($gr->vendor_return_status, ['pending_purchasing', 'sent_to_vendor', 'vendor_revised'], true))
                                    <div>@include('goods-receipt.partials.vendor-return-badge')</div>
                                @endif
                            </div>
                        </div>

                        <div class="wh-3way-body">
                            {{-- 4-Step Settlement Sequence --}}
                            <div class="wh-3way-stepper">
                                <div class="wh-3way-step {{ $step1Class }}">
                                    <span class="wh-3way-step-num">1</span>
                                    <span class="wh-3way-step-label">{{ __('รอตรวจเอกสาร') }}</span>
                                </div>
                                <div class="wh-3way-step {{ $step2Class }}">
                                    <span class="wh-3way-step-num">2</span>
                                    <span class="wh-3way-step-label">
                                        {{ $matchStatus === 'on_hold' ? __('พักการจ่าย / รอแก้ไขใบแจ้งหนี้') : __('เอกสารตรงกัน (Matched)') }}
                                    </span>
                                </div>
                                <div class="wh-3way-step {{ $step3Class }}">
                                    <span class="wh-3way-step-num">3</span>
                                    <span class="wh-3way-step-label">
                                        {{ $paymentTermType === 'cod' ? __('พร้อมชำระเงินทันที (COD)') : __('บันทึกเจ้าหนี้') }}
                                    </span>
                                </div>
                                <div class="wh-3way-step {{ $step4Class }}">
                                    <span class="wh-3way-step-num">4</span>
                                    <span class="wh-3way-step-label">{{ __('ชำระเงินเรียบร้อย') }}</span>
                                </div>
                            </div>

                            {{-- Side-by-Side Comparison Bar --}}
                            <div class="wh-3way-compare">
                                <div class="wh-3way-compare-col">
                                    <div class="wh-3way-compare-label">{{ __('ยอดรวมใบสั่งซื้อ (PO Total)') }}</div>
                                    <div class="wh-3way-compare-amount">{{ priceFormat($poTotalVal) }}</div>
                                    <div class="wh-3way-compare-meta">
                                        {{ $gr->purchaseOrder?->reference_no ?? $gr->purchaseOrder?->document_no ?? '-' }}
                                    </div>
                                </div>
                                <div class="wh-3way-compare-col">
                                    <div class="wh-3way-compare-label">{{ __('มูลค่าสินค้าที่ตรวจรับจริง (GR Accepted)') }}</div>
                                    <div class="wh-3way-compare-amount">{{ priceFormat($acceptedAmountVal) }}</div>
                                    <div class="wh-3way-compare-meta">
                                        {{ $gr->reference_no }}
                                        @if ($acceptedIsVat)
                                            <div class="small text-muted">
                                                {{ __('ก่อน VAT') }} {{ priceFormat($acceptedSubtotalVal) }} + VAT {{ number_format($acceptedVatRate * 100, 0) }}% {{ priceFormat($acceptedVatVal) }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="wh-3way-compare-col">
                                    <div class="wh-3way-compare-label">{{ __('ใบแจ้งหนี้ผู้ขาย (Vendor Invoice)') }}</div>
                                    <div class="wh-3way-compare-amount">
                                        {{ $invoiceAmountVal !== null ? priceFormat($invoiceAmountVal) : '-' }}
                                    </div>
                                    <div class="wh-3way-compare-meta">
                                        {{ __('เลขที่ใบแจ้งหนี้') }}: <strong>{{ $gr->invoice_no ?? '-' }}</strong>
                                        @if ($gr->vendorInvoiceUrl())
                                            <div><a href="{{ $gr->vendorInvoiceUrl() }}" target="_blank" rel="noopener"><i class="ti ti-paperclip me-1"></i>{{ __('ดูไฟล์ใบแจ้งหนี้') }}</a></div>
                                        @endif
                                        @if ($invoiceVariance !== null && abs($invoiceVariance) > 0.009)
                                            <span class="text-danger ms-1 wh-num">
                                                ({{ __('ส่วนต่าง') }} {{ $invoiceVariance > 0 ? '+' : '' }}{{ number_format($invoiceVariance, 2) }})
                                            </span>
                                        @elseif ($invoiceVariance !== null)
                                            <span class="text-success ms-1">{{ __('ตรงกับยอดตรวจรับ') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Progressive-Disclosure State Forms (Strict Draw.io Finance vs Purchasing Swimlanes) --}}
                            @php
                                $grUser = Auth::user();
                                $canVerifyFinance = $grUser && ($grUser->can('verify 3way match') || $grUser->can('manage expense') || $grUser->can('manage purchase tax report'));
                                $canResubmitInvoice = $grUser && ($grUser->can('manage purchase order') || $grUser->can('edit purchase order') || $grUser->can('create purchase order'));
                            @endphp
                            @if ($matchStatus === 'pending')
                                @if ($canVerifyFinance)
                                <div class="wh-3way-form-box">
                                    <h6 class="fw-bold mb-3">{{ __('บันทึกผลตรวจเอกสาร') }}</h6>
                                    @if ($gr->items->isNotEmpty())
                                        <div class="table-responsive mb-3">
                                            <table class="table table-sm table-bordered mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>{{ __('สินค้า') }}</th>
                                                        <th class="text-end">{{ __('จำนวนสั่ง') }}</th>
                                                        <th class="text-end">{{ __('จำนวนผ่านตรวจรับ') }}</th>
                                                        <th class="text-end">{{ __('ราคาต่อหน่วย') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($gr->items as $grLine)
                                                        <tr>
                                                            <td>{{ $grLine->item_name }}</td>
                                                            <td class="text-end wh-num">{{ number_format((float) ($grLine->order_quantity ?? $grLine->ordered_qty ?? 0), 0) }}</td>
                                                            <td class="text-end wh-num">{{ number_format((float) $grLine->received_quantity, 0) }}</td>
                                                            <td class="text-end wh-num">{{ number_format((float) $grLine->unit_price, 2) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                    <form method="POST" action="{{ route('goods-receipt.3way-match', $gr->id) }}" id="gr-3way-match-form" enctype="multipart/form-data">
                                        @csrf
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label for="gr_invoice_no" class="form-label">{{ __('เลขที่ใบแจ้งหนี้ผู้ขาย') }} <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="gr_invoice_no" name="invoice_no" value="{{ old('invoice_no', $gr->invoice_no) }}" required placeholder="{{ __('เช่น INV-2026-001') }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="gr_invoice_amount" class="form-label">{{ __('ยอดเงินตามใบแจ้งหนี้') }} <span class="text-danger">*</span></label>
                                                <input data-money-input type="number" class="form-control wh-num" id="gr_invoice_amount" name="invoice_amount" step="0.01" min="0" value="{{ old('invoice_amount', $gr->invoice_amount ?? number_format($acceptedAmountVal, 2, '.', '')) }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="gr_finance_notes" class="form-label">{{ __('หมายเหตุการเงิน') }}</label>
                                                <input type="text" class="form-control" id="gr_finance_notes" name="finance_notes" value="{{ old('finance_notes', $gr->finance_notes) }}" placeholder="{{ __('ระบุรายละเอียดเพิ่มเติม (ถ้ามี)') }}">
                                            </div>
                                            <div class="col-md-8">
                                                @include('goods-receipt.partials.vendor-invoice-input', ['inputId' => 'match_vendor_invoice'])
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="gr_items_checked" name="items_checked" value="1" @checked(old('items_checked'))>
                                                    <label class="form-check-label" for="gr_items_checked">
                                                        {{ __('ตรวจรายการและจำนวนในใบแจ้งหนี้ตรงกับใบสั่งซื้อและใบรับของแล้ว') }}
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-12 d-none" id="gr-hold-reason-wrap">
                                                <div class="mb-3">
                                                    <label for="gr_discrepancy_type" class="form-label">{{ __('ประเภทความผิดพลาด') }} <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="gr_discrepancy_type" name="discrepancy_type">
                                                        <option value="">{{ __('Select') }}</option>
                                                        @foreach (\App\Models\GoodsReceiptInvoiceRevision::$discrepancyTypes as $typeKey => $typeName)
                                                            <option value="{{ $typeKey }}" @selected(old('discrepancy_type') === $typeKey)>{{ __($typeName) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <fieldset class="mb-3 d-none" id="gr-missing-documents">
                                                    <legend class="form-label fs-6">{{ __('เอกสารที่ขาด') }} <span class="text-danger">*</span></legend>
                                                    @foreach (\App\Models\GoodsReceiptInvoiceRevision::$missingDocOptions as $docKey => $docName)
                                                        @continue($docKey === 'tax_invoice' && !$gr->purchaseOrder?->is_vat_applicable)
                                                        <div class="form-check form-check-inline">
                                                            <input class="form-check-input" type="checkbox" id="gr_missing_{{ $docKey }}" name="missing_documents[]" value="{{ $docKey }}" @checked(in_array($docKey, (array) old('missing_documents', []), true))>
                                                            <label class="form-check-label" for="gr_missing_{{ $docKey }}">{{ __($docName) }}</label>
                                                        </div>
                                                    @endforeach
                                                </fieldset>
                                                <label for="gr_hold_reason" class="form-label">{{ __('เหตุผลการพักการจ่าย (แจ้งจัดซื้อตรวจสอบ)') }} <span class="text-danger">*</span></label>
                                                <textarea class="form-control" id="gr_hold_reason" name="hold_reason" rows="2" placeholder="{{ __('ระบุความคลาดเคลื่อน เช่น ยอดใบแจ้งหนี้ไม่ตรงกับยอดตรวจรับ') }}">{{ old('hold_reason', $gr->hold_reason) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 mt-3">
                                            <button type="submit" name="action" value="match" class="btn btn-success btn-sm" id="btn-3way-confirm">
                                                <i class="ti ti-check me-1"></i>{{ __('ยืนยันว่าเอกสารตรงกัน') }}
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" id="btn-3way-toggle-hold">
                                                <i class="ti ti-hand-stop me-1"></i>{{ __('พักการจ่ายและแจ้งจัดซื้อ') }}
                                            </button>
                                            <button type="submit" name="action" value="hold" class="btn btn-danger btn-sm d-none" id="btn-3way-submit-hold">
                                                <i class="ti ti-alert-circle me-1"></i>{{ __('ยืนยันพักการจ่าย') }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                @else
                                    <div class="alert alert-light border mb-0 text-muted small">
                                        <i class="ti ti-lock me-1"></i>{{ __('รอฝ่ายการเงินตรวจเอกสาร') }}
                                    </div>
                                @endif
                            @elseif ($matchStatus === 'on_hold')
                                <div class="alert alert-danger mb-3">
                                    <div class="fw-bold mb-1">
                                        <i class="ti ti-alert-triangle me-1"></i>{{ __('เอกสารอยู่ระหว่างพักการจ่าย') }}
                                    </div>
                                    @if ($discrepancy = \App\Models\GoodsReceiptInvoiceRevision::discrepancyLabel($gr->invoice_discrepancy_type, $gr->missing_documents))
                                        <div><strong>{{ __('ประเภทความผิดพลาด') }}:</strong> {{ $discrepancy }}</div>
                                    @endif
                                    <div><strong>{{ __('เหตุผลจากฝ่ายการเงิน') }}:</strong> {{ $gr->hold_reason ?? '-' }}</div>
                                    @if ($gr->vendor_return_status === 'sent_to_vendor')
                                        <div><strong>{{ __('ผู้ส่งกลับผู้ขาย') }}:</strong> {{ $gr->sentToVendorBy?->name ?? '-' }} {{ btDate($gr->sent_to_vendor_at) }}</div>
                                    @endif
                                </div>
                                @if ($canResubmitInvoice)
                                <div class="wh-3way-form-box mb-3">
                                    <h6 class="fw-bold mb-3">{{ $gr->vendor_return_status === 'sent_to_vendor' ? __('ติดตามผู้ขาย / เลื่อนวันนัด') : __('ส่งใบวางบิลกลับให้ผู้ขายแก้ไข') }}</h6>
                                    <form method="POST" action="{{ route('goods-receipt.3way-send-to-vendor', $gr->id) }}">
                                        @csrf
                                        <div class="row g-3">
                                            <div class="col-md-8">
                                                <label for="vendor_contact_note" class="form-label">{{ __('ช่องทางที่ส่ง / หมายเหตุ') }} <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="vendor_contact_note" name="contact_note" maxlength="2000" value="{{ old('contact_note') }}" required placeholder="{{ __('เช่น ส่งอีเมล LINE หรือคืนเอกสารตัวจริง') }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label for="vendor_response_due_at" class="form-label">{{ __('วันนัดรับเอกสารแก้ไข') }}</label>
                                                <input type="date" class="form-control" id="vendor_response_due_at" name="vendor_response_due_at" min="{{ date('Y-m-d') }}" value="{{ old('vendor_response_due_at', $gr->vendorResponseOverdue() ? '' : $gr->vendor_response_due_at?->format('Y-m-d')) }}">
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-outline-primary btn-sm mt-3">{{ __('บันทึกส่งกลับให้ผู้ขายแก้ไขแล้ว') }}</button>
                                    </form>
                                </div>
                                <div class="wh-3way-form-box">
                                    <h6 class="fw-bold mb-3">{{ __('ส่งใบแจ้งหนี้ฉบับแก้ไข (ฝ่ายจัดซื้อ)') }}</h6>
                                    <form method="POST" action="{{ route('goods-receipt.3way-resubmit', $gr->id) }}" enctype="multipart/form-data">
                                        @csrf
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label for="resubmit_invoice_no" class="form-label">{{ __('เลขที่ใบแจ้งหนี้ฉบับแก้ไข') }} <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="resubmit_invoice_no" name="invoice_no" value="{{ old('invoice_no', $gr->invoice_no) }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="resubmit_invoice_amount" class="form-label">{{ __('ยอดเงินตามใบแจ้งหนี้ฉบับแก้ไข') }} <span class="text-danger">*</span></label>
                                                <input data-money-input type="number" class="form-control wh-num" id="resubmit_invoice_amount" name="invoice_amount" step="0.01" min="0" value="{{ old('invoice_amount', number_format($acceptedAmountVal, 2, '.', '')) }}" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="resubmit_finance_notes" class="form-label">{{ __('หมายเหตุการแก้ไข') }}</label>
                                                <input type="text" class="form-control" id="resubmit_finance_notes" name="finance_notes" value="{{ old('finance_notes') }}" placeholder="{{ __('เช่น ได้รับใบลดหนี้จากผู้ขายแล้ว') }}">
                                            </div>
                                            <div class="col-md-8">
                                                @include('goods-receipt.partials.vendor-invoice-input', ['inputId' => 'resubmit_vendor_invoice'])
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="ti ti-send me-1"></i>{{ __('ส่งใบแจ้งหนี้ฉบับแก้ไขให้การเงินตรวจใหม่') }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                @else
                                    <div class="alert alert-light border mb-0 text-muted small">
                                        <i class="ti ti-lock me-1"></i>{{ __('รอฝ่ายจัดซื้อประสานผู้ขายและส่งใบแจ้งหนี้ฉบับแก้ไข') }}
                                    </div>
                                @endif
                            @elseif ($matchStatus === 'matched' && $paymentStatus === 'unpaid')
                                @if ($gr->purchaseOrder && $gr->purchaseOrder->status !== 'closed')
                                    <div class="alert alert-warning mb-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <span><i class="ti ti-clock me-1"></i>{{ __('รอรับครบและปิดใบสั่งซื้อ') }}</span>
                                        <a href="{{ route('purchase-order.show', encrypt($gr->purchaseOrder->id)) }}" class="btn btn-outline-primary btn-sm">{{ __('เปิดใบสั่งซื้อ') }} {{ $gr->purchaseOrder->reference_no }}</a>
                                    </div>
                                @elseif (!$canVerifyFinance)
                                    <div class="alert alert-light border mb-0 text-muted small">
                                        <i class="ti ti-lock me-1"></i>{{ __('รอฝ่ายการเงินดำเนินการบันทึกเจ้าหนี้ / ชำระเงิน') }}
                                    </div>
                                @elseif ($paymentTermType === 'credit')
                                    <div class="wh-3way-form-box">
                                        <h6 class="fw-bold mb-3">{{ __('บันทึกเจ้าหนี้การค้า (Accounts Payable)') }}</h6>
                                        <form method="POST" action="{{ route('goods-receipt.record-ap', $gr->id) }}">
                                            @csrf
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label for="ap_due_date" class="form-label">{{ __('วันครบกำหนดชำระ') }} <span class="text-danger">*</span></label>
                                                    <input type="date" class="form-control" id="ap_due_date" name="ap_due_date" value="{{ old('ap_due_date', now()->addDays((int) ($creditDays ?? 30))->format('Y-m-d')) }}" required>
                                                </div>
                                                <div class="col-md-8">
                                                    <label for="ap_finance_notes" class="form-label">{{ __('หมายเหตุการตั้งเจ้าหนี้') }}</label>
                                                    <input type="text" class="form-control" id="ap_finance_notes" name="finance_notes" value="{{ old('finance_notes', $gr->finance_notes) }}" placeholder="{{ __('ระบุเลขที่ใบสำคัญตั้งหนี้หรือหมายเหตุ (ถ้ามี)') }}">
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="ti ti-calendar-check me-1"></i>{{ __('บันทึกเจ้าหนี้') }}
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                @else
                                    <div class="wh-3way-form-box">
                                        <h6 class="fw-bold mb-3">{{ __('ชำระเงินตามยอดตรวจรับและแนบหลักฐาน (COD)') }}</h6>
                                        <form method="POST" action="{{ route('goods-receipt.confirm-payment', $gr->id) }}" enctype="multipart/form-data">
                                            @csrf
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label for="cod_payment_proof" class="form-label">{{ __('แนบหลักฐานการโอน / ใบเสร็จรับเงิน') }}</label>
                                                    <input type="file" class="form-control" id="cod_payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="cod_finance_notes" class="form-label">{{ __('หมายเหตุการชำระเงิน') }}</label>
                                                    <input type="text" class="form-control" id="cod_finance_notes" name="finance_notes" value="{{ old('finance_notes', $gr->finance_notes) }}" placeholder="{{ __('ระบุรายละเอียดการชำระเงิน') }}">
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="ti ti-cash me-1"></i>{{ __('ยืนยันการชำระเงินและแนบหลักฐาน') }}
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                @endif
                            @elseif ($paymentStatus === 'ap_recorded')
                                <div class="alert alert-info mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div>
                                        <i class="ti ti-calendar-event me-1"></i>
                                        <strong>{{ __('บันทึกเจ้าหนี้แล้ว') }}</strong> —
                                        {{ __('วันครบกำหนดชำระ') }}: <strong class="wh-num">{{ $gr->ap_due_date ? \Carbon\Carbon::parse($gr->ap_due_date)->format('d/m/Y') : '-' }}</strong>
                                    </div>
                                </div>
                                @if ($gr->purchaseOrder && $gr->purchaseOrder->status !== 'closed')
                                    <div class="alert alert-warning mb-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <span><i class="ti ti-clock me-1"></i>{{ __('รอรับครบและปิดใบสั่งซื้อ') }}</span>
                                        <a href="{{ route('purchase-order.show', encrypt($gr->purchaseOrder->id)) }}" class="btn btn-outline-primary btn-sm">{{ __('เปิดใบสั่งซื้อ') }} {{ $gr->purchaseOrder->reference_no }}</a>
                                    </div>
                                @elseif ($canVerifyFinance)
                                <div class="wh-3way-form-box">
                                    <h6 class="fw-bold mb-3">{{ __('แนบหลักฐานการชำระเงินและปิดยอดเจ้าหนี้') }}</h6>
                                    <form method="POST" action="{{ route('goods-receipt.confirm-payment', $gr->id) }}" enctype="multipart/form-data">
                                        @csrf
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label for="ap_payment_proof" class="form-label">{{ __('แนบหลักฐานการโอน / ใบเสร็จรับเงิน') }}</label>
                                                <input type="file" class="form-control" id="ap_payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="ap_close_notes" class="form-label">{{ __('หมายเหตุปิดยอดชำระ') }}</label>
                                                <input type="text" class="form-control" id="ap_close_notes" name="finance_notes" value="{{ old('finance_notes', $gr->finance_notes) }}" placeholder="{{ __('ระบุเลขที่อ้างอิงการโอน (ถ้ามี)') }}">
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="ti ti-circle-check me-1"></i>{{ __('ยืนยันการชำระเงินและปิดยอดเจ้าหนี้') }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                @else
                                    <div class="alert alert-light border mb-0 text-muted small">
                                        <i class="ti ti-lock me-1"></i>{{ __('รอฝ่ายการเงินดำเนินการชำระเงินและปิดยอดเจ้าหนี้') }}
                                    </div>
                                @endif
                            @elseif ($paymentStatus === 'paid')
                                <div class="wh-3way-settled-box">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <div>
                                            <div class="fw-bold text-success mb-1">
                                                <i class="ti ti-circle-check me-1"></i>{{ __('ชำระเงินและปิดรายการเรียบร้อยแล้ว') }}
                                            </div>
                                            <div class="small text-dark">
                                                <span>{{ __('วันที่ชำระเงิน') }}: <strong class="wh-num">{{ $gr->paid_at ? \Carbon\Carbon::parse($gr->paid_at)->format('d/m/Y H:i') : '-' }}</strong></span>
                                                @if ($gr->verifier)
                                                    <span class="ms-3">{{ __('ผู้ตรวจสอบ') }}: <strong>{{ $gr->verifier->name }}</strong></span>
                                                @endif
                                                @if (!empty($gr->finance_notes))
                                                    <div class="mt-1 text-muted">{{ __('หมายเหตุการเงิน') }}: {{ $gr->finance_notes }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($paymentProofUrl)
                                            <a href="{{ $paymentProofUrl }}" target="_blank" class="btn btn-outline-success btn-sm">
                                                <i class="ti ti-download me-1"></i>{{ __('ดูหลักฐานการชำระเงิน') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    @if ($gr->invoiceRevisions->isNotEmpty())
                        @include('goods-receipt.partials.invoice-history')
                    @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade wh-modal-safe" id="grPreviewModal" tabindex="-1" aria-labelledby="grPreviewTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="grPreviewTitle">{{ __('ตัวอย่างใบรับของ') }} {{ $gr->reference_no }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
                </div>
                <div class="modal-body p-0">
                    <iframe id="grPreviewFrame" title="{{ __('ตัวอย่างใบรับของ') }}" data-src="{{ route('goods-receipt.print', ['id' => encrypt($gr->id), 'embed' => 1]) }}" style="width: 100%; height: 70vh; border: 0;"></iframe>
                </div>
                <div class="modal-footer">
                    <a href="{{ route('goods-receipt.print', encrypt($gr->id)) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="ti ti-external-link me-1"></i>{{ __('เปิดแท็บใหม่') }}</a>
                    <button type="button" class="btn btn-primary" id="grPreviewPrint"><i class="ti ti-printer me-1"></i>{{ __('พิมพ์') }}</button>
                </div>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var frame = document.getElementById('grPreviewFrame');
            document.getElementById('grPreviewModal').addEventListener('show.bs.modal', function () {
                if (!frame.src) frame.src = frame.dataset.src;
            });
            document.getElementById('grPreviewPrint').addEventListener('click', function () {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var toggleHoldBtn = document.getElementById('btn-3way-toggle-hold');
            var submitHoldBtn = document.getElementById('btn-3way-submit-hold');
            var holdWrap = document.getElementById('gr-hold-reason-wrap');
            var holdInput = document.getElementById('gr_hold_reason');
            var confirmBtn = document.getElementById('btn-3way-confirm');
            var typeSelect = document.getElementById('gr_discrepancy_type');
            function showMissing() {
                document.getElementById('gr-missing-documents').classList.toggle('d-none', typeSelect.value !== 'incomplete_documents');
            }

            if (toggleHoldBtn && holdWrap && submitHoldBtn) {
                toggleHoldBtn.addEventListener('click', function () {
                    holdWrap.classList.remove('d-none');
                    submitHoldBtn.classList.remove('d-none');
                    toggleHoldBtn.classList.add('d-none');
                    if (holdInput) {
                        holdInput.setAttribute('required', 'required');
                        typeSelect.setAttribute('required', 'required');
                        typeSelect.focus();
                    }
                });
                typeSelect.addEventListener('change', showMissing);
                showMissing();
            }
            @if (old('discrepancy_type'))
                if (toggleHoldBtn) toggleHoldBtn.click();
            @endif
            if (confirmBtn && holdInput) {
                confirmBtn.addEventListener('click', function () {
                    holdInput.removeAttribute('required');
                    typeSelect.removeAttribute('required');
                });
            }
        });
    </script>
    @endpush
@endsection
