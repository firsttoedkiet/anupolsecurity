{{-- รันหลัง @stack('script-page'): อัปเกรด input[type=date] เป็นข้อความ + Flatpickr รูปแบบ d/m/Y; bind input.js-fp-dmy / .js-fp-dmy-sm; รองรับเนื้อหา dynamic --}}
<script>
(function () {
    function scanFlatpickrDmy() {
        if (typeof flatpickr !== 'function' || !window.fpDateDmy) {
            return;
        }
        document.querySelectorAll('input[type="date"]:not([data-fp-upgraded])').forEach(function (el) {
            if (el.getAttribute('data-fp-skip') === '1' || (el.closest && el.closest('[data-fp-skip-scope]'))) {
                return;
            }
            el.setAttribute('data-fp-upgraded', '1');
            el.setAttribute('type', 'text');
            if (el.classList.contains('form-control-sm')) {
                el.classList.add('js-fp-dmy-sm');
            } else {
                el.classList.add('js-fp-dmy');
            }
        });
        document.querySelectorAll('input.js-fp-dmy:not([data-fp-dmy-bound]), input.js-fp-dmy-sm:not([data-fp-dmy-bound])').forEach(function (el) {
            if (el.getAttribute('data-fp-skip') === '1' || (el.closest && el.closest('[data-fp-skip-scope]'))) {
                return;
            }
            if (el._flatpickr) {
                el.setAttribute('data-fp-dmy-bound', '1');
                return;
            }
            el.setAttribute('data-fp-dmy-bound', '1');
            var isSm = el.classList.contains('js-fp-dmy-sm');
            var base = (isSm && window.fpDateDmySm) ? window.fpDateDmySm : window.fpDateDmy;
            flatpickr(el, Object.assign({}, base));
        });
    }
    function start() {
        if (window.jQuery) {
            jQuery(function () { scanFlatpickrDmy(); });
        } else if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', scanFlatpickrDmy);
        } else {
            scanFlatpickrDmy();
        }
    }
    start();
    window.scanFlatpickrDmy = scanFlatpickrDmy;
    if (typeof MutationObserver === 'undefined' || !document.body) {
        return;
    }
    var debounce;
    new MutationObserver(function () {
        clearTimeout(debounce);
        debounce = setTimeout(scanFlatpickrDmy, 100);
    }).observe(document.body, { childList: true, subtree: true });
})();
</script>
