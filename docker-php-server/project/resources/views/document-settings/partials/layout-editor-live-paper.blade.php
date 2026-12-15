@php
    $paperScale = $scale ?? 0.48;
@endphp
@include('document-settings.partials.layout-editor-block-styles')
@include('partials.print-company-letterhead-styles', [
    'letterheadLogoMaxHeight' => '92px',
    'letterheadCertMaxHeight' => '52px',
])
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
    .doc-layout-canvas .doc-layout-paper-scale .resignation-print-sheet {
        min-height: auto;
    }
    .doc-layout-canvas .doc-layout-paper-scale .resignation-print-sheet > .card-body {
        padding: 0 !important;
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
        @include('resignation-form.partials.print-layout-styles')
        <div class="card bg-white border-0 shadow-none resignation-print-sheet">
            <div class="card-body paper-form">
                @include('resignation-form.partials.document-body', [
                    'form' => $previewForm,
                    'layoutEditorMode' => true,
                ])
            </div>
        </div>
    </div>
</div>
