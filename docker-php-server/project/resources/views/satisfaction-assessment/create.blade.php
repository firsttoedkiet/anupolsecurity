@extends('layouts.app')
@section('page-title')
    {{ __('Create Satisfaction Assessment') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('satisfaction-assessment.index') }}">{{ __('Satisfaction Assessment') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Create') }}</li>
@endsection

@section('content')
    {{ Form::open(['route' => 'satisfaction-assessment.store', 'method' => 'post']) }}
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Create Satisfaction Assessment') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="form-group col-md-6">
                            {{ Form::label('satisfaction_assessment_form_id', __('Form Template'), ['class' => 'form-label']) }}
                            <select name="satisfaction_assessment_form_id" id="form_select" class="form-control" required>
                                @foreach ($forms as $f)
                                    <option value="{{ $f->id }}" {{ $form->id == $f->id ? 'selected' : '' }}>{{ $f->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('client_id', __('Customer Name'), ['class' => 'form-label']) }}
                            {{ Form::select('client_id', $clients, old('client_id'), ['class' => 'form-control', 'required']) }}
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="form-group col-md-6">
                            {{ Form::label('assessment_date', __('Assessment Date'), ['class' => 'form-label']) }}
                            {{ Form::date('assessment_date', old('assessment_date', now()->format('Y-m-d')), ['class' => 'form-control', 'required']) }}
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th>{{ __('Assessment Items') }}</th>
                                    @foreach ($form->ratingLevels as $level)
                                        <th class="text-center" style="min-width: 90px;">
                                            {{ $level->name }}<br>
                                            <small class="text-muted">({{ $level->score }})</small>
                                        </th>
                                    @endforeach
                                    <th style="min-width: 150px;">{{ __('Remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($form->items as $idx => $item)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ $item->title }}</td>
                                        @foreach ($form->ratingLevels as $level)
                                            <td class="text-center">
                                                <input type="radio" name="scores[{{ $item->id }}]" value="{{ $level->score }}" required>
                                            </td>
                                        @endforeach
                                        <td>
                                            {{ Form::text('remarks[' . $item->id . ']', old('remarks.' . $item->id), ['class' => 'form-control form-control-sm', 'placeholder' => __('Remarks')]) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="row mt-4">
                        <div class="form-group col-md-12">
                            {{ Form::label('suggestions', __('Suggestions'), ['class' => 'form-label']) }}
                            {{ Form::textarea('suggestions', old('suggestions'), ['class' => 'form-control', 'rows' => 4]) }}
                        </div>
                        <div class="form-group col-md-12 mt-2">
                            {{ Form::label('improvement_details', __('Things that the company needs to improve / additional'), ['class' => 'form-label']) }}
                            {{ Form::textarea('improvement_details', old('improvement_details'), ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                    </div>

                    <div class="mt-4">
                        <a href="{{ route('satisfaction-assessment.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
@push('script-page')
<script>
document.getElementById('form_select').addEventListener('change', function() {
    var formId = this.value;
    window.location.href = '{{ route("satisfaction-assessment.create") }}?form_id=' + encodeURIComponent(formId);
});
</script>
@endpush
