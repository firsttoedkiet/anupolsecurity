@php
    $templateKey = $templateKey ?? '';
    if (! empty($layoutOverride) && is_array($layoutOverride)) {
        $layout = $layoutOverride;
    } else {
        $layout = documentLayout($templateKey);
    }
    $applyLayout = ! empty($layout['enabled']) || ! empty($forceLayoutPreview);
    $rootClass = 'doc-layout-root-' . str_replace('-', '_', $templateKey);
@endphp
@if ($applyLayout && ! empty($layout['blocks']))
    <style>
        .{{ $rootClass }} {
            position: relative;
            min-height: 240mm;
        }
        .{{ $rootClass }} .doc-layout-block {
            position: absolute;
            box-sizing: border-box;
        }
        @foreach ($layout['blocks'] as $blockId => $block)
        .{{ $rootClass }} .doc-layout-block[data-block="{{ $blockId }}"] {
            top: {{ $block['top_mm'] }}mm;
            left: {{ $block['left_mm'] }}mm;
            width: {{ $block['width_mm'] }}mm;
            font-size: {{ $block['font_px'] }}px;
            @if (! empty($block['height_mm']))
            min-height: {{ $block['height_mm'] }}mm;
            height: {{ $block['height_mm'] }}mm;
            overflow: hidden;
            @endif
        }
        @endforeach
    </style>
@endif
