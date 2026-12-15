{{-- ฟอนต์และขนาดตัวอักษรให้ตรงหน้าพิมพ์ใบลาออกในระบบ --}}
@php
    $docLh = documentLetterheadSettings();
    $bodyPx = (int) ($docLh['print_body_font_px'] ?? 12);
@endphp
<style>
    html, body,
    #document-print,
    #document-print .paper-form,
    #document-print .quotation-letterhead,
    #document-print .resignation-doc {
        font-family: 'Sarabun', 'TH Sarabun New', sans-serif !important;
    }
    #document-print .paper-form {
        font-size: 13px;
        line-height: 1.7;
        color: #000;
    }
    #document-print .rd-title {
        font-size: 15px;
    }
    #document-print .rd-cell {
        font-size: 10px;
        line-height: 1.4;
    }
    @media print {
        #document-print .paper-form {
            font-size: {{ max(9, $bodyPx) }}px !important;
            line-height: 1.45 !important;
        }
        #document-print .rd-title {
            font-size: 14px !important;
        }
    }
</style>
