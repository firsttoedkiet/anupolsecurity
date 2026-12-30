@php
    $styleScope = $styleScope ?? '.quotation-document';
    $wrapInStyleTag = $wrapInStyleTag ?? true;
@endphp
@if($wrapInStyleTag)
<style>
@endif
    {{ $styleScope }},
    {{ $styleScope }} * {
        color: #000;
        box-sizing: border-box;
    }
    {{ $styleScope }},
    {{ $styleScope }} *:not(i) {
        font-family: 'TH Sarabun New', 'TH Sarabun PSK', 'Sarabun', sans-serif !important;
    }
    :where({{ $styleScope }}) p {
        font-size: inherit;
    }
    {{ $styleScope }} {
        font-size: 16pt;
        line-height: 1.2;
        width: 100%;
    }
    {{ $styleScope }} .quotation-letterhead {
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-col-logo {
        width: 112px !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-col-info {
        width: auto !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-col-cert {
        width: 132px !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-logo-cell {
        width: 112px !important;
        vertical-align: top !important;
        padding: 0 14px 0 0 !important;
        border: none !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-info-cell {
        vertical-align: top !important;
        padding: 0 10px 0 0 !important;
        border: none !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-cert-cell {
        width: 132px !important;
        vertical-align: top !important;
        text-align: right !important;
        padding: 0 !important;
        border: none !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-logo-cell img {
        display: block;
        max-width: 100%;
        max-height: 115px;
        width: auto;
        height: auto;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-cert-cell img {
        display: block !important;
        margin-left: auto !important;
        max-height: 66px !important;
        width: auto !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-name-th {
        font-size: 2.03rem !important;
        font-weight: 700 !important;
        line-height: 1.1 !important;
        color: #1a4480 !important;
        margin: 0 0 0.1rem 0 !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-name-en {
        font-size: 1.57rem !important;
        font-weight: 700 !important;
        line-height: 1.1 !important;
        color: #1a4480 !important;
        text-transform: uppercase;
        margin: 0 0 0.35rem 0 !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-address-th,
    {{ $styleScope }} .quotation-letterhead .letterhead-contact-line,
    {{ $styleScope }} .quotation-letterhead .letterhead-address-en,
    {{ $styleScope }} .quotation-letterhead .letterhead-contact {
        font-size: 18px !important;
        line-height: 1.15 !important;
        color: #000 !important;
        margin: 0 !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-address-en {
        margin-top: 0.2rem !important;
    }
    {{ $styleScope }} .doc-title {
        font-size: 20pt;
        font-weight: 700;
        text-align: center;
        margin-bottom: 0.75rem;
    }
    {{ $styleScope }} .quotation-meta-row {
        font-size: 16pt !important;
        line-height: 1.2 !important;
    }
    {{ $styleScope }} .quotation-customer-info {
        font-size: 16pt !important;
        line-height: 1.2 !important;
    }
    {{ $styleScope }} .quotation-customer-line {
        margin-bottom: 0.15rem !important;
    }
    {{ $styleScope }} .quotation-customer-label {
        display: inline-block;
        min-width: 9.5rem;
        font-weight: 700;
    }
    {{ $styleScope }} .quotation-customer-label::after {
        content: ' :';
    }
    {{ $styleScope }} .quotation-location-checks {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
    }
    {{ $styleScope }} .quotation-check-item {
        display: inline-flex;
        align-items: center;
        margin-right: 0.75rem;
        gap: 0.25rem;
    }
    {{ $styleScope }} .quotation-check-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 14px;
        height: 14px;
        border: 1px solid #000;
        font-size: 11px;
        line-height: 1;
        vertical-align: middle;
    }
    {{ $styleScope }} .print-customer-row {
        font-size: 16pt !important;
        line-height: 1.2 !important;
        width: 100% !important;
        border: none !important;
        table-layout: fixed;
    }
    {{ $styleScope }} .print-customer-row td {
        border: none !important;
        vertical-align: top;
    }
    {{ $styleScope }} .quotation-customer-split td {
        border: none !important;
    }
    {{ $styleScope }} .quotation-pricing-table-wrap {
        width: 100% !important;
        max-width: 100% !important;
        overflow: visible !important;
    }
    {{ $styleScope }} .quotation-table {
        width: 100% !important;
        max-width: 100% !important;
        border-collapse: collapse !important;
        border: 1.5px solid #000 !important;
        margin-bottom: 0;
        table-layout: fixed;
    }
    {{ $styleScope }} .quotation-table col.col-w-day { width: 11%; }
    {{ $styleScope }} .quotation-table col.col-w-hours { width: 21%; }
    {{ $styleScope }} .quotation-table col.col-w-position { width: 15%; }
    {{ $styleScope }} .quotation-table col.col-w-shift { width: 7%; }
    {{ $styleScope }} .quotation-table col.col-w-price { width: 13%; }
    {{ $styleScope }} .quotation-table col.col-w-month { width: 19%; }
    {{ $styleScope }} .quotation-equipment-wrap { margin-top: 8px; }
    {{ $styleScope }} .quotation-table col.quotation-eq-no { width: 6%; }
    {{ $styleScope }} .quotation-table col.quotation-eq-type { width: 12%; }
    {{ $styleScope }} .quotation-table col.quotation-eq-qty,
    {{ $styleScope }} .quotation-table col.quotation-eq-unit { width: 8%; }
    {{ $styleScope }} .quotation-table col.quotation-eq-money,
    {{ $styleScope }} .quotation-table col.quotation-eq-remark { width: 12%; }
    {{ $styleScope }} .quotation-table th,
    {{ $styleScope }} .quotation-table td {
        border: 1.5px solid #000 !important;
        font-size: 14pt !important;
        padding: 6px 5px !important;
        vertical-align: middle;
        white-space: normal !important;
        word-wrap: break-word !important;
        overflow-wrap: break-word !important;
        word-break: break-word !important;
        line-height: 1.2 !important;
    }
    {{ $styleScope }} .quotation-table .quotation-cell-hours {
        max-width: none;
        font-size: 14pt !important;
        line-height: 1.2 !important;
        text-align: left;
    }
    {{ $styleScope }} .quotation-table .quotation-cell-day {
        text-align: center;
    }
    {{ $styleScope }} .quotation-table .quotation-cell-position {
        text-align: left;
    }
    {{ $styleScope }} .quotation-table .quotation-cell-num,
    {{ $styleScope }} .quotation-table .quotation-cell-money {
        max-width: none;
        white-space: nowrap !important;
    }
    {{ $styleScope }} .quotation-table th:last-child,
    {{ $styleScope }} .quotation-table td:last-child {
        border-right: 1.5px solid #000 !important;
    }
    {{ $styleScope }} .quotation-table .quotation-table-banner-row th {
        background-color: #fff !important;
        font-weight: 700 !important;
        text-align: center;
        font-size: 14pt !important;
        padding: 7px 6px !important;
        border-bottom: 1.5px solid #000 !important;
    }
    {{ $styleScope }} .quotation-table thead th {
        background-color: #e9ecef !important;
        font-weight: 700 !important;
        text-align: center;
        font-size: 14pt !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        vertical-align: middle !important;
        padding: 8px 6px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    {{ $styleScope }} .quotation-table .quotation-summary-row td {
        padding: 4px 5px !important;
        line-height: 1.25 !important;
    }
    {{ $styleScope }} .quotation-table .quotation-summary-label {
        white-space: nowrap !important;
    }
    {{ $styleScope }} .quotation-table .quotation-summary-grand-row td {
        border-top: 2px solid #000 !important;
    }
    {{ $styleScope }} .quotation-table .quotation-summary-words-row td {
        padding: 6px 8px !important;
        line-height: 1.35 !important;
    }
    {{ $styleScope }} .quotation-contact-block {
        border: none !important;
        background-color: transparent !important;
        padding: 4px 0;
        margin-top: 0.35rem;
        margin-bottom: 0.15rem;
        font-size: 15pt;
    }
    {{ $styleScope }} .quotation-contact-block-print,
    {{ $styleScope }} .quotation-footer-notes-print {
        display: none;
    }
    {{ $styleScope }} .quotation-footer-notes {
        font-size: 15pt !important;
        line-height: 1.2;
        margin-top: 0.35rem;
        margin-bottom: 0;
        padding-top: 0;
        border-top: none !important;
    }
    {{ $styleScope }} .quotation-closing-block .quotation-signature-section {
        margin-top: 0.35rem;
        margin-bottom: 0.25rem;
    }
    {{ $styleScope }} .quotation-signature-section {
        width: 100%;
        margin-top: 0.75rem;
    }
    @include('partials.standard-signature-styles')
    {{ $styleScope }} .std-sig-table {
        font-size: 14pt;
        line-height: 1.2;
        margin-top: 0;
    }
@if($wrapInStyleTag)
</style>
@endif
