@include('document-settings.partials.document-layout-block-positions', [
    'positionScope' => '.doc-layout-canvas .doc-layout-paper-scale',
    'blockMeta' => $blockMeta ?? [],
    'layout' => $layout ?? [],
])
<style>
    .doc-layout-canvas .doc-layout-paper-scale .resignation-doc {
        position: relative;
        min-height: 240mm;
        padding: 0 12px;
    }
    .doc-layout-canvas .doc-layout-paper-scale .doc-layout-block {
        outline: 1px dashed rgba(13, 110, 253, 0.45);
        outline-offset: 1px;
        cursor: move;
        z-index: 3;
        background: rgba(255, 255, 255, 0.02);
        touch-action: none;
    }
    .doc-layout-canvas .doc-layout-paper-scale .doc-layout-block.is-dragging {
        outline-color: #dc3545;
        z-index: 10;
        background: rgba(255, 255, 255, 0.85);
    }
    .doc-layout-canvas .doc-layout-paper-scale .doc-layout-block.is-resizing {
        outline-color: #198754;
        z-index: 11;
    }
    .doc-layout-canvas .doc-layout-paper-scale .quotation-letterhead {
        pointer-events: none;
    }
</style>
