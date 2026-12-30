@extends('layouts.app')
@section('page-title')
    {{ __('พิมพ์สติ๊กเกอร์ QR Code สินค้า') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock.index') }}">{{ __('ข้อมูลอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์ QR Code') }}</li>
    </ul>
@endsection

@section('content')
    <link rel="stylesheet" href="{{ asset('css/anupol-document-standard.css') }}?v={{ @filemtime(public_path('css/anupol-document-standard.css')) }}">
    <style>
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 12px;
        }
        .qr-sticker {
            border: 1px dashed #666;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
            background: #fff;
            break-inside: avoid;
        }
        .qr-sticker svg {
            width: 120px;
            height: 120px;
            margin: 0 auto 6px;
            display: block;
        }
        @media print {
            .d-print-none,
            .pc-header,
            .pc-sidebar,
            .page-header,
            .pc-footer,
            header,
            nav,
            footer { display: none !important; }
            body,
            .pc-container,
            .pc-content {
                margin: 0 !important;
                padding: 0 !important;
                top: 0 !important;
                left: 0 !important;
                background: #fff !important;
            }
            .qr-grid { grid-template-columns: repeat(4, 1fr); gap: 8px; }
            .qr-sticker { border: 1px solid #000; }
        }
    </style>

    <div class="row mb-3 d-print-none">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <form method="GET" action="{{ route('stock.barcodes.print') }}" class="wh-filter-form">
                        <div class="wh-select-wrap" style="--wh-select-w: 220px;">
                            <select name="warehouse_id" class="form-select form-select-sm basic-select">
                                <option value="">{{ __('ทุกคลัง') }}</option>
                                @foreach ($warehouses ?? [] as $wid => $wname)
                                    <option value="{{ $wid }}" {{ (int) ($warehouseId ?? 0) === (int) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-sm btn-secondary text-nowrap">{{ __('กรองข้อมูล') }}</button>
                    </form>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-primary text-nowrap">
                        <i class="ti ti-printer align-text-bottom"></i>
                        {{ __('พิมพ์สติ๊กเกอร์') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="qr-grid">
        @forelse ($labels as $label)
            <div class="qr-sticker wh-qr-sticker">
                {!! $label['svg'] !!}
                <div class="fw-bold small">{{ $label['code'] }}</div>
                <div class="anupol-doc small text-truncate" style="font-size: 14pt; line-height: 1.1;">{{ $label['item']->name }}</div>
                @if ($label['item']->size)
                    <div class="text-muted" style="font-size: 11px;">{{ __('ขนาด') }}: {{ $label['item']->size }}</div>
                @endif
            </div>
        @empty
            <div class="text-muted py-4">{{ __('ไม่พบรายการสินค้า') }}</div>
        @endforelse
    </div>
@endsection
