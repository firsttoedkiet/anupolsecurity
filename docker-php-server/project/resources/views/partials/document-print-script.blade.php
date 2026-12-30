{{-- ปุ่ม .print ของหน้าที่มี #document-print ใส่ data-filename ที่ #document-print เพื่อกำหนดชื่อไฟล์ PDF --}}
<script src="{{ asset('js/document-print.js') }}?v={{ @filemtime(public_path('js/document-print.js')) }}"></script>
