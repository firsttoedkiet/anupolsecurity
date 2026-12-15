<style>
    #document-print .quotation-print-sheet {
        min-height: auto;
    }
    #document-print .quotation-print-sheet > .quotation-document {
        padding: 0;
    }
    .doc-layout-canvas .doc-layout-paper-scale .quotation-doc {
        position: relative;
        min-height: 200mm;
        padding: 0 2mm;
    }
    @media print {
        @page { size: A4 portrait; margin: 8mm 10mm; }
        .no-print,
        .doc-paper-toolbar { display: none !important; }
    }
</style>
