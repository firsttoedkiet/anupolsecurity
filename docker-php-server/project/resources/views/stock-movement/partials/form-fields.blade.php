@php
    $movementModel = $movement ?? null;
    $defaultMovementAt = $movementModel
        ? $movementModel->created_at->timezone(config('app.timezone'))->format('Y-m-d\TH:i')
        : now()->timezone(config('app.timezone'))->format('Y-m-d\TH:i');
@endphp
<div class="row">
    <div class="form-group col-md-6">
        {{ Form::label('type', __('ประเภท'), ['class' => 'form-label']) }}
        {{ Form::select('type', array_map('__', \App\Models\StockMovement::manualTypes()), old('type', optional($movementModel)->type ?? 'receive'), ['class' => 'form-control form-select', 'id' => 'movement-type']) }}
    </div>
    <div class="form-group col-md-6" id="warehouse-filter-group" style="display: none;">
        {{ Form::label('filter_warehouse_id', __('กรองตามคลัง'), ['class' => 'form-label']) }}
        {{ Form::select('filter_warehouse_id', ['' => __('ทั้งหมด')] + ($warehouses ?? []), null, ['class' => 'form-control form-select', 'id' => 'filter-warehouse']) }}
    </div>
    <div class="form-group col-md-12">
        {{ Form::label('stock_item_id', __('อุปกรณ์'), ['class' => 'form-label']) }}
        <select name="stock_item_id" id="stock-item-id" class="form-control form-select" required>
            <option value="">{{ __('Select') }}</option>
            @foreach ($stockItems as $item)
                <option value="{{ $item->id }}" {{ (string) old('stock_item_id', optional($movementModel)->stock_item_id) === (string) $item->id ? 'selected' : '' }} data-warehouse-id="{{ $item->warehouse_id }}" data-condition="{{ $item->conditionKey() }}" data-quantity="{{ $item->quantity }}" data-warehouse-name="{{ $item->warehouse?->name ?? '' }}">
                    {{ $item->equipment_code }} - {{ $item->documentName() }} - {{ $item->warehouse?->name ?? '-' }} ({{ __('ยอด') }}: {{ $item->quantity }})
                </option>
            @endforeach
        </select>
        <small id="stock-quantity-hint" class="text-muted"></small>
    </div>
    <div class="form-group col-md-6" id="to-warehouse-group" style="display: none;">
        {{ Form::label('to_warehouse_id', __('คลังปลายทาง'), ['class' => 'form-label']) }}
        {{ Form::select('to_warehouse_id', ['' => __('Select')] + ($warehouses ?? []), old('to_warehouse_id', optional($movementModel)->to_warehouse_id), ['class' => 'form-control form-select']) }}
        <div class="form-check mt-2" id="downgrade-group">
            <input type="checkbox" class="form-check-input" name="downgrade_to_second_hand" id="downgrade-to-second-hand" value="1" @checked(old('downgrade_to_second_hand', $movementModel && !$movementModel->stockItem?->isSecondHand() && $movementModel->toStockItem?->isSecondHand()))>
            <label class="form-check-label" for="downgrade-to-second-hand">{{ __('โอนปรับสภาพเป็นมือสอง') }}</label>
        </div>
    </div>
    <div class="form-group col-md-6">
        {{ Form::label('quantity', __('จำนวน'), ['class' => 'form-label']) }}
        {{ Form::number('quantity', old('quantity', optional($movementModel)->quantity ?? 1), ['class' => 'form-control', 'min' => 1, 'required' => true]) }}
    </div>
    <div class="form-group col-md-6">
        {{ Form::label('movement_created_at', __('Date Time'), ['class' => 'form-label']) }}
        <input type="datetime-local"
            name="movement_created_at"
            id="movement-created-at"
            class="form-control"
            step="60"
            value="{{ old('movement_created_at', $defaultMovementAt) }}">
    </div>
    <div class="form-group col-md-6" id="sale-price-group" style="display: none;">
        {{ Form::label('unit_sale_price', __('ราคาขายต่อหน่วย'), ['class' => 'form-label']) }}
        {{ Form::number('unit_sale_price', old('unit_sale_price', optional($movementModel)->unit_sale_price), ['data-money-input' => '', 'class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
    </div>
    <div class="form-group col-md-6" id="counterparty-group" style="display: none;">
        {{ Form::label('counterparty_name', __('ผู้ซื้อ / ผู้รับไป'), ['class' => 'form-label']) }}
        {{ Form::text('counterparty_name', old('counterparty_name', optional($movementModel)->counterparty_name), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="form-group col-md-12">
        <label for="note" class="form-label" id="movement-note-label" data-default="{{ __('หมายเหตุ') }}" data-dispose="{{ __('เหตุผลการตัดจำหน่าย') }}">{{ __('หมายเหตุ') }}</label>
        {{ Form::textarea('note', old('note', optional($movementModel)->note), ['id' => 'note', 'class' => 'form-control', 'rows' => 2]) }}
    </div>
</div>
