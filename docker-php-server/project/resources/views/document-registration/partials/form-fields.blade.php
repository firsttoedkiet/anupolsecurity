@php
    $doc = $documentRegistration ?? null;
@endphp
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('document registration field type') }} <span class="text-danger">*</span></label>
        {{ Form::select(
            'document_type',
            ['' => __('Select')] + $typeLabels,
            old('document_type', $doc->document_type ?? null),
            [
                'class' => 'form-control' . ($errors->has('document_type') ? ' is-invalid' : ''),
                'id' => 'document_type',
                'required' => true,
            ],
        ) }}
        @error('document_type')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3" id="other_type_wrap" style="display: none;">
        <label class="form-label">{{ __('document registration field other label') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'other_type_label',
            old('other_type_label', $doc->other_type_label ?? ''),
            ['class' => 'form-control' . ($errors->has('other_type_label') ? ' is-invalid' : ''), 'id' => 'other_type_label', 'maxlength' => 255],
        ) }}
        @error('other_type_label')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('document registration field code') }}</label>
        {{ Form::text(
            'document_code',
            old('document_code', $doc->document_code ?? ''),
            ['class' => 'form-control' . ($errors->has('document_code') ? ' is-invalid' : ''), 'maxlength' => 255],
        ) }}
        @error('document_code')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('document registration field title') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'title',
            old('title', $doc->title ?? ''),
            ['class' => 'form-control' . ($errors->has('title') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 2000],
        ) }}
        @error('title')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('document registration field revision no') }}</label>
        {{ Form::text(
            'revision_no',
            old('revision_no', $doc->revision_no ?? ''),
            ['class' => 'form-control' . ($errors->has('revision_no') ? ' is-invalid' : ''), 'maxlength' => 64],
        ) }}
        @error('revision_no')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('document registration field revision date') }}</label>
        {{ Form::date(
            'revision_date',
            old('revision_date', $doc && $doc->revision_date ? $doc->revision_date->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('revision_date') ? ' is-invalid' : '')],
        ) }}
        @error('revision_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('document registration field effective date') }}</label>
        {{ Form::date(
            'effective_date',
            old('effective_date', $doc && $doc->effective_date ? $doc->effective_date->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('effective_date') ? ' is-invalid' : '')],
        ) }}
        @error('effective_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
</div>
@push('script-page')
<script>
(function () {
    function syncOther() {
        var sel = document.getElementById('document_type');
        var wrap = document.getElementById('other_type_wrap');
        if (!sel || !wrap) return;
        var v = sel.value;
        wrap.style.display = (v === '{{ \App\Models\DocumentRegistration::TYPE_OTHER }}') ? 'block' : 'none';
    }
    document.addEventListener('DOMContentLoaded', function () {
        var sel = document.getElementById('document_type');
        if (sel) {
            sel.addEventListener('change', syncOther);
            syncOther();
        }
    });
})();
</script>
@endpush
