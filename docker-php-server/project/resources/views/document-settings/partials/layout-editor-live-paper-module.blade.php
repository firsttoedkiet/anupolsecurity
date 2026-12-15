@php
    $paperScale = $scale ?? 0.82;
    $moduleBodyView = $modulePreview['bodyView'] ?? null;
    $moduleStylesView = $modulePreview['stylesView'] ?? null;
    $moduleVar = $modulePreview['varName'] ?? 'model';
    $moduleModel = $modulePreview['model'] ?? null;
@endphp
@if ($moduleBodyView)
    @include('document-settings.partials.layout-editor-block-styles', [
        'blockMeta' => $blockMeta ?? [],
        'layout' => $layout ?? [],
    ])
    @include('partials.print-company-letterhead-styles', [
        'letterheadLogoMaxHeight' => '92px',
        'letterheadCertMaxHeight' => '52px',
    ])
    @php
        $moduleStyleScope = $modulePreview['styleScope'] ?? '#document-print ';
    @endphp
    @if ($moduleStylesView && view()->exists($moduleStylesView))
        @include($moduleStylesView, ['styleScope' => $moduleStyleScope])
    @endif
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
        .doc-layout-canvas .doc-layout-paper-scale .sr-paper,
        .doc-layout-canvas .doc-layout-paper-scale .gir-paper {
            width: 100%;
        }
        .doc-layout-canvas .doc-layout-paper-scale .doc-layout-block[data-block="body"] {
            overflow: visible;
            height: auto !important;
            min-height: 30mm;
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
            <div class="sr-paper">
                @include($moduleBodyView, [
                    $moduleVar => $moduleModel,
                    'layoutEditorMode' => true,
                    'layout' => $layout,
                ])
            </div>
        </div>
    </div>
@endif
