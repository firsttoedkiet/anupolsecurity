{{ Form::model($category, ['route' => ['stock-category.update', encrypt($category->id)], 'method' => 'PUT']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6">
            {{ Form::label('name', __('ชื่อ'), ['class' => 'form-label']) }}
            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('Enter name')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('name_en', __('Name (EN)'), ['class' => 'form-label']) }}
            {{ Form::text('name_en', null, ['class' => 'form-control', 'placeholder' => __('Optional')]) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('description', __('รายละเอียด'), ['class' => 'form-label']) }}
            {{ Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('เช่น กระบอง, สเปรย์พริกไทย')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('equipment_scope', __('ใช้เบิกในใบประเภท'), ['class' => 'form-label']) }}
            {{ Form::select('equipment_scope', array_map('__', \App\Models\StockCategory::$equipmentScopes), null, ['class' => 'form-control form-select']) }}
            <div class="form-text">{{ __('รปภ. เบิกผ่านมือถือได้เฉพาะอุปกรณ์ประจำตัว') }}</div>
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('sort_order', __('เรียงลำดับ'), ['class' => 'form-label']) }}
            {{ Form::number('sort_order', null, ['class' => 'form-control', 'min' => 0]) }}
        </div>
        <div class="form-group col-md-6">
            <div class="form-label">&nbsp;</div>
            <div class="form-check form-switch mt-2">
                {{ Form::checkbox('show_size', 1, $category->show_size ?? false, ['class' => 'form-check-input']) }}
                {{ Form::label('show_size', __('แสดงฟิลด์ Size (สำหรับยูนิฟอร์ม)'), ['class' => 'form-check-label']) }}
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
