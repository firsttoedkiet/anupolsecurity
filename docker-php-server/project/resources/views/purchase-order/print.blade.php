@extends('layouts.app')

@section('page-title')
    {{ __('ใบสั่งซื้อ') }} - {{ $po->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-order.index') }}">{{ __('ใบสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ $po->reference_no ?? $po->document_no }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    @php
        $sigSrc = function (?string $path) {
            if ($path === null || $path === '') {
                return null;
            }
            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return null;
            }

            return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        };
    @endphp
    <div class="row" id="document-print" data-filename="{{ $po->reference_no ?? $po->document_no }}">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('purchase-order.show', encrypt($po->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.8; font-size: 12px; }
                .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 5px; }
                .paper-label { white-space: nowrap; margin-right: 5px; }
                .paper-input { border-bottom: 1px dotted #000; padding: 0 5px; flex-grow: 1; min-width: 50px; }
                .paper-dots { border-bottom: 1px dotted #000; flex-grow: 1; min-width: 80px; }
                h3.form-title { text-align: center; text-decoration: underline; font-weight: bold; margin-bottom: 20px; }
                .paper-details { display: flex; flex-direction: column; gap: 0; }
                .paper-detail-row { display: flex; align-items: stretch; margin-bottom: 8px; min-height: 28px; }
                .paper-cell-left { flex: 1; display: flex; align-items: baseline; min-width: 0; }
                .paper-cell-mid { flex: 1; display: flex; align-items: baseline; min-width: 0; padding-left: 15px; }
                .paper-cell-right { width: 180px; flex-shrink: 0; display: flex; align-items: flex-start; }
                .paper-summary-table { margin: 0; font-size: 12px; }
                .paper-summary-table td { padding: 4px 8px; }
                .paper-signature-row { margin-top: 15px; }
                .paper-signature-box { border: 1px solid #ccc; background: #f8f9fa; padding: 12px 15px; width: 100%; }
                @media print { .no-print { display: none !important; } .card { border: none !important; box-shadow: none !important; } .card-body { padding: 0 !important; } }
                .table-black-border { border-collapse: collapse; width: 100%; }
                .table-black-border th, .table-black-border td { border: 1px solid #000 !important; padding: 4px 8px; }
                .table-black-border thead th { color: #000; }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    <h3 class="form-title">{{ __('ใบสั่งซื้อ') }}</h3>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('ถึง') }}</span>
                        <div class="paper-input">{{ $po->to }}</div>
                        <span class="paper-label ms-2">{{ __('วันที่') }}</span>
                        <div class="paper-input" style="max-width: 120px;">{{ btDate($po->order_date, 'd/m/Y') }}</div>
                    </div>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('เลขเอกสาร') }}</span>
                        <div class="paper-input" style="max-width: 200px;">{{ $po->reference_no ?? $po->document_no }}</div>
                    </div>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}</span>
                        <div class="paper-input" style="max-width: 280px;">{{ $po->is_vat_applicable ? __('มี VAT') : __('ไม่มี VAT') }}@if ($po->is_vat_applicable) ({{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%)@endif</div>
                    </div>

                    <table class="table table-black-border mt-3" style="font-size: 12px; margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">{{ __('ลำดับ') }}</th>
                                <th style="text-align: center;">{{ __('รายการสินค้า') }}</th>
                                <th style="width: 80px; text-align: center;">{{ __('หน่วยนับ') }}</th>
                                <th style="width: 70px; text-align: center;">{{ __('จำนวน') }}</th>
                                <th style="width: 90px; text-align: center;">{{ __('ราคา/หน่วย') }}</th>
                                <th style="width: 110px; text-align: center;">{{ __('จำนวนเงิน') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($po->items as $idx => $i)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $i->item_name }}</td>
                                    <td class="text-center">{{ $i->unit }}</td>
                                    <td class="text-center">{{ number_format($i->quantity, 2) }}</td>
                                    <td class="text-center">{{ number_format($i->unit_price, 2) }}</td>
                                    <td class="text-center">{{ number_format($i->quantity * $i->unit_price, 2) }}</td>
                                </tr>
                            @endforeach
                            <!-- Fill empty rows if needed (Optional, keeping it exactly as original logic but matching visual) -->
                            @if($po->items->count() == 0)
                                <tr><td colspan="6" class="text-center">-</td></tr>
                            @endif
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" style="border-left: none !important; border-bottom: none !important; border-right: none !important; padding: 6px 0; vertical-align: bottom;">
                                    <div class="d-flex align-items-end pe-3">
                                        <span class="paper-label">{{ __('กำหนดส่งสินค้า') }}</span>
                                        <span class="paper-dots">{{ btDate($po->delivery_date, 'd/m/Y') ?? '' }}</span>
                                        <span class="paper-label ms-3">{{ __('สถานที่ส่งสินค้า') }}</span>
                                        <span class="paper-dots">{{ $po->delivery_location ?? '' }}</span>
                                    </div>
                                </td>
                                <td style="vertical-align: middle;">{{ $po->is_vat_applicable ? __('รวมเงิน (ก่อน VAT)') : __('รวมทั้งสิ้น') }}</td>
                                <td class="text-end" style="vertical-align: middle;">{{ number_format($po->sub_total, 2) }}</td>
                            </tr>
                            @if ($po->is_vat_applicable)
                            <tr>
                                <td colspan="4" style="border: none !important; padding: 6px 0; vertical-align: bottom;">
                                    <div class="d-flex align-items-end pe-3">
                                        <span class="paper-label">{{ __('เงื่อนไขในการชำระเงิน') }}</span>
                                        <span class="paper-dots">{{ $po->payment_terms ?? '' }}</span>
                                        <span class="paper-label ms-3">{{ __('หมายเหตุ') }}</span>
                                        <span class="paper-dots">{{ $po->notes ?? '' }}</span>
                                    </div>
                                </td>
                                <td style="vertical-align: middle;">{{ __('ภาษีมูลค่าเพิ่ม') }} {{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%</td>
                                <td class="text-end" style="vertical-align: middle;">{{ number_format($po->vat_amount, 2) }}</td>
                            </tr>
                            @else
                            <tr>
                                <td colspan="4" style="border: none !important; padding: 6px 0; vertical-align: bottom;">
                                    <div class="d-flex align-items-end pe-3">
                                        <span class="paper-label">{{ __('เงื่อนไขในการชำระเงิน') }}</span>
                                        <span class="paper-dots">{{ $po->payment_terms ?? '' }}</span>
                                        <span class="paper-label ms-3">{{ __('หมายเหตุ') }}</span>
                                        <span class="paper-dots">{{ $po->notes ?? '' }}</span>
                                    </div>
                                </td>
                                <td colspan="2" style="border: none !important;"></td>
                            </tr>
                            @endif
                            <tr>
                                <td colspan="4" style="border: none !important; padding: 6px 0; vertical-align: bottom;">
                                    <div class="d-flex align-items-end pe-3">
                                        <span class="paper-label">{{ __('ผู้เสนอการสั่งซื้อ') }}</span>
                                        <span class="paper-dots">{{ $po->proposer ?? '' }}</span>
                                    </div>
                                </td>
                                <td style="vertical-align: middle;">{{ __('จำนวนเงินสุทธิ') }}</td>
                                <td class="text-end" style="vertical-align: middle;">{{ number_format($po->net_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>

                    <div class="row" style="margin-top: 25px;">
                        <div class="col-6">
                            <div class="d-flex align-items-end mb-3 mt-4">
                                <span class="paper-label">{{ __('ร้าน') }}</span>
                                <span class="paper-dots">{{ $po->to ?? '' }}</span>
                            </div>
                            <div class="d-flex align-items-end mb-3 mt-4">
                                <span class="paper-label">{{ __('ที่ตั้ง') }}</span>
                                <span class="paper-dots">{{ $po->store_address ?? '' }}</span>
                            </div>
                            <div class="d-flex align-items-end mb-3 mt-4">
                                <span class="paper-label">{{ __('เบอร์โทร') }}</span>
                                <span class="paper-dots">{{ $po->store_phone ?? '' }}</span>
                            </div>
                        </div>
                        <div class="col-6 position-relative">
                            @php
                                // ระหว่างรอผู้บริหาร ช่อง order_approver ยังเป็นลายเซ็นหัวหน้าคลัง จึงไม่นำมาแสดงแทนผู้บริหาร
                                $waitingExecutive = $po->head_approved_by && !$po->executive_approved_by;
                                $signers = [];
                                if ($po->head_approved_by || $po->head_approver_signature) {
                                    $signers[] = ['label' => __('หัวหน้าคลัง'), 'path' => $po->head_approver_signature ?: ($waitingExecutive ? $po->order_approver_signature : null), 'name' => $po->headApprover?->name, 'at' => $po->head_approved_at];
                                }
                                $signers[] = ['label' => __('ผู้อนุมัติ'), 'path' => $po->executive_approver_signature ?: ($waitingExecutive ? null : $po->order_approver_signature), 'name' => $po->executiveApprover?->name, 'at' => $po->executive_approved_at];
                            @endphp
                            <div class="d-flex justify-content-end gap-2">
                                @foreach ($signers as $signer)
                                    <div class="paper-signature-box" style="flex: 1 1 0; min-width: 0; max-width: 320px; background: white;">
                                        <div class="d-flex align-items-end justify-content-center mb-2" style="height: 72px;">
                                            @if ($src = $sigSrc($signer['path']))
                                                <img src="{{ $src }}" alt="" style="max-height: 72px; max-width: 100%;">
                                            @else
                                                <span class="paper-label">{{ __('ลงชื่อ') }}</span>
                                                <span class="paper-dots"></span>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-end justify-content-center mb-1">
                                            <span class="paper-label">(</span>
                                            <span class="paper-dots text-center">{{ $signer['name'] }}</span>
                                            <span class="paper-label">)</span>
                                        </div>
                                        <div class="text-center my-2" style="font-size: 13px;"><strong>{{ $signer['label'] }}</strong></div>
                                        <div class="d-flex align-items-end">
                                            <span class="paper-label">{{ __('วันที่') }}</span>
                                            <span class="paper-dots text-center">{{ btDate($signer['at']) }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
