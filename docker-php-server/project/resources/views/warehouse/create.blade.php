{{ Form::open(['url' => 'warehouse', 'method' => 'post']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6">
            {{ Form::label('name', __('ชื่อคลัง'), ['class' => 'form-label']) }}
            {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('เช่น HQ, Site A')]) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('code', __('รหัสคลัง'), ['class' => 'form-label']) }}
            {{ Form::text('code', null, ['class' => 'form-control', 'placeholder' => __('เว้นว่างให้สร้างอัตโนมัติ')]) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('type', __('ประเภทคลัง'), ['class' => 'form-label']) }}
            {{ Form::select('type', array_map('__', \App\Models\Warehouse::$types), 'center', ['class' => 'form-control form-select']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('stock_condition', __('สภาพสินค้าในคลัง'), ['class' => 'form-label']) }}
            {{ Form::select('stock_condition', array_map('__', array_diff_key(\App\Models\Warehouse::$stockConditions, ['mixed' => true])), 'new', ['class' => 'form-control form-select']) }}
        </div>
        <div class="form-group col-md-12">
            {{ Form::label('address', __('ที่อยู่'), ['class' => 'form-label']) }}
            {{ Form::textarea('address', null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('Enter address')]) }}
        </div>
        <div class="form-group col-md-12">
            <div class="form-check form-switch">
                {{ Form::checkbox('is_active', 1, true, ['class' => 'form-check-input']) }}
                {{ Form::label('is_active', __('Active'), ['class' => 'form-check-label']) }}
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
