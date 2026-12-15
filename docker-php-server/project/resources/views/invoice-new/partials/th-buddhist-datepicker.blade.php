{{-- Flatpickr: ค่าส่งฟอร์ม Y-m-d — แสดงเป็น วัน เดือนไทย ปี พ.ศ. (สอดคล้อง dateFormatThaiBuddhist) --}}
@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
    <script>
        (function () {
            function invoiceNewThMonths() {
                return ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
            }
            function invoiceNewSyncFpAltThai(inst) {
                if (!inst || !inst.altInput) {
                    return;
                }
                if (!inst.selectedDates.length) {
                    inst.altInput.value = '';
                    return;
                }
                var d = inst.selectedDates[0];
                var day = ('0' + d.getDate()).slice(-2);
                var m = invoiceNewThMonths()[d.getMonth()] || '';
                var be = d.getFullYear() + 543;
                inst.altInput.value = day + ' ' + m + ' ' + be;
            }
            function invoiceNewFpLocale() {
                var base = (typeof flatpickr !== 'undefined' && flatpickr.l10ns && flatpickr.l10ns.th)
                    ? Object.assign({}, flatpickr.l10ns.th)
                    : {};
                base.firstDayOfWeek = 1;
                return base;
            }
            window.invoiceNewInitThBuddhistDatepickers = function () {
                if (typeof flatpickr !== 'function') {
                    return;
                }
                document.querySelectorAll('.invoice-th-datepicker:not([data-inv-th-fp-bound])').forEach(function (el) {
                    el.setAttribute('data-inv-th-fp-bound', '1');
                    if (el._flatpickr) {
                        return;
                    }
                    var initial = (el.value && String(el.value).trim()) ? String(el.value).trim() : null;
                    var fpOpts = {
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altInputClass: 'form-control',
                        allowInput: false,
                        disableMobile: true,
                        locale: invoiceNewFpLocale(),
                        onValueUpdate: function (selectedDates, dateStr, inst) {
                            invoiceNewSyncFpAltThai(inst);
                        },
                        onReady: function (selectedDates, dateStr, inst) {
                            invoiceNewSyncFpAltThai(inst);
                        },
                        onOpen: function (selectedDates, dateStr, inst) {
                            invoiceNewSyncFpAltThai(inst);
                        },
                    };
                    if (initial) {
                        fpOpts.defaultDate = initial;
                    }
                    flatpickr(el, fpOpts);
                });
            };
        })();
    </script>
@endpush
