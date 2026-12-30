<style>
    #document-print .doc-standard-doc,
    .doc-layout-canvas .doc-standard-doc {
        position: relative;
        min-height: 240mm;
        padding: 0 2mm;
        font-family: 'TH Sarabun New', 'TH Sarabun PSK', 'Sarabun', sans-serif;
        font-size: 14pt;
        line-height: 1.25;
        color: #111;
    }
    #document-print .doc-standard-title,
    .doc-layout-canvas .doc-standard-title {
        font-size: 20pt;
    }
    .doc-standard-line {
        display: flex;
        align-items: flex-end;
        gap: 6px;
        font-size: inherit;
    }
    .doc-standard-line span {
        white-space: nowrap;
    }
    .doc-standard-dots {
        flex: 1 1 auto;
        border-bottom: 1px dotted #333;
        min-height: 16px;
        display: block;
    }
    .doc-standard-sig-line {
        border-bottom: 1px dotted #333;
        min-height: 36px;
        max-width: 220px;
        margin: 0 auto;
    }
    .doc-standard-mini-table {
        border-collapse: collapse;
        font-size: 13pt;
    }
    .doc-standard-mini-table th,
    .doc-standard-mini-table td {
        border: 1px solid #333;
        padding: 4px 6px;
        text-align: center;
    }
    .doc-layout-canvas .doc-standard-doc .doc-layout-block {
        box-sizing: border-box;
        padding: 3px 5px;
        outline: 1px dashed rgba(13, 110, 253, 0.45);
        outline-offset: 1px;
        background: rgba(255, 255, 255, 0.94);
        cursor: move;
        touch-action: none;
    }
    .doc-layout-canvas .doc-standard-doc .quotation-letterhead {
        pointer-events: none;
    }
</style>
