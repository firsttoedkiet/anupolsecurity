{{ Form::open(['route' => 'client-user-assignment.store', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6 col-lg-6">
            <label for="user_ids" class="form-label">{{ __('User') }}</label>
            <select name="user_ids[]" id="user_ids" class="form-control basic-select" multiple required>
                @foreach ($users as $id => $name)
                    <option value="{{ $id }}" {{ in_array((int) $id, array_map('intval', (array) old('user_ids', [])), true) ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            @error('user_ids')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @error('user_ids.*')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('start_date', __('start date'), ['class' => 'form-label']) }}
            {{ Form::date('start_date', old('start_date'), ['class' => 'form-control' . ($errors->has('start_date') ? ' is-invalid' : ''), 'required' => true]) }}
            @error('start_date')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col">
            {{ Form::label('end_date', __('end date'), ['class' => 'form-label']) }}
            {{ Form::date('end_date', old('end_date'), ['class' => 'form-control' . ($errors->has('end_date') ? ' is-invalid' : ''), 'required' => true]) }}
            @error('end_date')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('client', __('Client'), ['class' => 'form-label']) }}
            {!! Form::select('client', $clients, old('client'), [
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
                    <option value="">{{ __('Select location') }}</option>
                </select>
            </div>
            @error('location')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('duty_time', __('duty time'), ['class' => 'form-label']) }}
            {!! Form::select('duty_time', $duty_times, old('duty_time'), [
                'class' => 'form-control  basic-select hidesearch' . ($errors->has('duty_time') ? ' is-invalid' : ''),
            ]) !!}
            @error('duty_time')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group  col-md-12">
            {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', old('notes'), ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => '1']) }}
            @error('notes')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>

{{ Form::close() }}
