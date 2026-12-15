@extends('layouts.app')
@section('page-title')
    {{ __('Manual grading') }}
@endsection
@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Attempt') }} #{{ $attempt->id }}</h5></div>
                <div class="card-body">
                    <form method="post" action="{{ route('training.manual-grading.update', $attempt->id) }}">
                        @csrf
                        @foreach ($attempt->answers as $ans)
                            @if ($ans->question && $ans->question->type === 'text' && $ans->question->text_grading_mode === 'manual')
                                <div class="mb-3 border-bottom pb-3">
                                    <p>{{ $ans->question->question_text }}</p>
                                    <p class="small text-muted">
                                        {{ __('Answer') }}:
                                        @if (is_array($ans->answer_payload) && array_key_exists('text', $ans->answer_payload))
                                            {{ $ans->answer_payload['text'] }}
                                        @else
                                            {{ is_array($ans->answer_payload) ? json_encode($ans->answer_payload, JSON_UNESCAPED_UNICODE) : $ans->answer_payload }}
                                        @endif
                                    </p>
                                    <label class="form-label">{{ __('Points') }} (max {{ $ans->question->points }})</label>
                                    <input type="number" name="scores[{{ $ans->question->id }}]" class="form-control" min="0" max="{{ $ans->question->points }}" step="0.01" value="{{ old('scores.'.$ans->question->id, '') }}" required>
                                </div>
                            @endif
                        @endforeach
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
