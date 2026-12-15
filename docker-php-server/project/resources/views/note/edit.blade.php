{{Form::model($note, array('route' => array('note.update', encrypt($note->id)), 'method' => 'PUT','enctype' => "multipart/form-data")) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{Form::label('title',__('Title'),array('class'=>'form-label'))}}
            {{Form::text('title',null,array('class'=>'form-control','placeholder'=>__('Enter note title')))}}
        </div>
        <div class="form-group  col-md-12">
            {{Form::label('type',__('ประเภท'),array('class'=>'form-label'))}}
            {{Form::select('type', \App\Models\NoticeBoard::typeLabels(), $note->type ?? \App\Models\NoticeBoard::TYPE_ANNOUNCEMENT, array('class'=>'form-control'))}}
        </div>
        <div class="form-group  col-md-12">
            {{Form::label('thumbnail',__('Thumbnail / รูปภาพ'),array('class'=>'form-label'))}}
            @if(!empty($note->thumbnail))
                <div class="mb-2">
                    <img src="{{ asset('storage/upload/applicant/thumbnail/' . $note->thumbnail) }}" alt="Thumbnail" class="img-thumbnail" style="max-height: 120px;">
                </div>
            @endif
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
    {{Form::submit(__('Update'),array('class'=>'btn btn-secondary btn-rounded'))}}
</div>
{{ Form::close() }}

