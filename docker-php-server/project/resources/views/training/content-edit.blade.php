@extends('layouts.app')
@section('page-title')
    {{ __('Edit content') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('training.courses.index') }}">{{ __('Training') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('training.courses.show', $course->id) }}">{{ $course->name }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit content') }}</li>
@endsection
@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">{{ __('Edit content') }}</h6></div>
                <div class="card-body">
                    <form method="post" action="{{ route('training.courses.contents.update', [$course->id, $content->id]) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <p class="small text-muted mb-2">{{ __('Training content type hint') }}: <strong>{{ $content->type }}</strong></p>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Title') }}</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $content->title) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Training content estimated minutes') }}</label>
                            <input type="number" name="estimated_minutes" class="form-control" min="1" max="1440"
                                value="{{ old('estimated_minutes', $content->estimated_minutes) }}" placeholder="{{ __('Training content estimated minutes placeholder') }}">
                        </div>
                        @if ($content->type === \App\Models\Training\TrainingContent::TYPE_VIDEO)
                            <div class="mb-3">
                                <label class="form-label">{{ __('Training content video url label') }}</label>
                                <input type="url" name="external_url" class="form-control" required
                                    value="{{ old('external_url', $content->external_url) }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Training content link notes') }}</label>
                                <textarea name="body" class="form-control" rows="3">{{ old('body', $content->body) }}</textarea>
                            </div>
                        @elseif(in_array($content->type, [\App\Models\Training\TrainingContent::TYPE_PDF, \App\Models\Training\TrainingContent::TYPE_IMAGE], true))
                            @if ($content->media_path)
                                <p class="small mb-2">{{ __('Training content current file') }}: <code>{{ basename($content->media_path) }}</code></p>
                            @endif
                            <div class="mb-3">
                                <label class="form-label">{{ __('Training content replace file') }}</label>
                                <input type="file" name="media_file" class="form-control" accept="{{ $content->type === \App\Models\Training\TrainingContent::TYPE_PDF ? '.pdf,application/pdf' : 'image/*' }}">
                                <p class="small text-muted mb-0">{{ __('Training content replace file hint') }}</p>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Training content link notes') }}</label>
                                <textarea name="body" class="form-control" rows="3">{{ old('body', $content->body) }}</textarea>
                            </div>
                        @else
                            <div class="mb-3">
                                <label class="form-label">{{ __('Training content text body') }}</label>
                                <textarea name="body" class="form-control" rows="10" required>{{ old('body', $content->body) }}</textarea>
                            </div>
                        @endif
                        @foreach (['title', 'body', 'external_url', 'estimated_minutes', 'media_file'] as $field)
                            @error($field)
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                        @endforeach
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                            <a href="{{ route('training.courses.show', $course->id) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
