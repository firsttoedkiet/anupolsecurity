{{ Form::model($stockItem, ['route' => ['stock.update', encrypt($stockItem->id)], 'method' => 'PUT', 'enctype' => 'multipart/form-data', 'data-category-show-size' => json_encode($categoryShowSize ?? [])]) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6">
            {{ Form::label('equipment_code', __('รหัสอุปกรณ์'), ['class' => 'form-label']) }}
            {{ Form::text('equipment_code', null, ['class' => 'form-control', 'readonly' => true]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('name', __('ชื่ออุปกรณ์'), ['class' => 'form-label']) }}
            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('Enter name')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('category_id', __('หมวดหมู่'), ['class' => 'form-label']) }}
            {{ Form::select('category_id', $categories ?? [], null, ['class' => 'form-control form-select stock-category']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('type', __('ประเภท'), ['class' => 'form-label']) }}
            {{ Form::select('type', \App\Models\StockItem::$types, null, ['class' => 'form-control form-select']) }}
        </div>
        <div class="form-group col-md-6 stock-size-group" style="display: none;">
            {{ Form::label('size', __('ขนาด'), ['class' => 'form-label']) }}
            {{ Form::text('size', null, ['class' => 'form-control', 'placeholder' => __('เช่น S, M, L, 36, 38')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('warehouse_id', __('คลัง'), ['class' => 'form-label']) }}
            {{ Form::select('warehouse_id', $warehouses ?? [], null, ['class' => 'form-control form-select', 'placeholder' => __('Select')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('brand_model', __('ยี่ห้อ / รุ่น'), ['class' => 'form-label']) }}
            {{ Form::text('brand_model', null, ['class' => 'form-control', 'placeholder' => __('Enter brand/model')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('quantity', __('จำนวน'), ['class' => 'form-label']) }}
            {{ Form::number('quantity', null, ['class' => 'form-control', 'min' => 0]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('unit_price', __('ราคาต่อหน่วย'), ['class' => 'form-label']) }}
            {{ Form::number('unit_price', null, ['class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('selling_price', __('ราคาขาย'), ['class' => 'form-label']) }}
            {{ Form::number('selling_price', null, ['class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('description', __('รายละเอียด'), ['class' => 'form-label']) }}
            {{ Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter description')]) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('image', __('รูปภาพ'), ['class' => 'form-label']) }}
            @if ($stockItem->image)
                <div class="mb-2">
                    <img src="{{ Storage::url('upload/stock/' . $stockItem->image) }}" alt="{{ $stockItem->name }}" class="img-thumbnail" style="max-height: 80px;">
                </div>
            @endif
            {{ Form::file('image', ['class' => 'form-control', 'accept' => 'image/*']) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
