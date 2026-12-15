@php
    $fq = $isAdd ? 'add' : (string) $question->id;
    $useOld = (string) old('form_question_id', '') === $fq;
    $opts = (!$isAdd && $question) ? $question->options->sortBy('sort_order')->values() : collect();
    if ($useOld && is_array(old('options'))) {
        $numRows = max(2, count(old('options')));
    } else {
        $numRows = $isAdd ? 4 : max(4, $opts->count());
    }
    $typeVal = $useOld ? old('type') : ($isAdd ? 'multiple_choice' : $question->type);
    $mcDefault = 0;
    if (! $isAdd && $question && $question->type === 'multiple_choice') {
        foreach ($opts as $i => $o) {
            if ($o->is_correct) {
                $mcDefault = (int) $i;
                break;
            }
        }
    } elseif ($useOld && old('type') === 'multiple_choice') {
        $mcDefault = (int) old('mc_correct_index', 0);
    }
    $tgmVal = $useOld ? old('text_grading_mode', 'auto') : (($isAdd || ! $question) ? 'auto' : ($question->text_grading_mode ?? 'auto'));
    $tfDefault = 'true';
    if (! $isAdd && $question && $question->type === 'true_false') {
        $c = $opts->firstWhere('is_correct', true);
        $tfDefault = $c && (int) $c->sort_order === 0 ? 'true' : 'false';
    }
@endphp
<form method="post" action="{{ $formAction }}" class="border rounded p-3 mb-3 training-question-form" data-remove-choice-title="{{ e(__('Training question remove choice')) }}">
    @csrf
    @if (! $isAdd)
        @method('PUT')
    @endif
    <input type="hidden" name="form_question_id" value="{{ $fq }}">
    <div class="mb-2">
        <label class="form-label small mb-1">{{ __('Training question type label') }}</label>
        <select name="type" class="form-select form-select-sm training-q-type" required>
            <option value="multiple_choice" @selected($typeVal === 'multiple_choice')>{{ __('Training question type multiple_choice') }}</option>
            <option value="multiple_select" @selected($typeVal === 'multiple_select')>{{ __('Training question type multiple_select') }}</option>
            <option value="true_false" @selected($typeVal === 'true_false')>{{ __('Training question type true_false') }}</option>
            <option value="text" @selected($typeVal === 'text')>{{ __('Training question type text') }}</option>
        </select>
    </div>
    <div class="mb-2">
        <label class="form-label small mb-1">{{ __('Question') }}</label>
        <textarea name="question_text" class="form-control form-control-sm" rows="2" required placeholder="{{ __('Training question stem placeholder') }}">{{ $useOld ? old('question_text') : ($isAdd ? '' : $question->question_text) }}</textarea>
    </div>
    <div class="row mb-2">
        <div class="col-md-4">
            <label class="form-label small mb-1">{{ __('Points') }}</label>
            <input type="number" name="points" class="form-control form-control-sm" value="{{ $useOld ? old('points') : ($isAdd ? 1 : $question->points) }}" min="1" max="1000" required>
        </div>
        @if (! $isAdd)
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Training question sort order') }}</label>
                <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $useOld ? old('sort_order') : $question->sort_order }}" min="0">
            </div>
        @endif
    </div>
    <div class="training-q-panel-options mb-2">
        <label class="form-label small mb-1">{{ __('Training question choices') }}</label>
        <p class="small text-muted mb-1">{{ __('Training question choices hint') }}</p>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-1">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Training question choice text') }}</th>
                        <th class="text-center" style="width: 6rem;">{{ __('Training question correct mark') }}</th>
                        <th class="text-center" style="width: 3.5rem;"><span class="visually-hidden">{{ __('Training question remove choice') }}</span></th>
                    </tr>
                </thead>
                <tbody class="training-q-options-body">
                    @for ($qi = 0; $qi < $numRows; $qi++)
                        @php
                            $labelVal = $useOld ? old('options.'.$qi.'.label', '') : ($opts[$qi]->label ?? '');
                            $chkMs = $useOld ? old('options.'.$qi.'.is_correct') : ($opts[$qi]->is_correct ?? false);
                            $mcChecked = $useOld
                                ? (old('type') !== 'multiple_select' && (string) old('mc_correct_index', '0') === (string) $qi)
                                : ($typeVal === 'multiple_choice' && (int) $mcDefault === (int) $qi);
                        @endphp
                        <tr>
                            <td>
                                <input type="text" name="options[{{ $qi }}][label]" class="form-control form-control-sm" value="{{ $labelVal }}">
                            </td>
                            <td class="text-center align-middle">
                                <span class="training-q-correct-mc">
                                    <input type="radio" name="mc_correct_index_{{ $fq }}" value="{{ $qi }}" class="form-check-input" @checked($mcChecked)>
                                </span>
                                <span class="training-q-correct-ms">
                                    <input type="checkbox" name="options[{{ $qi }}][is_correct]" value="1" class="form-check-input" @checked($chkMs)>
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger training-q-remove-option" title="{{ __('Training question remove choice') }}" aria-label="{{ __('Training question remove choice') }}">&times;</button>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary training-q-add-option">{{ __('Training question add choice') }}</button>
    </div>
    <div class="training-q-panel-tf mb-2 d-none">
        <label class="form-label small mb-1">{{ __('Training question correct answer') }}</label>
        <div class="d-flex flex-wrap gap-3">
            <label class="mb-0"><input type="radio" name="tf_correct_{{ $fq }}" value="true" class="me-1" @checked($useOld ? old('tf_correct', 'true') === 'true' : $tfDefault === 'true')>{{ __('True') }}</label>
            <label class="mb-0"><input type="radio" name="tf_correct_{{ $fq }}" value="false" class="me-1" @checked($useOld ? old('tf_correct') === 'false' : $tfDefault === 'false')>{{ __('False') }}</label>
        </div>
    </div>
    <div class="training-q-panel-text mb-2 d-none">
        <div class="mb-2">
            <label class="form-label small mb-1">{{ __('Training question text grading') }}</label>
            <select name="text_grading_mode" class="form-select form-select-sm">
                <option value="auto" @selected($tgmVal === 'auto')>{{ __('Training question grading auto') }}</option>
                <option value="manual" @selected($tgmVal === 'manual')>{{ __('Training question grading manual') }}</option>
            </select>
        </div>
        <div class="mb-2">
            <label class="form-label small mb-1">{{ __('Correct answer (text auto)') }}</label>
            <input type="text" name="correct_answer" class="form-control form-control-sm" value="{{ $useOld ? old('correct_answer') : ($isAdd ? '' : ($question->correct_answer ?? '')) }}" placeholder="{{ __('Training question correct answer auto placeholder') }}">
        </div>
        <label class="small"><input type="checkbox" name="case_sensitive" value="1" class="me-1" @checked($useOld ? old('case_sensitive') : (! $isAdd && $question && $question->case_sensitive))>{{ __('Case sensitive') }}</label>
    </div>
    @if ($useOld)
        @foreach (['question_text', 'points', 'type', 'options', 'mc_correct_index', 'text_grading_mode', 'correct_answer', 'sort_order'] as $qErr)
            @error($qErr)
                <div class="text-danger small mb-1">{{ $message }}</div>
            @enderror
        @endforeach
    @endif
    <button type="submit" class="btn btn-sm btn-primary">{{ $submitLabel }}</button>
</form>
