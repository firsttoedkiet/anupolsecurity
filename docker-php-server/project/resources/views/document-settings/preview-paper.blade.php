<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('document_settings.preview_paper_title', ['name' => $template['label'] ?? $key]) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Sarabun:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" />
    @include('document-settings.partials.preview-typography')
    @if (in_array($previewMode ?? '', ['resignation-form', 'quotation', 'module', 'standard'], true))
        @include('partials.print-company-letterhead-styles', [
            'letterheadLogoMaxHeight' => '92px',
            'letterheadCertMaxHeight' => '52px',
        ])
    @else
        @include('partials.print-company-letterhead-styles')
    @endif
    <style>
        html, body {
            margin: 0;
            padding: 0;
            font-family: 'Sarabun', 'TH Sarabun New', sans-serif;
            background: #525659;
            color: #111;
        }
        .doc-paper-toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 10px 16px;
            background: #fff;
            border-bottom: 1px solid #dee2e6;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
        }
        .doc-paper-toolbar .btn {
            display: inline-block;
            padding: 6px 14px;
            font-size: 14px;
            border-radius: 6px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
        }
        .doc-paper-toolbar .btn-primary {
            background: #0d6efd;
            color: #fff;
        }
        .doc-paper-toolbar .btn-outline {
            background: #fff;
            border-color: #ced4da;
            color: #333;
        }
        .doc-paper-wrap {
            padding: 24px 16px 48px;
        }
        .doc-paper-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #fff;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.35);
            box-sizing: border-box;
            padding: 0;
        }
        .doc-paper-sheet #document-print {
            width: 210mm;
            min-height: 297mm;
            box-sizing: border-box;
            padding: 6mm 8mm 8mm;
        }
        .doc-paper-sheet #document-print .gir-paper,
        .doc-paper-sheet #document-print .sr-paper {
            width: 100%;
        }
        @media print {
            html, body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print,
            .doc-paper-toolbar {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                overflow: hidden !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .doc-paper-wrap {
                padding: 0 !important;
                margin: 0 !important;
            }
            .doc-paper-sheet {
                width: auto !important;
                max-width: none !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="doc-paper-toolbar no-print">
        <div>
            <strong>{{ $template['label'] ?? $key }}</strong>
            <span style="color:#666; margin-left:8px;">{{ __('document_settings.preview_paper_subtitle') }}</span>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('document-settings.layout.edit', ['key' => $key]) }}" class="btn btn-outline">{{ __('Back') }}</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">{{ __('document_settings.print_sample') }}</button>
        </div>
    </div>
    <div class="doc-paper-wrap">
        <div class="doc-paper-sheet">
            <div id="document-print">
                @include('document-settings.partials.preview-content')
            </div>
        </div>
        <div class="no-print doc-paper-preview-notes mx-auto" style="max-width: 210mm; padding: 8px 10mm 0;">
            @include('document-settings.partials.preview-content-notes')
        </div>
    </div>
    @if (! empty($autoPrint))
        <script>
            function docPreviewPrintWhenReady() {
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(function () {
                        setTimeout(function () { window.print(); }, 300);
                    });
                } else {
                    setTimeout(function () { window.print(); }, 800);
                }
            }
            window.addEventListener('load', docPreviewPrintWhenReady);
        </script>
    @endif
</body>
</html>
