@extends('layouts.app')
@section('page-title')
    {{ __('Performance Assessment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('performance-assessment.index') }}">{{ __('Performance Assessment') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Show') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>{{ $assessment->assessmentForm->name }}</h5>
                    <div>
                        @if (Gate::check('edit performance assessment'))
                            <a href="{{ route('performance-assessment.edit', encrypt($assessment->id)) }}" class="btn btn-secondary btn-sm">
                                <i class="ti ti-edit"></i> {{ __('Edit') }}
                            </a>
                        @endif
                        <a href="{{ route('performance-assessment.print', encrypt($assessment->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>{{ __('Appraisee') }}:</strong> {{ $assessment->appraisee->name ?? '-' }}</p>
                            <p><strong>{{ __('Appraiser') }}:</strong> {{ $assessment->appraiser->name ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>{{ __('Position') }}:</strong> {{ $assessment->position ?? '-' }}</p>
                            <p><strong>{{ __('Date') }}:</strong> {{ $assessment->assessment_date->format('d/m/Y') }}</p>
                        </div>
                    </div>

                    @php $resultsByItem = $assessment->results->keyBy('assessment_form_item_id'); @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th>{{ __('Title Evaluation') }}</th>
                                    @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                        <th class="text-center" style="min-width: 100px;">
                                            {{ $level->name }}<br>
                                            <small class="text-muted">({{ $level->name_en }})</small>
                                        </th>
                                    @endforeach
                                    <th style="min-width: 150px;">{{ __('Remarks') }}</th>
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
                                                @if ($res && $res->assessment_form_rating_level_id == $level->id)
                                                    <i class="ti ti-check text-success"></i>
                                                @else
                                                    &nbsp;
                                                @endif
                                            </td>
                                        @endforeach
                                        <td>{{ $res->remarks ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($assessment->assessmentForm->ratingLevels->isNotEmpty())
                        <div class="mt-3 p-3 bg-light rounded">
                            <h6 class="mb-2">{{ __('Performance Results') }}</h6>
                            <div class="d-flex flex-wrap gap-3">
                                @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                    <span><strong>{{ $level->name }}</strong> ({{ $level->name_en }}): {{ $level->score }} {{ __('points') }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="mt-4">
                        <h6>{{ __('Potential Analysis') }}</h6>
                        <p><strong>{{ __('Strengths or outstanding achievements') }}:</strong><br>{{ $assessment->strengths ?: '-' }}</p>
                        <p><strong>{{ __('Weaknesses that need improvement') }}:</strong><br>{{ $assessment->weaknesses ?: '-' }}</p>
                        <p><strong>{{ __('Areas for further development') }}:</strong><br>{{ $assessment->areas_for_development ?: '-' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
