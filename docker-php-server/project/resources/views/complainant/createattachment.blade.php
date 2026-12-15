{{ Form::open(['url' => 'complainant-attachment', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-12">
            {{ Form::label('attachment', __('Attachments'), ['class' => 'form-label']) }}
            {{ Form::file('attachment[]', ['class' => 'form-control', 'multiple']) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    <input type="hidden" name="complainant_id" value="{{ $complainant_id }}">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
