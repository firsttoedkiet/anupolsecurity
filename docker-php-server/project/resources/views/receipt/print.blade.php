@extends('layouts.app')

@section('page-title')
    {{ $receipt->ref_no ?? 'R' . $receipt->receipt_prefix_id }} - {{ __('ใบรับ') }} - {{ __('พิมพ์') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('receipt.index') }}">{{ __('ใบรับ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@php
    $settings = settings();
    $totals = $receipt->getTotals();
    $rcVatIncl = $totals['vat_included'] ?? true;
@endphp

@push('css-page')
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
@endpush

@push('script-page')
<script>
$(document).on('click', '.print', function() {
    $('.action').addClass('d-none');
    var printContents = document.getElementById('document-print').innerHTML;
    var originalContents = document.body.innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
    $('.action').removeClass('d-none');
});
</script>
@endpush

@section('content')
    <div class="row" id="document-print">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('receipt.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        @can('create credit note tax invoice')
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('credit-note-tax-invoice.create', ['from_receipt' => encrypt($receipt->id)]) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Create credit note from receipt') }}">
                                <i class="ph-duotone ph-file-minus f-22"></i>
                            </a>
                        </li>
                        @endcan
                        @include('partials.finance-sign-button', ['document' => $receipt, 'href' => route('receipt.show', encrypt($receipt->id)) . '#signatures'])
                        @can('edit receipt')
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('receipt.edit', encrypt($receipt->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                <i class="ph-duotone ph-pencil-simple f-22"></i>
                            </a>
                        </li>
                        @if ($receipt->isPending())
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary" data-bs-toggle="modal" data-bs-target="#attachFileModal"
                                title="{{ __('แนบไฟล์') }}">
                                <i class="ph-duotone ph-file-plus f-22"></i>
                            </a>
                        </li>
                        @endif
                        @endcan
                        @if ($receipt->attachment)
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ asset('storage/upload/receipt/' . $receipt->attachment) }}" class="avtar avtar-s btn-link-secondary" target="_blank"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Download') }}">
                                <i class="ph-duotone ph-download-simple f-22"></i>
                            </a>
                        </li>
                        @endif
                        <!-- <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('receipt.pdf', encrypt($receipt->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('PDF') }}" target="_blank">
                                <i class="ph-duotone ph-file-pdf f-22"></i>
                            </a>
                        </li> -->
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
            <style>
                .receipt-form {
                    font-family: "Sarabun", "TH Sarabun New", "Angsana New", serif;
                    color: #000;
                    line-height: 1.4;
                    font-size: 11px;
                    max-width: 210mm;
                    min-height: 277mm;
                    margin: 0 auto;
                    background: #fff;
                    padding: 8mm 10mm;
                    box-shadow: 0 0 8px rgba(0,0,0,0.08);
                    display: flex;
                    flex-direction: column;
                    box-sizing: border-box;
                }
                .receipt-form table thead th { color: #000; }
                .rc-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-start;
                    gap: 8px;
                }
                .rc-header-logo img {
                    max-height: 95px;
                    width: auto;
                    display: block;
                }
                .rc-header-company {
                    flex: 1;
                    min-width: 0;
                    padding-top: 2px;
                }
                .rc-header-company .rc-co-name-th {
                    font-weight: bold;
                    font-size: 13px;
                    line-height: 1.3;
                    word-break: break-word;
                }
                .rc-header-company .rc-co-name-en {
                    font-weight: bold;
                    font-size: 10px;
                    margin-top: 1px;
                }
                .rc-header-company .rc-co-addr,
                .rc-header-company .rc-co-phone,
                .rc-header-company .rc-co-addr-en {
                    font-size: 9.5px;
                    line-height: 1.35;
                    margin-top: 2px;
                    word-break: break-word;
                    overflow-wrap: anywhere;
                }
                .rc-header-right {
                    flex: 0 0 200px;
                    max-width: 40%;
                    text-align: center;
                    padding-top: 0;
                }
                .rc-header-right .rc-doc-title {
                    font-weight: bold;
                    font-size: 13px;
                    line-height: 1.25;
                    margin-bottom: 4px;
                }
                .rc-header-right .rc-badge {
                    border: 1.5px solid #000;
                    border-radius: 6px;
                    text-align: center;
                    font-weight: bold;
                    margin-top: 3px;
                    padding: 2px 4px;
                    font-size: 11px;
                    word-break: break-word;
                }
                .rc-header-right .rc-tax-badge {
                    font-size: 10px;
                    padding: 3px 5px;
                    line-height: 1.3;
                }
                .rc-customer-block {
                    display: flex;
                    justify-content: space-between;
                    gap: 8px;
                    margin-top: 10px;
                }
                .rc-customer-box {
                    border: 1.5px solid #000;
                    border-radius: 8px;
                    padding: 8px 10px;
                    width: 74%;
                    min-width: 0;
                }
                .rc-book-boxes {
                    width: 24%;
                    min-width: 108px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    gap: 8px;
                }
                .rc-book-box {
                    border: 1.5px solid #000;
                    border-radius: 8px;
                    flex: 1;
                    min-height: 52px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-weight: bold;
                    padding: 6px 8px;
                    text-align: center;
                    line-height: 1.3;
                }
                .rc-field-row {
                    display: flex;
                    align-items: flex-start;
                    flex-wrap: wrap;
                    gap: 4px;
                    margin-bottom: 4px;
                }
                .rc-field-row:last-child { margin-bottom: 0; }
                .rc-field-label {
                    flex: 0 0 auto;
                    font-weight: bold;
                    white-space: nowrap;
                    font-size: 10.5px;
                    line-height: 1.35;
                }
                .rc-field-value {
                    flex: 1 1 0;
                    min-width: 0;
                    word-break: break-word;
                    overflow-wrap: anywhere;
                    line-height: 1.35;
                    font-size: 10.5px;
                }
                .rc-field-value--name {
                    font-size: 11px;
                    font-weight: 500;
                }
                .rc-items-section {
                    flex: 1 1 0;
                    display: flex;
                    flex-direction: column;
                    margin-top: 10px;
                    min-height: 0;
                }
                .rc-items-table-wrap {
                    flex: 1 1 auto;
                    min-height: 0;
                    display: flex;
                    flex-direction: column;
                }
                .rc-items-table {
                    width: 100%;
                    flex: 1 1 auto;
                    height: 100%;
                    border-collapse: collapse;
                    border: 2px solid #000;
                }
                .rc-items-table th,
                .rc-items-table td {
                    border-right: 1px solid #000;
                    vertical-align: top;
                }
                .rc-items-table th:last-child,
                .rc-items-table td:last-child { border-right: none; }
                .rc-items-table thead th {
                    padding: 5px 4px;
                    text-align: center;
                    border-bottom: 2px solid #000;
                    font-size: 10.5px;
                    line-height: 1.25;
                }
                .rc-items-table thead th span {
                    font-weight: normal;
                    font-size: 9px;
                }
                .rc-items-table tbody td {
                    padding: 3px 5px;
                    font-size: 10.5px;
                    line-height: 1.35;
                }
                .rc-items-table tbody td.rc-col-num,
                .rc-items-table tbody td.rc-col-qty,
                .rc-items-table tbody td.rc-col-price,
                .rc-items-table tbody td.rc-col-amount {
                    vertical-align: middle;
                }
                .rc-desc-lines {
                    display: block;
                    line-height: 1.4;
                }
                .rc-filler-row {
                    height: 100%;
                }
                .rc-filler-row td {
                    height: 100%;
                    padding: 0 !important;
                    vertical-align: top;
                }
                .rc-filler-spacer {
                    display: block;
                    min-height: 280px;
                    height: 100%;
                }
                .rc-totals-row,
                .rc-amount-text-row {
                    height: auto !important;
                }
                .rc-totals-row td {
                    padding: 2px 6px !important;
                    line-height: 1.15 !important;
                    vertical-align: middle !important;
                    font-weight: bold;
                    height: auto !important;
                }
                .rc-totals-row td.rc-totals-label {
                    text-align: left;
                    white-space: nowrap;
                }
                .rc-totals-row td.rc-totals-value {
                    text-align: right;
                }
                .rc-totals-row td.rc-totals-vat-value {
                    border-bottom: 2px solid #000;
                }
                .rc-amount-text-row td {
                    padding: 5px 10px !important;
                    line-height: 1.35 !important;
                    font-weight: bold;
                }
                .rc-footer-box {
                    border: 2px solid #000;
                    border-radius: 8px;
                    padding: 10px 14px;
                    margin-top: 10px;
                    font-size: 10.5px;
                    line-height: 1.4;
                    flex-shrink: 0;
                }
                @media print {
                    .no-print, .action { display: none !important; }
                    html, body {
                        background: #fff !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        width: 100%;
                    }
                    @page {
                        size: A4 portrait;
                        margin: 8mm 10mm;
                    }
                    .receipt-form {
                        max-width: none;
                        width: 100%;
                        min-height: 281mm;
                        margin: 0;
                        padding: 0;
                        box-shadow: none;
                        font-size: 10.5px;
                    }
                    .rc-header-logo img { max-height: 88px; }
                    .rc-header-right { flex: 0 0 175px; max-width: 36%; }
                    .rc-filler-spacer { min-height: 340px; }
                    .rc-customer-box { padding: 7px 9px; }
                }
            </style>

            <div class="receipt-form">
                <!-- Header Block -->
                <div class="rc-header">
                    <div class="rc-header-logo">
                        <img src="{{ asset('upload/logo/favicon.png') }}" alt="Logo">
                    </div>
                    <div class="rc-header-company">
                        <div class="rc-co-name-th">{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จํากัด' }}</div>
                        <div class="rc-co-name-en">SECURITY ANUPOL INTERGROUP CO., LTD.</div>
                        <div class="rc-co-addr">{{ $settings['company_address'] ?? '137/2 หมู่ที่ 15 ตำบลเมืองเก่า อำเภอเมืองขอนแก่น จังหวัดขอนแก่น 40000' }}</div>
                        @php
                            $companyPhone = trim((string) ($settings['company_phone'] ?? '043042608'));
                        @endphp
                        @if ($companyPhone !== '')
                        <div class="rc-co-phone">โทร. {{ $companyPhone }}</div>
                        @endif
                        <div class="rc-co-addr-en">
                            137/2 Moo 15 Tambon Muang Kao, Amphur Muang, Khon Kaen, 40000
                            @if ($companyPhone !== '')
                                Tel. {{ $companyPhone }}
                            @endif
                        </div>
                    </div>
                    <div class="rc-header-right">
                        <div class="rc-doc-title">{{ __('ใบเสร็จรับเงิน / ใบกำกับภาษี') }}</div>
                        <div class="rc-badge">สำนักงานใหญ่</div>
                        <div class="rc-badge rc-tax-badge">เลขประจำตัวผู้เสียภาษี : {{ $settings['company_tax_id'] ?? '0105552128523' }}</div>
                    </div>
                </div>

                <!-- Customer Section -->
                <div class="rc-customer-block">
                    <div class="rc-customer-box">
                        <div class="rc-field-row">
                            <span class="rc-field-label">วันที่ ( Date )</span>
                            <span class="rc-field-value">{{ dateFormatThaiBuddhist($receipt->receipt_date) }}</span>
                        </div>
                        <div class="rc-field-row">
                            <span class="rc-field-label">ชื่อลูกค้า ( Cust.Name ) :</span>
                            <span class="rc-field-value rc-field-value--name">{{ $receipt->getDisplayCustomerName() }}</span>
                        </div>
                        <div class="rc-field-row">
                            <span class="rc-field-label">ที่อยู่ ( Add. ) :</span>
                            <span class="rc-field-value">{{ $receipt->getDisplayCustomerAddress() }}</span>
                        </div>
                        <div class="rc-field-row">
                            <span class="rc-field-label">เลขประจำตัวผู้เสียภาษี :</span>
                            <span class="rc-field-value">{{ $receipt->getDisplayCustomerTaxId() }}</span>
                        </div>
                    </div>
                    <div class="rc-book-boxes">
                        <div class="rc-book-box">
                            <span>เล่มที่</span>&nbsp;<span>{{ $receipt->book_no ?? '001' }}</span>
                        </div>
                        <div class="rc-book-box">
                            <span>เลขที่</span>&nbsp;<span>{{ $receipt->ref_no ?? 'R' . $receipt->receipt_prefix_id }}</span>
                        </div>
                    </div>
                </div>

                <!-- Items Table Section -->
                <div class="rc-items-section">
                <div class="rc-items-table-wrap">
                <table class="rc-items-table">
                    <thead>
                        <tr>
                            <th style="width: 7%;">ลำดับที่<br><span>No.</span></th>
                            <th style="width: 48%;">รายการ<br><span>Description</span></th>
                            <th style="width: 10%;">จำนวน<br><span>Unit</span></th>
                            <th style="width: 15%;">ราคา/หน่วย<br><span>Unit Price</span></th>
                            <th style="width: 20%;">จำนวนเงิน<br><span>Amount</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $printRowNo = 0; @endphp
                        @foreach ($receipt->items as $group)
                            @php
                                $children = $group->children;
                                $childCount = $children->count();
                            @endphp
                            @if ($childCount === 0)
                                @php $printRowNo++; @endphp
                                <tr>
                                    <td class="rc-col-num" style="text-align: center;">{{ $printRowNo }}</td>
                                    <td style="padding-left: 10px;">
                                        <span class="rc-desc-lines">
                                            @if ($group->is_deduction ?? false)
                                                <span style="font-weight: bold;">{{ __('รายการหัก') }}: </span>
                                            @elseif ($refText = $group->getInvoiceReferenceText())
                                                {{ $refText }}<br>
                                            @endif
                                            {{ $group->description }}
                                        </span>
                                    </td>
                                    <td class="rc-col-qty"></td>
                                    <td class="rc-col-price"></td>
                                    <td class="rc-col-amount"></td>
                                </tr>
                            @else
                                @foreach ($children as $childIdx => $child)
                                    @php
                                        $descLines = [];
                                        if ($childIdx === 0) {
                                            if ($group->is_deduction ?? false) {
                                                $descLines[] = __('รายการหัก') . ':';
                                            } elseif ($refText = $group->getInvoiceReferenceText()) {
                                                $descLines[] = $refText;
                                            }
                                            if (trim((string) ($group->description ?? '')) !== '') {
                                                $descLines[] = $group->description;
                                            }
                                        }
                                        $childText = trim(($child->is_deduction ? '(รายการหัก) ' : '') . (string) $child->description);
                                        if ($childText !== '') {
                                            $descLines[] = $childText;
                                        }
                                        if ($childIdx === $childCount - 1) {
                                            if (! empty($group->notes)) {
                                                $descLines[] = $group->notes;
                                            }
                                            if (! empty($group->notes_extra)) {
                                                $descLines[] = $group->notes_extra;
                                            }
                                        }
                                        $rowNumber = '';
                                        if ($childIdx === 0) {
                                            $printRowNo++;
                                            $rowNumber = (string) $printRowNo;
                                        }
                                    @endphp
                                    <tr>
                                        <td class="rc-col-num" style="text-align: center;">{{ $rowNumber }}</td>
                                        <td style="padding-left: 10px;">
                                            <span class="rc-desc-lines">{!! implode('<br>', array_map('e', $descLines)) !!}</span>
                                        </td>
                                        <td class="rc-col-qty" style="text-align: center;">
                                            {{ number_format($child->quantity, 0) == $child->quantity ? number_format($child->quantity, 0) : number_format($child->quantity, 2) }}
                                        </td>
                                        <td class="rc-col-price" style="text-align: right;">{{ number_format($child->unit_price, 2) }}</td>
                                        <td class="rc-col-amount" style="text-align: right;">@if($child->is_deduction)-@endif{{ number_format($child->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach

                        <!-- Empty space filler -->
                        <tr class="rc-filler-row">
                            <td><span class="rc-filler-spacer"></span></td>
                            <td><span class="rc-filler-spacer"></span></td>
                            <td><span class="rc-filler-spacer"></span></td>
                            <td><span class="rc-filler-spacer"></span></td>
                            <td><span class="rc-filler-spacer"></span></td>
                        </tr>

                        <!-- Totals Section -->
                        <tr class="rc-totals-row" style="border-top: 1.5px solid #000;">
                            <td colspan="2"></td>
                            <td colspan="2" class="rc-totals-label">รวม SUB TOTAL</td>
                            <td class="rc-totals-value">{{ number_format($totals['sub_total'], 2) }}</td>
                        </tr>
                        @if($rcVatIncl)
                        <tr class="rc-totals-row">
                            <td colspan="2"></td>
                            <td colspan="2" class="rc-totals-label">ภาษีมูลค่าเพิ่ม VAT ({{ number_format($totals['vat_rate'] * 100, 0) }}%)</td>
                            <td class="rc-totals-value rc-totals-vat-value">{{ number_format($totals['vat_amount'], 2) }}</td>
                        </tr>
                        @endif
                        <tr class="rc-totals-row">
                            <td colspan="2"></td>
                            <td colspan="2" class="rc-totals-label">จำนวนเงินทั้งสิ้น TOTAL AMOUNT</td>
                            <td class="rc-totals-value">{{ number_format($totals['total_amount'], 2) }}</td>
                        </tr>

                        <!-- Text Amount Section -->
                        <tr class="rc-amount-text-row" style="border-top: 2px solid #000;">
                            <td colspan="5">
                                (ตัวอักษร) {{ bahtText($totals['total_amount'], true) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
                </div>

                <!-- Bottom Footer Section -->
                <div class="rc-footer-box">
                    <div style="margin-bottom: 10px; display: flex; align-items: flex-end; flex-wrap: wrap;">
                        <span style="margin-right: 12px; font-weight: bold;">ชำระโดย</span>
                        <div style="display: flex; align-items: center; margin-right: 12px;">
                            <div style="width: 18px; height: 18px; border: 1px solid #000; border-radius: 50%; margin-right: 6px;"></div>
                            <span>เงินสด</span>
                        </div>
                        <div style="display: flex; align-items: center; margin-right: 12px;">
                            <div style="width: 18px; height: 18px; border: 1px solid #000; border-radius: 50%; margin-right: 6px;"></div>
                            <span>เช็คธนาคาร</span>
                        </div>
                        <span style="flex: 1; min-width: 80px; border-bottom: 1px dotted #000; margin-right: 8px;"></span>
                        <span style="margin-right: 8px;">สาขา</span>
                        <span style="flex: 1; min-width: 80px; border-bottom: 1px dotted #000;"></span>
                    </div>

                    <div style="margin-bottom: 12px; display: flex; align-items: flex-end; flex-wrap: wrap;">
                        <span style="margin-right: 5px;">เลขที่</span>
                        <span style="width: 130px; border-bottom: 1px dotted #000; margin-right: 10px;"></span>
                        <span style="margin-right: 5px;">จำนวนเงิน</span>
                        <span style="flex: 1; min-width: 100px; border-bottom: 1px dotted #000; margin-right: 10px;"></span>
                        <span style="margin-right: 16px;">บาท</span>
                        <span style="margin-right: 5px;">รับเงินวันที่</span>
                        <span style="width: 220px; border-bottom: 1px dotted #000; text-align: center; padding: 0 4px;">
                            @if($receipt->payment_received_date)
                                {{ dateFormatThaiBuddhist($receipt->payment_received_date) }}
                            @endif
                        </span>
                    </div>

                    <div style="margin-bottom: 12px; display: flex; justify-content: space-between; gap: 12px;">
                        <div style="display: flex; align-items: flex-end; width: 45%;">
                            <span style="font-weight: bold; white-space: nowrap;">ผู้รับเงิน</span>
                            <span style="position: relative; flex: 1; min-height: 32px; margin-left: 6px; border-bottom: 1px dotted #000;">
                                @if ($receipt->sign_recipient && \Illuminate\Support\Facades\Storage::disk('public')->exists($receipt->sign_recipient))
                                    <img src="{{ asset('storage/' . ltrim($receipt->sign_recipient, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                @endif
                            </span>
                        </div>
                        <div style="display: flex; align-items: flex-end; width: 45%;">
                            <span style="font-weight: bold; white-space: nowrap;">ผู้มีอำนาจลงนาม</span>
                            <span style="position: relative; flex: 1; min-height: 32px; margin-left: 6px; border-bottom: 1px dotted #000;">
                                @if ($receipt->sign_authorized_signatory && \Illuminate\Support\Facades\Storage::disk('public')->exists($receipt->sign_authorized_signatory))
                                    <img src="{{ asset('storage/' . ltrim($receipt->sign_authorized_signatory, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                @endif
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: flex-end;">
                        <span style="font-weight: bold; white-space: nowrap;">ลูกค้า</span>
                        <span style="position: relative; flex: 1; min-width: 200px; min-height: 32px; margin-left: 6px; border-bottom: 1px dotted #000;">
                            @if ($receipt->sign_customer && \Illuminate\Support\Facades\Storage::disk('public')->exists($receipt->sign_customer))
                                <img src="{{ asset('storage/' . ltrim($receipt->sign_customer, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                            @endif
                        </span>
                    </div>

                    @if ($receipt->attachment)
                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed #000;">
                        <span style="font-weight: bold; margin-right: 8px;">ไฟล์แนบ:</span>
                        <a href="{{ asset('storage/upload/receipt/' . $receipt->attachment) }}" target="_blank" style="color: #000; text-decoration: underline;">{{ $receipt->attachment }}</a>
                    </div>
                    @endif
                </div>

            </div>
        </div>
    </div>

    @if (\Auth::user()->can('edit receipt') && $receipt->isPending())
    <div class="modal fade" id="attachFileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('receipt.complete', encrypt($receipt->id)) }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="redirect_to" value="print">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบไฟล์') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if ($receipt->attachment)
                    <p class="text-muted small mb-2">{{ __('ไฟล์แนบปัจจุบัน') }}: {{ $receipt->attachment }}</p>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">{{ __('แนบไฟล์') }} <span class="text-danger">*</span></label>
                        <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small class="text-muted">{{ __('รองรับไฟล์ PDF, JPG, PNG สูงสุด 5MB') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-success">{{ __('แนบไฟล์') }}</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endsection
