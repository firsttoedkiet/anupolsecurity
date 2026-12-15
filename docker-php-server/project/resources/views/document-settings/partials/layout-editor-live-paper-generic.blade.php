@php
    $paperScale = $scale ?? 0.82;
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
        font-family: Sarabun, 'TH Sarabun New', sans-serif;
        color: #111;
    }
    .doc-layout-generic-sheet {
        position: relative;
        min-height: 240mm;
        padding: 0 4mm;
        font-size: 12px;
        line-height: 1.55;
    }
    .doc-layout-generic-sheet .doc-layout-block {
        box-sizing: border-box;
        padding: 2px 4px;
        outline: 1px dashed rgba(13, 110, 253, 0.45);
        outline-offset: 1px;
        background: rgba(255, 255, 255, 0.92);
        z-index: 2;
        cursor: move;
    }
    .doc-layout-generic-sheet .doc-layout-block.is-dragging {
        outline-color: #dc3545;
        z-index: 10;
    }
    .doc-layout-generic-sheet .doc-layout-block-label {
        font-size: 9px;
        font-weight: 700;
        color: #0d6efd;
        margin-bottom: 2px;
    }
    .doc-layout-generic-sheet .quotation-letterhead {
        pointer-events: none;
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
        <div class="doc-layout-generic-sheet">
            @foreach ($blockMeta as $blockId => $meta)
                @php
                    $pos = $layout['blocks'][$blockId] ?? [];
                    $top = $pos['top_mm'] ?? ($meta['top_mm'] ?? 0);
                    $left = $pos['left_mm'] ?? ($meta['left_mm'] ?? 0);
                    $width = $pos['width_mm'] ?? ($meta['width_mm'] ?? 180);
                    $font = $pos['font_px'] ?? ($meta['font_px'] ?? 12);
                @endphp
                <div class="doc-layout-block doc-layout-draggable"
                     data-block="{{ $blockId }}"
                     data-block-id="{{ $blockId }}"
                     data-top-mm="{{ $top }}"
                     data-left-mm="{{ $left }}"
                     style="top: {{ $top }}mm; left: {{ $left }}mm; width: {{ $width }}mm; font-size: {{ $font }}px;">
                    <div class="doc-layout-block-label">{{ $meta['label'] ?? $blockId }}</div>
                    <div>{{ $meta['sample'] ?? '' }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
