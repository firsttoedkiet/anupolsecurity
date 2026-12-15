{{-- ส่วนหัวบริษัท — ใช้ร่วมกับใบสมัครงาน / เอกสารที่เกี่ยวข้อง --}}
@include('partials.print-company-letterhead', [
    'letterheadRowClass' => $letterheadRowClass ?? 'row align-items-start mb-3 pb-3 print-header',
])
