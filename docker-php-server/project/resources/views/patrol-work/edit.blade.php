@php
    use Collective\Html\FormFacade as Form;
    $tz = config('app.timezone');
@endphp
@if ((int) ($visit->generate_payroll ?? 0) > 0)
    <div class="modal-body">
        <div class="alert alert-warning mb-0">
            {{ __('This patrol visit is linked to payroll. Delete or regenerate payroll before editing.') }}
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-rounded" data-bs-dismiss="modal">{{ __('Close') }}</button>
    </div>
@elseif ($staffUsers->isEmpty() || $locations->isEmpty())
    <div class="modal-body">
        <div class="alert alert-warning mb-0">
            @if ($staffUsers->isEmpty())
                <p class="mb-1">{{ __('No staff users available for this tenant.') }}</p>
            @endif
            @if ($locations->isEmpty())
                <p class="mb-0">{{ __('No client sites found. Add client locations first.') }}</p>
            @endif
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-rounded" data-bs-dismiss="modal">{{ __('Close') }}</button>
    </div>
@else
    {{ Form::model($visit, ['route' => ['patrol-work.update', $visit->id], 'method' => 'put']) }}
    <div class="modal-body">
        <div class="row">
            <div class="form-group col-md-6 col-lg-6">
                {{ Form::label('user_id', __('Staff'), ['class' => 'form-label']) }}
                {!! Form::select(
                    'user_id',
                    ['' => __('Select')] + $staffUsers->pluck('name', 'id')->all(),
                    old('user_id', $visit->user_id),
                    [
                        'class' => 'form-control basic-select hidesearch' . ($errors->has('user_id') ? ' is-invalid' : ''),
                        'required' => true,
                    ],
                ) !!}
                @error('user_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group col-md-6 col-lg-6">
                {{ Form::label('client_location_id', __('Site'), ['class' => 'form-label']) }}
                {!! Form::select(
                    'client_location_id',
                    ['' => __('Select')] + $locations->mapWithKeys(fn ($l) => [
                        $l->id => $l->mainSiteOptionLabel(),
                    ])->all(),
                    old('client_location_id', $visit->client_location_id),
                    [
                        'class' => 'form-control basic-select hidesearch' . ($errors->has('client_location_id') ? ' is-invalid' : ''),
                        'required' => true,
                    ],
                ) !!}
                @error('client_location_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group col-md-6 col-lg-6">
                {{ Form::label('check_in_at', __('Check-in at'), ['class' => 'form-label']) }}
                {{ Form::datetimeLocal(
                    'check_in_at',
                    old('check_in_at', $visit->check_in_at?->timezone($tz)->format('Y-m-d\TH:i')),
                    ['class' => 'form-control' . ($errors->has('check_in_at') ? ' is-invalid' : ''), 'required' => true],
                ) }}
                @error('check_in_at')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group col-md-6 col-lg-6">
                {{ Form::label('check_out_at', __('Check-out at'), ['class' => 'form-label']) }}
                {{ Form::datetimeLocal(
                    'check_out_at',
                    old('check_out_at', $visit->check_out_at?->timezone($tz)->format('Y-m-d\TH:i')),
                    ['class' => 'form-control' . ($errors->has('check_out_at') ? ' is-invalid' : '')],
                ) }}
                @error('check_out_at')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group col-md-12">
                {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
                {{ Form::textarea('notes', old('notes', $visit->notes), ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => 2]) }}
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
@endif
