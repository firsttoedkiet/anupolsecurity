@php
    $c = $course;
    $trainingCategoryKeys = config('training.category_keys', []);
@endphp
<div class="mb-3">
    <label class="form-label">{{ __('Code') }}</label>
    <input type="text" name="code" class="form-control" value="{{ old('code', $c->code ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('Name') }}</label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $c->name ?? '') }}" required>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('Description') }}</label>
    <textarea name="description" class="form-control" rows="3">{{ old('description', $c->description ?? '') }}</textarea>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('Category') }}</label>
    <select name="category" class="form-select">
        <option value="">{{ __('Select category') }}</option>
        @foreach ($trainingCategoryKeys as $catKey)
            <option value="{{ $catKey }}" @selected(old('category', $c->category ?? '') === $catKey)>
                {{ __('training_categories.' . $catKey) }}
            </option>
        @endforeach
        @if ($c && $c->category && !in_array($c->category, $trainingCategoryKeys, true))
            <option value="{{ $c->category }}" @selected(old('category', $c->category) === $c->category)>
                {{ $c->category }} ({{ __('Previous value') }})
            </option>
        @endif
    </select>
    @if ($c && $c->category && !in_array($c->category, $trainingCategoryKeys, true))
        <p class="small text-muted mb-0 mt-1">{{ __('Please pick a standard category from the list when you edit this course.') }}</p>
    @endif
</div>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('Passing score %') }}</label>
        <input type="number" name="passing_score" class="form-control" min="0" max="100"
            value="{{ old('passing_score', $c->passing_score ?? 70) }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('Time limit (minutes)') }}</label>
        <input type="number" name="time_limit_minutes" class="form-control" min="1"
            value="{{ old('time_limit_minutes', $c->time_limit_minutes ?? '') }}">
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('Max attempts') }}</label>
        <input type="number" name="max_attempts" class="form-control" min="1"
            value="{{ old('max_attempts', $c->max_attempts ?? 1) }}" required>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('Available from') }}</label>
        <input type="datetime-local" name="available_from" class="form-control"
            value="{{ old('available_from', $c && $c->available_from ? $c->available_from->format('Y-m-d\TH:i') : '') }}">
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('Available until') }}</label>
        <input type="datetime-local" name="available_until" class="form-control"
            value="{{ old('available_until', $c && $c->available_until ? $c->available_until->format('Y-m-d\TH:i') : '') }}">
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('Expires after (days)') }}</label>
    <input type="number" name="training_expires_after_days" class="form-control" min="1"
        value="{{ old('training_expires_after_days', $c->training_expires_after_days ?? '') }}">
</div>
<div class="mb-3">
    <label class="form-label">{{ __('Recurrence') }}</label>
    <select name="recurrence" class="form-select">
        @foreach (['once' => __('Once'), 'monthly' => __('Monthly'), 'yearly' => __('Yearly')] as $k => $label)
            <option value="{{ $k }}" @selected(old('recurrence', $c->recurrence ?? 'once') === $k)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('Status') }}</label>
    <select name="status" class="form-select">
        @foreach (['draft' => 'Draft', 'published' => 'Published', 'inactive' => 'Inactive'] as $k => $label)
            <option value="{{ $k }}" @selected(old('status', $c->status ?? 'draft') === $k)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="mb-3 form-check">
    <input type="hidden" name="randomize_questions" value="0">
    <input type="checkbox" name="randomize_questions" value="1" class="form-check-input" id="rq"
        @checked(old('randomize_questions', $c->randomize_questions ?? false))>
    <label class="form-check-label" for="rq">{{ __('Randomize questions') }}</label>
</div>
<div class="mb-3 form-check">
    <input type="hidden" name="randomize_options" value="0">
    <input type="checkbox" name="randomize_options" value="1" class="form-check-input" id="ro"
        @checked(old('randomize_options', $c->randomize_options ?? false))>
    <label class="form-check-label" for="ro">{{ __('Randomize options') }}</label>
</div>
<div class="mb-3 form-check">
    <input type="hidden" name="show_result_immediately" value="0">
    <input type="checkbox" name="show_result_immediately" value="1" class="form-check-input" id="sr"
        @checked(old('show_result_immediately', $c->show_result_immediately ?? true))>
    <label class="form-check-label" for="sr">{{ __('Show result immediately') }}</label>
</div>
<div class="mb-3 form-check">
    <input type="hidden" name="require_content_complete_before_exam" value="0">
    <input type="checkbox" name="require_content_complete_before_exam" value="1" class="form-check-input" id="rc"
        @checked(old('require_content_complete_before_exam', $c->require_content_complete_before_exam ?? false))>
    <label class="form-check-label" for="rc">{{ __('Require content complete before exam') }}</label>
</div>
