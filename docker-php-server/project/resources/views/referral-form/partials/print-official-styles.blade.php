{{-- สไตล์เอกสารทางการไทย A4 — ใบส่งตัว (หนังสือ + บัญชีรายชื่อ + ขออนุญาต) --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
<style>
    .rf-print-root {
        font-family: 'TH Sarabun New', 'Sarabun', 'Angsana New', 'Cordia New', Tahoma, sans-serif;
        font-size: 16px;
        line-height: 1.45;
        color: #000;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .rf-a4 {
        max-width: 21cm;
        min-height: 29.7cm;
        margin: 0 auto;
        padding: 12mm 15mm; /* Small padding for screen to prevent double-margin squishing */
        background: #fff;
        box-sizing: border-box;
    }
    .rf-strong { font-weight: 700; }
    .rf-head {
        display: block;
        margin-bottom: 0.5em;
    }
    .rf-ref-no { margin-bottom: 0.5em; }
    .rf-ref-date { text-align: left; margin-left: 50%; margin-bottom: 1em; }
    .rf-line { margin: 0 0 0.35em 0; text-align: justify; }
    .rf-line-subject .rf-label,
    .rf-line-recipient .rf-label { display: inline-block; min-width: 4.2em; vertical-align: top; }
    .rf-line-subject .rf-text,
    .rf-line-recipient .rf-text { display: inline; }
    .rf-attach-title { margin: 0.6em 0 0.2em 0; }
    .rf-ol-attach {
        margin: 0.2em 0 0.8em 2.2em;
        padding: 0;
    }
    .rf-ol-attach li { margin-bottom: 0.15em; text-align: justify; }
    .rf-body { margin: 0.6em 0 0.9em 0; }
    .rf-body p {
        margin: 0 0 0.55em 0;
        text-align: justify;
        text-indent: 2.5em;
    }
    .rf-body p.rf-body-noindent { text-indent: 0; }
    /* เอกสารขออนุญาต (เอกสารที่ 3) */
    .rf-perm-emp-block { margin: 0.6em 0 1em 0; }
    .rf-perm-emp-title { margin: 0 0 0.4em 0; text-align: left; text-indent: 0; }
    .rf-perm-emp-line { margin: 0.15em 0; text-align: left; text-indent: 0; }
    .rf-perm-contact-block { margin: 0.8em 0 1em 2.2em; }
    .rf-perm-contact-title { margin: 0 0 0.4em 0; text-align: left; font-weight: 600; }
    .rf-perm-contact-line { margin: 0.15em 0; text-align: left; }
    .rf-perm-close { margin: 1.2em 0 0.2em 0; }
    .rf-contact-wrap { margin: 1em 0 1em 2.5em; }
    .rf-contact-title { margin: 0 0 0.35em 0; font-weight: 600; }
    .rf-ol-contact { margin: 0.2em 0 0 1.8em; padding: 0; }
    .rf-ol-contact li { margin-bottom: 0.2em; }
    .rf-close { margin: 1.2em 0 0.2em 2.5em; }
    .rf-regards { margin: 0.2em 0 1.2em 0; text-align: center; }
    .rf-sig-wrap {
        margin: 2em 0 0 auto;
        width: auto;
        min-width: 50%;
        text-align: center;
    }
    .rf-sig-space { height: 3.2em; margin: 0.3em 0; }
    .rf-sig-name { margin: 0.1em 0; }
    .rf-sig-pos { margin: 0.1em 0; }
    .rf-sig-co { margin: 0.5em 0 0 0; font-size: 0.95em; white-space: nowrap; }

    /* แก้ปัญหา Letterhead Company Name หักบรรทัด */
    .rf-print-root h5 {
        white-space: nowrap;
        font-size: 1.15rem !important; 
    }
    .rf-print-root h6 {
        white-space: nowrap;
        font-size: 1rem !important;
    }

    /* บัญชีรายชื่อ */
    .rf-roster-title {
        text-align: center;
        font-size: 1.15em;
        font-weight: 700;
        margin: 0.2em 0 0.35em 0;
        letter-spacing: 0.02em;
    }
    .rf-roster-sub {
        text-align: center;
        margin: 0 0 1em 0;
        font-size: 1em;
    }
    /* ตารางบัญชีรายชื่อ — รูปแบบฟอร์มตารางเส้นดำ (ตามแบบ FM / บัญชีรายชื่อ รปภ.) */
    .rf-roster-sheet .rf-roster-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin: 0.35em 0 1.75em 0;
        font-size: 16px;
        line-height: 1.35;
        border: 1px solid #000;
    }
    .rf-roster-sheet .rf-roster-table th,
    .rf-roster-sheet .rf-roster-table td {
        border: 1px solid #000;
        padding: 5pt 7pt;
        vertical-align: middle;
        box-sizing: border-box;
    }
    .rf-roster-sheet .rf-roster-table th {
        font-weight: 700;
        text-align: center;
        background: #fff;
        padding-top: 6pt;
        padding-bottom: 6pt;
    }
    .rf-roster-sheet .rf-roster-table tbody tr {
        min-height: 1.65em;
    }
    .rf-roster-sheet .rf-roster-table th.c-no,
    .rf-roster-sheet .rf-roster-table td.c-no {
        width: 8%;
        text-align: center;
        white-space: nowrap;
    }
    .rf-roster-sheet .rf-roster-table th.c-name,
    .rf-roster-sheet .rf-roster-table td.c-name {
        width: 48%;
        text-align: center;
    }
    .rf-roster-sheet .rf-roster-table .c-pos {
        width: 24%;
        text-align: center;
    }
    .rf-roster-sheet .rf-roster-table .c-rm {
        width: 20%;
        text-align: center;
    }
    .rf-roster-sheet .rf-roster-table td.c-pos,
    .rf-roster-sheet .rf-roster-table td.c-rm {
        text-align: center;
    }

    @media print {
        .pc-sidebar, .pc-header, .pc-container, .page-header, .breadcrumb, .action, .d-print-none,
        .loader-bg, footer, .footer, .pct-body, .pct-footer { display: none !important; }
        .pc-content { margin: 0 !important; padding: 0 !important; max-width: none !important; }
        body { background: #fff !important; }
        .card, .paper-form { border: none !important; box-shadow: none !important; }
        .card-body { padding: 0 !important; }
        #document-print { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .pc-main, .pc-body { margin: 0 !important; padding: 0 !important; }
        .rf-a4 { padding: 0 !important; max-width: none !important; margin: 0 !important; }
        @page { size: A4 portrait; margin: 0.8in; }
    }
</style>
