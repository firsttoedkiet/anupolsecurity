{{-- ตำแหน่งบล็อก — ใช้ร่วมกันระหว่าง layout editor และ preview กระดาษ --}}
@php
    $positionScope = $positionScope ?? '.doc-layout-canvas .doc-layout-paper-scale';
    $blockMeta = $blockMeta ?? [];
    $layout = $layout ?? [];
@endphp
<style>
    {{ $positionScope }} .doc-layout-root-guard_inspection_report,
    {{ $positionScope }} .doc-layout-root-leave,
    {{ $positionScope }} .doc-layout-root-stock_requisition,
    {{ $positionScope }} .doc-layout-root-quotation,
    {{ $positionScope }} .doc-standard-doc {
        position: relative;
        min-height: 240mm;
    }
    {{ $positionScope }} .doc-layout-block {
        position: absolute;
        box-sizing: border-box;
    }
    @foreach ($blockMeta as $blockId => $meta)
        @php
            $pos = $layout['blocks'][$blockId] ?? [];
            $top = $pos['top_mm'] ?? ($meta['top_mm'] ?? 0);
            $left = $pos['left_mm'] ?? ($meta['left_mm'] ?? 0);
            $width = $pos['width_mm'] ?? ($meta['width_mm'] ?? 180);
            $font = $pos['font_px'] ?? ($meta['font_px'] ?? 12);
            $height = $pos['height_mm'] ?? null;
        @endphp
        {{ $positionScope }} .doc-layout-block[data-block="{{ $blockId }}"] {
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
    {{ $positionScope }} .doc-layout-block[data-block="body"] {
        overflow: visible;
        height: auto !important;
        min-height: 20mm;
    }
</style>
