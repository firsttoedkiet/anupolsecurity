{{Form::open(array('route'=>array('guard.training.store',$id),'method'=>'post'))}}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-12 col-lg-12">
            {{Form::label('title',__('Title'),array('class'=>'form-label')) }}
            {{Form::text('title', null,array('class'=>'form-control','placeholder'=>__('Enter title'), 'required' => 'required'))}}
        </div>
        <div class="form-group col-md-12 col-lg-12">
            {{Form::label('start_date',__('Start Date'),array('class'=>'form-label')) }}
            {{Form::date('start_date',null,array('class'=>'form-control', 'required' => 'required'))}}
        </div>
        <div class="form-group col-md-12 col-lg-12">
            {{Form::label('end_date',__('End Date'),array('class'=>'form-label')) }}
            {{Form::date('end_date',null,array('class'=>'form-control', 'required' => 'required'))}}
        </div>
        <div class="form-group col-md-12 col-lg-12">
            {{ Form::label('status', __('Status'), array('class' => 'form-label')) }}
            {!! Form::select('status', $trainingStatus, null, array('class' => 'form-control  basic-select hidesearch', 'required' => 'required')) !!}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{Form::submit(__('Create'),array('class'=>'btn btn-secondary ml-10'))}}
</div>
{{Form::close()}}

