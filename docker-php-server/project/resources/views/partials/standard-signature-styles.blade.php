{{-- CSS ช่องลงนามมาตรฐาน ใช้ตารางล้วนจึงได้ผลเหมือนกันทั้งเบราว์เซอร์และ dompdf ขนาดตัวอักษรตามเอกสารที่เรียก --}}
.std-sig-table { width: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 12px; color: #000; page-break-inside: avoid; break-inside: avoid; }
.std-sig-table tr { page-break-inside: avoid; break-inside: avoid; }
.std-sig-table .std-sig-cell { text-align: center; vertical-align: top; padding: 4px 6px 6px; border: none; }
.std-sig-boxed .std-sig-cell { border: 1px solid #000; }
.std-sig-role { font-weight: bold; }
.std-sig-area { height: 52px; overflow: hidden; }
.std-sig-img { max-height: 48px; max-width: 140px; }
.std-sig-text { display: block; padding-top: 10px; line-height: 1; }
.std-sig-line { display: block; padding-top: 22px; white-space: nowrap; }
.std-sig-name, .std-sig-position, .std-sig-date { margin: 0; }
.std-sig-compact { margin-top: 4px; }
.std-sig-compact .std-sig-cell { padding: 2px 4px 3px; line-height: 1.1; }
.std-sig-compact .std-sig-area { height: 32px; }
.std-sig-compact .std-sig-img { max-height: 30px; }
.std-sig-compact .std-sig-text { padding-top: 6px; }
.std-sig-compact .std-sig-line { padding-top: 12px; }
