{{ Form::open(['url' => 'complainant', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group  col-md-6">
            {{ Form::label('title', __('title'), ['class' => 'form-label']) }}
            {{ Form::text('title', null, ['class' => 'form-control', 'placeholder' => __('Enter Title')]) }}
        </div>

        <div class="form-group  col-md-6">
            {{ Form::label('attachment', __('Attachments'), ['class' => 'form-label']) }}
            {{ Form::file('attachment[]', ['class' => 'form-control', 'multiple']) }}
        </div>
        <div class="form-group  col-md-6">
            {{ Form::label('priority', __('priority'), ['class' => 'form-label']) }}
            {!! Form::select('priority', ComplainantPriority(), null, [
                'class' => 'form-control hidesearch',
                'required' => 'required',
            ]) !!}
        </div>
        <div class="form-group  col-md-6">
            {{ Form::label('status', __('status'), ['class' => 'form-label']) }}
            {!! Form::select('status', ComplainantStatus(), null, [
                'class' => 'form-control hidesearch',
                'required' => 'required',
            ]) !!}
        </div>
        <div class="form-group  col-md-6">
            {{ Form::label('reported_by_id', __('Reported By'), ['class' => 'form-label']) }}
            <input type="text" class="form-control" value="{{ auth()->user()->name }}" readonly disabled>
            <input type="hidden" name="reported_by_id" value="{{ auth()->id() }}">
        </div>
        <div class="form-group  col-md-6">
            {{ Form::label('against_id', __('Against'), ['class' => 'form-label']) }}
            {!! Form::select('against_id', $users, null, [
                'class' => 'form-control basic-select hidesearch',
                'required' => 'required',
            ]) !!}
        </div>
        <div class="form-group  col-md-12">
            {{ Form::label('description', __('Description'), ['class' => 'form-label']) }}
            {{ Form::textarea('description', null, ['class' => 'form-control', 'rows' => 5]) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
