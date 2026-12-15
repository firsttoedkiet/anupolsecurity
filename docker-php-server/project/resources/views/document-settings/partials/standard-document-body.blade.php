@php
    $templateKey = $templateKey ?? 'document';
    $settings = $settings ?? settings();
    $rootClass = 'doc-layout-root-' . str_replace('-', '_', $templateKey);
@endphp

@if (empty($layoutEditorMode))
    @include('partials.document-layout-styles', [
        'templateKey' => $templateKey,
        'layoutOverride' => $layoutOverride ?? null,
        'forceLayoutPreview' => $forceLayoutPreview ?? false,
    ])
@endif

@if (empty($skipLetterhead))
    @include('partials.print-company-letterhead-settings', [
        'settings' => $settings,
        'letterheadLogoMaxHeight' => $letterheadLogoMaxHeight ?? '92px',
        'letterheadCertMaxHeight' => $letterheadCertMaxHeight ?? '52px',
        'skipLetterheadStyles' => $skipLetterheadStyles ?? false,
    ])
@endif

<div class="doc-standard-doc {{ $rootClass }}">
    @foreach ($blockMeta as $blockId => $meta)
        <div class="doc-layout-block doc-layout-draggable"
             data-block="{{ $blockId }}"
             data-block-id="{{ $blockId }}">
            @include('document-settings.partials.standard-block-sample', [
                'blockId' => $blockId,
                'meta' => $meta,
                'template' => $template,
            ])
        </div>
    @endforeach
</div>
