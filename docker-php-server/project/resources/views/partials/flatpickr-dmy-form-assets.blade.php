{{-- Flatpickr วัน/เดือน/ปี (d/m/Y) ค่าส่งฟอร์ม Y-m-d — ใช้กับฟอร์มที่มี input[type=date] / Form::date() --}}
@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
    @include('partials.flatpickr-date-dmy-opts-js')
    @include('partials.flatpickr-dmy-global-init')
@endpush
