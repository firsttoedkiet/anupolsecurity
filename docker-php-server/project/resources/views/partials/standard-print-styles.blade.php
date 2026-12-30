{{--
    มาตรฐานเอกสารพิมพ์ทุกใบ: ฟอนต์ TH Sarabun New ขอบกระดาษ และตาราง

    @param bool $isPdf true = สำหรับ ThaiPdfService (dompdf ไม่อ่านไฟล์ CSS ภายนอกและไม่รองรับ flex/grid)
    @param string $paperOrientation 'portrait' | 'landscape'
--}}
@php
    $paperOrientation = $paperOrientation ?? 'portrait';
@endphp
@if (!empty($isPdf))
<style>
    @page { size: A4 {{ $paperOrientation }}; margin: 12mm 14mm; }
    body { font-family: "{{ \App\Services\ThaiPdfService::FONT_FAMILY }}", "DejaVu Sans", sans-serif; font-size: 16pt; line-height: 1; color: #000; margin: 0; }
    .anupol-doc-title { font-size: 20pt; font-weight: bold; text-align: center; }
    .anupol-doc-note { font-size: 13pt; }
    .anupol-doc-table { width: 100%; border-collapse: collapse; font-size: 14pt; }
    .anupol-doc-table th, .anupol-doc-table td { border: 1px solid #000; padding: 1px 6px 4px; }
    .anupol-doc-table thead { display: table-header-group; }
    .anupol-doc-table thead th { background-color: #f1f5f9; font-weight: bold; text-align: center; }
    .anupol-doc-num { text-align: right; white-space: nowrap; }
    .anupol-doc-summary { page-break-inside: avoid; }
</style>
@else
<link rel="stylesheet" href="{{ asset('css/anupol-document-standard.css') }}?v={{ @filemtime(public_path('css/anupol-document-standard.css')) }}">
<style>
    @page { size: A4 {{ $paperOrientation }}; margin: 12mm 14mm; }
</style>
@endif
