{{ Form::open(['route' => 'user-time-attendance.store', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('user_id', __('User'), ['class' => 'form-label']) }}
            {!! Form::select('user_id', $users, old('user_id'), [
                'class' => 'form-control basic-select hidesearch' . ($errors->has('user_id') ? ' is-invalid' : ''),
            ]) !!}
            @error('user_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('attendance_date', __('Date'), ['class' => 'form-label']) }}
            {{ Form::date('attendance_date', old('attendance_date'), ['class' => 'form-control' . ($errors->has('attendance_date') ? ' is-invalid' : ''), 'required' => true]) }}
            @error('attendance_date')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            <label class="form-label" for="time_start">{{ __('Shift start (scheduled)') }}</label>
            <input type="time" name="time_start" id="time_start" class="form-control @error('time_start') is-invalid @enderror"
                value="{{ old('time_start') }}" step="60" required>
            @error('time_start')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            <label class="form-label" for="time_end">{{ __('Shift end (scheduled)') }}</label>
            <input type="time" name="time_end" id="time_end" class="form-control @error('time_end') is-invalid @enderror"
                value="{{ old('time_end') }}" step="60">
            @error('time_end')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-12">
            <small class="text-muted">{{ __('User attendance shift times hint') }}</small>
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('client', __('Client'), ['class' => 'form-label']) }}
            {!! Form::select('client', $clients, old('client'), [
                'class' => 'form-control basic-select hidesearch' . ($errors->has('client') ? ' is-invalid' : ''),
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
        <div class="form-group col-md-12">
            {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', old('notes'), ['class' => 'form-control', 'placeholder' => __('Enter time attendance note'), 'rows' => 2]) }}
            @error('notes')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <hr class="my-3">
    <div class="row">
        <div class="col-md-6">
            <h6 class="mb-3">{{ __('Check-in') }}</h6>
            <div class="form-group">
                <label class="form-label" for="check_in_photo">{{ __('Check-In Photo') }}</label>
                <input type="file" name="check_in_photo" id="check_in_photo" accept="image/*"
                    class="form-control @error('check_in_photo') is-invalid @enderror">
                @error('check_in_photo')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                {{ Form::label('check_in_latitude', __('Check-In Latitude'), ['class' => 'form-label']) }}
                {{ Form::text('check_in_latitude', old('check_in_latitude'), ['class' => 'form-control' . ($errors->has('check_in_latitude') ? ' is-invalid' : ''), 'placeholder' => '13.7563309']) }}
                @error('check_in_latitude')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                {{ Form::label('check_in_longitude', __('Check-In Longitude'), ['class' => 'form-label']) }}
                {{ Form::text('check_in_longitude', old('check_in_longitude'), ['class' => 'form-control' . ($errors->has('check_in_longitude') ? ' is-invalid' : ''), 'placeholder' => '100.5017651']) }}
                @error('check_in_longitude')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group mb-0">
                <label class="form-label" for="check_in_at">{{ __('Actual check-in time') }}</label>
                <input type="datetime-local" name="check_in_at" id="check_in_at" step="60"
                    class="form-control @error('check_in_at') is-invalid @enderror"
                    value="{{ old('check_in_at') }}">
                @error('check_in_at')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <small class="text-muted">{{ __('User attendance actual clock optional hint') }}</small>
            </div>
        </div>
        <div class="col-md-6">
            <h6 class="mb-3">{{ __('Check-out') }}</h6>
            <div class="form-group">
                <label class="form-label" for="check_out_photo">{{ __('Check-Out Photo') }}</label>
                <input type="file" name="check_out_photo" id="check_out_photo" accept="image/*"
                    class="form-control @error('check_out_photo') is-invalid @enderror">
                @error('check_out_photo')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                {{ Form::label('check_out_latitude', __('Check-Out Latitude'), ['class' => 'form-label']) }}
                {{ Form::text('check_out_latitude', old('check_out_latitude'), ['class' => 'form-control' . ($errors->has('check_out_latitude') ? ' is-invalid' : ''), 'placeholder' => '13.7563309']) }}
                @error('check_out_latitude')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                {{ Form::label('check_out_longitude', __('Check-Out Longitude'), ['class' => 'form-label']) }}
                {{ Form::text('check_out_longitude', old('check_out_longitude'), ['class' => 'form-control' . ($errors->has('check_out_longitude') ? ' is-invalid' : ''), 'placeholder' => '100.5017651']) }}
                @error('check_out_longitude')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group mb-0">
                <label class="form-label" for="check_out_at">{{ __('Actual check-out time') }}</label>
                <input type="datetime-local" name="check_out_at" id="check_out_at" step="60"
                    class="form-control @error('check_out_at') is-invalid @enderror"
                    value="{{ old('check_out_at') }}">
                @error('check_out_at')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <small class="text-muted">{{ __('User attendance actual clock optional hint') }}</small>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
