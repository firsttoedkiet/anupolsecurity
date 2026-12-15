@extends('layouts.app')
@section('page-title')
    {{ __('Edit Satisfaction Assessment') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('satisfaction-assessment.index') }}">{{ __('Satisfaction Assessment') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit') }}</li>
@endsection

@section('content')
    {{ Form::model($assessment, ['route' => ['satisfaction-assessment.update', encrypt($assessment->id)], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Edit Satisfaction Assessment') }} - {{ $assessment->customer_name }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="form-group col-md-6">
                            {{ Form::label('client_id', __('Customer Name'), ['class' => 'form-label']) }}
                            {{ Form::select('client_id', $clients, $assessment->client_id, ['class' => 'form-control', 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('assessment_date', __('Assessment Date'), ['class' => 'form-label']) }}
                            {{ Form::date('assessment_date', $assessment->assessment_date?->format('Y-m-d'), ['class' => 'form-control', 'required']) }}
                        </div>
                    </div>

                    <p class="text-muted">{{ __('Form') }}: <strong>{{ $assessment->form->name }}</strong></p>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th>{{ __('Assessment Items') }}</th>
                                    @foreach ($assessment->form->ratingLevels as $level)
                                        <th class="text-center" style="min-width: 90px;">
                                            {{ $level->name }}<br>
                                            <small class="text-muted">({{ $level->score }})</small>
                                        </th>
                                    @endforeach
                                    <th style="min-width: 150px;">{{ __('Remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assessment->form->items as $idx => $item)
                                    @php
                                        $result = $assessment->results->firstWhere('satisfaction_assessment_form_item_id', $item->id);
                                        $currentScore = $result?->score ?? 0;
                                    @endphp
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ $item->title }}</td>
                                        @foreach ($assessment->form->ratingLevels as $level)
                                            <td class="text-center">
                                                <input type="radio" name="scores[{{ $item->id }}]" value="{{ $level->score }}"
                                                    {{ $currentScore == $level->score ? 'checked' : '' }} required>
                                            </td>
                                        @endforeach
                                        <td>
                                            {{ Form::text('remarks[' . $item->id . ']', $result?->remarks, ['class' => 'form-control form-control-sm']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="row mt-4">
                        <div class="form-group col-md-12">
                            {{ Form::label('suggestions', __('Suggestions'), ['class' => 'form-label']) }}
                            {{ Form::textarea('suggestions', null, ['class' => 'form-control', 'rows' => 4]) }}
                        </div>
                        <div class="form-group col-md-12 mt-2">
                            {{ Form::label('improvement_details', __('Things that the company needs to improve / additional'), ['class' => 'form-label']) }}
                            {{ Form::textarea('improvement_details', null, ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                    </div>

                    <div class="mt-4">
                        <a href="{{ route('satisfaction-assessment.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
