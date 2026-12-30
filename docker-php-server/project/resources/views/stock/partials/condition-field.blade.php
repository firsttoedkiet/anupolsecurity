<div class="form-group col-md-6">
    {{ Form::label('item_condition', __('สภาพสินค้า'), ['class' => 'form-label']) }}
    <select name="item_condition" id="item_condition" class="form-control form-select js-item-condition" data-warehouse-conditions='@json($warehouseConditions ?? [])'>
        @foreach (\App\Models\StockItem::$conditions as $conditionKey => $conditionLabel)
            <option value="{{ $conditionKey }}" @selected(($selected ?? 'new') === $conditionKey)>{{ __($conditionLabel) }}</option>
        @endforeach
    </select>
    <div class="form-text">{{ __('ถ้าเลือกคลังมือหนึ่งหรือมือสอง ระบบกำหนดให้ตามคลัง') }}</div>
</div>
