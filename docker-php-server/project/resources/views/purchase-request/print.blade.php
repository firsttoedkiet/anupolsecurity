@extends('layouts.app')

@section('page-title')
    {{ __('ใบขอสั่งซื้อ') }} - {{ $pr->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-request.index') }}">{{ __('ใบขอสั่งซื้อ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ $pr->reference_no ?? $pr->document_no }}';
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
    @if (request()->boolean('embed'))
        {{-- แสดงในหน้าต่างตัวอย่างของใบสั่งซื้อ จึงซ่อนเมนูและหัวหน้าเว็บ --}}
        <style>
            .pc-sidebar, .pc-header, .pc-footer, .page-header, .loader-bg, .action, .contextual-help { display: none !important; }
            .pc-container { margin: 0 !important; top: 0 !important; min-height: 0 !important; }
            .pc-container .pc-content { padding: 12px !important; }
        </style>
    @endif
    <div class="row" id="document-print" data-filename="{{ $pr->reference_no ?? $pr->document_no }}">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('purchase-request.show', encrypt($pr->id)) }}" class="avtar avtar-s btn-link-secondary"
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
                .paper-form table thead th { color: #000; }
                .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 5px; }
                .paper-label { white-space: nowrap; margin-right: 5px; }
                .paper-input { border-bottom: 1px dotted #000; padding: 0 5px; flex-grow: 1; min-width: 50px; }
                .paper-input.fixed-small { flex-grow: 0; width: 100px; }
                .paper-input.fixed-medium { flex-grow: 0; width: 200px; }
                h3.form-title { text-align: center; text-decoration: underline; font-weight: bold; margin-bottom: 20px; }
                .signature-table { font-size: 12px; }
                .signature-table th { border-bottom: 1px solid #000 !important; color: #000; }
                .signature-row td { border-bottom: 1px dotted #000 !important; }
                .signature-cell { min-height: 70px; padding: 10px !important; vertical-align: bottom; border-bottom: 1px dotted #000 !important; }
                .signature-cell-name { min-height: 110px; padding: 12px !important; vertical-align: bottom; border-bottom: 1px dotted #000 !important; }
                .signature-date { font-size: 11px; padding: 4px !important; }
                @media print { .no-print { display: none !important; } .card { border: none !important; box-shadow: none !important; } .card-body { padding: 0 !important; } }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    <h3 class="form-title">{{ __('ใบขอสั่งซื้อ') }}</h3>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('แผนกที่ขอซื้อ') }}</span>
                        <div class="paper-input">{{ $pr->department }}</div>
                        <span class="paper-label ms-2">{{ __('ผู้ขอซื้อ') }}</span>
                        <div class="paper-input fixed-medium">{{ $pr->requester_name ?? $pr->requester?->name }}</div>
                    </div>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('เลขที่') }}</span>
                        <div class="paper-input fixed-medium">{{ $pr->reference_no ?? $pr->document_no }}</div>
                        <span class="paper-label ms-2">{{ __('วันที่ขอซื้อ') }}</span>
                        <div class="paper-input fixed-medium">{{ btDate($pr->request_date, 'd/m/Y') }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}</span>
                        <div class="paper-input fixed-medium">{{ $pr->is_vat_applicable ? __('มี VAT') : __('ไม่มี VAT') }}@if ($pr->is_vat_applicable) ({{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%)@endif</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">{{ __('เหตุผลในการจัดซื้อ') }}</span>
                        <div class="paper-input">{{ $pr->purchase_reason ?: '-' }}</div>
                    </div>

                    <table class="table table-bordered mt-3" style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th style="width: 40px;">{{ __('ลำดับ') }}</th>
                                <th>{{ __('รายการสินค้า') }}</th>
                                <th style="width: 80px;">{{ __('หน่วยนับ') }}</th>
                                <th style="width: 70px;" class="text-center">{{ __('จำนวน') }}</th>
                                <th style="width: 90px;" class="text-center">{{ __('ราคา/หน่วย') }}</th>
                                <th style="width: 90px;" class="text-center">{{ __('รวมเงิน') }}</th>
                                <th style="width: 100px;">{{ __('วันที่ต้องการ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pr->items as $idx => $i)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $i->item_name }}</td>
                                    <td>{{ $i->unit }}</td>
                                    <td class="text-center">{{ number_format($i->quantity) }}</td>
                                    <td class="text-center">{{ number_format($i->unit_price, 2) }}</td>
                                    <td class="text-center">{{ number_format($i->quantity * $i->unit_price, 2) }}</td>
                                    <td>{{ btDate($i->required_date, 'd/m/Y') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @if ($pr->is_vat_applicable)
                                <tr><th colspan="5" class="text-center">{{ __('รวมเงิน (ก่อน VAT)') }}</th><th class="text-center">{{ number_format($pr->total_amount, 2) }}</th><th></th></tr>
                                <tr><th colspan="5" class="text-center">{{ __('ภาษีมูลค่าเพิ่ม') }} ({{ number_format((float) config('vat.rate', 0.07) * 100, 0) }}%)</th><th class="text-center">{{ number_format($pr->vat_amount, 2) }}</th><th></th></tr>
                                <tr><th colspan="5" class="text-center">{{ __('รวมสุทธิ') }}</th><th class="text-center">{{ number_format($pr->grand_total, 2) }}</th><th></th></tr>
                            @else
                                <tr><th colspan="5" class="text-center">{{ __('รวมทั้งสิ้น') }}</th><th class="text-center">{{ number_format($pr->total_amount, 2) }}</th><th></th></tr>
                            @endif
                        </tfoot>
                    </table>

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
                    <table class="table table-bordered mt-4 signature-table">
                        <thead>
                            <tr>
                                <th class="text-center py-2">{{ __('ผู้จัดทำ') }}</th>
                                <th class="text-center py-2">{{ __('ผู้ตรวจสอบ') }}</th>
                                <th class="text-center py-2">{{ __('ผู้อนุมัติ') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="signature-row">
                                <td class="text-center signature-cell-name">@if ($src = $sigSrc($pr->preparer_signature))<img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 100%;">@else&nbsp;@endif</td>
                                <td class="text-center signature-cell-name">@if ($src = $sigSrc($pr->reviewer_signature))<img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 100%;">@else&nbsp;@endif</td>
                                <td class="text-center signature-cell-name">@if ($src = $sigSrc($pr->approver_signature))<img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 100%;">@else&nbsp;@endif</td>
                            </tr>
                            <tr class="signature-row">
                                <td class="text-center signature-cell">{{ ($pr->preparer_signature ? $pr->preparerSigner?->name : null) ?? $pr->requester_name ?? $pr->requester?->name ?? '' }}</td>
                                <td class="text-center signature-cell">{{ $pr->reviewer_signature ? $pr->reviewerSigner?->name : '' }}&nbsp;</td>
                                <td class="text-center signature-cell">{{ $pr->approver_signature ? $pr->approverSigner?->name : '' }}&nbsp;</td>
                            </tr>
                            <tr>
                                @foreach (['preparer', 'reviewer', 'approver'] as $slot)
                                    <td class="text-center signature-date">{{ __('วันที่') }} {{ $pr->{$slot . '_signature'} && $pr->{$slot . '_signed_at'} ? btDate($pr->{$slot . '_signed_at'}) : '....................' }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
