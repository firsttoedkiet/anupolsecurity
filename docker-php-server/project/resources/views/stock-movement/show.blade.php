@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดการเคลื่อนไหวสินค้า') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock-movement.index') }}">{{ __('การเคลื่อนไหวสินค้า') }}</a>
        </li>
        <li class="breadcrumb-item active">#{{ $movement->id }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="mb-0">{{ __('รายละเอียดการเคลื่อนไหวสินค้า') }} #{{ $movement->id }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2 flex-wrap">
                            <a href="{{ route('stock-movement.index') }}" class="btn btn-light">{{ __('กลับ') }}</a>
                            @if (\Auth::user()->can('manage stock movement') && $movement->is_standalone_manual)
                                <a href="{{ route('stock-movement.edit', $movement->id) }}" class="btn btn-secondary">{{ __('แก้ไข') }}</a>
                                {{ Form::open(['route' => ['stock-movement.destroy', $movement->id], 'method' => 'delete', 'class' => 'd-inline', 'onsubmit' => "return confirm(" . json_encode(__('ยืนยันการลบรายการนี้?')) . ");"]) }}
                                @csrf
                                <button type="submit" class="btn btn-outline-danger">{{ __('ลบ') }}</button>
                                {{ Form::close() }}
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('วันที่') }}</dt>
                        <dd class="col-sm-9">{{ btDate($movement->created_at, 'd/m/Y H:i') }}</dd>

                        <dt class="col-sm-3">{{ __('ประเภท') }}</dt>
                        <dd class="col-sm-9">
                            @if ($movement->type === 'receive')
                                <span class="badge bg-success">{{ __(\App\Models\StockMovement::$types[$movement->type] ?? $movement->type) }}</span>
                            @elseif ($movement->type === 'issue')
                                <span class="badge bg-warning">{{ __(\App\Models\StockMovement::$types[$movement->type] ?? $movement->type) }}</span>
                            @else
                                <span class="badge bg-info">{{ __(\App\Models\StockMovement::$types[$movement->type] ?? $movement->type) }}</span>
                            @endif
                        </dd>

                        <dt class="col-sm-3">{{ __('อุปกรณ์') }}</dt>
                        <dd class="col-sm-9">{{ $movement->stockItem?->equipment_code }} — {{ $movement->stockItem?->name }}@if ($movement->stockItem?->size) ({{ $movement->stockItem->size }}) @endif</dd>

                        <dt class="col-sm-3">{{ __('คลังต้นทาง') }}</dt>
                        <dd class="col-sm-9">{{ $movement->stockItem?->warehouse?->name ?? '-' }}</dd>

                        <dt class="col-sm-3">{{ __('คลังปลายทาง') }}</dt>
                        <dd class="col-sm-9">{{ $movement->toWarehouse?->name ?? '-' }}</dd>

                        <dt class="col-sm-3">{{ __('จำนวน') }}</dt>
                        <dd class="col-sm-9">{{ number_format($movement->quantity) }}</dd>

                        <dt class="col-sm-3">{{ __('หมายเหตุ / อ้างอิง') }}</dt>
                        <dd class="col-sm-9">{{ $movement->note ?: ($movement->reference ?: '—') }}</dd>

                        <dt class="col-sm-3">{{ __('ผู้บันทึก') }}</dt>
                        <dd class="col-sm-9">{{ $movement->creator?->name ?? '—' }}</dd>

                        @if (!$movement->is_standalone_manual)
                            <dt class="col-sm-3">{{ __('เอกสารที่เกี่ยวข้อง') }}</dt>
                            <dd class="col-sm-9">
                                @if ($movement->goods_receipt_id)
                                    <a href="{{ route('goods-receipt.show', encrypt($movement->goods_receipt_id)) }}">{{ __('ใบรับสินค้า') }}</a>
                                @elseif ($movement->stock_requisition_id)
                                    <a href="{{ route('stock-requisition.show', encrypt($movement->stock_requisition_id)) }}">{{ __('ใบเบิกพัสดุ') }}</a>
                                @endif
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
