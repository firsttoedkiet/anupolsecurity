{{Form::open(array('url'=>'note','method'=>'post', 'enctype' => "multipart/form-data"))}}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{Form::label('title',__('Title'),array('class'=>'form-label'))}}
            {{Form::text('title',null,array('class'=>'form-control','placeholder'=>__('Enter note title')))}}
        </div>
        <div class="form-group  col-md-12">
            {{Form::label('type',__('ประเภท'),array('class'=>'form-label'))}}
            {{Form::select('type', \App\Models\NoticeBoard::typeLabels(), \App\Models\NoticeBoard::TYPE_ANNOUNCEMENT, array('class'=>'form-control'))}}
        </div>
        <div class="form-group  col-md-12">
            {{Form::label('thumbnail',__('Thumbnail / รูปภาพ'),array('class'=>'form-label'))}}
            {{Form::file('thumbnail',array('class'=>'form-control','accept'=>'image/*'))}}
            <small class="text-muted">{{ __('รองรับไฟล์รูปภาพ (jpg, png, gif) ขนาดไม่เกิน 5MB') }}</small>
        </div>
        <div class="form-group  col-md-12">
            {{Form::label('attachment',__('Attachment'),array('class'=>'form-label'))}}
            {{Form::file('attachment',array('class'=>'form-control'))}}
        </div>
        <div class="form-group  col-md-12">
            {{Form::label('description',__('Description'),array('class'=>'form-label'))}}
            {{Form::textarea('description',null,array('class'=>'form-control','rows'=>5))}}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{Form::submit(__('Create'),array('class'=>'btn btn-secondary btn-rounded'))}}
</div>
{{ Form::close() }}


