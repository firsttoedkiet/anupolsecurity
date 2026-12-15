{{ Form::model($assignment, ['route' => ['client-user-assignment.update', encrypt($assignment->id)], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}

<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('user_id', __('User'), ['class' => 'form-label']) }}
            {!! Form::select('user_id', $users, old('user_id', $assignment->user_id), [
                'class' => 'form-control  basic-select hidesearch' . ($errors->has('user_id') ? ' is-invalid' : ''),
            ]) !!}
            @error('user_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('start_date', __('start date'), ['class' => 'form-label']) }}
            {{ Form::date('start_date', old('start_date', $assignment->start_date), ['class' => 'form-control' . ($errors->has('start_date') ? ' is-invalid' : '')]) }}
            @error('start_date')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col">
            {{ Form::label('end_date', __('end date'), ['class' => 'form-label']) }}
            {{ Form::date('end_date', old('end_date', $assignment->end_date), ['class' => 'form-control' . ($errors->has('end_date') ? ' is-invalid' : '')]) }}
            @error('end_date')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('client', __('Client'), ['class' => 'form-label']) }}
            {!! Form::select('client', $clients, old('client', $assignment->client_id), [
                'class' => 'form-control  basic-select hidesearch' . ($errors->has('client') ? ' is-invalid' : ''),
                'id' => 'client',
            ]) !!}
            @error('client')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('location', __('location'), ['class' => 'form-label']) }}

            <div class="location_div">
                <select class="form-control hidesearch location" id="location" name="location">
                    @foreach ($location as $key => $value)
                        <option value="{{ $key }}" {{ (string) old('location', $assignment->location) === (string) $key ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('location')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('duty_time', __('duty time'), ['class' => 'form-label']) }}
            {!! Form::select('duty_time', $duty_times, old('duty_time', $assignment->duty_time), [
                'class' => 'form-control  basic-select hidesearch' . ($errors->has('duty_time') ? ' is-invalid' : ''),
            ]) !!}
            @error('duty_time')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group  col-md-12">
            {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', old('notes', $assignment->notes), ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => '1']) }}
            @error('notes')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>

{{ Form::close() }}
