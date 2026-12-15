@php
    $titleValue = isset($role) ? $role->name : null;
    $titleAttrs = ['class' => 'form-control', 'placeholder' => __('Enter role title')];
    if (isset($role) && in_array($role->name, ['tenant', 'maintainer'], true)) {
        $titleAttrs['readonly'] = 'readonly';
    }
@endphp
<div class="form-group">
    {{ Form::label('title', __('Role Title'), ['class' => 'form-label']) }}
    {{ Form::text('title', $titleValue, $titleAttrs) }}
</div>
