@php
    $paperScale = $scale ?? 0.82;
@endphp
@include('document-settings.partials.layout-editor-block-styles')
@include('partials.print-company-letterhead-styles', [
    'letterheadLogoMaxHeight' => '92px',
    'letterheadCertMaxHeight' => '52px',
])
@include('quotation.partials.quotation-document-styles', [
    'styleScope' => '#document-print .quotation-document',
    'wrapInStyleTag' => true,
])
@include('quotation.partials.print-layout-styles')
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
    .doc-layout-canvas .doc-layout-paper-scale .quotation-document {
        width: 100%;
        max-width: 100%;
        font-size: 13px;
        line-height: 1.45;
    }
</style>
<div class="doc-layout-paper-scale">
    <div id="document-print">
        @include('partials.print-company-letterhead-settings', [
            'settings' => $settings,
            'letterheadLogoMaxHeight' => '92px',
            'letterheadCertMaxHeight' => '52px',
            'skipLetterheadStyles' => true,
        ])
        <div class="quotation-document quotation-print-sheet" data-item-rows="{{ $previewQuotation->items->count() }}">
            @include('quotation.partials.document-body', [
                'quotation' => $previewQuotation,
                'settings' => $settings,
                'layoutEditorMode' => true,
                'skipLetterhead' => true,
            ])
        </div>
    </div>
</div>
