{{ Form::model($attendance, ['route' => ['attendance.update', encrypt($attendance->id)], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}

<div class="modal-body">
    <div class="row">
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('guard_id', __('Guard'), ['class' => 'form-label']) }}
            {!! Form::select('guard_id', $guards, null, [
                'class' => 'form-control  basic-select hidesearch',
                'required' => 'required',
            ]) !!}
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('date', __('date'), ['class' => 'form-label']) }}
            {{ Form::date('date', null, ['class' => 'form-control']) }}
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('start_time', __('start time'), ['class' => 'form-label']) }}
            {{ Form::text('start_time', old('start_time', \Illuminate\Support\Str::substr((string) ($attendance->start_time ?? ''), 0, 5)), ['class' => 'form-control fp-attendance-time', 'autocomplete' => 'off', 'placeholder' => '00:00']) }}
        </div>
        <div class="form-group col">
            {{ Form::label('end_time', __('end time'), ['class' => 'form-label']) }}
            {{ Form::text('end_time', old('end_time', !empty($attendance->end_time) ? \Illuminate\Support\Str::substr((string) $attendance->end_time, 0, 5) : ''), ['class' => 'form-control fp-attendance-time', 'autocomplete' => 'off', 'placeholder' => '00:00']) }}
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('client', __('Client'), ['class' => 'form-label']) }}
            {!! Form::select('client', $clients, null, [
                'class' => 'form-control  basic-select hidesearch',
                'required' => 'required',
            ]) !!}
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('location', __('location'), ['class' => 'form-label']) }}

            <div class="location_div">
                <select class="form-control hidesearch location" id="location" name="location">
                    @foreach ($location as $key => $value)
                        <option value="{{ $key }}" {{ isset($attendance) && $attendance->location == $key ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                    @endforeach
                </select>
            </div>

        </div>

        <div class="form-group  col-md-12">
            {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
            {{ Form::textarea('notes', null, ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => '1']) }}
        </div>

        <div class="col-md-12"><hr></div>

        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('check_in_photo', __('Check-In Photo'), ['class' => 'form-label']) }}
            @if ($attendance->check_in_photo)
                <div class="mb-2">
                    <img src="{{ asset('storage/upload/attendance/' . $attendance->check_in_photo) }}"
                        alt="Check-In Photo" class="img-fluid rounded" style="max-height: 120px;">
                </div>
            @endif
            {{ Form::file('check_in_photo', ['class' => 'form-control', 'accept' => 'image/*']) }}
            <small class="text-muted">{{ __('Leave empty to keep current photo') }}</small>
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('check_out_photo', __('Check-Out Photo'), ['class' => 'form-label']) }}
            @if ($attendance->check_out_photo)
                <div class="mb-2">
                    <img src="{{ asset('storage/upload/attendance/' . $attendance->check_out_photo) }}"
                        alt="Check-Out Photo" class="img-fluid rounded" style="max-height: 120px;">
                </div>
            @endif
            {{ Form::file('check_out_photo', ['class' => 'form-control', 'accept' => 'image/*']) }}
            <small class="text-muted">{{ __('Leave empty to keep current photo') }}</small>
        </div>

        <div class="form-group col-md-3">
            {{ Form::label('check_in_latitude', __('Check-In Latitude'), ['class' => 'form-label']) }}
            {{ Form::text('check_in_latitude', null, ['class' => 'form-control', 'placeholder' => '13.7563309']) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('check_in_longitude', __('Check-In Longitude'), ['class' => 'form-label']) }}
            {{ Form::text('check_in_longitude', null, ['class' => 'form-control', 'placeholder' => '100.5017651']) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('check_out_latitude', __('Check-Out Latitude'), ['class' => 'form-label']) }}
            {{ Form::text('check_out_latitude', null, ['class' => 'form-control', 'placeholder' => '13.7563309']) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('check_out_longitude', __('Check-Out Longitude'), ['class' => 'form-label']) }}
            {{ Form::text('check_out_longitude', null, ['class' => 'form-control', 'placeholder' => '100.5017651']) }}
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>

{{ Form::close() }}
