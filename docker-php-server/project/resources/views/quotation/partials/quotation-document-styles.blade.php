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
    {{ $styleScope }} {
        font-family: 'Sarabun', 'TH Sarabun New', Tahoma, sans-serif;
        font-size: 15px;
        line-height: 1.5;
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
        font-size: 1.45rem !important;
        font-weight: 700 !important;
        line-height: 1.28 !important;
        color: #1a4480 !important;
        margin: 0 0 0.1rem 0 !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-name-en {
        font-size: 1.12rem !important;
        font-weight: 700 !important;
        line-height: 1.22 !important;
        color: #1a4480 !important;
        text-transform: uppercase;
        margin: 0 0 0.35rem 0 !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-address-th,
    {{ $styleScope }} .quotation-letterhead .letterhead-contact-line,
    {{ $styleScope }} .quotation-letterhead .letterhead-address-en,
    {{ $styleScope }} .quotation-letterhead .letterhead-contact {
        font-size: 13px !important;
        line-height: 1.42 !important;
        color: #000 !important;
        margin: 0 !important;
    }
    {{ $styleScope }} .quotation-letterhead .letterhead-address-en {
        margin-top: 0.2rem !important;
    }
    {{ $styleScope }} .doc-title {
        font-size: 1.25rem;
        font-weight: 700;
        text-align: center;
        margin-bottom: 0.75rem;
    }
    {{ $styleScope }} .quotation-meta-row {
        font-size: 15px !important;
        line-height: 1.6 !important;
    }
    {{ $styleScope }} .quotation-customer-info {
        font-size: 15px !important;
        line-height: 1.75 !important;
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
        font-size: 15px !important;
        line-height: 1.85 !important;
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
    {{ $styleScope }} .quotation-table th,
    {{ $styleScope }} .quotation-table td {
        border: 1.5px solid #000 !important;
        font-size: 13px !important;
        padding: 6px 5px !important;
        vertical-align: middle;
        white-space: normal !important;
        word-wrap: break-word !important;
        overflow-wrap: break-word !important;
        word-break: break-word !important;
        line-height: 1.45 !important;
    }
    {{ $styleScope }} .quotation-table .quotation-cell-hours {
        max-width: none;
        font-size: 12px !important;
        line-height: 1.4 !important;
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
        font-size: 13px !important;
        padding: 7px 6px !important;
        border-bottom: 1.5px solid #000 !important;
    }
    {{ $styleScope }} .quotation-table thead th {
        background-color: #e9ecef !important;
        font-weight: 700 !important;
        text-align: center;
        font-size: 13px !important;
        line-height: 1.4 !important;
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
        font-size: 14px;
    }
    {{ $styleScope }} .quotation-contact-block-print,
    {{ $styleScope }} .quotation-footer-notes-print {
        display: none;
    }
    {{ $styleScope }} .quotation-footer-notes {
        font-size: 14px !important;
        line-height: 1.55;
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
    {{ $styleScope }} .quotation-signature-box {
        border: 1.5px solid #000;
        padding: 8px 6px 10px;
    }
    {{ $styleScope }} .quotation-signature-table {
        width: 100% !important;
        border: none !important;
        border-collapse: collapse !important;
        table-layout: fixed;
    }
    {{ $styleScope }} .quotation-signature-table td {
        border: none !important;
        width: 33.33%;
        vertical-align: top;
        text-align: center;
        padding: 4px;
        font-size: 13px;
        line-height: 1.4;
    }
    {{ $styleScope }} .quotation-signature-table td + td {
        border-left: 1.5px solid #000 !important;
    }
    {{ $styleScope }} .quotation-signature-title-short {
        display: none;
    }
    {{ $styleScope }} .quotation-signature-title-full {
        display: block;
        font-size: 12px;
        line-height: 1.25;
    }
    {{ $styleScope }} .quotation-signature-line {
        position: relative;
        overflow: visible;
        max-width: 220px;
        min-height: 40px;
        margin: 0 auto;
        border-bottom: 1px dotted #000;
    }
    {{ $styleScope }} .quotation-signature-name {
        display: block;
        padding-top: 14px;
    }
    {{ $styleScope }} .quotation-signature-line img {
        display: block;
        margin: 0 auto 2px;
        max-height: 44px;
        max-width: 95%;
        object-fit: contain;
    }
    {{ $styleScope }} .quotation-signature-date {
        margin-top: 0.15rem;
        color: #000 !important;
        visibility: visible !important;
    }
@if($wrapInStyleTag)
</style>
@endif
