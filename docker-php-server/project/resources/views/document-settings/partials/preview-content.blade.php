@php
    $previewMode = $previewMode ?? 'generic';
    $settings = $settings ?? settings();
@endphp

@if ($previewMode === 'module' && ! empty($modulePreview))
    @include('partials.print-company-letterhead-settings', [
        'settings' => $settings,
        'letterheadLogoMaxHeight' => '92px',
        'letterheadCertMaxHeight' => '52px',
        'skipLetterheadStyles' => true,
    ])
    @php
        $moduleStyleScope = $modulePreview['styleScope'] ?? '#document-print ';
    @endphp
    @if (! empty($modulePreview['stylesView']) && view()->exists($modulePreview['stylesView']))
        @include($modulePreview['stylesView'], ['styleScope' => $moduleStyleScope])
    @endif
    @include('document-settings.partials.document-layout-block-positions', [
        'positionScope' => '#document-print',
        'blockMeta' => $blockMeta ?? [],
        'layout' => $layout ?? [],
    ])
    @include($modulePreview['bodyView'], [
        $modulePreview['varName'] => $modulePreview['model'],
        'layoutEditorMode' => true,
        'layout' => $layout,
    ])
@elseif ($previewMode === 'quotation' && ! empty($quotation))
    @include('partials.print-company-letterhead-settings', [
        'settings' => $settings,
        'letterheadLogoMaxHeight' => '92px',
        'letterheadCertMaxHeight' => '52px',
        'skipLetterheadStyles' => true,
    ])
    @include('quotation.partials.quotation-document-styles', [
        'styleScope' => '#document-print .quotation-document',
    ])
    @include('quotation.partials.print-layout-styles')
    <div class="quotation-document" data-item-rows="{{ $quotation->items->count() }}">
        @include('quotation.partials.document-body', [
            'quotation' => $quotation,
            'settings' => $settings,
            'layoutEditorMode' => false,
            'skipLetterhead' => true,
            'layoutOverride' => $layout,
            'forceLayoutPreview' => true,
        ])
    </div>
@elseif ($previewMode === 'resignation-form' && ! empty($form))
    @include('partials.print-company-letterhead-settings', [
        'settings' => $settings,
        'letterheadLogoMaxHeight' => '92px',
        'letterheadCertMaxHeight' => '52px',
        'skipLetterheadStyles' => true,
    ])
    @include('resignation-form.partials.print-layout-styles')
    <div class="card bg-white border-0 shadow-none resignation-print-sheet">
        <div class="card-body paper-form">
            @include('resignation-form.partials.document-body', [
                'form' => $form,
                'layoutOverride' => $layout,
                'forceLayoutPreview' => true,
            ])
        </div>
    </div>
@elseif ($previewMode === 'standard')
    @include('partials.print-company-letterhead-styles', [
        'letterheadLogoMaxHeight' => '92px',
        'letterheadCertMaxHeight' => '52px',
    ])
    @include('document-settings.partials.standard-document-styles')
    @include('document-settings.partials.preview-layout-block-styles', [
        'layout' => $layout,
        'blockMeta' => $blockMeta,
    ])
    @include('document-settings.partials.standard-document-body', [
        'templateKey' => $templateKey ?? $key ?? 'document',
        'template' => $template,
        'blockMeta' => $blockMeta,
        'layout' => $layout,
        'settings' => $settings,
        'layoutEditorMode' => true,
        'skipLetterheadStyles' => true,
        'letterheadLogoMaxHeight' => '92px',
        'letterheadCertMaxHeight' => '52px',
    ])
@endif
