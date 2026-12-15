<style>
    #document-print .doc-standard-doc {
        position: relative;
        min-height: 240mm;
    }
    #document-print .doc-standard-doc .doc-layout-block {
        position: absolute;
        box-sizing: border-box;
    }
    @foreach ($blockMeta as $blockId => $meta)
        @php
            $pos = $layout['blocks'][$blockId] ?? [];
            $hasSaved = isset($layout['blocks'][$blockId]) && is_array($layout['blocks'][$blockId]);
            $top = $hasSaved ? ($pos['top_mm'] ?? ($meta['top_mm'] ?? 0)) : ($meta['top_mm'] ?? 0);
            $left = $hasSaved ? ($pos['left_mm'] ?? ($meta['left_mm'] ?? 0)) : ($meta['left_mm'] ?? 0);
            $width = $hasSaved ? ($pos['width_mm'] ?? ($meta['width_mm'] ?? 180)) : ($meta['width_mm'] ?? 180);
            $font = $hasSaved ? ($pos['font_px'] ?? ($meta['font_px'] ?? 12)) : ($meta['font_px'] ?? 12);
            $height = $hasSaved ? ($pos['height_mm'] ?? null) : null;
        @endphp
        #document-print .doc-standard-doc .doc-layout-block[data-block="{{ $blockId }}"] {
            top: {{ $top }}mm;
            left: {{ $left }}mm;
            width: {{ $width }}mm;
            font-size: {{ $font }}px;
            @if ($height)
            min-height: {{ $height }}mm;
            height: {{ $height }}mm;
            overflow: hidden;
            @endif
        }
    @endforeach
</style>
