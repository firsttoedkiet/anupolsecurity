{{ Form::open(['url' => 'scheduling', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6 col-lg-6">
            <label for="guard_ids" class="form-label">{{ __('Guard') }}</label>
            <select name="guard_ids[]" id="guard_ids" class="form-control basic-select" multiple required>
                @foreach ($guards as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('start_date', __('start date'), ['class' => 'form-label']) }}
            {{ Form::date('start_date', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col">
            {{ Form::label('end_date', __('end date'), ['class' => 'form-label']) }}
            {{ Form::date('end_date', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('client', __('Client'), ['class' => 'form-label']) }}
            {!! Form::select('client', $clients, null, [
                'class' => 'form-control basic-select',
                'required' => 'required',
                'id' => 'client',
            ]) !!}
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('location', __('location'), ['class' => 'form-label']) }}

            <div class="location_div">
                <select class="form-control hidesearch location" id="location" name="location">
                    <option value="">{{ __('Select location') }}</option>
                </select>
            </div>
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('duty_time', __('duty time'), ['class' => 'form-label']) }}
            {!! Form::select('duty_time', $duty_times, null, [
                'class' => 'form-control  basic-select hidesearch',
                'required' => 'required',
            ]) !!}
        </div>

        <div class="form-group  col-md-12">
            {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', null, ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => '1']) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>

{{ Form::close() }}



