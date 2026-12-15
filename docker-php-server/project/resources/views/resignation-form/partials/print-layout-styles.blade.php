<style>
    #document-print .resignation-print-sheet {
        min-height: 277mm;
        display: flex;
        flex-direction: column;
    }
    #document-print .resignation-print-sheet > .card-body {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        padding: 1rem;
    }
    #document-print .resignation-print-sheet .resignation-doc {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
    }
    #document-print .resignation-print-sheet .rd-grid {
        flex: 1 1 auto;
        margin-top: 8px;
        min-height: 108mm;
    }
    #document-print .resignation-print-sheet .rd-grid tr {
        height: 50%;
    }
    #document-print .resignation-print-sheet .rd-cell {
        height: 54mm;
        min-height: 54mm;
    }
    @media print {
        @page { size: A4 portrait; margin: 8mm 10mm; }
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }
        .no-print,
        .doc-paper-toolbar { display: none !important; }
        #document-print .resignation-print-sheet > .card-body {
            padding: 0 !important;
        }
        .doc-paper-sheet {
            margin: 0 !important;
            box-shadow: none !important;
            width: auto !important;
            min-height: auto !important;
            padding: 0 !important;
        }
        #document-print .quotation-letterhead {
            margin-bottom: 8px !important;
            padding-bottom: 6px !important;
        }
        #document-print .quotation-letterhead .letterhead-logo-cell img {
            max-height: 88px !important;
        }
        #document-print .quotation-letterhead .letterhead-cert-cell img {
            max-height: 50px !important;
        }
        #document-print .quotation-letterhead .letterhead-name-th {
            font-size: 1.15rem !important;
        }
        #document-print .quotation-letterhead .letterhead-name-en {
            font-size: 0.92rem !important;
        }
        #document-print .quotation-letterhead .letterhead-address-th,
        #document-print .quotation-letterhead .letterhead-contact-line,
        #document-print .quotation-letterhead .letterhead-address-en {
            font-size: 11px !important;
        }
        #document-print .paper-form {
            font-size: 12px !important;
            line-height: 1.45 !important;
        }
        #document-print .resignation-doc {
            padding: 0 10px !important;
        }
        #document-print .rd-cell {
            padding: 8px 10px !important;
            font-size: 10px !important;
        }
        #document-print .sig-img {
            max-height: 32px !important;
        }
    }
</style>
