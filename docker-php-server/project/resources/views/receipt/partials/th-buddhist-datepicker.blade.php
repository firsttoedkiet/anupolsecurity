{{-- Flatpickr: ค่าส่งฟอร์ม Y-m-d — แสดง วัน เดือนไทย พ.ศ. (#receipt-form) --}}
@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
    <script>
        (function () {
            function receiptThMonths() {
                return ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
            }
            function receiptSyncFpAltThai(inst) {
                if (!inst || !inst.altInput) {
                    return;
                }
                if (!inst.selectedDates.length) {
                    inst.altInput.value = '';
                    return;
                }
                var d = inst.selectedDates[0];
                var day = ('0' + d.getDate()).slice(-2);
                var m = receiptThMonths()[d.getMonth()] || '';
                var be = d.getFullYear() + 543;
                inst.altInput.value = day + ' ' + m + ' ' + be;
            }
            function receiptFpLocale() {
                var base = (typeof flatpickr !== 'undefined' && flatpickr.l10ns && flatpickr.l10ns.th)
                    ? Object.assign({}, flatpickr.l10ns.th)
                    : {};
                base.firstDayOfWeek = 1;
                return base;
            }
            window.receiptInitThBuddhistDatepickers = function () {
                if (typeof flatpickr !== 'function') {
                    return;
                }
                document.querySelectorAll('.receipt-th-datepicker:not([data-rc-th-fp-bound])').forEach(function (el) {
                    el.setAttribute('data-rc-th-fp-bound', '1');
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
                        locale: receiptFpLocale(),
                        onValueUpdate: function (selectedDates, dateStr, inst) {
                            receiptSyncFpAltThai(inst);
                        },
                        onReady: function (selectedDates, dateStr, inst) {
                            receiptSyncFpAltThai(inst);
                        },
                        onOpen: function (selectedDates, dateStr, inst) {
                            receiptSyncFpAltThai(inst);
                        },
                    };
                    if (initial) {
                        fpOpts.defaultDate = initial;
                    }
                    flatpickr(el, fpOpts);
                });
            };
            window.receiptSyncThDatepickersFromValues = function () {
                var $roots = $('#receipt-form');
                if (!$roots.length) {
                    return;
                }
                $roots.find('.receipt-th-datepicker').each(function () {
                    var el = this;
                    if (!el._flatpickr) {
                        return;
                    }
                    var v = (el.value && String(el.value).trim()) ? String(el.value).trim() : '';
                    if (v) {
                        el._flatpickr.setDate(v, false, 'Y-m-d');
                    } else {
                        el._flatpickr.clear();
                    }
                });
            };
        })();
    </script>
@endpush
