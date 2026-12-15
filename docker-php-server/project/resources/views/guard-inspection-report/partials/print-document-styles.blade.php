@php
    $styleScope = $styleScope ?? '';
    $wrapInStyleTag = $wrapInStyleTag ?? true;
@endphp
@if ($wrapInStyleTag)
<style>
@endif
    @page { size: A4 portrait; margin: 10mm; }
    {{ $styleScope }} * { box-sizing: border-box; }
    {{ $styleScope }} .gir-paper {
        font-size: 11px;
        line-height: 1.35;
        width: 100%;
        max-width: 100%;
    }
    {{ $styleScope }} .gir-title {
        text-align: center;
        font-weight: 700;
        font-size: 16px;
        margin: 0 0 8px;
    }
    {{ $styleScope }} .gir-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 4px 10px;
        margin-bottom: 8px;
        font-size: 11px;
    }
    {{ $styleScope }} .gir-meta-label { white-space: nowrap; font-weight: 600; }
    {{ $styleScope }} .gir-meta-value {
        border-bottom: 1px dotted #000;
        padding: 0 4px;
        min-width: 60px;
    }
    {{ $styleScope }} .gir-table-wrap {
        width: 100%;
        overflow: hidden;
    }
    {{ $styleScope }} .report-table {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        border: 1px solid #000;
        font-size: 9px;
        margin: 0;
    }
    {{ $styleScope }} .report-table th,
    {{ $styleScope }} .report-table td {
        border: 1px solid #000;
        padding: 3px 4px;
        vertical-align: middle;
        word-wrap: break-word;
        overflow-wrap: anywhere;
        line-height: 1.3;
    }
    {{ $styleScope }} .report-table thead th {
        font-weight: 700;
        text-align: center;
        font-size: 9px;
        background: #fff;
        vertical-align: middle;
    }
    {{ $styleScope }} .report-table .text-center { text-align: center; }
    {{ $styleScope }} .report-table .empty-row td {
        height: 22px;
    }
    {{ $styleScope }} .gir-signature-block {
        margin-bottom: 2px;
        font-size: 8px;
    }
    {{ $styleScope }} .gir-signature-block img {
        display: block;
        max-height: 36px;
        max-width: 100%;
        margin-top: 2px;
        border: 1px solid #000;
    }
    {{ $styleScope }} .gir-attach { font-size: 8px; color: #000; text-decoration: none; }
    {{ $styleScope }} .print-header {
        display: flex !important;
        flex-direction: row !important;
        align-items: flex-start !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        width: 100%;
        margin-bottom: 8px !important;
        padding-bottom: 8px !important;
        border-bottom: 2px solid #000 !important;
    }
    {{ $styleScope }} .print-header > .col-auto:first-child {
        flex: 0 0 auto;
        padding-right: 14px;
    }
    {{ $styleScope }} .print-header > .col {
        flex: 1 1 auto;
        min-width: 0;
        padding-left: 12px !important;
        padding-right: 10px;
    }
    {{ $styleScope }} .print-header > .col-auto.text-end {
        flex: 0 0 auto;
        text-align: right;
        margin-left: auto;
    }
    {{ $styleScope }} .print-header h5 {
        margin: 0 0 2px;
        font-size: 13px;
        font-weight: 700;
        color: #000;
    }
    {{ $styleScope }} .print-header h6 {
        margin: 0 0 4px;
        font-size: 11px;
        font-weight: 700;
        color: #000;
        text-transform: uppercase;
    }
    {{ $styleScope }} .print-header img {
        display: block;
        height: auto;
    }
@if ($wrapInStyleTag)
</style>
@endif
