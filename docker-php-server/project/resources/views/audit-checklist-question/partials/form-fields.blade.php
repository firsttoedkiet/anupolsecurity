<div class="row g-3">
    <div class="col-md-12">
        <div class="form-group">
            {{ Form::label('unit_scope', __('audit checklist question_master_unit_scope'), ['class' => 'form-label']) }}
            <input type="text" name="unit_scope" id="unit_scope" maxlength="191" required autocomplete="off"
                list="audit_scope_question_suggestions"
                class="form-control {{ $errors->has('unit_scope') ? 'is-invalid' : '' }}"
                value="{{ old('unit_scope', $question->unit_scope ?? '') }}">
            <datalist id="audit_scope_question_suggestions">
                @foreach (($scopeSuggestions ?? []) as $s)
                    <option value="{{ $s }}">{{ $s }}</option>
                @endforeach
            </datalist>
            @error('unit_scope')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <small class="text-muted">{{ __('audit checklist question_master_unit_scope hint') }}</small>
        </div>
    </div>
    <div class="col-md-8">
        <div class="form-group">
            {{ Form::label('section_name', __('audit_checklist_question section'), ['class' => 'form-label']) }}
            {{ Form::text(
                'section_name',
                old('section_name', $question->section_name),
                ['class' => 'form-control' . ($errors->has('section_name') ? ' is-invalid' : ''), 'required' => true],
            ) }}
            @error('section_name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group">
            {{ Form::label('question_code', __('audit_checklist_question code'), ['class' => 'form-label']) }}
            {{ Form::text(
                'question_code',
                old('question_code', $question->question_code),
                ['class' => 'form-control' . ($errors->has('question_code') ? ' is-invalid' : ''), 'required' => true],
            ) }}
            @error('question_code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group">
            {{ Form::label('sort_order', __('audit_checklist_question sort'), ['class' => 'form-label']) }}
            {{ Form::number('sort_order', old('sort_order', $question->sort_order ?? 0), [
                'class' => 'form-control' . ($errors->has('sort_order') ? ' is-invalid' : ''),
                'min' => 0,
            ]) }}
            @error('sort_order')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-12">
        <div class="form-group">
            {{ Form::label('question_text', __('audit_checklist_question text'), ['class' => 'form-label']) }}
            {{ Form::textarea('question_text', old('question_text', $question->question_text), [
                'class' => 'form-control' . ($errors->has('question_text') ? ' is-invalid' : ''),
                'rows' => 5,
                'required' => true,
            ]) }}
            @error('question_text')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
