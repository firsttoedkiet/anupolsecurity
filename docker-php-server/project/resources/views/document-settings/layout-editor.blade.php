@extends('layouts.app')

@section('page-title')
    {{ __('document_settings.layout_editor_title', ['name' => $template['label'] ?? $key]) }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('document-settings.index') }}">{{ __('document_settings.title') }}</a></li>
    <li class="breadcrumb-item active">{{ $template['label'] ?? $key }}</li>
@endsection

@push('script-page')
<script>
(function () {
    var canvas = document.getElementById('doc-layout-canvas');
    if (!canvas) return;

    var livePaper = canvas.dataset.livePaper === '1';
    var layoutActive = canvas.dataset.layoutActive === '1';
    var layoutEnabledInput = document.getElementById('layout_enabled');
    var scale = parseFloat(canvas.dataset.scale || '0.55');
    var fullMmToPx = 96 / 25.4;
    var mmToPx = fullMmToPx * scale;
    var mmPerScreenPx = livePaper ? (25.4 / 96 / scale) : (1 / mmToPx);

    function applyLivePaperFit() {
        if (!livePaper) {
            return;
        }
        var wrap = document.querySelector('.doc-layout-canvas-wrap');
        if (!wrap) {
            return;
        }
        var avail = Math.max(360, wrap.clientWidth - 20);
        var fullW = 210 * fullMmToPx;
        scale = Math.min(0.95, Math.max(0.62, avail / fullW));
        canvas.dataset.scale = String(scale);
        mmToPx = fullMmToPx * scale;
        mmPerScreenPx = 25.4 / 96 / scale;
        canvas.style.width = (210 * mmToPx) + 'px';
        canvas.style.height = (297 * mmToPx) + 'px';
        var scaler = canvas.querySelector('.doc-layout-paper-scale');
        if (scaler) {
            scaler.style.transform = 'scale(' + scale + ')';
        }
    }

    function scheduleLivePaperFit() {
        applyLivePaperFit();
        requestAnimationFrame(applyLivePaperFit);
    }
    scheduleLivePaperFit();
    window.addEventListener('load', scheduleLivePaperFit);
    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(applyLivePaperFit, 120);
    });
    var active = null;
    var activeMode = null;
    var startX = 0;
    var startY = 0;
    var startLeft = 0;
    var startTop = 0;
    var startWidth = 0;
    var startHeight = 0;

    function syncInput(blockId, field, value) {
        var el = document.querySelector('#doc-layout-save-form [data-field="' + field + '"][data-block-id="' + blockId + '"]');
        if (el) {
            el.value = value;
        }
    }

    function formValue(blockId, field, fallback) {
        var el = document.querySelector('#doc-layout-save-form [data-field="' + field + '"][data-block-id="' + blockId + '"]');
        if (!el || el.value === '') {
            return fallback;
        }
        return parseFloat(el.value);
    }

    function applyBlockWidth(el, widthMm) {
        widthMm = Math.max(20, Math.min(210, widthMm));
        el.dataset.widthMm = widthMm.toFixed(1);
        if (livePaper) {
            el.style.width = widthMm.toFixed(1) + 'mm';
        } else {
            el.style.width = (widthMm * mmToPx) + 'px';
        }
        syncInput(el.dataset.blockId, 'width_mm', widthMm.toFixed(1));
    }

    function applyBlockHeight(el, heightMm) {
        heightMm = Math.max(8, Math.min(280, heightMm));
        el.dataset.heightMm = heightMm.toFixed(1);
        el.style.minHeight = heightMm.toFixed(1) + 'mm';
        el.style.height = heightMm.toFixed(1) + 'mm';
        el.style.overflow = 'hidden';
        syncInput(el.dataset.blockId, 'height_mm', heightMm.toFixed(1));
    }

    function clearBlockHeight(el) {
        delete el.dataset.heightMm;
        el.style.minHeight = '';
        el.style.height = '';
        el.style.overflow = '';
        syncInput(el.dataset.blockId, 'height_mm', '');
    }

    function currentBlockHeightMm(el) {
        if (el.dataset.heightMm) {
            return parseFloat(el.dataset.heightMm);
        }
        var fromForm = formValue(el.dataset.blockId, 'height_mm', 0);
        if (fromForm > 0) {
            return fromForm;
        }
        return Math.max(8, el.offsetHeight * mmPerScreenPx);
    }

    function ensureResizeHandles(el) {
        if (el.querySelector('.doc-layout-resize-handle')) {
            return;
        }
        ['e', 's', 'se'].forEach(function (dir) {
            var handle = document.createElement('span');
            handle.className = 'doc-layout-resize-handle doc-layout-resize-' + dir;
            handle.setAttribute('role', 'presentation');
            handle.addEventListener('mousedown', function (e) {
                e.preventDefault();
                e.stopPropagation();
                active = el;
                activeMode = 'resize-' + dir;
                startX = e.clientX;
                startY = e.clientY;
                startWidth = parseFloat(el.dataset.widthMm || formValue(el.dataset.blockId, 'width_mm', 180));
                startHeight = currentBlockHeightMm(el);
                el.classList.add('is-resizing');
            });
            el.appendChild(handle);
        });
    }

    function bindBlock(el) {
        ensureResizeHandles(el);
        el.addEventListener('mousedown', function (e) {
            if (e.target.closest('.doc-layout-resize-handle') || e.target.closest('input')) {
                return;
            }
            e.preventDefault();
            active = el;
            activeMode = 'move';
            startX = e.clientX;
            startY = e.clientY;
            startLeft = parseFloat(el.dataset.leftMm || '0');
            startTop = parseFloat(el.dataset.topMm || '0');
            el.classList.add('is-dragging');
        });
    }

    document.addEventListener('mousemove', function (e) {
        if (!active || !activeMode) {
            return;
        }
        var dx = (e.clientX - startX) * mmPerScreenPx;
        var dy = (e.clientY - startY) * mmPerScreenPx;
        if (activeMode === 'move') {
            var left = Math.max(0, Math.min(200, startLeft + dx));
            var top = Math.max(0, Math.min(280, startTop + dy));
            if (livePaper) {
                active.style.left = left.toFixed(1) + 'mm';
                active.style.top = top.toFixed(1) + 'mm';
            } else {
                active.style.left = (left * mmToPx) + 'px';
                active.style.top = (top * mmToPx) + 'px';
            }
            active.dataset.leftMm = left.toFixed(1);
            active.dataset.topMm = top.toFixed(1);
            syncInput(active.dataset.blockId, 'left_mm', left.toFixed(1));
            syncInput(active.dataset.blockId, 'top_mm', top.toFixed(1));
            return;
        }
        if (activeMode === 'resize-e' || activeMode === 'resize-se') {
            applyBlockWidth(active, startWidth + dx);
        }
        if (activeMode === 'resize-s' || activeMode === 'resize-se') {
            applyBlockHeight(active, startHeight + dy);
        }
    });

    document.addEventListener('mouseup', function () {
        if (active) {
            active.classList.remove('is-dragging');
            active.classList.remove('is-resizing');
        }
        active = null;
        activeMode = null;
    });

    function initLivePaperBlocks() {
        if (!livePaper) {
            return;
        }
        canvas.querySelectorAll('.doc-layout-block[data-block]').forEach(function (el) {
            var blockId = el.getAttribute('data-block');
            el.classList.add('doc-layout-draggable');
            if (!el.dataset.blockId) {
                el.dataset.blockId = blockId;
            }
            var topIn = document.querySelector('#doc-layout-save-form [data-field="top_mm"][data-block-id="' + blockId + '"]');
            var leftIn = document.querySelector('#doc-layout-save-form [data-field="left_mm"][data-block-id="' + blockId + '"]');
            if (topIn && topIn.value !== '') {
                el.dataset.topMm = topIn.value;
            } else if (!el.dataset.topMm && el.style.top) {
                el.dataset.topMm = parseFloat(el.style.top) || 0;
            }
            if (leftIn && leftIn.value !== '') {
                el.dataset.leftMm = leftIn.value;
            } else if (!el.dataset.leftMm && el.style.left) {
                el.dataset.leftMm = parseFloat(el.style.left) || 0;
            }
            var widthIn = document.querySelector('#doc-layout-save-form [data-field="width_mm"][data-block-id="' + blockId + '"]');
            var heightIn = document.querySelector('#doc-layout-save-form [data-field="height_mm"][data-block-id="' + blockId + '"]');
            if (widthIn && widthIn.value !== '') {
                el.dataset.widthMm = widthIn.value;
            }
            if (heightIn && heightIn.value !== '') {
                el.dataset.heightMm = heightIn.value;
                el.style.minHeight = heightIn.value + 'mm';
                el.style.height = heightIn.value + 'mm';
            }
        });
    }

    function bindAllDragBlocks() {
        initLivePaperBlocks();
        canvas.querySelectorAll('.doc-layout-draggable').forEach(function (el) {
            if (el.dataset.dragBound === '1') {
                return;
            }
            el.dataset.dragBound = '1';
            bindBlock(el);
        });
    }

    bindAllDragBlocks();
    window.addEventListener('load', bindAllDragBlocks);

    document.querySelectorAll('#doc-layout-save-form [data-field]').forEach(function (input) {
        input.addEventListener('change', function () {
            var blockId = input.dataset.blockId;
            var field = input.dataset.field;
            var el = canvas.querySelector('.doc-layout-draggable[data-block-id="' + blockId + '"]')
                || canvas.querySelector('.doc-layout-block[data-block="' + blockId + '"]');
            if (!el) return;
            if (field === 'top_mm' || field === 'left_mm') {
                var mm = parseFloat(input.value || '0');
                el.dataset[field === 'top_mm' ? 'topMm' : 'leftMm'] = mm;
                if (livePaper) {
                    if (field === 'top_mm') el.style.top = mm + 'mm';
                    if (field === 'left_mm') el.style.left = mm + 'mm';
                } else {
                    if (field === 'top_mm') el.style.top = (mm * mmToPx) + 'px';
                    if (field === 'left_mm') el.style.left = (mm * mmToPx) + 'px';
                }
            }
            if (field === 'width_mm') {
                applyBlockWidth(el, parseFloat(input.value || '180'));
            }
            if (field === 'height_mm') {
                if (input.value === '' || input.value === null) {
                    clearBlockHeight(el);
                } else {
                    applyBlockHeight(el, parseFloat(input.value));
                }
            }
            if (field === 'font_px') {
                el.style.fontSize = (parseInt(input.value || '12', 10)) + 'px';
            }
        });
    });

    document.getElementById('doc-layout-save-form').addEventListener('submit', function () {
        var blocks = {};
        var nodes = canvas.querySelectorAll('.doc-layout-draggable[data-block-id], .doc-layout-block[data-block]');
        nodes.forEach(function (el) {
            var id = el.dataset.blockId || el.getAttribute('data-block');
            if (!id || blocks[id]) {
                return;
            }
            var widthEl = document.querySelector('#doc-layout-save-form [data-field="width_mm"][data-block-id="' + id + '"]');
            var heightEl = document.querySelector('#doc-layout-save-form [data-field="height_mm"][data-block-id="' + id + '"]');
            var fontEl = document.querySelector('#doc-layout-save-form [data-field="font_px"][data-block-id="' + id + '"]');
            var row = {
                top_mm: parseFloat(el.dataset.topMm || '0'),
                left_mm: parseFloat(el.dataset.leftMm || '0'),
                width_mm: parseFloat((widthEl && widthEl.value) || el.dataset.widthMm || '180'),
                font_px: parseInt((fontEl && fontEl.value) || '12', 10)
            };
            if (heightEl && heightEl.value !== '') {
                row.height_mm = parseFloat(heightEl.value);
            } else if (el.dataset.heightMm) {
                row.height_mm = parseFloat(el.dataset.heightMm);
            }
            blocks[id] = row;
        });
        document.getElementById('layout_json').value = JSON.stringify({ blocks: blocks });
    });
})();
</script>
@endpush

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    @php
        $livePaperLike = ! empty($livePaperResignation) || ! empty($livePaperQuotation) || ! empty($livePaperModule);
        $scale = $livePaperLike ? 0.82 : 0.55;
        $mmToPx = (96 / 25.4) * $scale;
        $pageW = 210 * $mmToPx;
        $pageH = 297 * $mmToPx;
    @endphp

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="mb-0">{{ $template['label'] }}</h5>
                        <small class="text-muted">
                            {{ $livePaperLike ? __('document_settings.layout_drag_hint_live') : __('document_settings.layout_drag_hint') }}
                        </small>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @php
                            $previewPaperUrl = route('document-settings.preview', ['key' => $key]);
                            $previewPrintUrl = route('document-settings.preview', ['key' => $key, 'print' => 1]);
                        @endphp
                        <a href="{{ $previewPaperUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-file-type-pdf me-1"></i>{{ __('document_settings.preview_paper_pdf') }}
                        </a>
                        <a href="{{ $previewPrintUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">
                            <i class="ti ti-printer me-1"></i>{{ __('document_settings.print_sample') }}
                        </a>
                        <a href="{{ route('document-settings.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Back') }}</a>
                    </div>
                </div>
                <div class="card-body doc-layout-canvas-wrap overflow-auto p-3">
                    <div id="doc-layout-canvas" class="doc-layout-canvas mx-auto bg-white border shadow-sm" data-scale="{{ $scale }}"
                         data-live-paper="{{ $livePaperLike ? '1' : '0' }}"
                         data-layout-active="{{ ! empty($layout['enabled']) ? '1' : '0' }}"
                         style="width: {{ $pageW }}px; height: {{ $pageH }}px; position: relative; font-family: Sarabun, 'TH Sarabun New', sans-serif; overflow: hidden;">
                        <div class="doc-layout-canvas-label">{{ __('document_settings.a4_preview') }}</div>
                        @if (! empty($livePaperResignation) && $previewForm)
                            @include('document-settings.partials.layout-editor-live-paper', [
                                'scale' => $scale,
                                'settings' => $settings,
                                'previewForm' => $previewForm,
                                'layout' => $layout,
                                'blockMeta' => $blockMeta,
                            ])
                        @elseif (! empty($livePaperQuotation) && $previewQuotation)
                            @include('document-settings.partials.layout-editor-live-paper-quotation', [
                                'scale' => $scale,
                                'settings' => $settings,
                                'previewQuotation' => $previewQuotation,
                                'layout' => $layout,
                                'blockMeta' => $blockMeta,
                            ])
                        @elseif (! empty($livePaperModule) && ! empty($modulePreview))
                            @include('document-settings.partials.layout-editor-live-paper-module', [
                                'scale' => $scale,
                                'settings' => $settings,
                                'modulePreview' => $modulePreview,
                                'layout' => $layout,
                                'blockMeta' => $blockMeta,
                                'key' => $key,
                            ])
                        @elseif (! empty($livePaperPreview))
                            @include('document-settings.partials.layout-editor-live-paper-standard', [
                                'scale' => $scale,
                                'settings' => $settings,
                                'layout' => $layout,
                                'blockMeta' => $blockMeta,
                                'template' => $template,
                                'templateKey' => $key,
                            ])
                        @else
                            @foreach ($blockMeta as $blockId => $meta)
                                @php
                                    $pos = $layout['blocks'][$blockId] ?? [];
                                    $top = $pos['top_mm'] ?? ($meta['top_mm'] ?? 0);
                                    $left = $pos['left_mm'] ?? ($meta['left_mm'] ?? 0);
                                    $width = $pos['width_mm'] ?? ($meta['width_mm'] ?? 180);
                                    $font = $pos['font_px'] ?? ($meta['font_px'] ?? 12);
                                @endphp
                                <div class="doc-layout-draggable" data-block-id="{{ $blockId }}"
                                     data-top-mm="{{ $top }}" data-left-mm="{{ $left }}"
                                     style="position: absolute; top: {{ $top * $mmToPx }}px; left: {{ $left * $mmToPx }}px; width: {{ $width * $mmToPx }}px; font-size: {{ $font }}px;">
                                    <div class="doc-layout-draggable-label">{{ $meta['label'] ?? $blockId }}</div>
                                    <div class="doc-layout-draggable-sample">{{ $meta['sample'] ?? '' }}</div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            {{ Form::open(['route' => ['document-settings.layout.store', $key], 'method' => 'post', 'id' => 'doc-layout-save-form']) }}
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('document_settings.layout_values') }}</h5></div>
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        {{ Form::checkbox('layout_enabled', '1', $layout['enabled'] ?? false, ['class' => 'form-check-input', 'id' => 'layout_enabled']) }}
                        {{ Form::label('layout_enabled', __('document_settings.layout_apply_print'), ['class' => 'form-check-label']) }}
                    </div>
                    @foreach ($blockMeta as $blockId => $meta)
                        @php $pos = $layout['blocks'][$blockId] ?? []; @endphp
                        <div class="border rounded p-2 mb-2">
                            <div class="fw-semibold small mb-2">{{ $meta['label'] ?? $blockId }}</div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small mb-0">top (mm)</label>
                                    <input type="number" step="0.5" class="form-control form-control-sm" data-block-id="{{ $blockId }}" data-field="top_mm"
                                           value="{{ $pos['top_mm'] ?? ($meta['top_mm'] ?? 0) }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-0">left (mm)</label>
                                    <input type="number" step="0.5" class="form-control form-control-sm" data-block-id="{{ $blockId }}" data-field="left_mm"
                                           value="{{ $pos['left_mm'] ?? ($meta['left_mm'] ?? 0) }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-0">width (mm)</label>
                                    <input type="number" step="1" class="form-control form-control-sm" data-block-id="{{ $blockId }}" data-field="width_mm"
                                           value="{{ $pos['width_mm'] ?? ($meta['width_mm'] ?? 180) }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-0">height (mm)</label>
                                    <input type="number" step="1" min="8" max="280" class="form-control form-control-sm" data-block-id="{{ $blockId }}" data-field="height_mm"
                                           value="{{ $pos['height_mm'] ?? '' }}" placeholder="{{ __('document_settings.height_auto') }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small mb-0">font (px)</label>
                                    <input type="number" step="1" class="form-control form-control-sm" data-block-id="{{ $blockId }}" data-field="font_px"
                                           value="{{ $pos['font_px'] ?? ($meta['font_px'] ?? 12) }}">
                                </div>
                            </div>
                        </div>
                    @endforeach
                    <input type="hidden" name="layout_json" id="layout_json" value="">
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </div>
            </div>
            {{ Form::close() }}
        </div>
    </div>

    <style>
        .doc-layout-canvas-wrap {
            width: 100%;
            min-height: 420px;
            background: #eef1f4;
            border-radius: 0 0 0.375rem 0.375rem;
        }
        .doc-layout-canvas {
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.12);
        }
        .doc-layout-canvas-label {
            position: absolute;
            top: 4px;
            left: 6px;
            font-size: 10px;
            color: #888;
            pointer-events: none;
        }
        .doc-layout-draggable,
        .doc-layout-canvas .doc-layout-block.doc-layout-draggable {
            border: 1px dashed #0d6efd;
            background: rgba(13, 110, 253, 0.06);
            padding: 4px 6px;
            cursor: move;
            user-select: none;
            line-height: 1.35;
            color: #111;
            position: absolute;
            box-sizing: border-box;
        }
        .doc-layout-draggable.is-dragging,
        .doc-layout-canvas .doc-layout-block.is-dragging {
            border-color: #dc3545;
            background: rgba(220, 53, 69, 0.08);
            z-index: 5;
        }
        .doc-layout-draggable.is-resizing,
        .doc-layout-canvas .doc-layout-block.is-resizing {
            outline-color: #198754;
            z-index: 6;
        }
        .doc-layout-resize-handle {
            position: absolute;
            z-index: 20;
            background: #0d6efd;
            border: 1px solid #fff;
            box-shadow: 0 0 0 1px rgba(13, 110, 253, 0.35);
            box-sizing: border-box;
        }
        .doc-layout-resize-e {
            top: 50%;
            right: -5px;
            width: 10px;
            height: 10px;
            margin-top: -5px;
            cursor: ew-resize;
        }
        .doc-layout-resize-s {
            left: 50%;
            bottom: -5px;
            width: 10px;
            height: 10px;
            margin-left: -5px;
            cursor: ns-resize;
        }
        .doc-layout-resize-se {
            right: -5px;
            bottom: -5px;
            width: 12px;
            height: 12px;
            cursor: nwse-resize;
        }
        .doc-layout-draggable-label {
            font-size: 10px;
            font-weight: 700;
            color: #0d6efd;
            margin-bottom: 2px;
        }
        .doc-layout-draggable-sample {
            font-size: inherit;
        }
    </style>
@endsection
