{{Form::open(array('route'=>array('guard.availability.store',$id),'method'=>'post'))}}
<div class="modal-body">
    @foreach($days as $key=>$day)
        <div class="row">
            <div class="form-group col-md-4 col-lg-4">
                {{Form::label('day',__('Day'),array('class'=>'form-label')) }}
                {{Form::text('availability['.$key.'][day]', $day,array('class'=>'form-control','placeholder'=>__('Enter day'),'disabled'))}}
            </div>
            <div class="form-group col-md-4 col-lg-4">
                {{Form::label('start_time',__('Start Time'),array('class'=>'form-label')) }}
                {{Form::time('availability['.$key.'][start_time]',(!empty($availability) && isset($availability[$day])) ? $availability[$day]['start_time'] : null,array('class'=>'form-control'))}}
            </div>
            <div class="form-group col-md-4 col-lg-4">
                {{Form::label('end_time',__('End Time'),array('class'=>'form-label')) }}
                {{Form::time('availability['.$key.'][end_time]',(!empty($availability) && isset($availability[$day])) ? $availability[$day]['end_time'] : null,array('class'=>'form-control'))}}
            </div>
        </div>
    @endforeach
</div>
<div class="modal-footer">
    {{Form::submit(__('Create'),array('class'=>'btn btn-secondary ml-10'))}}
</div>
{{Form::close()}}

