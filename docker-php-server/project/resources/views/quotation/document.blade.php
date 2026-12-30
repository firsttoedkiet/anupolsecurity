@extends('layouts.app')

@section('page-title')
    {{ __('Quotation') }} - {{ $quotation->quotation_prefix_id }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('quotation.index') }}">{{ __('Quotation') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Document') }}</li>
@endsection

@push('script-page')
<style id="quotation-print-frame-css" media="not all">
@include('quotation.partials.print-iframe-styles')
</style>
<script>
    var QUOTATION_PRINT_A4 = {
        widthPx: 794,
        heightPx: 1123,
        printableHeightPx: 1118
    };

    function quotationPrintCompensatedWidthPx(scale) {
        return Math.round(QUOTATION_PRINT_A4.widthPx / scale);
    }

    function getQuotationPrintCss() {
        var el = document.getElementById('quotation-print-frame-css');
        return el ? el.textContent : '';
    }

    function resetQuotationPrintScale(win) {
        var html = win.document.documentElement;
        var body = win.document.body;
        var page = body ? body.querySelector('.quotation-print-page') : null;

        html.classList.remove('quotation-print-fitted');
        html.style.zoom = '1';
        html.style.height = '';
        html.style.maxHeight = '';
        html.style.overflow = '';
        html.style.width = '';

        if (body) {
            body.style.height = '';
            body.style.maxHeight = '';
            body.style.overflow = '';
            body.style.width = '';
        }

        if (page) {
            page.style.zoom = '';
            page.style.transform = '';
            page.style.width = '';
            page.style.maxWidth = '';
            page.style.height = '';
        }

        var dynamicStyle = win.document.getElementById('quotation-print-dynamic-scale');
        if (dynamicStyle) {
            dynamicStyle.remove();
        }
    }

    function measureQuotationPrintHeight(win) {
        var doc = win.document.querySelector('.quotation-print-page .quotation-document');
        if (!doc) {
            var page = win.document.querySelector('.quotation-print-page');
            return page ? Math.ceil(page.getBoundingClientRect().height) : 0;
        }

        return Math.ceil(doc.getBoundingClientRect().height);
    }

    function quotationPrintMaxScale(naturalHeight, targetHeight) {
        var ratio = naturalHeight / targetHeight;
        if (ratio < 0.72) return 1.28;
        if (ratio < 0.82) return 1.15;
        if (ratio < 0.92) return 1.06;
        return 1;
    }

    function applyQuotationPrintScale(win, scale, naturalHeight, targetHeight) {
        var html = win.document.documentElement;
        var body = win.document.body;
        var page = body.querySelector('.quotation-print-page');
        if (!page) return;

        targetHeight = targetHeight || QUOTATION_PRINT_A4.printableHeightPx;
        scale = Math.round(scale * 1000) / 1000;
        var pageWidth = QUOTATION_PRINT_A4.widthPx;
        var compensatedWidth = quotationPrintCompensatedWidthPx(scale);
        var scaledHeight = Math.ceil(naturalHeight * scale);
        var printHeight = Math.min(targetHeight, scaledHeight);

        page.style.transform = '';
        page.style.zoom = String(scale);
        page.style.transformOrigin = 'top left';
        page.style.width = compensatedWidth + 'px';
        page.style.maxWidth = 'none';
        page.style.height = naturalHeight + 'px';
        body.style.width = pageWidth + 'px';
        body.style.maxWidth = '210mm';
        body.style.height = printHeight + 'px';
        body.style.margin = '0';
        body.style.padding = '0';
        body.style.overflow = 'hidden';
        html.style.width = pageWidth + 'px';
        html.style.maxWidth = '210mm';
        html.style.height = printHeight + 'px';
        html.style.margin = '0';
        html.style.padding = '0';
        html.style.overflow = 'hidden';
        html.classList.add('quotation-print-fitted');

        var dynamicStyle = win.document.createElement('style');
        dynamicStyle.id = 'quotation-print-dynamic-scale';
        dynamicStyle.textContent =
            '@media print {' +
            '@page { size: A4 portrait; margin: 0 !important; }' +
            'html, body { width: ' + pageWidth + 'px !important; max-width: 210mm !important; height: ' + printHeight + 'px !important; overflow: hidden !important; margin: 0 !important; padding: 0 !important; }' +
            '.quotation-print-page { zoom: ' + scale + ' !important; width: ' + compensatedWidth + 'px !important; max-width: none !important; height: ' + naturalHeight + 'px !important; transform-origin: top left !important; }' +
            '.quotation-document { width: 100% !important; max-width: none !important; }' +
            '}';
        win.document.head.appendChild(dynamicStyle);
    }

    function fitQuotationPrintIframe(win) {
        var body = win.document.body;
        var page = body ? body.querySelector('.quotation-print-page') : null;
        if (!body || !page) return 1;

        var targetHeight = QUOTATION_PRINT_A4.printableHeightPx;
        var minScale = 0.62;

        resetQuotationPrintScale(win);

        var naturalHeight = measureQuotationPrintHeight(win);
        if (naturalHeight <= 0) return 1;

        // ตารางอุปกรณ์ยาวจนต้องย่อเกินกว่าจะอ่านออก ให้ขึ้นหน้าถัดไปแทนการบีบลงหน้าเดียว
        if (targetHeight / naturalHeight < 0.72) {
            var flowStyle = win.document.createElement('style');
            flowStyle.id = 'quotation-print-dynamic-scale';
            flowStyle.textContent = '@media print { @page { size: A4 portrait; margin: 8mm 0 !important; }'
                + ' html, body { height: auto !important; overflow: visible !important; }'
                + ' .quotation-table thead { display: table-header-group; } .quotation-table tr, .quotation-signature-section { break-inside: avoid; } }';
            win.document.head.appendChild(flowStyle);
            return 1;
        }

        var maxScale = quotationPrintMaxScale(naturalHeight, targetHeight);
        var scale = targetHeight / naturalHeight;

        if (scale > 1) {
            scale = Math.min(maxScale, scale);
        } else {
            scale = scale * 0.993;
        }

        scale = Math.max(minScale, scale);

        var attempts = 0;
        while (naturalHeight * scale > targetHeight && scale > minScale && attempts < 12) {
            scale = Math.max(minScale, scale * 0.985);
            attempts++;
        }

        applyQuotationPrintScale(win, scale, naturalHeight, targetHeight);
        return scale;
    }

    function waitForQuotationPrintAssets(win) {
        var doc = win.document;
        var fontsReady = (doc.fonts && doc.fonts.ready) ? doc.fonts.ready : Promise.resolve();
        var images = Array.prototype.slice.call(doc.images || []);

        var imagesReady = Promise.all(images.map(function(img) {
            if (img.complete) return Promise.resolve();
            return new Promise(function(resolve) {
                img.onload = resolve;
                img.onerror = resolve;
            });
        }));

        return Promise.all([fontsReady, imagesReady]).then(function() {
            return new Promise(function(resolve) {
                requestAnimationFrame(function() {
                    requestAnimationFrame(resolve);
                });
            });
        });
    }

    function fixQuotationCloneImages(source, clone) {
        var sourceImages = source.querySelectorAll('img');
        var cloneImages = clone.querySelectorAll('img');
        for (var i = 0; i < cloneImages.length; i++) {
            if (sourceImages[i] && sourceImages[i].src) {
                cloneImages[i].setAttribute('src', sourceImages[i].src);
            }
        }
    }

    function printQuotationViaIframe() {
        var source = document.querySelector('#document-print .quotation-document');
        if (!source) return;

        var iframe = document.createElement('iframe');
        iframe.setAttribute('aria-hidden', 'true');
        iframe.style.cssText =
            'position:fixed;left:-10000px;top:0;' +
            'width:' + QUOTATION_PRINT_A4.widthPx + 'px;' +
            'height:auto;min-height:0;max-height:none;' +
            'border:0;visibility:hidden;overflow:visible;';
        document.body.appendChild(iframe);

        var iDoc = iframe.contentDocument || iframe.contentWindow.document;
        var clone = source.cloneNode(true);
        fixQuotationCloneImages(source, clone);
        var itemRows = source.getAttribute('data-item-rows') || '1';

        iDoc.open();
        iDoc.write('<!DOCTYPE html><html lang="th"><head><meta charset="utf-8">');
        iDoc.write('<meta name="viewport" content="width=794, initial-scale=1">');
        iDoc.write('<style>' + getQuotationPrintCss() + '</style></head><body>');
        iDoc.write('<div class="quotation-print-page">');
        if (clone.getAttribute('data-item-rows') !== itemRows) {
            clone.setAttribute('data-item-rows', itemRows);
        }
        iDoc.write(clone.outerHTML);
        iDoc.write('</div></body></html>');
        iDoc.close();

        var runPrint = function() {
            var win = iframe.contentWindow;

            waitForQuotationPrintAssets(win).then(function() {
                fitQuotationPrintIframe(win);
                setTimeout(function() {
                    fitQuotationPrintIframe(win);
                    win.focus();
                    win.print();
                    setTimeout(function() {
                        if (iframe.parentNode) {
                            iframe.parentNode.removeChild(iframe);
                        }
                    }, 2000);
                }, 180);
            });
        };

        if (iDoc.readyState === 'complete') {
            runPrint();
        } else {
            iframe.onload = runPrint;
        }
    }

    $(document).on('click', '.print', function(e) {
        e.preventDefault();
        printQuotationViaIframe();
    });
</script>
@endpush

@section('content')
<div class="row quotation-print-toolbar">
    <div class="col-sm-12">
        <div class="card mb-3">
            <div class="card-body p-3">
                <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                    <li class="list-inline-item me-2">
                        <a href="{{ route('quotation.index') }}" class="btn btn-sm btn-secondary">
                            <i class="ti ti-arrow-left"></i> {{ __('Back') }}
                        </a>
                    </li>
                    <li class="list-inline-item">
                        <a href="javascript:void(0);" class="btn btn-sm btn-secondary print">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div id="document-print" class="quotation-print-root">
    @include('partials.standard-print-styles')
    @include('quotation.partials.quotation-document-styles', ['styleScope' => '#document-print .quotation-document'])
    <style>
        #document-print.quotation-print-root {
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 0;
        }
        #document-print .quotation-document {
            width: 100%;
            max-width: 100%;
            padding: 16px;
            background: #fff;
        }
        #document-print .card {
            width: 100%;
            max-width: 100%;
        }
    </style>

    <div class="card border-0 shadow-sm">
        <div class="card-body quotation-document" data-item-rows="{{ $quotation->items->count() }}">
                @include('quotation.partials.document-body', [
                    'quotation' => $quotation,
                    'settings' => $settings,
                ])

                    @if(!empty($quotation->images) && count($quotation->images) > 0)
                <div class="mt-3">
                    <p class="fw-bold mb-2">{{ __('Related images') }}</p>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($quotation->images as $img)
                        <img src="{{ asset(Storage::url('upload/quotation/' . $img)) }}" alt="" class="rounded border" style="max-width: 150px; max-height: 150px; object-fit: cover;">
                        @endforeach
                    </div>
                </div>
                @endif
        </div>
    </div>
</div>
@endsection
