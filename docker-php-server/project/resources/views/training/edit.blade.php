@extends('layouts.app')
@section('page-title')
    {{ __('Edit training') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('training.courses.index') }}">{{ __('Training') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection
@section('content')
    <div class="row">
        <div class="col-12">
            <a href="{{ route('training.courses.show', $course->id) }}" class="btn btn-outline-secondary mb-3">
                <i class="ti ti-arrow-left me-1"></i> {{ __('Back') }}
            </a>
            
            <div class="row justify-content-center">
                <div class="col-12 col-xl-8 col-lg-10">
                    <form method="post" action="{{ route('training.courses.update', $course->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="card">
                            <div class="card-header d-flex align-items-center">
                                <i class="ph-duotone ph-pencil-simple f-24 me-2 text-primary"></i>
                                <h5 class="mb-0">{{ __('Edit course') }}</h5>
                            </div>
                            <div class="card-body">
                                @include('training.partials.course-form', ['course' => $course])
                            </div>
                        </div>

                        <div class="card mt-3">
                            <div class="card-body d-flex justify-content-end gap-2">
                                <a href="{{ route('training.courses.show', $course->id) }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                                <button type="submit" class="btn btn-secondary">
                                    <i class="ti ti-device-floppy align-text-bottom me-1"></i> {{ __('Save') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
@endsection
