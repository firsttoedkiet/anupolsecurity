@php
    $paperScale = $scale ?? 0.82;
    $templateKey = $templateKey ?? 'document';
@endphp
@include('document-settings.partials.layout-editor-block-styles')
@include('partials.print-company-letterhead-styles', [
    'letterheadLogoMaxHeight' => '92px',
    'letterheadCertMaxHeight' => '52px',
])
@include('document-settings.partials.standard-document-styles')
<style>
    .doc-layout-canvas .doc-layout-paper-scale {
        width: 210mm;
        height: 297mm;
        transform: scale({{ $paperScale }});
        transform-origin: top left;
        background: #fff;
    }
    .doc-layout-canvas .doc-layout-paper-scale #document-print {
        width: 210mm;
        min-height: 297mm;
        box-sizing: border-box;
        padding: 6mm 8mm 8mm;
    }
</style>
<div class="doc-layout-paper-scale">
    <div id="document-print">
        @include('document-settings.partials.standard-document-body', [
            'templateKey' => $templateKey,
            'template' => $template,
            'blockMeta' => $blockMeta,
            'layout' => $layout,
            'settings' => $settings,
            'layoutEditorMode' => true,
            'skipLetterhead' => false,
            'skipLetterheadStyles' => true,
            'letterheadLogoMaxHeight' => '92px',
            'letterheadCertMaxHeight' => '52px',
        ])
    </div>
</div>
