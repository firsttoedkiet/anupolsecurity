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

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
    @include('partials.standard-print-styles')
    <style>
        .sr-page {
            width: 100%;
        }
        .sr-paper {
            font-size: 14pt;
            line-height: 1.25;
            width: 100%;
        }
        .sr-title {
            text-align: center;
            text-decoration: underline;
            font-weight: 700;
            font-size: 20pt;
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
            font-size: 14pt;
        }
        .sr-value {
            border-bottom: 1px dotted #000;
            padding: 0 4px;
            font-weight: 600;
            font-size: 14pt;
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
            font-size: 14pt;
            margin-top: 8px;
        }
        .sr-items-table th,
        .sr-items-table td{
            border: 1px solid #000;
            padding: 3px 4px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }
        .sr-items-table thead th{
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
    </style>

    <div class="row" id="document-print" data-filename="{{ (!empty($withDeliveryNote) ? 'delivery-note-' : 'stock-requisition-') . ($req->requisition_no ?? 'doc') }}">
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

        <div class="col-sm-12 anupol-doc">
            @if (!empty($withDeliveryNote))
                @include('stock-requisition.partials.delivery-note-sheet')
            @endif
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
                    <span class="sr-value w-sm">{{ btDate($req->requisition_date ?? $req->created_at, 'd/m/Y') }}</span>
                    <span class="sr-label">{{ __('เลขที่') }}</span>
                    <span class="sr-value w-md">{{ $req->requisition_no }}</span>
                </div>

                <div class="sr-row">
                    <span class="sr-label">{{ __('วัตถุประสงค์การใช้งาน') }}</span>
                    <span class="sr-value flex-grow">
                        {{ __(\App\Models\StockRequisition::$purposes[$req->purpose] ?? $req->purpose) }}
                        @if($req->purpose === 'other') ({{ $req->purpose_other }}) @endif
                    </span>
                </div>

                <div class="sr-row">
                    <span class="sr-label">{{ __('คลังที่เบิก') }}</span>
                    <span class="sr-value flex-grow">{{ $req->warehouse?->name ?? '-' }}</span>
                </div>

                <table class="sr-items-table">
                    <colgroup>
                        <col style="width:7%">
                        <col style="width:12%">
                        <col style="width:26%">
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
                                <td class="sr-text-center">{{ $i->unit ?? __('ชิ้น') }}</td>
                                <td class="anupol-doc-num">{{ number_format($i->unit_price, 2) }}</td>
                                <td class="anupol-doc-num">{{ number_format($i->quantity * $i->unit_price, 2) }}</td>
                                <td>{{ $i->remark ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6">{{ __('รวมทั้งสิ้น') }}</th>
                            <th class="anupol-doc-num">{{ number_format($req->total_amount, 2) }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>

                @include('stock-requisition.partials.signature-table', ['signers' => app(\App\Services\Warehouse\RequisitionSigners::class)->for($req)])
                @include('stock-requisition.partials.approval-notes')
            </div>
            </div>
        </div>
    </div>
@endsection
