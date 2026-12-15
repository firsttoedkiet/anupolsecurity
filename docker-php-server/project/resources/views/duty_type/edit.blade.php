{{ Form::model($DutyTimeType, ['route' => ['duty-type.update', encrypt($DutyTimeType->id)], 'method' => 'PUT']) }}

<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{Form::label('type',__('Name'),array('class'=>'form-label'))}}
            {{Form::text('type',null,array('class'=>'form-control','placeholder'=>__('Enter name')))}}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{Form::submit(__('Update'),array('class'=>'btn btn-secondary btn-rounded'))}}
</div>
{{ Form::close() }}

