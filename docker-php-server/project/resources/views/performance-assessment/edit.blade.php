@extends('layouts.app')
@section('page-title')
    {{ __('Edit Performance Assessment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('performance-assessment.index') }}">{{ __('Performance Assessment') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($assessment, ['route' => ['performance-assessment.update', encrypt($assessment->id)], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit Performance Assessment') }}</h5>
                </div>
                <div class="card-body">
                    @php
                        $resultsByItem = $assessment->results->keyBy('assessment_form_item_id');
                    @endphp
                    <div class="row mb-4">
                        <div class="form-group col-md-6">
                            {{ Form::label('assessment_date', __('Date'), ['class' => 'form-label']) }}
                            {{ Form::date('assessment_date', $assessment->assessment_date->format('Y-m-d'), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('appraisee_id', __('Appraisee'), ['class' => 'form-label']) }}
                            {!! Form::select('appraisee_id', $guards, $assessment->appraisee_id, ['class' => 'form-control form-select', 'required' => 'required']) !!}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('appraiser_id', __('Appraiser'), ['class' => 'form-label']) }}
                            {!! Form::select('appraiser_id', $appraisers, $assessment->appraiser_id, ['class' => 'form-control form-select', 'required' => 'required']) !!}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('position', __('Position'), ['class' => 'form-label']) }}
                            {{ Form::text('position', $assessment->position, ['class' => 'form-control']) }}
                        </div>
                    </div>

                    <h6 class="mb-3">{{ $assessment->assessmentForm->name }}</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th>{{ __('Title Evaluation') }}</th>
                                    @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                        <th class="text-center" style="min-width: 80px;">{{ $level->name }}</th>
                                    @endforeach
                                    <th style="min-width: 120px;">{{ __('Remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assessment->assessmentForm->items as $idx => $item)
                                    @php $res = $resultsByItem->get($item->id); @endphp
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ $item->title }}</td>
                                        @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                            <td class="text-center">
                                                <input type="radio" name="rating_level_id[{{ $assessment->assessment_form_id }}][{{ $item->id }}]" value="{{ $level->id }}"
                                                    {{ ($res && $res->assessment_form_rating_level_id == $level->id) ? 'checked' : '' }} class="form-check-input">
                                            </td>
                                        @endforeach
                                        <td>
                                            <input type="hidden" name="item_id[{{ $assessment->assessment_form_id }}][]" value="{{ $item->id }}">
                                            <input type="text" name="remarks[{{ $assessment->assessment_form_id }}][{{ $item->id }}]" class="form-control form-control-sm"
                                                value="{{ $res->remarks ?? '' }}" placeholder="{{ __('Remarks') }}">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h6 class="mt-4 mb-2">{{ __('Potential Analysis') }}</h6>
                    <div class="form-group col-md-12 mb-2">
                        {{ Form::label('strengths', __('Strengths or outstanding achievements'), ['class' => 'form-label']) }}
                        {{ Form::textarea('strengths', $assessment->strengths, ['class' => 'form-control', 'rows' => 2]) }}
                    </div>
                    <div class="form-group col-md-12 mb-2">
                        {{ Form::label('weaknesses', __('Weaknesses that need improvement'), ['class' => 'form-label']) }}
                        {{ Form::textarea('weaknesses', $assessment->weaknesses, ['class' => 'form-control', 'rows' => 2]) }}
                    </div>
                    <div class="form-group col-md-12 mb-3">
                        {{ Form::label('areas_for_development', __('Areas for further development'), ['class' => 'form-label']) }}
                        {{ Form::textarea('areas_for_development', $assessment->areas_for_development, ['class' => 'form-control', 'rows' => 2]) }}
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('performance-assessment.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
