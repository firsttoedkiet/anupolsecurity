@extends('layouts.app')
@section('page-title')
    {{ $form->name }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('satisfaction-assessment-settings.index') }}">{{ __('Satisfaction Assessment') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Preview') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>{{ $form->name }} / {{ __('Satisfaction Assessment') }}</h5>
                    <div>
                        <a href="{{ route('satisfaction-assessment-settings.edit', encrypt($form->id)) }}" class="btn btn-secondary btn-sm">
                            <i class="ti ti-edit"></i> {{ __('Edit') }}
                        </a>
                        <a href="{{ route('satisfaction-assessment-settings.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="ti ti-arrow-left"></i> {{ __('Back') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th>{{ __('Assessment Items') }}</th>
                                    @foreach ($form->ratingLevels as $level)
                                        <th class="text-center" style="min-width: 80px;">
                                            {{ $level->name }}<br>
                                            <small class="text-muted">({{ $level->score }})</small>
                                        </th>
                                    @endforeach
                                    <th style="min-width: 150px;">{{ __('Remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($form->items as $idx => $item)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td>{{ $item->title }}</td>
                                        @foreach ($form->ratingLevels as $level)
                                            <td class="text-center" style="height: 40px;"></td>
                                        @endforeach
                                        <td></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $form->ratingLevels->count() + 3 }}" class="text-center text-muted py-4">
                                            {{ __('No evaluation items. Please add items in Edit.') }}
                                        </td>
                                    </tr>
                                @endforelse
                                @if ($form->items->isNotEmpty())
                                    <tr class="table-secondary fw-bold">
                                        <td colspan="2" class="text-end">{{ __('Total Score') }}</td>
                                        <td colspan="{{ $form->ratingLevels->count() }}"></td>
                                        <td></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($form->items->isNotEmpty() && $form->ratingLevels->isNotEmpty())
                        @php
                            $maxScore = $form->items->count() * $form->ratingLevels->max('score');
                        @endphp
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6 class="mb-2">{{ __('Calculation Formula') }}</h6>
                            <p class="mb-1">{{ __('Satisfaction Rate') }} = ({{ __('Total Score') }} / {{ $maxScore }}) × 100</p>
                            <h6 class="mb-2 mt-3">{{ __('Grading') }}</h6>
                            <div class="row small">
                                <div class="col-md-6">80 - 100 = <strong>A</strong></div>
                                <div class="col-md-6">70 - 79 = <strong>B</strong></div>
                                <div class="col-md-6">60 - 69 = <strong>C</strong></div>
                                <div class="col-md-6">50 - 59 = <strong>D</strong></div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
