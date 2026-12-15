{{-- Styles สำหรับ iframe พิมพ์ — layout เหมือนหน้าเอกสาร (ไม่โหลดบนหน้าจอหลัก) --}}
@include('quotation.partials.quotation-document-styles', ['styleScope' => '.quotation-document', 'wrapInStyleTag' => false])
html, body {
    margin: 0;
    padding: 0;
    background: #fff;
    color: #000;
    width: 794px;
    max-width: 210mm;
}
.quotation-print-page {
    width: 794px;
    max-width: none;
    box-sizing: border-box;
    transform-origin: top left;
}
.quotation-document {
    box-sizing: border-box;
    width: 100%;
    max-width: none;
    padding: 3mm 4mm;
    background: #fff;
}
/* เอกสารสั้น (1 แถว) — ใช้ spacing ปกติ ไม่บีบ */
.quotation-document[data-item-rows="1"] .quotation-closing-block .quotation-signature-line {
    min-height: 38px !important;
}
.quotation-document[data-item-rows="1"] .quotation-footer-notes {
    line-height: 1.5 !important;
}
/* บีบเล็กน้อยเมื่อมีหลายแถว — ใช้ใน iframe พิมพ์เท่านั้น */
.quotation-document:not([data-item-rows="1"]) .quotation-closing-block .quotation-contact-block {
    margin-top: 0.2rem !important;
    margin-bottom: 0.06rem !important;
    padding: 2px 0 !important;
}
.quotation-document:not([data-item-rows="1"]) .quotation-closing-block .quotation-signature-section {
    margin-top: 0.18rem !important;
    margin-bottom: 0.1rem !important;
}
.quotation-document:not([data-item-rows="1"]) .quotation-closing-block .quotation-signature-box {
    padding: 6px 6px 7px !important;
}
.quotation-document:not([data-item-rows="1"]) .quotation-closing-block .quotation-signature-line {
    min-height: 32px !important;
}
.quotation-document:not([data-item-rows="1"]) .quotation-closing-block .quotation-signature-line img {
    max-height: 36px !important;
}
.quotation-document:not([data-item-rows="1"]) .quotation-closing-block .quotation-signature-table td {
    padding: 2px 3px !important;
    line-height: 1.3 !important;
}
.quotation-document:not([data-item-rows="1"]) .quotation-footer-notes {
    margin-top: 0.12rem !important;
    line-height: 1.42 !important;
}
.quotation-document:not([data-item-rows="1"]) .quotation-footer-notes p {
    margin-bottom: 0.05rem !important;
}
/* ตารางหลายแถว — บีบเพิ่มเฉพาะตอนพิมพ์ */
.quotation-document[data-item-rows="2"] .quotation-table th,
.quotation-document[data-item-rows="2"] .quotation-table td {
    padding: 4px 4px !important;
    font-size: 12px !important;
    line-height: 1.32 !important;
}
.quotation-document[data-item-rows="2"] .quotation-table thead th,
.quotation-document[data-item-rows="2"] .quotation-table .quotation-table-banner-row th {
    padding: 5px 4px !important;
    font-size: 12px !important;
}
.quotation-document[data-item-rows="2"] .doc-title {
    margin-bottom: 0.45rem !important;
}
.quotation-document[data-item-rows="2"] .quotation-customer-info {
    line-height: 1.55 !important;
    margin-bottom: 0.2rem !important;
}
.quotation-document[data-item-rows="3"] .quotation-table th,
.quotation-document[data-item-rows="3"] .quotation-table td,
.quotation-document[data-item-rows="4"] .quotation-table th,
.quotation-document[data-item-rows="4"] .quotation-table td,
.quotation-document[data-item-rows="5"] .quotation-table th,
.quotation-document[data-item-rows="5"] .quotation-table td,
.quotation-document[data-item-rows="6"] .quotation-table th,
.quotation-document[data-item-rows="6"] .quotation-table td,
.quotation-document[data-item-rows="7"] .quotation-table th,
.quotation-document[data-item-rows="7"] .quotation-table td,
.quotation-document[data-item-rows="8"] .quotation-table th,
.quotation-document[data-item-rows="8"] .quotation-table td {
    padding: 3px 3px !important;
    font-size: 11.5px !important;
    line-height: 1.28 !important;
}
.quotation-document[data-item-rows="3"] .quotation-table thead th,
.quotation-document[data-item-rows="3"] .quotation-table .quotation-table-banner-row th,
.quotation-document[data-item-rows="4"] .quotation-table thead th,
.quotation-document[data-item-rows="4"] .quotation-table .quotation-table-banner-row th,
.quotation-document[data-item-rows="5"] .quotation-table thead th,
.quotation-document[data-item-rows="5"] .quotation-table .quotation-table-banner-row th,
.quotation-document[data-item-rows="6"] .quotation-table thead th,
.quotation-document[data-item-rows="6"] .quotation-table .quotation-table-banner-row th,
.quotation-document[data-item-rows="7"] .quotation-table thead th,
.quotation-document[data-item-rows="7"] .quotation-table .quotation-table-banner-row th,
.quotation-document[data-item-rows="8"] .quotation-table thead th,
.quotation-document[data-item-rows="8"] .quotation-table .quotation-table-banner-row th {
    padding: 4px 3px !important;
    font-size: 11.5px !important;
}
.quotation-document[data-item-rows="3"] .doc-title,
.quotation-document[data-item-rows="4"] .doc-title,
.quotation-document[data-item-rows="5"] .doc-title,
.quotation-document[data-item-rows="6"] .doc-title,
.quotation-document[data-item-rows="7"] .doc-title,
.quotation-document[data-item-rows="8"] .doc-title {
    margin-bottom: 0.35rem !important;
    font-size: 1.1rem !important;
}
.quotation-document[data-item-rows="3"] .quotation-letterhead .letterhead-logo-cell img,
.quotation-document[data-item-rows="4"] .quotation-letterhead .letterhead-logo-cell img,
.quotation-document[data-item-rows="5"] .quotation-letterhead .letterhead-logo-cell img,
.quotation-document[data-item-rows="6"] .quotation-letterhead .letterhead-logo-cell img,
.quotation-document[data-item-rows="7"] .quotation-letterhead .letterhead-logo-cell img,
.quotation-document[data-item-rows="8"] .quotation-letterhead .letterhead-logo-cell img {
    max-height: 88px !important;
}
@media print {
    @page {
        size: A4 portrait;
        margin: 0;
    }
    html, body {
        width: 794px !important;
        max-width: 210mm !important;
        background: #fff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .quotation-print-page {
        transform-origin: top left !important;
    }
    .quotation-document {
        width: 100% !important;
        max-width: none !important;
    }
    .quotation-closing-block {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .quotation-table thead th {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
