@php
    $styleScope = $styleScope ?? '#document-print .sr-paper';
@endphp
<style>
    {{ $styleScope }},
    {{ $styleScope }} * {
        box-sizing: border-box;
        color: #000;
    }
    {{ $styleScope }} {
        font-family: "Sarabun", "TH Sarabun New", Tahoma, sans-serif;
        font-size: 11px;
        line-height: 1.45;
        width: 100%;
    }
    {{ $styleScope }} .sr-title {
        text-align: center;
        text-decoration: underline;
        font-weight: 700;
        font-size: 15px;
        margin: 0 0 12px;
    }
    {{ $styleScope }} .sr-row {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        margin-bottom: 5px;
        gap: 2px 6px;
    }
    {{ $styleScope }} .sr-label {
        white-space: nowrap;
        font-size: 11px;
    }
    {{ $styleScope }} .sr-value {
        border-bottom: 1px dotted #000;
        padding: 0 4px;
        font-weight: 600;
        font-size: 11px;
        min-width: 48px;
    }
    {{ $styleScope }} .sr-value.flex-grow { flex: 1 1 120px; }
    {{ $styleScope }} .sr-value.w-sm { width: 90px; flex: 0 0 auto; }
    {{ $styleScope }} .sr-value.w-md { width: 160px; flex: 0 0 auto; }
    {{ $styleScope }} .sr-items-table,
    {{ $styleScope }} .sr-signature-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
        border: 1px solid #000;
        font-size: 10px;
    }
    {{ $styleScope }} .sr-items-table {
        margin-top: 8px;
    }
    {{ $styleScope }} .sr-signature-table {
        margin-top: 12px;
    }
    {{ $styleScope }} .sr-items-table th,
    {{ $styleScope }} .sr-items-table td,
    {{ $styleScope }} .sr-signature-table th,
    {{ $styleScope }} .sr-signature-table td {
        border: 1px solid #000;
        padding: 3px 4px;
        vertical-align: middle;
        word-wrap: break-word;
    }
    {{ $styleScope }} .sr-items-table thead th,
    {{ $styleScope }} .sr-signature-table thead th {
        font-weight: 700;
        text-align: center;
        background: #fff;
    }
    {{ $styleScope }} .sr-text-center { text-align: center; }
    {{ $styleScope }} .sr-signature-cell {
        height: 56px;
        text-align: center;
        vertical-align: middle;
    }
    {{ $styleScope }} .sr-name-cell,
    {{ $styleScope }} .sr-date-cell {
        text-align: center;
        font-size: 10px;
        vertical-align: middle;
    }
    .doc-layout-canvas .doc-layout-paper-scale .sr-doc {
        position: relative;
        min-height: 200mm;
    }
</style>
