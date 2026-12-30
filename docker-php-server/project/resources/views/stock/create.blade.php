{{ Form::open(['url' => 'stock', 'method' => 'post', 'enctype' => 'multipart/form-data', 'data-category-show-size' => json_encode($categoryShowSize ?? [])]) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-12">
            {{ Form::label('name', __('ชื่ออุปกรณ์'), ['class' => 'form-label']) }}
            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('Enter name')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('category_id', __('หมวดหมู่'), ['class' => 'form-label']) }}
            {{ Form::select('category_id', $categories ?? [], null, ['class' => 'form-control form-select stock-category basic-select', 'placeholder' => __('Select')]) }}
            @include('stock.partials.quick-category')
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('type', __('ประเภท'), ['class' => 'form-label']) }}
            {{ Form::select('type', array_map('__', \App\Models\StockItem::$types), 'reusable', ['class' => 'form-control form-select basic-select']) }}
        </div>
        <div class="form-group col-md-6 stock-size-group" style="display: none;">
            {{ Form::label('size', __('ขนาด'), ['class' => 'form-label']) }}
            {{ Form::text('size', null, ['class' => 'form-control', 'placeholder' => __('เช่น S, M, L, 36, 38')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('warehouse_id', __('คลัง'), ['class' => 'form-label']) }}
            {{ Form::select('warehouse_id', $warehouses ?? [], null, ['class' => 'form-control form-select basic-select', 'placeholder' => __('Select')]) }}
        </div>
        @include('stock.partials.condition-field', ['selected' => 'new'])
        <div class="form-group col-md-6">
            {{ Form::label('equipment_scope', __('ใช้เบิกในใบประเภท'), ['class' => 'form-label']) }}
            {{ Form::select('equipment_scope', ['' => __('ตามหมวดหมู่')] + array_map('__', \App\Models\StockCategory::$equipmentScopes), null, ['class' => 'form-control form-select']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('item_group_code', __('รหัสกลุ่มสินค้า (รุ่นเดียวกันหลายไซซ์)'), ['class' => 'form-label']) }}
            {{ Form::text('item_group_code', null, ['class' => 'form-control', 'maxlength' => 100, 'placeholder' => 'GRP-0001']) }}
            <div class="form-text">{{ __('ใส่รหัสเดียวกันทุกไซซ์ เพื่อรวมเป็นการ์ดเดียวในหน้าเบิกบนมือถือ') }}</div>
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('brand_model', __('ยี่ห้อ / รุ่น'), ['class' => 'form-label']) }}
            {{ Form::text('brand_model', null, ['class' => 'form-control', 'placeholder' => __('Enter brand/model')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('quantity', __('จำนวน'), ['class' => 'form-label']) }}
            {{ Form::number('quantity', 0, ['class' => 'form-control', 'min' => 0]) }}
            <div class="form-text">{{ __('ระบบบันทึกเป็นรายการรับเข้ายอดตั้งต้นให้') }}</div>
        </div>
        @if ($canViewCost ?? false)
            <div class="form-group col-md-6">
                {{ Form::label('unit_price', __('ราคาต้นทุนต่อหน่วย'), ['class' => 'form-label']) }}
                {{ Form::number('unit_price', 0, ['data-money-input' => '', 'class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
            </div>
        @endif
        <div class="form-group col-md-6">
            {{ Form::label('selling_price', __('ราคาขาย'), ['class' => 'form-label']) }}
            {{ Form::number('selling_price', 0, ['data-money-input' => '', 'class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('guard_deduct_price', __('ราคาหักค่าชุดพนักงาน'), ['class' => 'form-label']) }}
            {{ Form::number('guard_deduct_price', 0, ['data-money-input' => '', 'class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('min_stock', __('จำนวนขั้นต่ำ (Min Stock)'), ['class' => 'form-label']) }}
            {{ Form::number('min_stock', 0, ['class' => 'form-control', 'min' => 0]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('pre_reorder_qty', __('จุดแจ้งเตือนล่วงหน้า (Pre-Reorder)'), ['class' => 'form-label']) }}
            {{ Form::number('pre_reorder_qty', 0, ['class' => 'form-control', 'min' => 0]) }}
            <div class="form-text">{{ __('เช่น จุดสั่งซื้อ 5 ชิ้น ตั้งเตือนล่วงหน้าที่ 10 ชิ้น ใส่ 0 ถ้าไม่ใช้') }}</div>
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('description', __('รายละเอียด'), ['class' => 'form-label']) }}
            {{ Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter description')]) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('image', __('รูปภาพ'), ['class' => 'form-label']) }}
            {{ Form::file('image', ['class' => 'form-control', 'accept' => 'image/*']) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
