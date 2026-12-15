@extends('layouts.app')
@section('page-title')
    {{ __('Preview') }} — {{ $content->title ?: __('Training content text body') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('training.courses.index') }}">{{ __('Training') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('training.courses.show', $course->id) }}">{{ $course->name }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Preview') }}</li>
@endsection
@section('content')
    <div class="card">
        <div class="card-body">
            @if ($content->title)
                <h5 class="mb-3">{{ $content->title }}</h5>
            @endif
            <div class="training-text-preview">{!! nl2br(e($content->body ?? '')) !!}</div>
        </div>
    </div>
@endsection
