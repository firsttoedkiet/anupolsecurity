@extends('layouts.app')

@section('page-title')
    {{ __('ใบเบิกเครื่องแบบและอุปกรณ์') }} - {{ $req->requisition_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock-requisition.index') }}">{{ __('ใบเบิก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@php
    $sigSrc = function (?string $path) {
        if ($path === null || $path === '') {
            return null;
        }
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }

        return asset('storage/' . ltrim($path, '/'));
    };
@endphp

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "stock-requisition-" . ($req->requisition_no ?? "doc") }}';
        var styles = document.getElementById('sr-print-styles').textContent;
        var content = document.getElementById('sr-print-content').innerHTML;
        var printWindow = window.open('', '_blank');

        if (!printWindow) {
            alert('{{ __("Please allow pop-ups to print this document.") }}');
            return;
        }

        printWindow.document.open();
        printWindow.document.write('<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><title>' + fileName + '</title>');
        printWindow.document.write('<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap">');
        printWindow.document.write('<style>' + styles + '</style></head><body>');
        printWindow.document.write(content);
        printWindow.document.write('</body></html>');
        printWindow.document.close();

        printWindow.onload = function() {
            printWindow.focus();
            printWindow.print();
            printWindow.close();
        };
    });
</script>
@endpush

@section('content')
    <style id="sr-print-styles">
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        html, body {
            width: 100%;
            margin: 0;
            padding: 0;
            font-family: "Sarabun", "TH Sarabun New", Tahoma, sans-serif;
            color: #000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sr-page {
            width: 100%;
        }
        .sr-paper {
            font-size: 11px;
            line-height: 1.45;
            width: 100%;
        }
        .sr-title {
            text-align: center;
            text-decoration: underline;
            font-weight: 700;
            font-size: 15px;
            margin: 0 0 12px;
        }
        .sr-row {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            margin-bottom: 5px;
            gap: 2px 6px;
        }
        .sr-label {
            white-space: nowrap;
            font-weight: 400;
            font-size: 11px;
        }
        .sr-value {
            border-bottom: 1px dotted #000;
            padding: 0 4px;
            font-weight: 600;
            font-size: 11px;
            min-width: 48px;
        }
        .sr-value.flex-grow { flex: 1 1 120px; }
        .sr-value.w-sm { width: 90px; flex: 0 0 auto; }
        .sr-value.w-md { width: 160px; flex: 0 0 auto; }
        .sr-items-table {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border: 1px solid #000;
            font-size: 10px;
            margin-top: 8px;
        }
        .sr-signature-table {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border: 1px solid #000;
            font-size: 10px;
            margin-top: 28px;
        }
        .sr-items-table th,
        .sr-items-table td,
        .sr-signature-table th,
        .sr-signature-table td {
            border: 1px solid #000;
            padding: 3px 4px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }
        .sr-items-table thead th,
        .sr-signature-table thead th {
            font-weight: 700;
            text-align: center;
            background: #fff;
            color: #000;
        }
        .sr-items-table tfoot th {
            font-weight: 700;
            text-align: center;
        }
        .sr-text-center { text-align: center; }
        .sr-signature-img {
            display: block;
            max-height: 48px;
            max-width: 100%;
            margin: 0 auto;
        }
        .sr-signature-cell {
            height: 56px;
            vertical-align: middle;
            text-align: center;
        }
        .sr-name-cell {
            height: 26px;
            text-align: center;
            font-weight: 600;
            font-size: 10px;
            vertical-align: middle;
        }
        .sr-date-cell {
            height: 22px;
            text-align: center;
            font-size: 10px;
            padding: 2px 4px !important;
            vertical-align: middle;
        }

        /* หัวกระดาษ */
        .print-header {
            display: flex !important;
            flex-direction: row !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
            flex-wrap: nowrap !important;
            width: 100%;
            margin-bottom: 8px !important;
            padding-bottom: 8px !important;
            border-bottom: 2px solid #000 !important;
        }
        .print-header > .col-auto:first-child {
            flex: 0 0 auto;
            padding-right: 14px;
        }
        .print-header > .col {
            flex: 1 1 auto;
            min-width: 0;
            padding-left: 12px !important;
            padding-right: 10px;
        }
        .print-header > .col-auto.text-end {
            flex: 0 0 auto;
            text-align: right;
            margin-left: auto;
        }
        .print-header h5 {
            margin: 0 0 2px;
            font-size: 13px;
            font-weight: 700;
            color: #000;
        }
        .print-header h6 {
            margin: 0 0 4px;
            font-size: 11px;
            font-weight: 700;
            color: #000;
            text-transform: uppercase;
        }
        .print-header img { display: block; height: auto; }
    </style>

    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('stock-requisition.show', encrypt($req->id)) }}" class="avtar avtar-s btn-link-secondary"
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

        <div class="col-sm-12" id="sr-print-content">
            <div class="sr-page">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
            ])

            <div class="sr-paper">
                <h3 class="sr-title">{{ __('แบบฟอร์มใบเบิกเครื่องแบบและอุปกรณ์รักษาความปลอดภัย') }}</h3>

                <div class="sr-row">
                    <span class="sr-label">{{ __('ชื่อผู้เบิก') }}</span>
                    <span class="sr-value flex-grow">{{ $req->requester_name ?? $req->requester?->name }}</span>
                    <span class="sr-label">{{ __('ตำแหน่ง') }}</span>
                    <span class="sr-value w-md">{{ $req->requester_position ?? '-' }}</span>
                    <span class="sr-label">{{ __('สังกัด') }}</span>
                    <span class="sr-value flex-grow">{{ $req->requester_affiliation ?? '-' }}</span>
                </div>

                <div class="sr-row">
                    <span class="sr-label">{{ __('วันเบิก') }}</span>
                    <span class="sr-value w-sm">{{ ($req->requisition_date ?? $req->created_at)->format('d/m/Y') }}</span>
                    <span class="sr-label">{{ __('เลขที่') }}</span>
                    <span class="sr-value w-md">{{ $req->requisition_no }}</span>
                </div>

                <div class="sr-row">
                    <span class="sr-label">{{ __('วัตถุประสงค์การใช้งาน') }}</span>
                    <span class="sr-value flex-grow">
                        {{ \App\Models\StockRequisition::$purposes[$req->purpose] ?? $req->purpose }}
                        @if($req->purpose === 'other') ({{ $req->purpose_other }}) @endif
                    </span>
                </div>

                <div class="sr-row">
                    <span class="sr-label">{{ __('คลังที่เบิก') }}</span>
                    <span class="sr-value flex-grow">{{ $req->warehouse?->name ?? '-' }}</span>
                </div>

                <table class="sr-items-table">
                    <colgroup>
                        <col style="width:5%">
                        <col style="width:12%">
                        <col style="width:28%">
                        <col style="width:8%">
                        <col style="width:8%">
                        <col style="width:11%">
                        <col style="width:11%">
                        <col style="width:17%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>{{ __('ลำดับ') }}</th>
                            <th>{{ __('รหัสวัสดุ') }}</th>
                            <th>{{ __('รายการ') }}</th>
                            <th>{{ __('จำนวน') }}</th>
                            <th>{{ __('หน่วย') }}</th>
                            <th>{{ __('ราคาขาย') }}</th>
                            <th>{{ __('รวมเงิน') }}</th>
                            <th>{{ __('หมายเหตุ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($req->items as $idx => $i)
                            <tr>
                                <td class="sr-text-center">{{ $idx + 1 }}</td>
                                <td>{{ $i->stockItem?->equipment_code }}</td>
                                <td>{{ $i->stockItem?->name }} @if($i->stockItem?->size)({{ $i->stockItem->size }})@endif</td>
                                <td class="sr-text-center">{{ number_format($i->quantity) }}</td>
                                <td class="sr-text-center">{{ $i->unit ?? 'ชิ้น' }}</td>
                                <td class="sr-text-center">{{ number_format($i->unit_price, 2) }}</td>
                                <td class="sr-text-center">{{ number_format($i->quantity * $i->unit_price, 2) }}</td>
                                <td>{{ $i->remark ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6">{{ __('รวมทั้งสิ้น') }}</th>
                            <th class="sr-text-center">{{ number_format($req->total_amount, 2) }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>

                <table class="sr-signature-table">
                    <colgroup>
                        <col style="width:20%">
                        <col style="width:20%">
                        <col style="width:20%">
                        <col style="width:20%">
                        <col style="width:20%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>{{ __('ผู้ขอเบิก') }}</th>
                            <th>{{ __('ผู้อนุมัติเบิก') }}</th>
                            <th>{{ __('ผู้อนุมัติจ่าย') }}</th>
                            <th>{{ __('ผู้รับพัสดุ') }}</th>
                            <th>{{ __('ผู้ลงบันทึก') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="sr-signature-cell">
                                @if ($src = $sigSrc($req->requester_signature))
                                    <img src="{{ $src }}" alt="" class="sr-signature-img">
                                @endif
                            </td>
                            <td class="sr-signature-cell">
                                @if ($src = $sigSrc($req->approver_issue_signature))
                                    <img src="{{ $src }}" alt="" class="sr-signature-img">
                                @endif
                            </td>
                            <td class="sr-signature-cell">
                                @if ($src = $sigSrc($req->approver_disburse_signature))
                                    <img src="{{ $src }}" alt="" class="sr-signature-img">
                                @endif
                            </td>
                            <td class="sr-signature-cell">
                                @if ($src = $sigSrc($req->material_receiver_signature))
                                    <img src="{{ $src }}" alt="" class="sr-signature-img">
                                @endif
                            </td>
                            <td class="sr-signature-cell">
                                @if ($src = $sigSrc($req->recorder_signature))
                                    <img src="{{ $src }}" alt="" class="sr-signature-img">
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="sr-name-cell">{{ $req->requester_name ?? $req->requester?->name ?? '' }}</td>
                            <td class="sr-name-cell">&nbsp;</td>
                            <td class="sr-name-cell">&nbsp;</td>
                            <td class="sr-name-cell">&nbsp;</td>
                            <td class="sr-name-cell">&nbsp;</td>
                        </tr>
                        <tr>
                            <td class="sr-date-cell">วันที่....................</td>
                            <td class="sr-date-cell">วันที่....................</td>
                            <td class="sr-date-cell">วันที่....................</td>
                            <td class="sr-date-cell">วันที่....................</td>
                            <td class="sr-date-cell">วันที่....................</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            </div>
        </div>
    </div>
@endsection
