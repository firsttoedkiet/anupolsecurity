@php
    $previewMode = $previewMode ?? 'standard';
@endphp
@if ($previewMode === 'module' && ! empty($modulePreview))
    @if (! empty($layout['enabled']))
        <p class="small text-muted mb-0">{{ __('document_settings.preview_layout_active_note') }}</p>
    @else
        <p class="small text-muted mb-0">{{ __('document_settings.preview_saved_layout_note') }}</p>
    @endif
@elseif ($previewMode === 'quotation' && ! empty($quotation))
    @if (! empty($layout['enabled']))
        <p class="small text-muted mb-0">{{ __('document_settings.preview_layout_active_note') }}</p>
    @else
        <p class="small text-muted mb-0">{{ __('document_settings.preview_saved_layout_note') }}</p>
    @endif
@elseif ($previewMode === 'resignation-form' && ! empty($form))
    @if (! empty($layout['enabled']))
        <p class="small text-muted mb-0">{{ __('document_settings.preview_layout_active_note') }}</p>
    @else
        <p class="small text-muted mb-0">{{ __('document_settings.preview_saved_layout_note') }}</p>
    @endif
@elseif ($previewMode === 'standard')
    @if (! empty($layout['enabled']))
        <p class="small text-muted mb-0">{{ __('document_settings.preview_layout_active_note') }}</p>
    @else
        <p class="small text-muted mb-0">{{ __('document_settings.preview_standard_note') }}</p>
    @endif
@endif
